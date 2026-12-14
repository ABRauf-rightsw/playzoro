<?php

namespace App\Services;

use App\Models\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogService
{
    public static function save(Request $r, string $kind)
    {
        $item = $r->id ? Catalog::whereKind($kind)->findOrFail($r->id) : new Catalog;
        $data = $r->validate(['name' => 'required|string|max:120', 'position' => 'required|integer|min:0', 'image' => 'nullable|image|mimes:png,jpeg,webp|max:4096|dimensions:max_width=4096,max_height=4096']);
        if (! $item->exists) {
            abort_if(in_array($kind, ['site', 'settings', 'games']), 403);
            $item->slug = Str::slug($r->name).'-'.Str::lower(Str::random(6));
            $item->kind = $kind;
        }
        $item->name = $data['name'];
        $item->position = $data['position'];
        $item->active = $r->boolean('active') || in_array($item->slug, ['brand', 'rules', 'basic']);
        $rules = config('zoro.catalog.'.$kind);
        $settings = [];
        foreach ($rules as $key => $rule) {
            $value = $r->input('fields.'.$key);
            if ($rule === 'boolean') {
                $value = $r->boolean('fields.'.$key);
            }
            if (str_starts_with($rule, 'array')) {
                $value = collect(is_array($value) ? $value : explode(',', (string) $value))->map(fn ($s) => trim($s))->filter(fn ($s) => $s !== '')->values()->all();
            }
            $settings[$key] = $value;
        }
        if ($kind === 'ads') {
            $settings['provider'] ??= 'banner';
            if (! in_array($settings['placement'], ['game-start', 'game-break'], true)) {
                $settings['games'] = [];
            }
            foreach (['from', 'until'] as $date) {
                if (is_string($settings[$date])) {
                    $settings[$date] = str_replace('T', ' ', $settings[$date]);
                }
            }
            if ($settings['from'] && $settings['until'] && $settings['from'] >= $settings['until']) {
                throw ValidationException::withMessages(['until' => 'Ad end time must follow its start time.']);
            }
            $settings['interval'] ??= 60;
            $settings['duration'] ??= 5;
            if ($settings['provider'] === 'adsterra') {
                $settings['banner'] = $settings['url'] = null;
                $settings['script'] = preg_replace('~^//~', 'https://', $settings['script'] ?? '');
            } else {
                $settings['script'] = null;
                if ($settings['provider'] === 'direct') {
                    $settings['banner'] = null;
                }
            }
        }
        if ($kind === 'media' && $r->hasFile('image')) {
            $image = imagecreatefromstring(file_get_contents($r->file('image')->path()));
            abort_unless($image, 422);
            if (imagesx($image) > 1920) {
                $image = imagescale($image, 1920);
            }
            ob_start();
            imagewebp($image, null, 85);
            $bytes = ob_get_clean();
            $path = 'media/'.Str::uuid().'.webp';
            \Storage::disk('public')->put($path, $bytes);
            $settings['path'] = '/storage/'.$path;
        }
        $checks = [];
        foreach ($rules as $key => $rule) {
            $checks[$key] = (str_contains($rule, 'nullable') || $rule === 'array' ? '' : 'required|').$rule;
        }
        validator($settings, $checks)->validate();
        foreach ($rules as $key => $rule) {
            if (str_starts_with($rule, 'integer')) {
                $settings[$key] = (int) $settings[$key];
            }
        }
        $fail = fn ($message) => throw ValidationException::withMessages(['fields' => $message]);
        foreach (['logo', 'thumbnail', 'background', 'banner', 'share', 'path'] as $key) {
            if (! empty($settings[$key]) && ! preg_match('~^(?:/(?!/)[a-zA-Z0-9_./#-]+|https://[a-zA-Z0-9./_?#=&%-]+)$~D', $settings[$key])) {
                $fail('Use a local path or HTTPS address.');
            }
        }
        if ($kind === 'ads') {
            if ($settings['provider'] === 'adsterra' && ! preg_match('~^https://(?:[a-z0-9-]+\.)+[a-z]{2,}/([a-z0-9_-]{8,100})/invoke\.js$~iD', $settings['script'])) {
                $fail('Ad not saved. This is not a 300 × 250 banner script. For a destination URL, select Direct link. For a banner, copy the HTTPS script URL ending in /your-unit-key/invoke.js.');
            }
            if ($settings['provider'] === 'direct' && ! filled($settings['url'])) {
                $fail('Enter an HTTPS destination for this direct link.');
            }
            if ($settings['provider'] === 'banner' && (! filled($settings['banner']) || ! filled($settings['url']))) {
                $fail('Provide a banner image and HTTPS destination.');
            }
            foreach (['plans', 'games'] as $group) {
                $ids = $settings[$group];
                if ($ids && (count(array_filter($ids, 'ctype_digit')) !== count($ids) || Catalog::whereKind($group)->whereIn('id', $ids)->count() !== count($ids))) {
                    $fail('Select valid '.$group.'.');
                }
            }
            $settings['duration'] = (int) $settings['duration'];
            $settings['interval'] = (int) $settings['interval'];
        }
        if ($kind === 'plans') {
            if (($item->slug === 'basic') !== ($settings['price'] === 0) || ($item->slug === 'basic' && $settings['days'])) {
                $fail('Basic alone must be free and unlimited.');
            }
            $times = [];
            foreach ($settings['starts'] as $time) {
                if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $time)) {
                    $fail('Use HH:MM times.');
                }
                [$h,$m] = explode(':', $time);
                $times[] = $h * 60 + $m;
            }
            sort($settings['starts']);
            sort($times);
            if (count(array_unique($times)) !== count($times)) {
                $fail('Duplicate start time.');
            }
            $all = array_merge($times, array_map(fn ($t) => $t + 1440, $times));
            foreach ($times as $i => $t) {
                if ($settings['window'] > $all[$i + 1] - $t || ($i + $settings['parallel'] < count($all) && $all[$i + $settings['parallel']] - $t < $settings['minutes'] + $settings['cooldown'])) {
                    $fail('Schedules conflict with activation, duration or cooldown.');
                }
            }
        }
        if ($kind === 'settings' && array_diff($settings['rankings'], ['miners', 'gamers', 'scores', 'activity'])) {
            $fail('Unknown leaderboard.');
        }
        if ($kind === 'settings' && $settings['redemption'] && ! config('zoro.payouts')) {
            $fail('Operator clearance is required before redemption.');
        }
        if ($kind === 'settings' && ! empty($item->settings['manual_wallets'])) {
            $settings['manual_wallets'] = true;
        }
        $item->settings = $settings;
        $item->save();

        return $item;
    }
}
