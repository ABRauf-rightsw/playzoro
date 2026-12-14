<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginCode;
use Database\Seeders\ProductionAdminSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProductionAdminSeederTest extends TestCase
{
    public function test_admin_requires_code_and_new_password_before_access(): void
    {
        config(['zoro.email_verification' => true]);
        Notification::fake();
        $email = ProductionAdminSeeder::EMAIL;
        $this->artisan('db:seed', ['--class' => ProductionAdminSeeder::class, '--force' => true])->assertSuccessful();
        $user = User::whereEmail($email)->sole();
        $this->assertTrue($user->can('staff'));
        $this->assertSame(1, $user->memberships()->count());
        $this->assertSame(0, $user->wallet->balance);
        $this->post('/login', ['email' => $email, 'password' => '12345678'])->assertRedirect('/login-code');
        $code = Notification::sent($user, LoginCode::class)->first()->code;
        $result = $this->post('/login-code', compact('code'))->assertRedirect();
        $this->assertGuest();
        $url = $result->headers->get('Location');
        $this->get($url)->assertOk()->assertSee('Choose a new password');
        $token = basename(parse_url($url, PHP_URL_PATH));
        $password = 'New-secret-for-test-2026';
        $this->post('/reset-password', compact('email', 'token', 'password') + ['password_confirmation' => $password])->assertRedirect('/login');
        $this->seed(ProductionAdminSeeder::class);
        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->assertDatabaseCount('users', 1);
        $this->post('/login', compact('email', 'password'))->assertRedirect('/login-code');
        $code = Notification::sent($user, LoginCode::class)->last()->code;
        $this->post('/login-code', compact('code'))->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    public function test_paused_verification_allows_direct_signup_and_admin_login(): void
    {
        config(['zoro.email_verification' => false]);
        Notification::fake();
        $this->get('/login-code')->assertRedirect('/login');
        $data = ['email' => 'direct@example.test', 'name' => 'Direct Player', 'phone' => '03001234567', 'terms' => 1, 'password' => 'test-password-123', 'password_confirmation' => 'test-password-123'];
        $this->post('/register', $data)->assertRedirect('/portal');
        $user = User::whereEmail($data['email'])->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertNotSentTo($user, VerifyEmail::class);
        $this->get('/portal')->assertOk();
        $this->get('/portal/profile')->assertOk()->assertDontSee('Email sign-in protection');
        $this->get('/verify-email')->assertRedirect('/portal');
        $this->get('/admin')->assertForbidden();
        $this->post('/logout');
        $this->seed(ProductionAdminSeeder::class);
        $email = ProductionAdminSeeder::EMAIL;
        $this->post('/login', ['email' => $email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $email, 'password' => '12345678'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        Notification::assertNotSentTo(User::whereEmail($email)->sole(), LoginCode::class);
    }

    public function test_existing_customer_is_never_promoted(): void
    {
        $role = Role::whereName('Registered User')->firstOrFail();
        $user = User::factory()->create(['email' => ProductionAdminSeeder::EMAIL, 'role_id' => $role->id]);
        try {
            $this->seed(ProductionAdminSeeder::class);
            $this->fail('Expected a role conflict');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('different role', $e->getMessage());
        }
        $this->assertSame($role->id, $user->fresh()->role_id);
    }
}
