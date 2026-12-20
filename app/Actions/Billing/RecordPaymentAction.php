<?php

namespace App\Actions\Billing;

use App\Models\File;
use App\Models\Folder;
use App\Models\Payment;
use App\Models\User;
use App\PaymentMethod;
use App\Plan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RecordPaymentAction
{
    /**
     * Records a hand-taken payment and puts the account on Básico for the months paid.
     * Months paid before the current Básico period ends are added after it; otherwise,
     * or when that period has no end date, they start today.
     */
    public function execute(
        User $customer,
        User $recorder,
        int $months,
        int $amountCents,
        PaymentMethod $method,
        ?string $reference,
    ): Payment {
        return DB::transaction(function () use ($customer, $recorder, $months, $amountCents, $method, $reference): Payment {
            $renewsActiveBasic = $customer->plan === Plan::Basic && $customer->hasActivePlan();

            $paidFrom = ($renewsActiveBasic ? $customer->plan_ends_at : null) ?? now();

            $customer->forceFill([
                'plan' => Plan::Basic,
                'plan_ends_at' => $paidFrom->addMonthsNoOverflow($months),
            ])->save();

            if (! $renewsActiveBasic) {
                $this->keepItemsUntil($customer, $customer->retentionEndsAt());
            }

            return Payment::create([
                'user_id' => $customer->id,
                'recorded_by' => $recorder->id,
                'amount_cents' => $amountCents,
                'method' => $method,
                'reference' => $reference,
                'months' => $months,
                'plan_ends_at' => $customer->plan_ends_at,
            ]);
        });
    }

    /**
     * Moving to Básico gives everything the account already has the Básico retention from today.
     */
    protected function keepItemsUntil(User $customer, CarbonInterface $keepUntil): void
    {
        foreach ([File::class, Folder::class] as $model) {
            $model::withTrashed()
                ->where('user_id', $customer->id)
                ->where('expires_at', '<', $keepUntil)
                ->update(['expires_at' => $keepUntil]);
        }
    }
}
