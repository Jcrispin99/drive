<?php

namespace Tests\Feature\Admin;

use App\Models\File;
use App\Models\FileVersion;
use App\Models\Folder;
use App\Models\Payment;
use App\Models\User;
use App\PaymentMethod;
use App\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    public function test_only_admins_see_the_accounts_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.accounts.index'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/Accounts')
                ->where('auth.user.is_admin', true));
    }

    public function test_the_accounts_page_lists_each_account_with_its_plan_space_and_last_payment(): void
    {
        $admin = User::factory()->admin()->basic()->create(['created_at' => now()->subYear()]);
        $customer = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
        $file = File::factory()->for($customer)->create(['size' => 2048]);
        FileVersion::factory()->for($file)->create(['size' => 2048, 'uploaded_by' => $customer->id]);
        Payment::factory()->for($customer)->create([
            'recorded_by' => $admin->id,
            'amount_cents' => 1000,
            'method' => PaymentMethod::Yape,
            'created_at' => now()->subDays(3),
        ]);
        Payment::factory()->for($customer)->create(['recorded_by' => $admin->id, 'amount_cents' => 2000, 'method' => PaymentMethod::Cash]);

        $this->actingAs($admin)->get(route('admin.accounts.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('accounts', 2)
                ->where('accounts.0.name', 'Ana')
                ->where('accounts.0.email', 'ana@example.com')
                ->where('accounts.0.plan', 'Prueba gratis')
                ->where('accounts.0.active', true)
                ->where('accounts.0.endsAt', now()->addDays(7)->toIso8601String())
                ->where('accounts.0.storageUsed', 2048)
                ->where('accounts.0.lastPaymentAt', now()->toIso8601String())
                ->where('accounts.1.email', $admin->email)
                ->where('accounts.1.lastPaymentAt', null)
                ->has('payments', 2)
                ->where('payments.0.amount', 20)
                ->where('payments.0.method', 'Efectivo')
                ->where('payments.0.customer', 'ana@example.com')
                ->where('monthlyPrice', 10)
                ->where('timeZone', 'America/Lima')
                ->has('paymentMethods', 4));
    }

    public function test_the_accounts_page_shows_the_thirty_latest_payments(): void
    {
        $admin = User::factory()->admin()->create();
        Payment::factory()->count(31)->for($admin)->create(['recorded_by' => $admin->id]);

        $this->actingAs($admin)->get(route('admin.accounts.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('payments', 30));
    }

    public function test_a_payment_moves_a_trial_account_to_basic_for_the_months_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.accounts.payments.store', $customer), [
            'months' => 2,
            'amount' => 19.99,
            'method' => 'yape',
            'reference' => '  OP-123 ',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $customer->refresh();
        $this->assertSame(Plan::Basic, $customer->plan);
        $this->assertEquals(now()->addMonthsNoOverflow(2), $customer->plan_ends_at);
        $payment = Payment::sole();
        $this->assertTrue($payment->user->is($customer));
        $this->assertTrue($payment->recorder->is($admin));
        $this->assertSame(1999, $payment->amount_cents);
        $this->assertSame(PaymentMethod::Yape, $payment->method);
        $this->assertSame('OP-123', $payment->reference);
        $this->assertSame(2, $payment->months);
        $this->assertEquals($customer->plan_ends_at, $payment->plan_ends_at);
    }

    public function test_paying_while_on_basic_adds_the_months_after_the_current_end(): void
    {
        $customer = User::factory()->create(['plan' => Plan::Basic, 'plan_ends_at' => now()->addDays(10)]);

        $this->recordPayment($customer, months: 1);

        $this->assertEquals(now()->addDays(10)->addMonthsNoOverflow(1), $customer->refresh()->plan_ends_at);
    }

    public function test_paying_after_basic_ran_out_counts_from_today(): void
    {
        $customer = User::factory()->basic()->expired()->create();

        $this->recordPayment($customer, months: 1);

        $this->assertEquals(now()->addMonthsNoOverflow(1), $customer->refresh()->plan_ends_at);
    }

    public function test_paying_on_basic_without_end_date_gives_it_one_counted_from_today(): void
    {
        $customer = User::factory()->create(['plan' => Plan::Basic, 'plan_ends_at' => null]);

        $this->recordPayment($customer, months: 1);

        $this->assertEquals(now()->addMonthsNoOverflow(1), $customer->refresh()->plan_ends_at);
        $this->assertEquals($customer->plan_ends_at, Payment::sole()->plan_ends_at);
        $this->assertNull(Payment::sole()->reference);
    }

    public function test_recording_a_payment_tells_until_when_the_account_has_access(): void
    {
        $this->travelTo('2026-12-21 02:00:00');
        $customer = User::factory()->create(['name' => 'Ana']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), ['months' => 1, 'amount' => 10, 'method' => 'cash'])
            ->assertInertiaFlash('toast.message', 'Pago registrado. Ana tiene Básico hasta el 20 de enero de 2027.');
    }

    public function test_moving_to_basic_keeps_what_the_account_has_for_thirty_days(): void
    {
        $customer = User::factory()->create();
        $soonFile = File::factory()->for($customer)->create(['expires_at' => now()->addDays(3)]);
        $trashedFile = File::factory()->for($customer)->create(['expires_at' => now()->addDays(3)]);
        $trashedFile->delete();
        $laterFile = File::factory()->for($customer)->create(['expires_at' => now()->addDays(40)]);
        $folder = Folder::factory()->for($customer)->create(['expires_at' => now()->addDays(3)]);
        $strangerFile = File::factory()->create(['expires_at' => now()->addDays(3)]);

        $this->recordPayment($customer, months: 1);

        $this->assertEquals(now()->addDays(30), $soonFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(30), $trashedFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(40), $laterFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(30), $folder->refresh()->expires_at);
        $this->assertEquals(now()->addDays(3), $strangerFile->refresh()->expires_at);
    }

    public function test_renewing_an_active_basic_plan_leaves_item_dates_alone(): void
    {
        $customer = User::factory()->basic()->create();
        $file = File::factory()->for($customer)->create(['expires_at' => now()->addDays(3)]);

        $this->recordPayment($customer, months: 1);

        $this->assertEquals(now()->addDays(3), $file->refresh()->expires_at);
    }

    public function test_a_payment_needs_months_amount_and_a_known_method(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'months' => 0,
                'amount' => -1,
                'method' => 'bitcoin',
                'reference' => str_repeat('x', 101),
            ])->assertSessionHasErrors(['months', 'amount', 'method', 'reference']);

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(Plan::Trial, $customer->refresh()->plan);
    }

    public function test_a_payment_allows_up_to_twelve_months(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'months' => 13,
                'amount' => 130,
                'method' => 'cash',
            ])->assertSessionHasErrors('months');
    }

    public function test_only_admins_record_payments(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'months' => 1,
                'amount' => 10,
                'method' => 'cash',
            ])->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_suspending_ends_the_plan_right_away(): void
    {
        $customer = User::factory()->basic()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.suspend', $customer))
            ->assertRedirect();

        $this->assertEquals(now(), $customer->refresh()->plan_ends_at);
        $this->actingAs($customer)->get(route('drive.index'))->assertRedirect(route('plan.show'));
    }

    public function test_admins_cannot_suspend_themselves(): void
    {
        $admin = User::factory()->admin()->basic()->create();

        $this->actingAs($admin)->post(route('admin.accounts.suspend', $admin))->assertForbidden();

        $this->assertTrue($admin->refresh()->hasActivePlan());
    }

    public function test_only_admins_suspend_accounts(): void
    {
        $customer = User::factory()->basic()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.accounts.suspend', $customer))
            ->assertForbidden();

        $this->assertTrue($customer->refresh()->hasActivePlan());
    }

    public function test_an_admin_sets_the_last_day_of_an_account_and_it_counts_whole_in_peru(): void
    {
        $this->travelTo('2026-12-20 15:00:00');
        $customer = User::factory()->create(['name' => 'Ana', 'plan' => Plan::Basic, 'plan_ends_at' => null]);

        $this->setValidity($customer, ['no_end' => false, 'ends_on' => '2027-01-20'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Ana tiene Básico hasta el 20 de enero de 2027.');

        $this->assertSame('2027-01-21 04:59:59', $customer->refresh()->plan_ends_at->toDateTimeString());
        $this->assertSame(Plan::Basic, $customer->plan);
    }

    public function test_an_admin_extends_a_trial_without_moving_it_to_basic(): void
    {
        $customer = User::factory()->expired()->create();

        $this->setValidity($customer, ['no_end' => false, 'ends_on' => now()->addDays(5)->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertSame(Plan::Trial, $customer->refresh()->plan);
        $this->actingAs($customer)->get(route('drive.index'))->assertOk();
    }

    public function test_an_admin_leaves_an_account_without_end_date(): void
    {
        $customer = User::factory()->basic()->expired()->create(['name' => 'Ana']);

        $this->setValidity($customer, ['no_end' => true, 'ends_on' => ''])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Ana tiene Básico sin vencimiento.');

        $this->assertNull($customer->refresh()->plan_ends_at);
        $this->assertTrue($customer->hasActivePlan());
    }

    public function test_an_empty_date_is_rejected_instead_of_leaving_the_account_without_end_date(): void
    {
        $customer = User::factory()->basic()->create();
        $endsAt = $customer->plan_ends_at;

        $this->setValidity($customer, ['no_end' => false, 'ends_on' => ''])->assertSessionHasErrors('ends_on');
        $this->setValidity($customer, ['ends_on' => ''])->assertSessionHasErrors('no_end');
        $this->setValidity($customer, ['no_end' => false, 'ends_on' => '+1 month'])
            ->assertSessionHasErrors(['ends_on' => 'Elige una fecha válida.']);

        $this->assertEquals($endsAt, $customer->refresh()->plan_ends_at);
    }

    public function test_the_last_day_can_be_today_in_peru_but_not_before(): void
    {
        $this->travelTo('2026-12-21 02:00:00');
        $customer = User::factory()->basic()->create();

        $this->setValidity($customer, ['no_end' => false, 'ends_on' => '2026-12-19'])
            ->assertSessionHasErrors(['ends_on' => 'Elige hoy o una fecha futura. Para cortar el acceso ahora, usa Suspender.']);
        $this->setValidity($customer, ['no_end' => false, 'ends_on' => '2026-12-20'])->assertSessionHasNoErrors();

        $this->assertSame('2026-12-21 04:59:59', $customer->refresh()->plan_ends_at->toDateTimeString());
    }

    public function test_an_account_without_a_plan_has_no_validity_to_change(): void
    {
        $customer = User::factory()->withoutPlan()->create();

        $this->setValidity($customer, ['no_end' => false, 'ends_on' => now()->addMonth()->toDateString()])
            ->assertUnprocessable();

        $this->assertNull($customer->refresh()->plan_ends_at);
    }

    public function test_only_admins_change_validity(): void
    {
        $customer = User::factory()->basic()->create();

        $this->actingAs($customer)
            ->put(route('admin.accounts.validity.update', $customer), ['no_end' => true])
            ->assertForbidden();

        $this->assertNotNull($customer->refresh()->plan_ends_at);
    }

    public function test_the_make_admin_command_grants_access_by_email(): void
    {
        $user = User::factory()->create(['email' => 'dueno@example.com']);

        $this->artisan('drive:make-admin', ['email' => 'DUENO@example.com'])->assertSuccessful();
        $this->artisan('drive:make-admin', ['email' => 'nadie@example.com'])->assertFailed();

        $this->assertTrue($user->refresh()->is_admin);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function setValidity(User $customer, array $input): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.accounts.validity.update', $customer), $input);
    }

    protected function recordPayment(User $customer, int $months): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'months' => $months,
                'amount' => 10 * $months,
                'method' => 'cash',
            ])->assertSessionHasNoErrors();
    }
}
