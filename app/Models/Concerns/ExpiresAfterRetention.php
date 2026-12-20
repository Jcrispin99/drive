<?php

namespace App\Models\Concerns;

/**
 * Drive items live as long as their owner's plan keeps them; the hourly purge deletes them afterwards.
 */
trait ExpiresAfterRetention
{
    public static function bootExpiresAfterRetention(): void
    {
        static::creating(function (self $item): void {
            $item->expires_at ??= $item->user->retentionEndsAt();
        });
    }
}
