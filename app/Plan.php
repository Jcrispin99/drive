<?php

namespace App;

use RuntimeException;

enum Plan: string
{
    case Trial = 'trial';
    case Basic = 'basic';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Prueba gratis',
            self::Basic => 'Básico',
        };
    }

    /**
     * Days a file or folder is kept after it is uploaded or created.
     * A missing setting (for example a config cache older than the code) must not mean "expire right away".
     */
    public function retentionDays(): int
    {
        $retentionDays = (int) config(match ($this) {
            self::Trial => 'drive.retention_days',
            self::Basic => 'drive.basic.retention_days',
        });

        if ($retentionDays < 1) {
            throw new RuntimeException("The {$this->value} plan must keep files for at least 1 day. Run `php artisan optimize:clear` if the config cache predates the setting.");
        }

        return $retentionDays;
    }

    /**
     * Bytes an account on this plan may fill, counting old versions and the trash.
     */
    public function storageQuotaBytes(): int
    {
        $storageGb = (int) config(match ($this) {
            self::Trial => 'drive.trial_storage_gb',
            self::Basic => 'drive.basic.storage_gb',
        });

        return $storageGb * 1024 ** 3;
    }
}
