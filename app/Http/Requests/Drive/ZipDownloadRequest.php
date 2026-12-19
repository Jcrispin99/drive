<?php

namespace App\Http\Requests\Drive;

use App\Models\File;
use App\Models\Folder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ZipDownloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'folders' => ['required_without:files', 'array'],
            'folders.*' => ['integer', 'distinct', Rule::exists('folders', 'id')->whereNull('deleted_at')],
            'files' => ['required_without:folders', 'array'],
            'files.*' => ['integer', 'distinct', Rule::exists('files', 'id')->whereNull('deleted_at')],
            'token' => ['nullable', 'string', 'alpha_dash', 'max:64'],
        ];
    }

    /**
     * The selected folders, each one checked against the user's permissions.
     *
     * @return Collection<int, Folder>
     */
    public function selectedFolders(): Collection
    {
        return Folder::query()
            ->whereIn('id', $this->validated('folders', []))
            ->get()
            ->each(fn (Folder $folder) => Gate::authorize('view', $folder));
    }

    /**
     * The selected files, each one checked against the user's permissions.
     *
     * @return Collection<int, File>
     */
    public function selectedFiles(): Collection
    {
        return File::query()
            ->with('currentVersion')
            ->whereIn('id', $this->validated('files', []))
            ->get()
            ->each(fn (File $file) => Gate::authorize('download', $file));
    }
}
