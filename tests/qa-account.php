<?php

use App\Models\Catalog;
use App\Models\Role;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\ArcadeSeeder;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'playzoro_qa_1210') {
    exit(2);
}
$user = User::whereEmail($argv[1])->firstOrFail();
if ($argv[2] === 'arcade') {
    $user->email_verified_at = now();
    $user->save();
    (new ArcadeSeeder)->run();
    foreach (Catalog::live('games')->get() as $game) {
        $game->update(['settings' => array_replace($game->settings, ['seconds' => 15, 'cooldown' => 1])]);
    }
} elseif ($argv[2] === 'promote') {
    $user->role()->associate(Role::whereName('Super Administrator')->firstOrFail());
    $user->email_verified_at = now();
    $user->save();
} elseif ($argv[2] === 'credit') {
    WalletService::post($user, 7, 'test', 'qa:'.$user->id.':'.$argv[3]);
} else {
    if ($user->wallet->balance !== 21 || $user->transactions()->count() !== 3) {
        exit(3);
    }
}
