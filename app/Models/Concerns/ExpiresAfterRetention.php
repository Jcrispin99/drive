<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;
use RuntimeException;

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

    /**
     * A missing setting (for example a config cache older than the code) must not mean "expire right away".
     */
    public static function retentionEndsAt(): CarbonInterface
    {
        $retentionDays = (int) config('drive.retention_days');

        if ($retentionDays < 1) {
            throw new RuntimeException('drive.retention_days must be at least 1. Run `php artisan optimize:clear` if the config cache predates it.');
        }

        return now()->addDays($retentionDays);
    }
}
