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
                ->where('payments.0.endsAt', now()->addMonth()->toIso8601String())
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

    public function test_a_payment_moves_a_trial_account_to_basic_until_the_chosen_day(): void
    {
        $this->travelTo('2026-12-20 15:00:00');
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['name' => 'Ana']);

        $this->actingAs($admin)->post(route('admin.accounts.payments.store', $customer), [
            'ends_on' => '2027-02-15',
            'amount' => 19.99,
            'method' => 'yape',
            'reference' => '  OP-123 ',
        ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Pago registrado. Ana tiene Básico hasta el 15 de febrero de 2027.');

        $customer->refresh();
        $this->assertSame(Plan::Basic, $customer->plan);
        $this->assertSame('2027-02-16 04:59:59', $customer->plan_ends_at->toDateTimeString());
        $payment = Payment::sole();
        $this->assertTrue($payment->user->is($customer));
        $this->assertTrue($payment->recorder->is($admin));
        $this->assertSame(1999, $payment->amount_cents);
        $this->assertSame(PaymentMethod::Yape, $payment->method);
        $this->assertSame('OP-123', $payment->reference);
        $this->assertEquals($customer->plan_ends_at, $payment->plan_ends_at);
    }

    public function test_the_suggested_last_day_is_a_month_after_the_current_basic_end(): void
    {
        $this->travelTo('2026-12-20 15:00:00');

        $this->assertSuggestedLastDay('2027-02-10', ['plan' => Plan::Basic, 'plan_ends_at' => '2027-01-11 04:59:59']);
    }

    public function test_the_suggested_last_day_is_a_month_from_today_without_a_basic_end_ahead(): void
    {
        $this->travelTo('2026-12-21 02:00:00');

        $this->assertSuggestedLastDay('2027-01-20', ['plan' => Plan::Basic, 'plan_ends_at' => now()->subDays(10)]);
        $this->assertSuggestedLastDay('2027-01-20', ['plan' => Plan::Basic, 'plan_ends_at' => null]);
        $this->assertSuggestedLastDay('2027-01-20', ['plan' => Plan::Trial, 'plan_ends_at' => now()->addDays(5)]);
        $this->assertSuggestedLastDay('2027-01-20', ['plan' => null, 'plan_ends_at' => null]);
    }

    public function test_the_suggested_last_day_stays_inside_a_shorter_month(): void
    {
        $this->travelTo('2027-01-31 15:00:00');

        $this->assertSuggestedLastDay('2027-02-28', []);
    }

    public function test_a_payment_gives_an_end_date_to_a_basic_account_that_had_none(): void
    {
        $customer = User::factory()->create(['plan' => Plan::Basic, 'plan_ends_at' => null]);

        $this->recordPayment($customer);

        $this->assertNotNull($customer->refresh()->plan_ends_at);
        $this->assertEquals($customer->plan_ends_at, Payment::sole()->plan_ends_at);
        $this->assertNull(Payment::sole()->reference);
    }

    public function test_older_payments_without_an_end_date_get_it_from_the_months_paid(): void
    {
        $fillEndDates = require database_path('migrations/2026_12_20_194131_fill_missing_plan_ends_at_on_payments.php');
        $dropMonths = require database_path('migrations/2026_12_20_194132_drop_months_from_payments_table.php');
        $openEnded = Payment::factory()->create(['plan_ends_at' => null, 'created_at' => '2026-12-31 19:18:33']);
        $dated = Payment::factory()->create(['plan_ends_at' => '2027-05-01 00:00:00']);

        $dropMonths->down();
        Payment::query()->update(['months' => 2]);
        $fillEndDates->up();
        $dropMonths->up();

        $this->assertSame('2027-02-28 19:18:33', $openEnded->refresh()->plan_ends_at->toDateTimeString());
        $this->assertSame('2027-05-01 00:00:00', $dated->refresh()->plan_ends_at->toDateTimeString());
        $this->assertArrayNotHasKey('months', $dated->getAttributes());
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

        $this->recordPayment($customer);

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

        $this->recordPayment($customer);

        $this->assertEquals(now()->addDays(3), $file->refresh()->expires_at);
    }

    public function test_a_payment_needs_a_last_day_an_amount_and_a_known_method(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'ends_on' => '',
                'amount' => -1,
                'method' => 'bitcoin',
                'reference' => str_repeat('x', 101),
            ])->assertSessionHasErrors([
                'ends_on' => 'Elige hasta qué día tendrá acceso.',
                'amount',
                'method',
                'reference',
            ]);

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(Plan::Trial, $customer->refresh()->plan);
    }

    public function test_a_payment_cannot_end_before_today(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'ends_on' => now()->subDays(2)->toDateString(),
                'amount' => 10,
                'method' => 'cash',
            ])->assertSessionHasErrors('ends_on');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_only_admins_record_payments(): void
    {
        $customer = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'ends_on' => now()->addMonth()->toDateString(),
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function assertSuggestedLastDay(string $expected, array $attributes): void
    {
        $customer = User::factory()->create($attributes);

        $this->actingAs(User::factory()->admin()->create(['created_at' => now()->subYear()]))
            ->get(route('admin.accounts.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where(
                'accounts',
                fn ($accounts): bool => $accounts->firstWhere('id', $customer->id)['renewsUntil'] === $expected,
            ));
    }

    protected function recordPayment(User $customer): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.payments.store', $customer), [
                'ends_on' => now()->addMonth()->toDateString(),
                'amount' => 10,
                'method' => 'cash',
            ])->assertSessionHasNoErrors();
    }
}
