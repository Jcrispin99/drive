<?php

namespace Tests\Feature\Drive;

use App\Models\File;
use App\Models\FileVersion;
use App\Models\Folder;
use App\Models\Share;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File as TestFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\TestCase;

class PlanLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected const int GB = 1024 * 1024 * 1024;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->freezeSecond();
    }

    public function test_basic_accounts_keep_uploads_for_thirty_days(): void
    {
        $user = User::factory()->basic()->create();

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('informe.pdf', 10, 'application/pdf'),
        ])->assertOk();

        $this->assertEquals(now()->addDays(30), File::firstOrFail()->expires_at);
    }

    public function test_basic_accounts_keep_new_folders_for_thirty_days(): void
    {
        $user = User::factory()->basic()->create();

        $this->actingAs($user)->post(route('drive.folders.store'), ['name' => 'Docs'])->assertRedirect();

        $this->assertEquals(now()->addDays(30), Folder::firstOrFail()->expires_at);
    }

    public function test_a_new_version_follows_the_owners_plan_not_the_uploaders(): void
    {
        $owner = User::factory()->basic()->create();
        $editor = User::factory()->create();
        $file = $this->storedFile($owner);
        Share::factory()->canEdit()->create([
            'shareable_id' => $file->id,
            'shared_by' => $owner->id,
            'shared_with' => $editor->id,
        ]);
        $this->travel(5)->days();

        $this->actingAs($editor)->post(route('drive.files.versions.store', $file), [
            'file' => TestFile::create('plan.docx', 10),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(now()->addDays(30), $file->refresh()->expires_at);
    }

    public function test_accounts_without_a_plan_get_the_trial_retention(): void
    {
        $folder = Folder::factory()->for(User::factory()->withoutPlan())->create();

        $this->assertEquals(now()->addDays(7), $folder->expires_at);
    }

    public function test_basic_items_are_not_created_without_a_retention_period(): void
    {
        config(['drive.basic.retention_days' => null]);

        $this->expectException(RuntimeException::class);

        Folder::factory()->for(User::factory()->basic())->create();
    }

    public function test_rollout_keeps_what_basic_accounts_already_have_for_thirty_days(): void
    {
        $basic = User::factory()->basic()->create();
        $trial = User::factory()->create();
        $soonFile = File::factory()->for($basic)->create(['expires_at' => now()->addDays(2)]);
        $trashedFile = File::factory()->for($basic)->create(['expires_at' => now()->addDays(2)]);
        $trashedFile->delete();
        $laterFile = File::factory()->for($basic)->create(['expires_at' => now()->addDays(40)]);
        $folder = Folder::factory()->for($basic)->create(['expires_at' => now()->addDays(2)]);
        $trialFile = File::factory()->for($trial)->create(['expires_at' => now()->addDays(2)]);
        $trialFolder = Folder::factory()->for($trial)->create(['expires_at' => now()->addDays(2)]);

        $this->runRolloutMigration();

        $this->assertEquals(now()->addDays(30), $soonFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(30), $trashedFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(40), $laterFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(30), $folder->refresh()->expires_at);
        $this->assertEquals(now()->addDays(2), $trialFile->refresh()->expires_at);
        $this->assertEquals(now()->addDays(2), $trialFolder->refresh()->expires_at);
    }

    public function test_rollout_refuses_to_run_without_a_basic_retention_period(): void
    {
        config(['drive.basic.retention_days' => null]);

        $this->expectException(RuntimeException::class);

        $this->runRolloutMigration();
    }

    public function test_an_upload_that_does_not_fit_in_the_trial_space_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->fillSpace($user, 2 * self::GB - 5 * 1024);

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('video.mp4', 10),
            'relative_path' => 'Vacaciones/video.mp4',
        ])->assertUnprocessable()->assertJsonValidationErrors(['file' => 'No queda espacio']);

        $this->assertDatabaseCount('files', 1);
        $this->assertDatabaseCount('folders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_upload_that_fills_the_trial_space_exactly_is_accepted(): void
    {
        $user = User::factory()->create();
        $this->fillSpace($user, 2 * self::GB - 10 * 1024);

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('foto.jpg', 10),
        ])->assertOk();
    }

    public function test_basic_accounts_have_ten_gigabytes(): void
    {
        $user = User::factory()->basic()->create();
        $this->fillSpace($user, 10 * self::GB - 10 * 1024);

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('cabe.jpg', 10),
        ])->assertOk();

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('sobra.jpg', 1),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_old_versions_and_the_trash_count_as_used_space(): void
    {
        $user = User::factory()->create();
        $file = $this->fillSpace($user, self::GB);
        FileVersion::factory()->for($file)->create(['version' => 2, 'size' => self::GB - 5 * 1024]);
        $file->delete();

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('foto.jpg', 10),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_other_accounts_do_not_use_your_space(): void
    {
        $user = User::factory()->create();
        $this->fillSpace(User::factory()->create(), 2 * self::GB);

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('foto.jpg', 10),
        ])->assertOk();
    }

    public function test_a_new_version_needs_room_in_the_owners_space(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->basic()->create();
        $file = $this->storedFile($owner);
        Share::factory()->canEdit()->create([
            'shareable_id' => $file->id,
            'shared_by' => $owner->id,
            'shared_with' => $editor->id,
        ]);
        $this->fillSpace($owner, 2 * self::GB - 5 - 5 * 1024);

        $this->actingAs($editor)->post(route('drive.files.versions.store', $file), [
            'file' => TestFile::create('plan.docx', 10),
        ])->assertSessionHasErrors('file');

        $this->assertStringStartsWith('No queda espacio', session('errors')->first('file'));
        $this->assertSame(1, $file->versions()->count());
    }

    public function test_accounts_without_a_plan_have_no_space(): void
    {
        $this->assertFalse(User::factory()->withoutPlan()->create()->hasRoomFor(1));
    }

    public function test_pages_show_the_used_and_available_space(): void
    {
        $user = User::factory()->create();
        $this->fillSpace($user, 512 * 1024 * 1024);

        $this->actingAs($user)->get(route('drive.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('account.storageUsed', 512 * 1024 * 1024)
                ->where('account.storageQuota', 2 * self::GB));
    }

    protected function fillSpace(User $user, int $bytes): File
    {
        $file = File::factory()->for($user)->create(['size' => $bytes]);
        FileVersion::factory()->for($file)->create(['size' => $bytes, 'uploaded_by' => $user->id]);

        return $file;
    }

    protected function runRolloutMigration(): void
    {
        $migration = require database_path('migrations/2026_12_20_051702_extend_retention_for_basic_accounts.php');
        $migration->up();
    }

    protected function storedFile(User $user): File
    {
        $file = File::factory()->for($user)->create(['name' => 'plan.docx', 'size' => 5]);
        $version = FileVersion::factory()->for($file)->create([
            'disk' => 'local',
            'storage_path' => 'drive/'.$user->id.'/plan',
            'size' => 5,
            'uploaded_by' => $user->id,
        ]);
        Storage::disk('local')->put($version->storage_path, 'hello');
        $file->update(['current_version_id' => $version->id]);

        return $file;
    }
}
