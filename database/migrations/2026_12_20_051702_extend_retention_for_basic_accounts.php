<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Accounts already on Básico keep everything they have for the Básico retention, counted from today.
     */
    public function up(): void
    {
        $retentionDays = (int) config('drive.basic.retention_days');

        if ($retentionDays < 1) {
            throw new RuntimeException('drive.basic.retention_days must be at least 1. Run `php artisan optimize:clear` if the config cache predates it.');
        }

        $keepUntil = now()->addDays($retentionDays);
        $basicUserIds = DB::table('users')->where('plan', 'basic')->pluck('id');

        foreach (['files', 'folders'] as $tableName) {
            DB::table($tableName)
                ->whereIn('user_id', $basicUserIds)
                ->where('expires_at', '<', $keepUntil)
                ->update(['expires_at' => $keepUntil]);
        }
    }

    /**
     * The earlier dates are not kept; keeping items longer is harmless.
     */
    public function down(): void
    {
        //
    }
};
