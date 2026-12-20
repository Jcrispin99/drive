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
     * Months paid before the current Básico period ends are added after it; otherwise they start today.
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

            $customer->forceFill([
                'plan' => Plan::Basic,
                'plan_ends_at' => $this->newEnd($customer, $months, $renewsActiveBasic),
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
     * A Básico plan without an end date stays that way.
     */
    protected function newEnd(User $customer, int $months, bool $renewsActiveBasic): ?CarbonInterface
    {
        if (! $renewsActiveBasic) {
            return now()->addMonthsNoOverflow($months);
        }

        return $customer->plan_ends_at?->addMonthsNoOverflow($months);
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
