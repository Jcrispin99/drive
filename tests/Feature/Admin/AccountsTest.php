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

    public function test_paying_on_basic_without_end_date_keeps_it_without_end_date(): void
    {
        $customer = User::factory()->create(['plan' => Plan::Basic, 'plan_ends_at' => null]);

        $this->recordPayment($customer, months: 1);

        $this->assertNull($customer->refresh()->plan_ends_at);
        $this->assertNull(Payment::sole()->plan_ends_at);
        $this->assertNull(Payment::sole()->reference);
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

    public function test_the_make_admin_command_grants_access_by_email(): void
    {
        $user = User::factory()->create(['email' => 'dueno@example.com']);

        $this->artisan('drive:make-admin', ['email' => 'DUENO@example.com'])->assertSuccessful();
        $this->artisan('drive:make-admin', ['email' => 'nadie@example.com'])->assertFailed();

        $this->assertTrue($user->refresh()->is_admin);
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
