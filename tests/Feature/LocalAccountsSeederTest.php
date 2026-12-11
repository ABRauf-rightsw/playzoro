<?php

namespace Tests\Feature;

use App\Models\Catalog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LocalAccountsSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class LocalAccountsSeederTest extends TestCase
{
    private function seedLocalAccounts(): array
    {
        $passwords = ['user' => Str::random(24), 'admin' => Str::random(24)];
        foreach ($passwords as $key => $password) {
            putenv('ZORO_LOCAL_'.strtoupper($key).'_PASSWORD='.$password);
        }
        try {
            $this->seed(LocalAccountsSeeder::class);
        } finally {
            putenv('ZORO_LOCAL_USER_PASSWORD');
            putenv('ZORO_LOCAL_ADMIN_PASSWORD');
        }

        return $passwords;
    }

    public function test_accounts_keep_passwords_and_memberships_when_seeded_again(): void
    {
        $passwords = $this->seedLocalAccounts();
        $this->seed(LocalAccountsSeeder::class);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('wallets', 2);
        $this->assertDatabaseCount('memberships', 2);
        $this->assertSame(5, Catalog::whereKind('plans')->count());
        foreach ($passwords as $key => $password) {
            $email = $key.'@playzoro.test';
            $user = User::whereEmail($email)->firstOrFail();
            $this->assertTrue(Hash::check($password, $user->password));
            $this->assertTrue($user->hasVerifiedEmail());
            $this->assertSame(0, $user->wallet->balance);
            $this->assertSame(Catalog::item('basic')->id, $user->memberships()->sole()->plan_id);
            $this->post('/login', compact('email', 'password'))->assertRedirect($key === 'admin' ? '/admin' : '/portal');
            $this->get('/portal')->assertOk();
            $this->get('/admin')->assertStatus($key === 'admin' ? 200 : 403);
            $this->post('/logout');
        }
    }

    public function test_existing_account_cannot_be_promoted_by_seeding(): void
    {
        $existing = User::factory()->create(['email' => 'admin@playzoro.test', 'role_id' => Role::whereName('Registered User')->firstOrFail()->id]);
        try {
            $this->seedLocalAccounts();
            $this->fail('Expected the role conflict to stop seeding.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('different role', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Registered User', $existing->fresh()->role->name);
    }
}
