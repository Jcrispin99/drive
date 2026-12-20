<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Billing\RecordPaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\User;
use App\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, User $user, RecordPaymentAction $recordPayment): RedirectResponse
    {
        $recordPayment->execute(
            customer: $user,
            recorder: $request->user(),
            months: $request->integer('months'),
            amountCents: $request->amountCents(),
            method: $request->enum('method', PaymentMethod::class),
            reference: $request->string('reference')->toString() ?: null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Pago registrado. {$user->name} tiene {$user->planWithEnd()}."]);

        return back();
    }
}
