<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateValidityRequest;
use App\Models\Payment;
use App\Models\User;
use App\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(): Response
    {
        $accounts = User::query()
            ->withMax('payments as last_payment_at', 'created_at')
            ->withCasts(['last_payment_at' => 'datetime'])
            ->latest()
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'createdAt' => $user->created_at->toIso8601String(),
                ...$user->planSummary(),
                'renewsUntil' => $user->renewsUntil(),
                'lastPaymentAt' => $user->last_payment_at?->toIso8601String(),
            ]);

        $payments = Payment::query()
            ->with(['user:id,email', 'recorder:id,name'])
            ->latest()
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'customer' => $payment->user->email,
                'amount' => $payment->amount_cents / 100,
                'method' => $payment->method->label(),
                'reference' => $payment->reference,
                'endsAt' => $payment->plan_ends_at->toIso8601String(),
                'recordedBy' => $payment->recorder?->name,
                'createdAt' => $payment->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/Accounts', [
            'accounts' => $accounts,
            'payments' => $payments,
            'timeZone' => config('drive.timezone'),
            'monthlyPrice' => config('drive.basic.monthly_price'),
            'paymentMethods' => collect(PaymentMethod::cases())
                ->map(fn (PaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()]),
        ]);
    }

    /**
     * Sets the last day of the account's current plan, or leaves it without one.
     */
    public function updateValidity(UpdateValidityRequest $request, User $user): RedirectResponse
    {
        abort_if($user->plan === null, 422, 'Esta cuenta todavía no tiene plan. Registra un pago primero.');

        $user->forceFill(['plan_ends_at' => $request->endsAt()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} tiene {$user->planWithEnd()}."]);

        return back();
    }

    /**
     * Ends the account's plan now; the drive closes until a new payment is recorded.
     */
    public function suspend(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, 'No puedes suspender tu propia cuenta.');

        $user->forceFill(['plan_ends_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cuenta de {$user->name} suspendida."]);

        return back();
    }
}
