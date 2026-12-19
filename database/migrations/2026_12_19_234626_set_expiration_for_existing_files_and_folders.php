<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Existing items get the full retention period counted from today, not from their upload date.
     */
    public function up(): void
    {
        $expiresAt = now()->addDays((int) config('drive.retention_days'));

        foreach (['files', 'folders'] as $tableName) {
            DB::table($tableName)->whereNull('expires_at')->update(['expires_at' => $expiresAt]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['files', 'folders'] as $tableName) {
            DB::table($tableName)->update(['expires_at' => null]);
        }
    }
};
