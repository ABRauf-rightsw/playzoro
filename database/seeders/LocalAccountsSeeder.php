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

class LocalAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Local accounts are disabled outside local and testing environments.');
        }

        DB::transaction(function (): void {
            $this->call(MembershipPlanSeeder::class);

            $this->createAccount('user@playzoro.test', 'Zoro Player', 'Registered User', 'ZORO_LOCAL_USER_PASSWORD');
            $this->createAccount('admin@playzoro.test', 'Zoro Admin', 'Administrator', 'ZORO_LOCAL_ADMIN_PASSWORD');
        });
    }

    private function createAccount(string $email, string $name, string $roleName, string $passwordKey): void
    {
        $role = Role::whereName($roleName)->firstOrFail();
        $user = User::whereEmail($email)->lockForUpdate()->first();
        if ($user) {
            if ($user->role_id !== $role->id) {
                throw new RuntimeException("The address {$email} already belongs to a different role. No accounts were changed.");
            }

            return;
        }

        $password = getenv($passwordKey) ?: env($passwordKey);
        if (! is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            throw new RuntimeException("Supply a temporary password of 8 to 72 bytes via {$passwordKey} for this local account.");
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'code' => Str::upper(Str::random(12)),
        ]);
        $user->role()->associate($role);
        $user->email_verified_at = now();
        $user->private = true;
        $user->save();
        $user->wallet()->create();
        MembershipService::current($user);
        Log::create(['user_id' => $user->id, 'kind' => 'audit', 'action' => 'Local account created', 'detail' => $roleName]);
    }
}
