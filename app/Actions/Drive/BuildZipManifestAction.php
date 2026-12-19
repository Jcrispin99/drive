<?php

namespace App\Actions\Drive;

use App\Models\File;
use App\Models\Folder;
use Illuminate\Support\Collection;

/**
 * Decides where every selected item lands inside the .zip, without touching storage.
 */
class BuildZipManifestAction
{
    /**
     * @param  Collection<int, Folder>  $folders
     * @param  Collection<int, File>  $files
     * @return array{filename: string, directories: list<string>, entries: list<array{path: string, disk: string, storage_path: string}>}
     */
    public function execute(Collection $folders, Collection $files): array
    {
        $taken = [];
        $directories = [];
        $entries = [];
        $packedFileIds = [];

        foreach ($this->outermost($folders) as $root) {
            $paths = $this->folderPaths($root, $taken);
            array_push($directories, ...array_values($paths));

            $contents = File::query()
                ->with('currentVersion')
                ->whereIn('folder_id', array_keys($paths))
                ->orderBy('name')
                ->orderBy('id')
                ->get();

            foreach ($contents as $file) {
                $packedFileIds[$file->id] = true;
                $this->addEntry($entries, $taken, $paths[$file->folder_id].'/'.$this->safeName($file->name), $file);
            }
        }

        foreach ($files as $file) {
            if (! isset($packedFileIds[$file->id])) {
                $this->addEntry($entries, $taken, $this->safeName($file->name), $file);
            }
        }

        return [
            'filename' => $this->filename($folders, $files),
            'directories' => $directories,
            'entries' => $entries,
        ];
    }

    /**
     * Drops folders that already travel inside another selected folder.
     *
     * @param  Collection<int, Folder>  $folders
     * @return Collection<int, Folder>
     */
    protected function outermost(Collection $folders): Collection
    {
        return $folders
            ->reject(fn (Folder $folder) => $folders->contains(
                fn (Folder $other) => $other->user_id === $folder->user_id
                    && str_starts_with($folder->path, $other->path.'/')
            ))
            ->sortBy('path')
            ->values();
    }

    /**
     * Zip path of the root folder and of every folder below it, keyed by folder id.
     *
     * @param  array<string, true>  $taken
     * @return array<int, string>
     */
    protected function folderPaths(Folder $root, array &$taken): array
    {
        $paths = [$root->id => $this->claim($this->safeName($root->name), $taken)];

        foreach ($root->descendants()->orderBy('path')->get() as $folder) {
            $parentPath = $paths[$folder->parent_id] ?? null;

            if ($parentPath !== null) {
                $paths[$folder->id] = $this->claim($parentPath.'/'.$this->safeName($folder->name), $taken);
            }
        }

        return $paths;
    }

    /**
     * @param  list<array{path: string, disk: string, storage_path: string}>  $entries
     * @param  array<string, true>  $taken
     */
    protected function addEntry(array &$entries, array &$taken, string $path, File $file): void
    {
        $version = $file->currentVersion;

        if ($version === null) {
            return;
        }

        $entries[] = [
            'path' => $this->claim($path, $taken),
            'disk' => $version->disk,
            'storage_path' => $version->storage_path,
        ];
    }

    /**
     * Reserves a path, numbering it ("notas (2).txt") when it is already used.
     *
     * @param  array<string, true>  $taken
     */
    protected function claim(string $path, array &$taken): string
    {
        $candidate = $path;

        for ($copy = 2; isset($taken[mb_strtolower($candidate)]); $copy++) {
            $candidate = $this->numbered($path, $copy);
        }

        $taken[mb_strtolower($candidate)] = true;

        return $candidate;
    }

    protected function numbered(string $path, int $copy): string
    {
        $slash = strrpos($path, '/');
        $directory = $slash === false ? '' : substr($path, 0, $slash + 1);
        $base = $slash === false ? $path : substr($path, $slash + 1);
        $name = pathinfo($base, PATHINFO_FILENAME);
        $extension = pathinfo($base, PATHINFO_EXTENSION);

        if ($name === '' || $extension === '') {
            return "{$directory}{$base} ({$copy})";
        }

        return "{$directory}{$name} ({$copy}).{$extension}";
    }

    /**
     * A single path segment that cannot climb out of the archive.
     */
    protected function safeName(string $name): string
    {
        $name = str_replace(['/', '\\'], '-', $name);

        return in_array(trim($name), ['', '.', '..'], true) ? '_' : $name;
    }

    /**
     * @param  Collection<int, Folder>  $folders
     * @param  Collection<int, File>  $files
     */
    protected function filename(Collection $folders, Collection $files): string
    {
        $count = $folders->count() + $files->count();

        if ($count > 1) {
            return "Drive ({$count} elementos).zip";
        }

        $name = $folders->first()?->name ?? pathinfo($files->first()->name, PATHINFO_FILENAME);

        return $this->safeName($name).'.zip';
    }
}
