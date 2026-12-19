<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;

/**
 * Drive items live for `drive.retention_days` after they are created; the hourly purge deletes them afterwards.
 */
trait ExpiresAfterRetention
{
    public static function bootExpiresAfterRetention(): void
    {
        static::creating(function (self $item): void {
            $item->expires_at ??= static::retentionEndsAt();
        });
    }

    public static function retentionEndsAt(): CarbonInterface
    {
        return now()->addDays((int) config('drive.retention_days'));
    }
}
