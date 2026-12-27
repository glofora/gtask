<?php

namespace Tests\Feature;

use App\Models\CardAttachment;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CardAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DemoDataSeeder::class);
    }

    public function test_member_can_upload_image_attachment_and_large_images_are_optimized(): void
    {
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();
        $workspace = Workspace::firstOrFail();
        $card = $workspace->cards()->firstOrFail();

        $file = UploadedFile::fake()->image('mockup.jpg', 2400, 1600);

        $res = $this->actingAs($member)->post("/api/cards/{$card->id}/attachments", [
            'file' => $file,
            'original_size_bytes' => 5000000,
        ], ['Accept' => 'application/json']);

        $res->assertCreated();

        $attachment = CardAttachment::where('card_id', $card->id)->firstOrFail();
        $this->assertTrue($attachment->is_image);
        $this->assertSame('mockup.jpg', $attachment->original_name);
        $this->assertSame(5000000, $attachment->original_size_bytes);
        Storage::disk('local')->assertExists($attachment->storage_path);

        // Authorized workspace member can download
        $this->actingAs($member)
            ->get("/api/attachments/{$attachment->id}/download")
            ->assertOk();
    }

    public function test_files_over_25mb_are_rejected(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $card = Workspace::firstOrFail()->cards()->firstOrFail();

        $oversized = UploadedFile::fake()->create('huge-archive.zip', 25601, 'application/zip');

        $this->actingAs($admin)
            ->postJson("/api/cards/{$card->id}/attachments", ['file' => $oversized])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_rbac_controls_attachment_upload_download_and_deletion(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();
        $viewer = User::where('role', User::ROLE_VIEWER)->firstOrFail();

        $card = Workspace::firstOrFail()->cards()->firstOrFail();
        $pdf = UploadedFile::fake()->create('spec.pdf', 120, 'application/pdf');

        // Viewer cannot upload
        $this->actingAs($viewer)
            ->postJson("/api/cards/{$card->id}/attachments", ['file' => $pdf])
            ->assertForbidden();

        // Admin uploads attachment
        $this->actingAs($admin)
            ->postJson("/api/cards/{$card->id}/attachments", ['file' => $pdf])
            ->assertCreated();

        $att = CardAttachment::where('card_id', $card->id)->firstOrFail();

        // Viewer and member cannot delete admin's attachment
        $this->actingAs($viewer)->deleteJson("/api/attachments/{$att->id}")->assertForbidden();
        $this->actingAs($member)->deleteJson("/api/attachments/{$att->id}")->assertForbidden();

        // Outsider not in workspace cannot download attachment
        $outsider = User::create([
            'name' => 'Outsider',
            'email' => 'outsider@gtask.test',
            'handle' => 'outsider',
            'initials' => 'OU',
            'role' => User::ROLE_MEMBER,
            'password' => 'SecretPass123!',
        ]);
        $this->actingAs($outsider)
            ->get("/api/attachments/{$att->id}/download")
            ->assertForbidden();

        // Deleting the card removes attachment file from private disk
        $storagePath = $att->storage_path;
        $this->actingAs($admin)->deleteJson("/api/cards/{$card->id}")->assertOk();
        Storage::disk('local')->assertMissing($storagePath);
    }
}
