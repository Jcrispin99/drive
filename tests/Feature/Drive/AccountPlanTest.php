<?php

namespace Tests\Feature\Drive;

use App\Models\User;
use App\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use RuntimeException;
use Tests\TestCase;

class AccountPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    public function test_registering_with_email_starts_a_seven_day_free_trial(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('drive.index', absolute: false));

        $user = User::firstWhere('email', 'ana@example.com');
        $this->assertSame(Plan::Trial, $user->plan);
        $this->assertEquals(now()->addDays(7), $user->plan_ends_at);
    }

    public function test_no_trial_starts_without_a_configured_length(): void
    {
        config(['drive.trial_days' => null]);

        $this->expectException(RuntimeException::class);

        (new User)->startTrial();
    }

    public function test_registering_with_google_starts_a_seven_day_free_trial(): void
    {
        config(['services.google.client_id' => 'test-client-id']);
        Socialite::fake('google', $this->googleUser('ana@gmail.com'));

        $this->get(route('auth.google.callback'))->assertRedirect(route('drive.index'));

        $user = User::firstWhere('email', 'ana@gmail.com');
        $this->assertSame(Plan::Trial, $user->plan);
        $this->assertEquals(now()->addDays(7), $user->plan_ends_at);
    }

    public function test_linking_google_to_an_existing_account_keeps_its_plan(): void
    {
        $user = User::factory()->create([
            'email' => 'ana@gmail.com',
            'plan' => Plan::Basic,
            'plan_ends_at' => now()->addDays(20),
        ]);
        config(['services.google.client_id' => 'test-client-id']);
        Socialite::fake('google', $this->googleUser('ana@gmail.com'));

        $this->get(route('auth.google.callback'));

        $user->refresh();
        $this->assertSame(Plan::Basic, $user->plan);
        $this->assertEquals(now()->addDays(20), $user->plan_ends_at);
    }

    public function test_pages_show_how_many_trial_days_are_left(): void
    {
        $user = User::factory()->create(['plan' => Plan::Trial, 'plan_ends_at' => now()->addDays(6)->addHour()]);

        $this->actingAs($user)->get(route('drive.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('account.code', 'trial')
                ->where('account.plan', 'Prueba gratis')
                ->where('account.daysLeft', 7)
                ->where('account.active', true));
    }

    public function test_pages_show_when_the_plan_has_ended(): void
    {
        $user = User::factory()->create(['plan' => Plan::Trial, 'plan_ends_at' => now()->subDays(2)]);

        $this->actingAs($user)->get(route('drive.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('account.daysLeft', 0)
                ->where('account.active', false));
    }

    public function test_an_account_without_a_plan_is_not_active(): void
    {
        $user = User::factory()->create(['plan' => null, 'plan_ends_at' => null]);

        $this->actingAs($user)->get(route('drive.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('account.plan', null)
                ->where('account.active', false));
    }

    public function test_a_plan_without_end_date_never_runs_out(): void
    {
        $user = User::factory()->create(['plan' => Plan::Basic, 'plan_ends_at' => null]);

        $this->actingAs($user)->get(route('drive.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('account.plan', 'Básico')
                ->where('account.daysLeft', null)
                ->where('account.active', true));
    }

    protected function googleUser(string $email): GoogleUser
    {
        return (new GoogleUser)
            ->setRaw(['email_verified' => true])
            ->map(['id' => 'google-1', 'name' => 'Ana', 'email' => $email, 'avatar' => null]);
    }
}
