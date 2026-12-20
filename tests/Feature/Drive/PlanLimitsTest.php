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
use RuntimeException;
use Tests\TestCase;

class PlanLimitsTest extends TestCase
{
    use RefreshDatabase;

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
