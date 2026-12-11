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
                $value = collect(explode(',', (string) $value))->map(fn ($s) => trim($s))->filter(fn ($s) => $s !== '')->values()->all();
            }
            $settings[$key] = $value;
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
        $item->settings = $settings;
        $item->save();

        return $item;
    }
}
