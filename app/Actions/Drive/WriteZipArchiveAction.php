<?php

namespace App\Actions\Drive;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class WriteZipArchiveAction
{
    /**
     * Writes the manifest to a temporary .zip and returns its path.
     *
     * Files are stored without compression: photos, videos and office documents are
     * already compressed, and skipping it keeps large downloads fast.
     *
     * @param  array{filename: string, directories: list<string>, entries: list<array{path: string, disk: string, storage_path: string}>}  $manifest
     */
    public function execute(array $manifest): string
    {
        $path = tempnam(sys_get_temp_dir(), 'drive-zip-');
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo .zip.');
        }

        foreach ($manifest['directories'] as $directory) {
            $zip->addEmptyDir($directory);
        }

        foreach ($manifest['entries'] as $entry) {
            $zip->addFile(Storage::disk($entry['disk'])->path($entry['storage_path']), $entry['path']);
            $zip->setCompressionName($entry['path'], ZipArchive::CM_STORE);
        }

        if (! $zip->close()) {
            throw new RuntimeException('No se pudo completar el archivo .zip.');
        }

        return $path;
    }
}
