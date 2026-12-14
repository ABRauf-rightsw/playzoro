<?php

namespace App\Services;

use App\Models\Catalog;
use Illuminate\Support\Collection;

class AdPlacement
{
    public static function pick(Collection $ads, string $placement, array $plan, ?int $game = null): ?Catalog
    {
        if (! $plan['ads']) {
            return null;
        }

        return $ads->first(function ($ad) use ($placement, $plan, $game) {
            $s = $ad->settings;

            return $ad->active && $s['placement'] === $placement && $ad->current()
                && (empty($s['plans']) || in_array($plan['id'], $s['plans']))
                && (! $game || empty($s['games']) || in_array($game, $s['games']));
        });
    }

    public static function allowance(array $plan, int $game, int $seconds): int
    {
        if (! $plan['ads']) {
            return 0;
        }
        $ad = self::pick(Catalog::live('ads')->get(), 'game-break', $plan, $game);
        if (! $ad) {
            return 0;
        }
        $count = intdiv($seconds - 1, max(5, $ad->settings['interval'] ?? 60));

        return (! empty($ad->settings['repeat']) ? $count : min(1, $count)) * (($ad->settings['duration'] ?? 5) + 1);
    }
}
