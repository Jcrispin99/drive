<?php

namespace App\Actions\Drive;

use App\Models\File;
use App\Models\Folder;
use Carbon\CarbonInterface;

class PurgeExpiredItemsAction
{
    public function __construct(protected PurgeAction $purge) {}

    /**
     * Deletes expired files, then expired folders that are left empty, deepest first.
     *
     * @return array{files: int, folders: int}
     */
    public function execute(CarbonInterface $now): array
    {
        $purgedFiles = 0;

        File::withTrashed()
            ->where('expires_at', '<=', $now)
            ->lazyById()
            ->each(function (File $file) use (&$purgedFiles): void {
                $this->purge->execute($file);
                $purgedFiles++;
            });

        $purgedFolders = 0;

        Folder::withTrashed()
            ->where('expires_at', '<=', $now)
            ->orderByRaw('length(path) desc')
            ->get()
            ->each(function (Folder $folder) use (&$purgedFolders): void {
                if ($this->isEmpty($folder)) {
                    $this->purge->execute($folder);
                    $purgedFolders++;
                }
            });

        return ['files' => $purgedFiles, 'folders' => $purgedFolders];
    }

    /**
     * A folder holding items that have not expired yet waits for them.
     */
    protected function isEmpty(Folder $folder): bool
    {
        return ! File::withTrashed()->where('folder_id', $folder->id)->exists()
            && ! Folder::withTrashed()->where('parent_id', $folder->id)->exists();
    }
}
