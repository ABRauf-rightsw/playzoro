<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\PortalController;
use App\Models\Catalog;
use App\Models\Log;
use App\Models\Payment;
use App\Models\PlanRequest;
use App\Models\Redemption;
use App\Models\Referral;
use App\Models\Reply;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginCode;
use App\Services\AdPlacement;
use App\Services\GameService;
use App\Services\MembershipService;
use App\Services\MiningService;
use App\Services\WalletService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    public function test_reports_and_private_attachments()
    {
        $this->actingAs($u = $this->player());
        \Storage::fake('local');
        $this->post('/ticket', ['subject' => 'My question', 'message' => 'Test', 'category' => 'Mining', 'attachment' => UploadedFile::fake()->image('proof.png')])->assertRedirect();
        $id = Reply::firstOrFail()->id;
        $this->get('/file/support/'.$id)->assertDownload();
        $this->actingAs($this->player())->get('/file/support/'.$id)->assertForbidden();
        $this->actingAs($this->player(true));
        foreach (['csv', 'xlsx', 'pdf'] as $extension) {
            $this->get('/admin/users?export='.$extension)->assertDownload('report.'.$extension);
        }
    }

    public function test_referral_only_once_and_rejected_reservation_released()
    {
        $this->travelTo('2026-12-10 05:00:00 UTC');
        $owner = $this->player();
        $friend = $this->player();
        $settings = Catalog::item('rules');
        $settings->update(['settings' => array_replace($settings->settings, ['referrals' => true, 'qualifying_sessions' => 1, 'redemption' => true, 'minimum' => 1])]);
        Referral::create(['user_id' => $owner->id, 'friend_id' => $friend->id]);
        MiningService::start($friend, '10:00');
        $this->travel(1)->hours();
        MiningService::complete();
        $this->travel(1)->hours();
        MiningService::start($friend, '12:00');
        $this->travel(1)->hours();
        MiningService::complete();
        $this->assertSame(10, $owner->wallet->balance);
        config(['zoro.payouts' => true]);
        $method = Catalog::item('jazzcash');
        $method->update(['active' => true, 'settings' => ['payout' => true, 'receipt' => false, 'details' => 'test']]);
        $data = ['method' => $method->id, 'account' => '03001234567', 'amount' => 10];
        $this->actingAs($owner)->post('/action/redeem', $data)->assertRedirect();
        $this->assertEquals(0, $owner->wallet->fresh()->balance);
        $this->post('/action/redeem', $data)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('redemptions', 1);
        $id = Redemption::firstOrFail()->id;
        $this->actingAs($this->player(true))->post('/decision/redemptions/'.$id, ['status' => 'Rejected'])->assertRedirect();
        $this->assertEquals(10, $owner->wallet->fresh()->balance);
    }

    public function test_suspended_accounts_and_invalid_replays()
    {
        $u = $this->player();
        $this->actingAs($u);
        $round = $this->postJson('/play/'.Catalog::item('runner')->id)->assertOk()->json();
        $this->postJson('/play/finish', ['token' => $round['token'], 'moves' => [[1, 0], [2, 0]]])->assertUnprocessable();
        $this->assertDatabaseHas('game_sessions', ['status' => 'invalid']);
        $u->suspended = true;
        $u->save();
        $this->get('/portal')->assertForbidden();
    }

    public function test_optional_email_challenge()
    {
        config(['zoro.email_verification' => true]);
        Notification::fake();
        $u = $this->player();
        $u->two_factor = true;
        $u->save();
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/login-code');
        $this->assertGuest();
        $this->get('/login-code')->assertOk();
        $code = Notification::sent($u, LoginCode::class)->first()->code;
        $this->post('/login-code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/login-code', ['code' => $code])->assertRedirect('/portal');
        $this->assertAuthenticatedAs($u);
    }

    public function test_incompatible_plan_changes_are_rejected()
    {
        $this->actingAs($this->player(true));
        $plan = Catalog::item('basic');
        $fields = array_replace($plan->settings, ['benefits' => 'Play', 'starts' => '09:00,09:30']);
        $data = ['name' => 'Basic', 'id' => $plan->id, 'position' => 1, 'fields' => $fields];
        $this->post('/admin/plans', $data)->assertSessionHasErrors('fields');
        $data['fields']['starts'] = '10:00,12:00,15:00';
        $this->post('/admin/plans', $data)->assertSessionHasNoErrors();
        $this->assertTrue($plan->fresh()->active);
    }

    public function test_operations_separates_running_and_due_sessions()
    {
        $this->travelTo('2026-12-10 05:00:00 UTC');
        $player = $this->player();
        MiningService::start($player, '10:00');
        $this->actingAs($this->player(true));
        $this->get('/admin/mining?state=running')->assertSee('Mining in progress ·');
        $this->get('/admin/mining?state=waiting')->assertSee('No records match');
        $this->travel(60)->minutes();
        $this->get('/admin/mining?state=running')->assertSee('No records match');
        $this->get('/admin/mining?state=waiting')->assertSee('Awaiting settlement ·');
        MiningService::complete();
        $this->get('/admin/mining?state=completed')->assertSee('Completed ·');
    }

    public function test_referral_list_names_the_invited_friend()
    {
        $owner = $this->player();
        $friend = $this->player();
        Referral::create(['user_id' => $owner->id, 'friend_id' => $friend->id]);
        $this->actingAs($owner)->get('/portal/referrals')->assertSee((string) $friend->alias);
    }

    public function test_plan_editor_can_publish_and_disable_a_new_plan()
    {
        $this->actingAs($this->player(true));
        $this->get('/admin/plans')->assertSee('Create plan')->assertSee('Edit plan');
        $fields = array_replace(Catalog::item('premium')->settings, ['starts' => '10:00,12:00', 'benefits' => 'Games']);
        $data = ['name' => 'Weekend pass', 'position' => 4, 'fields' => $fields, 'active' => true];
        $this->post('/admin/plans', $data)->assertSessionHasNoErrors();
        $item = Catalog::live('plans')->whereName('Weekend pass')->sole();
        $this->get('/portal/plans')->assertSee('Weekend pass');
        $data['id'] = $item->id;
        $data['active'] = false;
        $this->post('/admin/plans', $data)->assertSessionHasNoErrors();
        $this->get('/portal/plans')->assertDontSee('Weekend pass');
        $this->assertFalse($item->fresh()->active);
    }

    public function test_plan_request_times_are_displayed_in_pakistan_time(): void
    {
        $this->travelTo('2026-12-10 13:52:00 UTC');
        $this->actingAs($this->player())->post('/action/request-plan', ['plan' => Catalog::item('pro')->id]);
        $this->get('/portal/plans')->assertSee('10 Dec 2026, 6:52 PM PKT');
        $this->actingAs($this->player(true))->get('/admin/plan-requests')->assertSee('10 Dec 2026, 6:52 PM PKT');
        $this->travelTo('2026-12-10 19:05:00 UTC');
        $this->post('/plan-requests/'.PlanRequest::sole()->id.'/decision', ['status' => 'Approved'])->assertRedirect();
        $this->get('/admin/plan-requests')->assertSee('11 Dec 2026, 12:05 AM PKT');
    }

    public function test_plan_selection_queues_for_admin_without_payment_and_activates_only_once()
    {
        $user = $this->player();
        $admin = $this->player(true);
        $plan = Catalog::item('premium');
        $this->actingAs($user)->get('/portal/plans')->assertSee('/action/request-plan')->assertDontSee('/portal/payments?plan=');
        $this->post('/action/request-plan', ['plan' => $plan->id])->assertRedirect('/portal/plans');
        $this->post('/action/request-plan', ['plan' => $plan->id])->assertRedirect('/portal/plans');
        $this->assertDatabaseCount('plan_requests', 1);
        $this->assertDatabaseCount('payments', 0);
        $item = PlanRequest::sole();
        $this->get('/portal/plans')->assertSee('Premium · Pending')->assertSee('Cancel request');
        $this->assertSame(Catalog::item('basic')->id, MembershipService::current($user)->plan_id);
        $url = '/plan-requests/'.$item->id.'/decision';
        $this->post($url, ['status' => 'Approved'])->assertForbidden();
        $this->actingAs($admin)->get('/admin/plan-requests?status=Pending')->assertSee($user->email)->assertSee('Approve &amp; activate', false);
        $this->post($url, ['status' => 'Approved'])->assertRedirect();
        $this->post($url, ['status' => 'Approved'])->assertStatus(409);
        $this->assertSame($plan->id, MembershipService::current($user)->plan_id);
        $this->actingAs($user)->get('/portal/plans')->assertSee('Premium · Approved');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_customer_can_cancel_or_retry_after_rejection()
    {
        $user = $this->player();
        $admin = $this->player(true);
        $this->actingAs($user)->post('/action/request-plan', ['plan' => Catalog::item('premium')->id]);
        $id = PlanRequest::sole()->id;
        $this->actingAs($admin)->post('/plan-requests/'.$id.'/decision', ['status' => 'Rejected', 'decision' => 'Check details'])->assertRedirect();
        $this->actingAs($user)->get('/portal/plans')->assertSee('Check details');
        $this->post('/action/request-plan', ['plan' => Catalog::item('pro')->id])->assertRedirect();
        $id = PlanRequest::max('id');
        $this->post('/plan-requests/'.$id.'/decision', ['status' => 'Cancelled'])->assertRedirect();
        $this->assertDatabaseHas('plan_requests', ['id' => $id, 'status' => 'Cancelled']);
        $this->assertSame(1, $user->memberships()->count());
    }

    public function test_administrators_can_approve_their_own_plan_request(): void
    {
        $plan = Catalog::item('pro');
        $admin = $this->player(true);
        $this->actingAs($admin)->post('/action/request-plan', ['plan' => $plan->id])->assertRedirect();
        $item = PlanRequest::sole();
        $url = '/plan-requests/'.$item->id.'/decision';
        $this->get('/admin/plan-requests')->assertSee('Approve &amp; activate', false)->assertSee('your own account');
        $this->post($url, ['status' => 'Approved'])->assertRedirect();
        $this->assertSame($plan->id, MembershipService::current($admin)->plan_id);
        $this->assertSame($admin->id, $item->fresh()->reviewer_id);
        $this->post($url, ['status' => 'Approved'])->assertStatus(409);

        $staff = $this->player();
        $staff->role()->associate(Role::whereName('Administrator')->firstOrFail());
        $staff->save();
        $this->actingAs($staff)->post('/action/request-plan', ['plan' => $plan->id])->assertRedirect();
        $this->get('/admin/plan-requests?status=Pending')->assertSee('Approve &amp; activate', false)->assertSee('your own account');
        $this->post('/plan-requests/'.PlanRequest::max('id').'/decision', ['status' => 'Approved'])->assertRedirect();
        $this->assertSame($plan->id, MembershipService::current($staff)->plan_id);
    }

    public function test_admin_can_move_a_player_between_published_plans_once(): void
    {
        $player = $this->player();
        $admin = $this->player(true);
        $old = MembershipService::current($player);
        $pro = Catalog::item('pro');
        $payload = ['id' => $player->id, 'operation' => 'assign', 'membership_id' => $old->id, 'plan' => $pro->id, 'reason' => 'Customer request'];
        $this->actingAs($player)->post('/admin/users', $payload)->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertSee('Assign plan')->assertSee('move-plan-'.$player->id)->assertDontSee('move-plan-'.$admin->id.'"', false);
        $this->post('/admin/users', array_replace($payload, ['id' => $admin->id]))->assertForbidden();
        $this->post('/admin/users', $payload)->assertSessionHas('ok', $player->name.' is now on Pro.');
        $current = MembershipService::current($player);
        $this->assertSame($pro->id, $current->plan_id);
        $this->assertNotNull($current->ends_at);
        $this->post('/admin/users', $payload)->assertSessionHasErrors('plan');
        $this->assertSame(2, $player->memberships()->count());
        $payload['membership_id'] = $current->id;
        $this->post('/admin/users', $payload)->assertSessionHasErrors('plan');
        $disabled = Catalog::item('elite');
        $disabled->update(['active' => false]);
        $this->post('/admin/users', array_replace($payload, ['plan' => $disabled->id]))->assertSessionHasErrors('plan');
        $payload['plan'] = $old->plan_id;
        $this->post('/admin/users', $payload)->assertSessionHasNoErrors();
        $this->assertNull(MembershipService::current($player)->ends_at);
        $this->assertSame(3, $player->memberships()->count());
        $this->assertSame(0, $player->wallet->balance);
    }

    public function test_rate_is_shared_without_enabling_redemption(): void
    {
        $player = $this->player();
        $this->actingAs($player)->post('/admin/coin-rate', ['coins_per_pkr' => 50])->assertForbidden();
        $this->actingAs($this->player(true))->post('/admin/coin-rate', ['coins_per_pkr' => 0])->assertSessionHasErrors('coins_per_pkr');
        $this->post('/admin/coin-rate', ['coins_per_pkr' => 50])->assertRedirect();
        foreach (['/', '/portal', '/portal/wallet'] as $path) {
            $this->actingAs($player)->get($path)->assertSee('50 coins = PKR 1')->assertSee('PKR 2')->assertSee('Cash withdrawals disabled');
        }
        $this->assertFalse(Catalog::rules()['redemption']);
    }

    public function test_game_breaks_follow_plans_games_and_timing(): void
    {
        $player = $this->player();
        $admin = $this->player(true);
        $basic = Catalog::item('basic');
        $prism = Catalog::item('prism');
        $ad = ['name' => 'Mid round', 'position' => 0, 'active' => 1, 'fields' => ['placement' => 'game-break', 'interval' => 60, 'duration' => 5, 'repeat' => 1, 'games' => [(string) $prism->id], 'plans' => [(string) $basic->id], 'provider' => 'adsterra', 'script' => '//ads.example.test/abcdef123456/invoke.js']];
        $this->actingAs($admin)->post('/admin/ads', $ad)->assertSessionHasNoErrors();
        $this->get('/admin/ads')->assertOk()->assertSee('Mid round');
        $this->actingAs($player)->get('/portal/games?game=prism')->assertSee('data-break="game-break"', false)->assertSee('sandbox=')->assertSee('data-interval="60"', false);
        $this->get('/portal/games?game=runner')->assertDontSee('data-break="game-break"', false);
        $this->assertSame(12, AdPlacement::allowance($basic->terms(), $prism->id, 150));
        $this->assertSame(0, AdPlacement::allowance($basic->terms(), $prism->id, 60));
        MembershipService::assign($player, Catalog::item('premium')->terms(), 'Ad-free test');
        $this->get('/portal/games?game=prism')->assertDontSee('data-break="game-break"', false);
        $ad['fields']['script'] = 'javascript:alert(1)';
        $this->actingAs($admin)->post('/admin/ads', $ad)->assertSessionHasErrors('fields');
    }

    public function test_manual_withdrawal_reserves_and_settles_once(): void
    {
        config(['zoro.payouts' => true]);
        $user = $this->player();
        $admin = $this->player(true);
        $other = $this->player(true);
        $settings = ['operation' => 'withdrawals', 'minimum' => 500, 'maximum' => 2000, 'daily' => 2000, 'fee_pkr' => 1, 'redemption' => 1];
        $this->actingAs($user)->post('/admin/coin-rate', $settings)->assertForbidden();
        $this->actingAs($admin)->post('/admin/coin-rate', $settings)->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/admin/coin-rate')->assertOk()->assertSee('Manual withdrawals');
        $this->actingAs($user)->get('/portal/wallet')->assertOk()->assertSee('500 more coins');
        WalletService::post($user, 1500, 'bonus', 'withdraw-test');
        $data = ['method' => Catalog::item('easypaisa')->id, 'account' => '+923001234567', 'amount' => 1000];
        foreach (['account' => 'bad', 'method' => 999999, 'amount' => 499] as $field => $value) {
            $this->post('/action/redeem', [$field => $value] + $data)->assertSessionHasErrors($field);
        }
        $this->post('/action/redeem', ['amount' => 1600] + $data)->assertSessionHasErrors('amount');
        $this->post('/action/redeem', $data)->assertSessionHasNoErrors();
        $item = Redemption::sole();
        $this->assertEquals(900, $item->paisa);
        $this->assertEquals(1500, $item->balance_before);
        $this->assertSame('03001234567', $item->account);
        $url = '/decision/redemptions/'.$item->id;
        $paid = ['status' => 'Paid', 'transfer_reference' => 'TX123456', 'transferred' => 1];
        $this->post($url, $paid)->assertForbidden();
        $this->actingAs($admin)->get('/admin/redemptions')->assertOk()->assertSee('Start review');
        $this->post('/admin/coin-rate', ['coins_per_pkr' => 50])->assertRedirect();
        $this->post($url, $paid)->assertStatus(409);
        $this->post($url, ['status' => 'Under Review'])->assertRedirect();
        $this->get('/admin/redemptions')->assertOk()->assertSee('03001234567')->assertSee('PKR 9.00');
        $this->actingAs($user)->post($url, ['status' => 'Cancelled'])->assertStatus(409);
        $this->actingAs($other)->post($url, $paid)->assertForbidden();
        $this->actingAs($admin)->post($url, ['status' => 'Paid'])->assertSessionHasErrors(['transfer_reference', 'transferred']);
        $this->post($url, $paid)->assertSessionHasNoErrors();
        $this->post($url, $paid)->assertStatus(409);
        $this->post($url, ['status' => 'Rejected'])->assertStatus(409);
        $this->assertEquals(500, $user->wallet()->first()->balance);
        $this->actingAs($user)->get('/portal/wallet')->assertOk()->assertSee('TX123456');
        $this->post('/action/redeem', ['amount' => 500] + $data)->assertSessionHasNoErrors();
        $this->post('/decision/redemptions/'.Redemption::max('id'), ['status' => 'Cancelled'])->assertRedirect();
        $this->assertEquals(500, $user->wallet()->first()->balance);
    }

    public function test_admin_credit_is_positive_authorized_and_idempotent(): void
    {
        $admin = $this->player(true);
        $user = $this->player();
        $input = ['operation' => 'credit', 'id' => $user->id, 'amount' => 500, 'reason' => 'Event bonus', 'nonce' => (string) str()->uuid()];
        $this->actingAs($user)->post('/admin/users', $input)->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('credit-'.$user->id)->assertDontSee('aria-controls="credit-'.$admin->id.'"', false);
        $this->post('/admin/users', ['id' => $admin->id] + $input)->assertForbidden();
        foreach ([0, -10, 1.5, 1000001] as $amount) {
            $this->post('/admin/users', ['amount' => $amount] + $input)->assertSessionHasErrors('amount');
        }
        $this->post('/admin/users', ['reason' => ''] + $input)->assertSessionHasErrors('reason');
        $this->post('/admin/users', $input)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/users', $input)->assertSessionHas('ok', 'This credit has already been processed.');
        $this->assertEquals(500, $user->wallet()->first()->balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $user->id, 'amount' => 500, 'reason' => 'Event bonus', 'type' => 'admin credit']);
        $this->assertEquals(1, Log::whereUserId($admin->id)->whereAction('Added 500 coins to user #'.$user->id)->count());
    }

    public function test_mining_ad_edits_distinguish_script_destination_and_button(): void
    {
        $player = $this->player();
        $admin = $this->player(true);
        $ad = Catalog::item('ad-mining');
        $link = 'https://example.test/4/sample-key';
        $input = ['id' => $ad->id, 'name' => 'Mining', 'active' => '1', 'position' => 0, 'fields' => ['placement' => 'mining', 'provider' => 'adsterra', 'script' => $link, 'plans' => [(string) Catalog::item('basic')->id]]];
        $this->actingAs($admin)->from('/admin/ads')->post('/admin/ads', $input)->assertSessionHasErrors('fields')->assertSessionHasInput('fields.script', $link);
        $this->assertFalse($ad->fresh()->active);
        $this->get('/admin/ads')->assertOk()->assertSee('Use this URL as a direct link');
        $input['fields']['provider'] = 'direct';
        $input['fields']['url'] = 'javascript:alert(1)';
        $this->post('/admin/ads', $input)->assertSessionHasErrors('url');
        $input['fields']['url'] = $link;
        $this->post('/admin/ads', $input)->assertSessionHasNoErrors();
        $this->actingAs($player)->get('/portal/mining')->assertSee($link)->assertDontSee('data-break="mining-start"', false);
        $input['fields']['placement'] = 'mining-start';
        $this->actingAs($admin)->post('/admin/ads', $input)->assertSessionHasNoErrors();
        $this->get('/admin/ads')->assertOk()->assertSee('Start mining · before session · Enabled');
        foreach (['/portal', '/portal/mining'] as $path) {
            $this->actingAs($player)->get($path)->assertSee('data-break="mining-start"', false)->assertSee($link)->assertSee('Visit sponsor');
        }
        $input['fields']['provider'] = 'adsterra';
        $input['fields']['script'] = 'https://example.test/abc12345678/invoke.js';
        $this->actingAs($admin)->post('/admin/ads', $input)->assertSessionHasNoErrors();
        $this->actingAs($player)->get('/portal/mining')->assertSee('data-break="mining-start"', false)->assertSee('abc12345678/invoke.js')->assertDontSee($link);
        unset($input['active']);
        $this->actingAs($admin)->post('/admin/ads', $input)->assertSessionHasNoErrors();
        $this->actingAs($player)->get('/portal')->assertDontSee('data-break="mining-start"', false);
    }

    public function test_admin_configures_referral_and_invite_registration_credits_once(): void
    {
        config(['zoro.email_verification' => false]);
        $admin = $this->player(true);
        $owner = $this->player();
        $owner->forceFill(['email_verified_at' => null, 'code' => 'INVITE123'])->save();
        $settings = ['referrals' => 1, 'referral_coins' => 25, 'qualifying_sessions' => 0];
        $this->actingAs($owner)->post('/admin/referrals', $settings)->assertForbidden();
        $this->actingAs($admin)->post('/admin/referrals', ['referral_coins' => 0] + $settings)->assertSessionHasErrors('referral_coins');
        $this->post('/admin/referrals', $settings)->assertSessionHasNoErrors()->assertRedirect();
        $this->post('/logout');
        $data = ['name' => 'New Player', 'email' => 'invite@example.test', 'phone' => '03009999999', 'password' => 'test-secure-123', 'password_confirmation' => 'test-secure-123', 'terms' => 1];
        $this->get('/register?ref=INVITE123')->assertSee('INVITE123');
        $this->post('/register', ['ref' => 'invalid'] + $data)->assertSessionHasErrors('ref');
        $this->post('/register', ['ref' => 'invite123'] + $data)->assertRedirect('/portal');
        $ref = Referral::sole();
        $this->assertNotNull($ref->rewarded_at);
        $this->assertEquals(25, $owner->wallet()->value('balance'));
        $this->actingAs($admin)->post('/admin/referrals', ['referral_coins' => 55] + $settings)->assertSessionHasNoErrors();
        $this->post('/admin/referrals', ['review' => $ref->id])->assertSessionHasNoErrors();
        $this->assertEquals(25, $owner->wallet()->value('balance'));
        $this->get('/admin/referrals?q=invite@example.test&state=paid')->assertOk()->assertSee('New Player')->assertSee('+25 coins');
        $this->actingAs($owner)->get('/portal/referrals')->assertOk()->assertSee('+25 coins')->assertSee('55 coins')->assertSee('/register?ref=INVITE123');
    }

    public function test_referral_waits_for_required_email_verification_and_respects_pause(): void
    {
        config(['zoro.email_verification' => true]);
        $admin = $this->player(true);
        $owner = $this->player();
        $friend = $this->player();
        $friend->forceFill(['email_verified_at' => null])->save();
        $ref = Referral::create(['user_id' => $owner->id, 'friend_id' => $friend->id]);
        $settings = ['referral_coins' => 12, 'qualifying_sessions' => 0];
        $this->actingAs($admin)->post('/admin/referrals', ['referrals' => 1] + $settings)->assertSessionHasNoErrors();
        $this->post('/admin/referrals', ['review' => $ref->id]);
        $this->assertNull($ref->fresh()->rewarded_at);
        $this->post('/admin/referrals', $settings)->assertSessionHasNoErrors();
        $friend->markEmailAsVerified();
        event(new Verified($friend));
        $this->assertNull($ref->fresh()->rewarded_at);
        $this->post('/admin/referrals', ['referrals' => 1] + $settings);
        event(new Verified($friend));
        $this->assertEquals(12, $owner->wallet()->value('balance'));
    }

    public function test_referral_unverified_friend_progress_rewards_once_when_email_checks_are_off(): void
    {
        config(['zoro.email_verification' => false]);
        $this->travelTo('2026-12-10 05:00:00 UTC');
        $owner = $this->player();
        $owner->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->player(true))->post('/admin/referrals', ['referrals' => 1, 'referral_coins' => 17, 'qualifying_sessions' => 2])->assertSessionHasNoErrors();
        $this->post('/logout');
        $data = ['name' => 'My friend', 'email' => 'another@example.test', 'phone' => '03001231234', 'password' => 'test-secure-123', 'password_confirmation' => 'test-secure-123', 'terms' => 1, 'ref' => $owner->code];
        $this->post('/register', $data)->assertRedirect('/portal');
        $friend = User::whereEmail($data['email'])->firstOrFail();
        MiningService::start($friend, '10:00');
        $this->travel(1)->hours();
        MiningService::complete();
        $this->assertEquals(0, $owner->wallet()->value('balance'));
        $this->actingAs($owner)->get('/portal/referrals')->assertSee('1/2 sessions');
        $this->travel(1)->hours();
        MiningService::start($friend, '12:00');
        $this->travel(1)->hours();
        MiningService::complete();
        MiningService::complete();
        $this->assertEquals(17, $owner->wallet()->value('balance'));
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $owner->id, 'type' => 'referral', 'amount' => 17, 'reference' => 'friend:'.$friend->id]);
        $this->get('/portal/referrals')->assertSee('+17 coins');
    }

    private function player(bool $admin = false)
    {
        $u = User::factory()->create(['code' => str()->random(10), 'role_id' => Role::whereName($admin ? 'Super Administrator' : 'Registered User')->firstOrFail()->id]);
        $u->wallet()->create();
        MembershipService::current($u);

        return $u;
    }

    public function test_mining_control_tracks_the_saved_session_until_credit()
    {
        $this->travelTo('2026-12-10 04:59:00 UTC');
        $this->actingAs($user = $this->player());
        $this->get('/portal/mining')->assertSee('Not started')->assertDontSee('action="/action/mine"', false);
        $this->travel(1)->minutes();
        $this->get('/portal/mining')->assertSee('Ready to mine')->assertSee('action="/action/mine"', false);
        $this->post('/action/mine', ['time' => '10:00'])->assertRedirect();
        $this->get('/portal/mining')->assertSee('Mining in progress')->assertSee('60:00')->assertDontSee('action="/action/mine"', false);
        $this->post('/action/mine', ['time' => '10:00'])->assertStatus(409);
        $this->travel(17)->minutes();
        $this->get('/portal')->assertSee('43:00');
        $this->travel(43)->minutes();
        $this->get('/portal/mining')->assertSee('Session complete')->assertDontSee('data-due=', false);
        MiningService::complete();
        $this->assertSame(10, $user->wallet->fresh()->balance);
        $this->assertDatabaseCount('mining_sessions', 1);
    }

    public function test_registration_and_login()
    {
        config(['zoro.email_verification' => true]);
        Notification::fake();
        $data = ['name' => 'Test', 'email' => 'test@example.com', 'phone' => '0300-1234567', 'password' => 'test-secure-123', 'password_confirmation' => 'test-secure-123', 'terms' => 1];
        $this->post('/register', $data)->assertRedirect('/portal');
        $u = User::firstOrFail();
        $this->assertSame('+923001234567', $u->phone);
        $this->assertSame('Basic', MembershipService::current($u)->terms['name']);
        $this->assertEquals(0, $u->wallet->balance);
        $this->get('/portal')->assertRedirect('/verify-email');
        $this->post('/logout');
        $this->post('/register', array_merge($data, ['email' => 'new@example.com', 'phone' => '+923001234567']))->assertSessionHasErrors('phone');
        $this->post('/login', $data)->assertRedirect('/portal');
        $this->assertAuthenticatedAs($u);
    }

    public function test_every_player_and_admin_page()
    {
        $this->withoutExceptionHandling();
        $this->actingAs($this->player(true));
        foreach (array_keys(PortalController::NAV) as $tab) {
            $this->get('/portal/'.$tab)->assertOk();
        }
        foreach (array_keys(AdminController::ACCESS) as $tab) {
            $this->get('/admin/'.$tab)->assertOk();
        }
        foreach (['catch', 'runner', 'memory'] as $game) {
            $this->get('/portal/games?game='.$game)->assertOk();
        }
    }

    public function test_pakistan_windows_completion_after_logout_and_daily_cap()
    {
        $this->travelTo('2026-12-10 04:59:00 UTC');
        $u = $this->player();
        $this->actingAs($u);
        $p = Catalog::item('basic');
        $p->update(['settings' => array_replace($p->settings, ['cap' => 10])]);
        $this->post('/action/mine', ['time' => '10:00'])->assertStatus(409);
        $this->travel(1)->minutes();
        $this->post('/action/mine', ['time' => '10:00'])->assertRedirect();
        $this->post('/action/mine', ['time' => '10:00'])->assertStatus(409);
        $this->post('/logout');
        $this->travel(59)->minutes();
        MiningService::complete();
        $this->assertEquals(0, $u->wallet()->first()->balance);
        $this->travel(1)->minutes();
        $this->artisan('zoro:tick')->assertSuccessful();
        MiningService::complete();
        $this->assertEquals(10, $u->wallet()->first()->balance);
        $this->assertCount(1, $u->transactions);
        $this->travel(1)->hours();
        $this->actingAs($u)->post('/action/mine', ['time' => '12:00'])->assertStatus(409);
        $this->travelTo('2026-12-10 19:00:00 UTC');
        $this->assertSame('2026-12-11', MiningService::windows($u)['10:00']['day']);
    }

    public function test_verified_payment_snapshot_and_expiration()
    {
        $user = $this->player();
        $admin = $this->player(true);
        $plan = Catalog::item('premium');
        $method = Catalog::item('jazzcash');
        $method->update(['active' => true, 'settings' => ['details' => 'Test', 'receipt' => false, 'payout' => false]]);
        $data = ['plan' => $plan->id, 'method' => $method->id, 'account' => '123', 'sender' => 'Test', 'reference' => 'ABC', 'paid_on' => now()->toDateString()];
        $this->actingAs($user)->post('/action/payment', $data + ['receipt' => UploadedFile::fake()->create('bad.php', 1, 'text/plain')])->assertSessionHasErrors('receipt');
        $this->post('/action/payment', $data)->assertRedirect();
        $p = Payment::firstOrFail();
        $this->post('/decision/payments/'.$p->id, ['status' => 'Approved'])->assertForbidden();
        $plan->update(['settings' => array_replace($plan->settings, ['price' => 500])]);
        $this->actingAs($admin)->post('/decision/payments/'.$p->id, ['status' => 'Approved'])->assertRedirect();
        $this->post('/decision/payments/'.$p->id, ['status' => 'Approved'])->assertStatus(409);
        $this->assertSame(100, MembershipService::current($user)->terms['price']);
        $this->actingAs($user)->post('/action/payment', $data)->assertSessionHasErrors('reference');
        $data['reference'] = 'DEF';
        $this->post('/action/payment', $data)->assertRedirect();
        $this->actingAs($admin)->post('/decision/payments/'.Payment::max('id'), ['status' => 'Rejected'])->assertRedirect();
        $this->assertCount(2, $user->memberships);
        $this->travel(31)->days();
        $this->assertSame('Basic', MembershipService::current($user)->terms['name']);
    }

    public function test_game_score_and_replay_protection()
    {
        $this->actingAs($u = $this->player());
        $game = Catalog::item('catch');
        $round = $this->postJson('/play/'.$game->id)->assertOk()->json();
        $this->postJson('/play/finish', ['token' => $round['token'], 'moves' => [], 'score' => 999])->assertUnprocessable();
        $moves = array_map(fn ($pair) => [$pair[0] - 50, $pair[1]], $round['events']);
        $this->travel(46)->seconds();
        $data = ['token' => $round['token'], 'moves' => $moves];
        $this->postJson('/play/finish', $data)->assertOk()->assertJson(['reward' => 10]);
        $this->postJson('/play/finish', $data)->assertStatus(409);
        $this->assertEquals(10, $u->wallet->balance);
        $this->assertSame([100, 600], GameService::replay('memory', [1, 1, 2, 2], [[0, 0], [200, 1], [400, 2], [600, 3]], 5000));
        $this->assertSame([2, 3000], GameService::replay('runner', [[1500, 0], [3000, 0]], [[1300, 0]], 5000));
    }

    public function test_daily_claims_wallet_retries_and_authorization()
    {
        $this->actingAs($u = $this->player());
        $this->get('/admin')->assertForbidden();
        $this->post('/action/redeem')->assertForbidden();
        $data = ['id' => Catalog::item('daily-checkin')->id];
        $this->post('/action/claim', $data)->assertRedirect();
        $this->post('/action/claim', $data)->assertStatus(409);
        WalletService::post($u, 10, 'bonus', 'one');
        WalletService::post($u, 10, 'bonus', 'one');
        WalletService::post($u, -12, 'debit', 'two');
        $this->assertEquals(3, $u->wallet->balance);
        $this->expectException(ValidationException::class);
        WalletService::post($u, -4, 'debit', 'three');
    }

    public function test_cms_escape_and_rights()
    {
        $item = Catalog::item('terms');
        $data = ['name' => 'Updated', 'id' => $item->id, 'position' => 1, 'active' => 'on', 'fields' => ['body' => '<script>alert(1)</script>']];
        $this->actingAs($this->player())->post('/admin/pages', $data)->assertForbidden();
        $this->actingAs($this->player(true))->post('/admin/pages', $data)->assertRedirect();
        $this->get('/policy/terms')->assertSee('Updated')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)', false);
    }
}
