<?php

namespace Tests\Feature\Drive;

use App\Models\File;
use App\Models\FileVersion;
use App\Models\Folder;
use App\Models\Share;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File as TestFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\TestCase;

class ExpirationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->freezeSecond();
    }

    public function test_uploaded_file_expires_seven_days_after_upload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('informe.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $this->assertEquals(now()->addDays(7), File::firstOrFail()->expires_at);
    }

    public function test_new_folder_expires_seven_days_after_creation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('drive.folders.store'), ['name' => 'Docs'])->assertRedirect();

        $this->assertEquals(now()->addDays(7), Folder::firstOrFail()->expires_at);
    }

    public function test_items_are_not_created_without_a_retention_period(): void
    {
        config(['drive.retention_days' => null]);

        $this->expectException(RuntimeException::class);

        File::factory()->create();
    }

    public function test_uploading_a_new_version_restarts_the_countdown(): void
    {
        $user = User::factory()->create();
        $file = $this->storedFile($user, 'plan.docx');
        $this->travel(5)->days();

        $this->actingAs($user)->post(route('drive.files.versions.store', $file), [
            'file' => TestFile::create('plan.docx', 10),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(now()->addDays(7), $file->refresh()->expires_at);
    }

    public function test_expired_files_are_deleted_with_their_stored_content(): void
    {
        $user = User::factory()->create();
        $file = $this->storedFile($user, 'viejo.pdf');
        $storagePath = $file->currentVersion->storage_path;
        $this->travel(7)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelMissing($file);
        $this->assertDatabaseCount('file_versions', 0);
        Storage::disk('local')->assertMissing($storagePath);
    }

    public function test_files_that_have_not_expired_are_kept(): void
    {
        $user = User::factory()->create();
        $file = $this->storedFile($user, 'reciente.pdf');
        $this->travel(7)->days();
        $this->travel(-1)->minutes();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelExists($file);
        Storage::disk('local')->assertExists($file->currentVersion->storage_path);
    }

    public function test_expired_files_in_the_trash_are_deleted_too(): void
    {
        $user = User::factory()->create();
        $file = $this->storedFile($user, 'borrado.pdf');
        $file->delete();
        $this->travel(7)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertDatabaseMissing('files', ['id' => $file->id]);
    }

    public function test_expired_empty_folders_are_deleted_including_nested_and_trashed_ones(): void
    {
        $user = User::factory()->create();
        $parent = Folder::factory()->for($user)->create(['name' => 'A', 'path' => '/A']);
        $child = Folder::factory()->child($parent)->create(['name' => 'B']);
        $child->delete();
        $this->travel(7)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelMissing($child);
        $this->assertModelMissing($parent);
    }

    public function test_expired_folder_waits_until_its_newer_files_expire(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create(['name' => 'Proyecto', 'path' => '/Proyecto']);
        $this->travel(5)->days();
        $file = $this->storedFile($user, 'nuevo.pdf', $folder);
        $this->travel(3)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelExists($folder);
        $this->assertModelExists($file);

        $this->travel(4)->days();
        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelMissing($file);
        $this->assertModelMissing($folder);
    }

    public function test_expired_folder_waits_for_a_newer_subfolder(): void
    {
        $user = User::factory()->create();
        $parent = Folder::factory()->for($user)->create(['name' => 'Clientes', 'path' => '/Clientes']);
        $this->travel(5)->days();
        $child = Folder::factory()->child($parent)->create(['name' => 'Nuevo']);
        $this->travel(3)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelExists($parent);
        $this->assertModelExists($child);
    }

    public function test_expired_folder_waits_for_a_newer_file_in_the_trash(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->for($user)->create(['name' => 'Fotos', 'path' => '/Fotos']);
        $this->travel(5)->days();
        $this->storedFile($user, 'foto.jpg', $folder)->delete();
        $this->travel(3)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->assertModelExists($folder);
    }

    public function test_deleted_shared_folder_disappears_from_the_recipients_list(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->basic()->create();
        $folder = Folder::factory()->for($owner)->create(['name' => 'Equipo', 'path' => '/Equipo']);
        Share::factory()->create([
            'shareable_type' => Folder::class,
            'shareable_id' => $folder->id,
            'shared_by' => $owner->id,
            'shared_with' => $recipient->id,
        ]);
        $this->travel(7)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->actingAs($recipient)->get(route('drive.shared.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('folders', 0));
    }

    public function test_deleted_shared_file_disappears_from_the_recipients_list(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->basic()->create();
        $file = $this->storedFile($owner, 'compartido.pdf');
        Share::factory()->create([
            'shareable_id' => $file->id,
            'shared_by' => $owner->id,
            'shared_with' => $recipient->id,
        ]);
        File::whereKeyNot($file->id)->forceDelete();
        $this->travel(7)->days();

        $this->artisan('drive:purge-expired')->assertSuccessful();

        $this->actingAs($recipient)->get(route('drive.shared.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('files', 0));
    }

    public function test_expired_items_are_purged_every_hour(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'drive:purge-expired'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }

    protected function storedFile(User $user, string $name, ?Folder $folder = null): File
    {
        $file = File::factory()->for($user)->create([
            'folder_id' => $folder?->id,
            'name' => $name,
            'size' => 5,
        ]);

        $version = FileVersion::factory()->for($file)->create([
            'disk' => 'local',
            'storage_path' => sprintf('drive/%d/%s', $user->id, Str::uuid()->toString()),
            'size' => 5,
            'uploaded_by' => $user->id,
        ]);

        Storage::disk('local')->put($version->storage_path, 'hello');
        $file->update(['current_version_id' => $version->id]);

        return $file;
    }
}
