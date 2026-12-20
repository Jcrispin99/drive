<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Accounts that existed before plans get the same free trial as a new account, counted from today.
     */
    public function up(): void
    {
        $trialDays = (int) config('drive.trial_days');

        if ($trialDays < 1) {
            throw new RuntimeException('drive.trial_days must be at least 1. Run `php artisan optimize:clear` if the config cache predates it.');
        }

        DB::table('users')->whereNull('plan')->update([
            'plan' => 'trial',
            'plan_ends_at' => now()->addDays($trialDays),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->update(['plan' => null, 'plan_ends_at' => null]);
    }
};
