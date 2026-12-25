<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reader_sees_the_onboarding_prop_on_the_dashboard(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('onboarding.dismissed', []));
    }

    public function test_a_reader_can_dismiss_reader_onboarding_and_it_is_persisted(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->post(route('onboarding.dismiss', User::ONBOARDING_READER_DASHBOARD))
            ->assertRedirect();

        $reader->refresh();

        $this->assertTrue($reader->hasDismissedOnboarding(User::ONBOARDING_READER_DASHBOARD));

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('onboarding.dismissed', [User::ONBOARDING_READER_DASHBOARD]));
    }

    public function test_dismissing_the_same_key_twice_keeps_the_list_unique(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->postJson(route('onboarding.dismiss', User::ONBOARDING_READER_TIPS))
            ->assertOk()
            ->assertJsonPath('dismissed_onboarding', [User::ONBOARDING_READER_TIPS]);

        $this->actingAs($reader)
            ->postJson(route('onboarding.dismiss', User::ONBOARDING_READER_TIPS))
            ->assertOk()
            ->assertJsonPath('dismissed_onboarding', [User::ONBOARDING_READER_TIPS]);

        $this->assertSame(
            [User::ONBOARDING_READER_TIPS],
            $reader->refresh()->dismissedOnboarding(),
        );
    }

    public function test_a_guest_cannot_dismiss_onboarding(): void
    {
        $this->post(route('onboarding.dismiss', User::ONBOARDING_READER_DASHBOARD))
            ->assertRedirect(route('login'));
    }

    public function test_keys_are_scoped_to_the_users_role(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->post(route('onboarding.dismiss', User::ONBOARDING_STAFF_PANEL))
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();

        $this->actingAs($admin)
            ->post(route('onboarding.dismiss', User::ONBOARDING_READER_DASHBOARD))
            ->assertForbidden();

        $this->actingAs($developer)
            ->post(route('onboarding.dismiss', User::ONBOARDING_READER_DASHBOARD))
            ->assertForbidden();

        $this->assertSame([], $reader->refresh()->dismissedOnboarding());
        $this->assertSame([], $admin->refresh()->dismissedOnboarding());
        $this->assertSame([], $developer->refresh()->dismissedOnboarding());
    }

    public function test_staff_can_dismiss_the_reader_tips_and_it_is_persisted(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();

        $this->actingAs($admin)
            ->postJson(route('onboarding.dismiss', User::ONBOARDING_READER_TIPS))
            ->assertOk()
            ->assertJsonPath('dismissed_onboarding', [User::ONBOARDING_READER_TIPS]);

        $this->actingAs($developer)
            ->postJson(route('onboarding.dismiss', User::ONBOARDING_READER_TIPS))
            ->assertOk()
            ->assertJsonPath('dismissed_onboarding', [User::ONBOARDING_READER_TIPS]);

        $this->assertTrue($admin->refresh()->hasDismissedOnboarding(User::ONBOARDING_READER_TIPS));
        $this->assertTrue($developer->refresh()->hasDismissedOnboarding(User::ONBOARDING_READER_TIPS));
    }

    public function test_staff_can_dismiss_the_panel_onboarding(): void
    {
        $admin = User::factory()->admin()->create();
        $developer = User::factory()->developer()->create();

        $this->actingAs($admin)
            ->post(route('onboarding.dismiss', User::ONBOARDING_STAFF_PANEL))
            ->assertRedirect();

        $this->actingAs($developer)
            ->post(route('onboarding.dismiss', User::ONBOARDING_STAFF_PANEL))
            ->assertRedirect();

        $this->assertTrue($admin->refresh()->hasDismissedOnboarding(User::ONBOARDING_STAFF_PANEL));
        $this->assertTrue($developer->refresh()->hasDismissedOnboarding(User::ONBOARDING_STAFF_PANEL));
    }

    public function test_an_unknown_key_is_not_found(): void
    {
        $reader = User::factory()->create();

        $this->actingAs($reader)
            ->post(route('onboarding.dismiss', 'nao-existe'))
            ->assertNotFound();
    }
}
