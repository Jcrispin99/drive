<?php

namespace Tests\Feature\Drive;

use App\Models\File;
use App\Models\FileVersion;
use App\Models\Folder;
use App\Models\Share;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class ZipDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_user_can_download_a_folder_as_zip_keeping_its_structure(): void
    {
        $user = User::factory()->create();
        $photos = $this->folder($user, 'Fotos');
        $beach = $this->folder($user, 'Playa', $photos);
        $this->folder($user, 'Vacía', $photos);
        $this->storedFile($user, 'a.txt', 'hola', $photos);
        $this->storedFile($user, 'b.txt', 'playa', $beach);

        $response = $this->actingAs($user)
            ->get(route('drive.download', ['folders' => [$photos->id]]))
            ->assertOk()
            ->assertDownload('Fotos.zip');

        $this->assertSame([
            'Fotos/' => '',
            'Fotos/Playa/' => '',
            'Fotos/Playa/b.txt' => 'playa',
            'Fotos/Vacía/' => '',
            'Fotos/a.txt' => 'hola',
        ], $this->zipContents($response));
    }

    public function test_user_can_download_folders_and_files_together_in_one_zip(): void
    {
        $user = User::factory()->create();
        $docs = $this->folder($user, 'Docs');
        $other = $this->folder($user, 'Otra');
        $this->storedFile($user, 'c.txt', 'docs', $docs);
        $loose = $this->storedFile($user, 'd.txt', 'suelto');
        $elsewhere = $this->storedFile($user, 'e.txt', 'de otra carpeta', $other);

        $response = $this->actingAs($user)
            ->get(route('drive.download', [
                'folders' => [$docs->id],
                'files' => [$loose->id, $elsewhere->id],
            ]))
            ->assertOk()
            ->assertDownload('Drive (3 elementos).zip');

        $this->assertSame([
            'Docs/' => '',
            'Docs/c.txt' => 'docs',
            'd.txt' => 'suelto',
            'e.txt' => 'de otra carpeta',
        ], $this->zipContents($response));
    }

    public function test_a_single_selected_file_names_the_zip(): void
    {
        $user = User::factory()->create();
        $file = $this->storedFile($user, 'contrato.pdf', 'pdf');

        $this->actingAs($user)
            ->get(route('drive.download', ['files' => [$file->id]]))
            ->assertOk()
            ->assertDownload('contrato.zip');
    }

    public function test_repeated_names_are_numbered_instead_of_overwritten(): void
    {
        $user = User::factory()->create();
        $first = $this->storedFile($user, 'notas.txt', 'uno', $this->folder($user, 'A'));
        $second = $this->storedFile($user, 'notas.txt', 'dos', $this->folder($user, 'B'));

        $response = $this->actingAs($user)
            ->get(route('drive.download', ['files' => [$first->id, $second->id]]))
            ->assertOk();

        $this->assertSame([
            'notas (2).txt' => 'dos',
            'notas.txt' => 'uno',
        ], $this->zipContents($response));
    }

    public function test_folders_with_the_same_name_are_numbered(): void
    {
        $user = User::factory()->create();
        $first = $this->folder($user, 'Fotos', $this->folder($user, '2025'));
        $second = $this->folder($user, 'Fotos', $this->folder($user, '2026'));

        $response = $this->actingAs($user)
            ->get(route('drive.download', ['folders' => [$first->id, $second->id]]))
            ->assertOk();

        $this->assertSame([
            'Fotos (2)/' => '',
            'Fotos/' => '',
        ], $this->zipContents($response));
    }

    public function test_files_without_stored_content_are_left_out(): void
    {
        $user = User::factory()->create();
        $docs = $this->folder($user, 'Docs');
        $this->storedFile($user, 'ok.txt', 'ok', $docs);
        File::factory()->for($user)->create(['folder_id' => $docs->id, 'name' => 'vacio.txt']);

        $response = $this->actingAs($user)
            ->get(route('drive.download', ['folders' => [$docs->id]]))
            ->assertOk();

        $this->assertSame([
            'Docs/' => '',
            'Docs/ok.txt' => 'ok',
        ], $this->zipContents($response));
    }

    public function test_items_inside_a_selected_folder_are_not_duplicated(): void
    {
        $user = User::factory()->create();
        $docs = $this->folder($user, 'Docs');
        $nested = $this->folder($user, 'Sub', $docs);
        $file = $this->storedFile($user, 'c.txt', 'docs', $nested);

        $response = $this->actingAs($user)
            ->get(route('drive.download', [
                'folders' => [$docs->id, $nested->id],
                'files' => [$file->id],
            ]))
            ->assertOk();

        $this->assertSame([
            'Docs/' => '',
            'Docs/Sub/' => '',
            'Docs/Sub/c.txt' => 'docs',
        ], $this->zipContents($response));
    }

    public function test_trashed_files_are_left_out(): void
    {
        $user = User::factory()->create();
        $docs = $this->folder($user, 'Docs');
        $this->storedFile($user, 'keep.txt', 'sí', $docs);
        $this->storedFile($user, 'gone.txt', 'no', $docs)->delete();

        $response = $this->actingAs($user)
            ->get(route('drive.download', ['folders' => [$docs->id]]))
            ->assertOk();

        $this->assertSame([
            'Docs/' => '',
            'Docs/keep.txt' => 'sí',
        ], $this->zipContents($response));
    }

    public function test_folder_names_cannot_escape_the_zip(): void
    {
        $user = User::factory()->create();
        $sneaky = $this->folder($user, '..');
        $this->storedFile($user, 'x.txt', 'x', $sneaky);

        $response = $this->actingAs($user)
            ->get(route('drive.download', ['folders' => [$sneaky->id]]))
            ->assertOk();

        $this->assertSame([
            '_/' => '',
            '_/x.txt' => 'x',
        ], $this->zipContents($response));
    }

    public function test_user_cannot_download_another_users_folder(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $folder = $this->folder($owner, 'Privado');

        $this->actingAs($intruder)
            ->get(route('drive.download', ['folders' => [$folder->id]]))
            ->assertForbidden();
    }

    public function test_user_cannot_download_another_users_file(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $file = $this->storedFile($owner, 'secreto.txt', 'shh');

        $this->actingAs($intruder)
            ->get(route('drive.download', ['files' => [$file->id]]))
            ->assertForbidden();
    }

    public function test_user_can_download_a_folder_shared_with_them(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $folder = $this->folder($owner, 'Equipo');
        $this->storedFile($owner, 'plan.txt', 'plan', $folder);
        Share::factory()->create([
            'shareable_type' => Folder::class,
            'shareable_id' => $folder->id,
            'shared_by' => $owner->id,
            'shared_with' => $guest->id,
        ]);

        $response = $this->actingAs($guest)
            ->get(route('drive.download', ['folders' => [$folder->id]]))
            ->assertOk();

        $this->assertSame([
            'Equipo/' => '',
            'Equipo/plan.txt' => 'plan',
        ], $this->zipContents($response));
    }

    public function test_something_must_be_selected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('drive.download'))
            ->assertSessionHasErrors(['folders', 'files']);
    }

    public function test_the_download_token_comes_back_as_a_readable_cookie(): void
    {
        $user = User::factory()->create();
        $folder = $this->folder($user, 'Docs');

        $this->actingAs($user)
            ->get(route('drive.download', ['folders' => [$folder->id], 'token' => 'abc123']))
            ->assertOk()
            ->assertCookie('drive_download_token', 'abc123', false)
            ->assertCookieNotExpired('drive_download_token');
    }

    protected function folder(User $user, string $name, ?Folder $parent = null): Folder
    {
        return Folder::factory()->for($user)->create([
            'name' => $name,
            'parent_id' => $parent?->id,
            'path' => ($parent ? rtrim($parent->path, '/') : '').'/'.$name,
        ]);
    }

    protected function storedFile(User $user, string $name, string $contents, ?Folder $folder = null): File
    {
        $file = File::factory()->for($user)->create([
            'folder_id' => $folder?->id,
            'name' => $name,
            'size' => strlen($contents),
        ]);

        $version = FileVersion::factory()->for($file)->create([
            'disk' => 'local',
            'storage_path' => sprintf('drive/%d/%s', $user->id, Str::uuid()->toString()),
            'size' => strlen($contents),
            'uploaded_by' => $user->id,
        ]);

        Storage::disk('local')->put($version->storage_path, $contents);
        $file->update(['current_version_id' => $version->id]);

        return $file;
    }

    /**
     * @return array<string, string>
     */
    protected function zipContents(TestResponse $response): array
    {
        $path = $response->baseResponse->getFile()->getPathname();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));

        $contents = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            $contents[$name] = str_ends_with($name, '/') ? '' : $zip->getFromIndex($index);
        }

        $zip->close();
        unlink($path);
        ksort($contents);

        return $contents;
    }
}
