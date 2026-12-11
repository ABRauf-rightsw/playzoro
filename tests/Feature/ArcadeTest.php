<?php

namespace Tests\Feature;

use App\Models\Catalog;
use App\Models\User;
use App\Services\ArcadeService;
use App\Services\GameService;
use Database\Seeders\ArcadeSeeder;
use DomainException;
use Tests\TestCase;

class ArcadeTest extends TestCase
{
    public function test_arena_contains_five_playable_games_without_duplicates(): void
    {
        $this->seed(ArcadeSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->assertSame(5, Catalog::live('games')->count());
        $this->get('/portal/games')->assertOk()->assertSee('Prism Rush')->assertSee('Orbit Shift');
        foreach (['prism', 'orbit', 'catch', 'memory', 'runner'] as $slug) {
            $this->get('/portal/games?game='.$slug)->assertOk()->assertSee('data-game="'.$slug.'"', false)->assertSee('Start game');
        }
    }

    public function test_orbit_credits_verified_streaks_once_and_rejects_duplicate_settlement(): void
    {
        $user = User::factory()->create();
        $user->wallet()->create();
        $id = Catalog::item('orbit')->id;
        $round = $this->actingAs($user)->postJson('/play/'.$id)->assertOk()->json();
        $moves = [];
        $lane = 0;
        foreach ($round['events'] as [$t,$safe]) {
            if ($lane !== $safe) {
                $moves[] = [$t - 250, 0];
                $lane = $safe;
            }
        }
        $this->travel($round['seconds'] + 1)->seconds();
        $data = ['token' => $round['token'], 'moves' => $moves];
        $this->postJson('/play/finish', $data)->assertOk()->assertJson(['reward' => 12]);
        $this->postJson('/play/finish', $data)->assertStatus(409);
        $this->assertSame(12, $user->wallet()->first()->balance);
    }

    public function test_prism_swaps_score_and_are_deterministic(): void
    {
        $board = [];
        for ($row = 0; $row < 7; $row++) {
            for ($col = 0; $col < 7; $col++) {
                $board[] = ($row * 2 + $col) % 5;
            }
        }
        $board[0] = 0;
        $board[1] = 0;
        $board[2] = 1;
        $board[9] = 0;
        $challenge = ['board' => $board, 'state' => 12345, 'colours' => 5];
        $moves = [[700, 2 * 49 + 9]];
        $result = GameService::replay('prism', $challenge, $moves, 75000);
        $this->assertGreaterThanOrEqual(15, $result[0]);
        $this->assertSame(75000, $result[1]);
        $this->assertSame($result, ArcadeService::replay('prism', $challenge, $moves, 75000));
        $this->assertSame([0, 75000], ArcadeService::replay('prism', $challenge, [], 75000));
    }

    public function test_prism_does_not_allow_swaps_across_row_boundaries(): void
    {
        $this->expectException(DomainException::class);
        GameService::replay('prism', ArcadeService::challenge('prism', 75, 1), [[100, 6 * 49 + 7]], 75000);
    }

    public function test_too_fast_orbit_switches_and_unearned_rewards_are_rejected(): void
    {
        $this->assertSame([0, 3000], GameService::replay('orbit', [[1000, 1], [2000, 1], [3000, 1]], [], 45000));
        $this->expectException(DomainException::class);
        GameService::replay('orbit', [[2000, 1]], [[100, 0], [110, 0]], 45000);
    }
}
