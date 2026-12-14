<?php

namespace Database\Seeders;

use App\Models\Log;
use App\Models\Role;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProductionAdminSeeder extends Seeder
{
    public const EMAIL = 'itsabdulraufit@gmail.com';

    public function run(): void
    {
        $role = Role::whereName('Administrator')->firstOrFail();
        $existing = User::whereEmail(self::EMAIL)->first();
        if ($existing) {
            if ($existing->role_id != $role->id) {
                throw new RuntimeException('Email already belongs to a different role. No changes made.');
            }
            $this->command->info('Administrator already exists. Credentials unchanged.');

            return;
        }

        DB::transaction(function () use ($role) {
            $user = new User(['name' => 'Abdul Rauf', 'email' => self::EMAIL, 'password' => '12345678', 'code' => Str::upper(Str::random(12))]);
            $user->role()->associate($role);
            $user->private = true;
            $user->two_factor = true;
            $user->save();
            $user->wallet()->create();
            MembershipService::current($user);
            Log::create(['user_id' => $user->id, 'kind' => 'audit', 'action' => 'Production administrator created']);
        });
        $this->command->info(config('zoro.email_verification') ? 'Administrator created. Email sign-in code required.' : 'Administrator created. Sign in with your email and password.');
    }
}
