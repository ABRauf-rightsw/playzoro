<?php

namespace App\Services;

use DomainException;

/** Replays the same 7 x 7 board and orbit gates that the player saw. */
final class ArcadeService
{
    private int $state;

    private int $colours;

    private array $board = [];

    public static function challenge(string $game, int $seconds, int $difficulty): array
    {
        if ($game === 'prism') {
            $puzzle = new self;
            $puzzle->state = random_int(1, 2147483646);
            $puzzle->colours = 4 + $difficulty;
            $puzzle->deal();

            return ['board' => $puzzle->board, 'state' => $puzzle->state, 'colours' => $puzzle->colours];
        }

        $events = [];
        $lane = 0;
        for ($time = 2400; $time < $seconds * 1000 - 100; $time += max(610, 1550 - 100 * $difficulty - intdiv($time, 55))) {
            if (count($events) === 0 || random_int(0, 99) < 62) {
                $lane = 1 - $lane;
            }
            $events[] = [$time, $lane];
        }

        return $events;
    }

    public static function replay(string $game, array $challenge, array $moves, int $duration): array
    {
        $last = -1000;
        $score = 0;
        $puzzle = new self;
        if ($game === 'prism') {
            $puzzle->state = $challenge['state'];
            $puzzle->board = $challenge['board'];
            $puzzle->colours = $challenge['colours'];
        }
        $ready = 0;
        foreach ($moves as $move) {
            if (! is_array($move) || ! array_is_list($move) || count($move) !== 2 || ! is_int($move[0]) || ! is_int($move[1])) {
                throw new DomainException;
            }
            [$time,$value] = $move;
            if ($time < $ready || $time >= $duration || $time - $last < 120) {
                throw new DomainException;
            }
            $last = $time;
            if ($game === 'prism') {
                if ($value < 0 || $value >= 49 * 49) {
                    throw new DomainException;
                }
                $a = intdiv($value, 49);
                $b = $value % 49;
                if (abs(intdiv($a, 7) - intdiv($b, 7)) + abs($a % 7 - $b % 7) !== 1) {
                    throw new DomainException;
                }
                [$points,$waves] = $puzzle->swap($a, $b);
                $score += $points;
                $ready = $time + ($waves ? 140 + 260 * $waves : 260);
            } elseif ($value !== 0) {
                throw new DomainException;
            }
        }

        if ($game === 'orbit') {
            $index = $lane = $chain = 0;
            $lives = 3;
            foreach ($challenge as [$time,$safe]) {
                while (isset($moves[$index]) && $moves[$index][0] <= $time) {
                    $lane = 1 - $lane;
                    $index++;
                }
                if ($lane === $safe) {
                    $score += 10 + 2 * min(5, $chain++);
                } else {
                    $chain = 0;
                    if (--$lives === 0) {
                        if ($last > $time) {
                            throw new DomainException;
                        }

                        return [$moves ? $score : 0, $time];
                    }
                }
            }
            if (! $moves) {
                $score = 0;
            }
        }

        return [$score, $duration];
    }

    private function next(): int
    {
        $this->state = ($this->state * 48271) % 2147483647;

        return $this->state % $this->colours;
    }

    private function deal(): void
    {
        do {
            $this->board = [];
            for ($i = 0; $i < 49; $i++) {
                do {
                    $v = $this->next();
                } while (($i % 7 >= 2 && $this->board[$i - 1] === $v && $this->board[$i - 2] === $v)
                    || ($i >= 14 && $this->board[$i - 7] === $v && $this->board[$i - 14] === $v));
                $this->board[] = $v;
            }
        } while (! $this->playable());
    }

    private function playable(): bool
    {
        for ($i = 0; $i < 49; $i++) {
            foreach ([1, 7] as $d) {
                if (($d === 1 && $i % 7 === 6) || $i + $d >= 49) {
                    continue;
                }
                $test = $this->board;
                [$test[$i],$test[$i + $d]] = [$test[$i + $d], $test[$i]];
                if (self::matches($test)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function matches(array $board): array
    {
        $hits = [];
        foreach ([1, 7] as $stride) {
            for ($line = 0; $line < 7; $line++) {
                $start = $stride === 1 ? $line * 7 : $line;
                for ($a = 0; $a < 7; $a = $b) {
                    $colour = $board[$start + $stride * $a];
                    $b = $a + 1;
                    while ($b < 7 && $board[$start + $stride * $b] === $colour) {
                        $b++;
                    }
                    $length = $b - $a;
                    if ($length < 3) {
                        continue;
                    }
                    for ($j = $length >= 4 ? 0 : $a; $j < ($length >= 4 ? 7 : $b); $j++) {
                        $hits[$start + $j * $stride] = true;
                    }
                    if ($length >= 5) {
                        foreach ($board as $key => $v) {
                            if ($v === $colour) {
                                $hits[$key] = true;
                            }
                        }
                    }
                }
            }
        }

        return $hits;
    }

    private function swap(int $a, int $b): array
    {
        $board = $this->board;
        [$board[$a],$board[$b]] = [$board[$b], $board[$a]];
        $points = $waves = 0;
        while ($waves < 20 && ($hits = self::matches($board))) {
            $points += count($hits) * 5 * min(5, ++$waves);
            for ($col = 0; $col < 7; $col++) {
                $out = 42 + $col;
                for ($i = $out; $i >= 0; $i -= 7) {
                    if (! isset($hits[$i])) {
                        $board[$out] = $board[$i];
                        $out -= 7;
                    }
                }
                for (; $out >= 0; $out -= 7) {
                    $board[$out] = $this->next();
                }
            }
        }
        if ($waves) {
            $this->board = $board;
            if ($waves === 20 || ! $this->playable()) {
                $this->deal();
            }
        }

        return [$points, $waves];
    }
}
