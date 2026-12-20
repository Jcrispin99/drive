<?php

namespace Tests\Feature\Drive;

use App\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File as TestFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PlanAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_expired_plan_sends_drive_pages_to_the_plan_page(): void
    {
        $user = User::factory()->expired()->create();

        $this->actingAs($user)->get(route('drive.index'))->assertRedirect(route('plan.show'));
    }

    public function test_an_account_without_a_plan_is_sent_to_the_plan_page(): void
    {
        $user = User::factory()->withoutPlan()->create();

        $this->actingAs($user)->get(route('drive.recent.index'))->assertRedirect(route('plan.show'));
    }

    public function test_an_expired_plan_cannot_upload(): void
    {
        Storage::fake('local');
        $user = User::factory()->expired()->create();

        $this->actingAs($user)->postJson(route('drive.upload.store'), [
            'file' => TestFile::create('informe.pdf', 10),
        ])->assertStatus(402)->assertJson(['message' => 'Tu plan terminó. Actívalo para seguir usando tu drive.']);

        $this->assertDatabaseCount('files', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_expired_plan_cannot_change_files(): void
    {
        $user = User::factory()->expired()->create();
        $file = File::factory()->for($user)->create(['name' => 'viejo.pdf']);

        $this->actingAs($user)->patch(route('drive.files.update', $file), ['name' => 'nuevo.pdf'])
            ->assertRedirect(route('plan.show'));

        $this->assertSame('viejo.pdf', $file->refresh()->name);
    }

    public function test_the_plan_page_shows_the_plans_and_how_to_pay(): void
    {
        config(['drive.contact.email' => 'hola@ikoodev.com', 'drive.contact.whatsapp' => '51999888777']);
        $user = User::factory()->expired()->create();

        $this->actingAs($user)->get(route('plan.show'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Plan')
                ->where('trial.days', 7)
                ->where('trial.retentionDays', 7)
                ->where('trial.storageQuota', 2 * 1024 ** 3)
                ->where('basic.monthlyPrice', 10)
                ->where('basic.retentionDays', 30)
                ->where('basic.storageQuota', 10 * 1024 ** 3)
                ->where('basic.maxFileMb', 1024)
                ->where('contact.email', 'hola@ikoodev.com')
                ->where('contact.whatsapp', '51999888777')
                ->where('account.active', false));
    }

    public function test_guests_must_sign_in_to_see_the_plan_page(): void
    {
        $this->get(route('plan.show'))->assertRedirect(route('login'));
    }
}
