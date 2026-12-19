<?php

namespace App\Console\Commands;

use App\Actions\Drive\PurgeExpiredItemsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('drive:purge-expired')]
#[Description('Elimina los archivos y carpetas del Drive cuyo plazo ya venció')]
class PurgeExpiredDriveItems extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PurgeExpiredItemsAction $purgeExpiredItems): int
    {
        $purged = $purgeExpiredItems->execute(now());

        $this->info(sprintf('Eliminados %d archivos y %d carpetas.', $purged['files'], $purged['folders']));

        return self::SUCCESS;
    }
}
