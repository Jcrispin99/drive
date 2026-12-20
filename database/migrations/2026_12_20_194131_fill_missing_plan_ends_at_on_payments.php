<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Payments taken on accounts without an end date only kept the months paid; those count from the payment day.
     */
    public function up(): void
    {
        foreach (DB::table('payments')->whereNull('plan_ends_at')->get() as $payment) {
            DB::table('payments')->where('id', $payment->id)->update([
                'plan_ends_at' => CarbonImmutable::parse($payment->created_at)->addMonthsNoOverflow($payment->months),
            ]);
        }
    }

    /**
     * The filled dates are correct either way, so they stay.
     */
    public function down(): void
    {
        //
    }
};
