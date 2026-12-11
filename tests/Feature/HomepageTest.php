<?php

namespace Tests\Feature;

use App\Models\Catalog;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\MembershipPlanSeeder;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    public function test_plan_seeder_populates_missing_rows_without_resetting_edits(): void
    {
        Catalog::item('elite')->delete();
        $premium = Catalog::item('premium');
        $premium->update(['name' => 'Weekend', 'active' => false, 'position' => 81, 'settings' => array_replace($premium->settings, ['price' => 786])]);
        $this->seed(MembershipPlanSeeder::class);
        $this->seed(MembershipPlanSeeder::class);

        $this->assertSame(5, Catalog::whereKind('plans')->count());
        $this->assertSame(12, count(Catalog::item('elite')->settings['starts']));
        $this->assertSame($premium->id, Catalog::item('premium')->id);
        $this->assertSame(786, $premium->fresh()->settings['price']);
        $this->assertSame(81, $premium->fresh()->position);
        $this->get('/')->assertOk()->assertDontSee('Weekend')->assertDontSee('data-plan="premium"', false);
    }

    public function test_homepage_uses_published_plan_terms_and_admin_order(): void
    {
        $custom = Catalog::item('premium')->replicate();
        $custom->fill(['name' => 'Dawn Club', 'slug' => 'dawn', 'position' => 1, 'settings' => array_replace($custom->settings, [
            'starts' => ['05:01', '08:17'], 'minutes' => 26, 'window' => 15, 'coins' => 42, 'price' => 1234,
            'description' => 'Two starts before breakfast', 'benefits' => ['Sunrise sessions'],
        ])])->save();
        $this->get('/')->assertOk()->assertSeeInOrder(['Dawn Club', 'PKR 1,234', '26 min per session', '08:17', 'Sunrise sessions', 'data-plan="basic"'], false)
            ->assertSee('/portal/plans#plan-'.$custom->id, false);
    }

    public function test_public_schedule_and_faq_follow_the_free_plan(): void
    {
        $basic = Catalog::item('basic');
        $basic->update(['name' => 'Starter', 'settings' => array_replace($basic->settings, ['starts' => ['09:15', '13:00'], 'window' => 20])]);
        $this->get('/')->assertOk()->assertSee('data-slot="09:15"', false)->assertSee('data-window="20"', false)
            ->assertSee('Starter includes 2 daily mining windows')->assertDontSee('data-slot="10:00"', false);
    }

    public function test_seeded_copy_is_editable_and_hidden_sections_do_not_leave_dead_links(): void
    {
        $brand = Catalog::item('brand');
        $brand->update(['settings' => array_replace($brand->settings, ['eyebrow' => 'New player season', 'plan_button' => 'Pick tier'])]);
        $this->seed(HomepageSeeder::class);
        Catalog::item('how')->update(['active' => false]);
        $this->get('/')->assertOk()->assertSee('New player season')->assertSee('Pick tier')
            ->assertDontSee('href="/#how"', false)->assertDontSee('href="#how"', false);
    }
}
