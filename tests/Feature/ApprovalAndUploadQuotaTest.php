<?php

namespace Tests\Feature;

use App\Mail\AdminApprovalRequestMail;
use App\Mail\OtpVerificationMail;
use App\Mail\UploadLimitExtensionRequestMail;
use App\Models\CardAttachment;
use App\Models\UploadLimitRequest;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalAndUploadQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_admin_registration_sends_approval_email_and_shows_waiting_dashboard_until_approved(): void
    {
        Mail::fake();
        config([
            'gtask.allow_registration' => true,
            'gtask.approval_email' => 'owner@glofora.com',
        ]);

        $this->post('/register', [
            'name' => 'Primary Admin',
            'email' => 'admin1@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect('/verify-otp');

        $otpCode = null;
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$otpCode): bool {
            $otpCode = $mail->code;

            return $mail->hasTo('admin1@example.com');
        });
        $this->assertNotNull($otpCode);

        $this->post('/verify-otp', ['code' => $otpCode])->assertRedirect('/');
        $this->assertAuthenticated();

        $admin = User::where('email', 'admin1@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertFalse($admin->is_approved);
        $this->assertNull($admin->approved_at);

        $approveUrl = null;
        Mail::assertSent(AdminApprovalRequestMail::class, function (AdminApprovalRequestMail $mail) use (&$approveUrl, $admin): bool {
            $approveUrl = $mail->approveUrl;

            return $mail->hasTo('owner@glofora.com') && $mail->adminUser->id === $admin->id;
        });
        $this->assertNotNull($approveUrl);

        // Waiting for approval is shown on the dashboard and API mutations/reads are blocked
        $this->get('/')
            ->assertOk()
            ->assertSee('Waiting for Approval')
            ->assertSee('Your admin account is pending approval');

        $this->getJson('/api/bootstrap')
            ->assertForbidden()
            ->assertJsonPath('pending_approval', true);

        // Unsigned/tampered approval URL is rejected
        $this->get(route('approvals.admin.approve', ['user' => $admin->id]))
            ->assertForbidden();

        // Clicking the signed approval URL approves the admin
        $this->get($approveUrl)
            ->assertOk()
            ->assertSee('Admin Account Approved');

        $admin->refresh();
        $this->assertTrue($admin->is_approved);
        $this->assertNotNull($admin->approved_at);

        // Dashboard and API now load normally on next request (refresh authenticated user)
        $this->actingAs($admin->fresh())
            ->get('/')
            ->assertOk()
            ->assertDontSee('Your admin account is pending approval');

        $this->actingAs($admin->fresh())
            ->getJson('/api/bootstrap')
            ->assertOk();
    }

    public function test_subsequent_user_registration_auto_logs_into_dashboard_without_waiting_for_approval(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);
        config([
            'gtask.allow_registration' => true,
            'gtask.approval_email' => 'owner@glofora.com',
        ]);

        $this->post('/register', [
            'name' => 'Second Member',
            'email' => 'member2@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect('/verify-otp');

        $otpCode = null;
        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$otpCode): bool {
            $otpCode = $mail->code;

            return $mail->hasTo('member2@example.com');
        });

        $this->post('/verify-otp', ['code' => $otpCode])->assertRedirect('/');

        Mail::assertNotSent(AdminApprovalRequestMail::class);

        $member = User::where('email', 'member2@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_MEMBER, $member->role);
        $this->assertTrue($member->is_approved);

        $this->getJson('/api/bootstrap')->assertOk();
    }

    public function test_daily_upload_limit_blocks_excess_uploads_and_supports_one_click_extension_approval(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->seed(DemoDataSeeder::class);

        config([
            'gtask.daily_upload_limit_mb' => 100,
            'gtask.request_email' => 'storage@glofora.com',
        ]);

        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();
        $otherUser = User::where('role', User::ROLE_MANAGER)->firstOrFail();
        $card = Workspace::firstOrFail()->cards()->firstOrFail();

        // Simulate 95 MB already uploaded today by this member
        CardAttachment::create([
            'card_id' => $card->id,
            'user_id' => $member->id,
            'original_name' => 'existing-95mb.zip',
            'storage_path' => 'attachments/card_1/existing.zip',
            'mime_type' => 'application/zip',
            'size_bytes' => 95 * 1024 * 1024,
            'original_size_bytes' => 95 * 1024 * 1024,
            'is_image' => false,
        ]);

        // 10 MB upload would exceed 100 MB daily quota -> returns 429 limit_reached
        $tenMbFile = UploadedFile::fake()->create('extra-10mb.pdf', 10240, 'application/pdf');
        $this->actingAs($member)
            ->postJson("/api/cards/{$card->id}/attachments", ['file' => $tenMbFile])
            ->assertStatus(429)
            ->assertJsonPath('limit_reached', true)
            ->assertJsonPath('quota.limit_mb', 100);

        // Another user still has their own 100 MB daily quota
        $this->actingAs($otherUser)
            ->postJson("/api/cards/{$card->id}/attachments", ['file' => UploadedFile::fake()->create('manager-10mb.pdf', 10240, 'application/pdf')])
            ->assertCreated();

        // Member sends a limit extension request
        $this->actingAs($member)
            ->postJson('/api/upload-limit/request', [
                'requested_limit_mb' => 250,
                'reason' => 'Uploading client video assets today.',
            ])
            ->assertOk();

        $approveUrl = null;
        Mail::assertSent(UploadLimitExtensionRequestMail::class, function (UploadLimitExtensionRequestMail $mail) use (&$approveUrl, $member): bool {
            $approveUrl = $mail->approveUrl;

            return $mail->hasTo('storage@glofora.com')
                && $mail->requester->id === $member->id
                && $mail->requestedLimitMb === 250;
        });
        $this->assertNotNull($approveUrl);

        // Cooldown prevents spamming duplicate extension emails immediately
        $this->actingAs($member)
            ->postJson('/api/upload-limit/request', ['requested_limit_mb' => 250])
            ->assertStatus(429);

        // Admin clicks the signed approval link in email
        $this->get($approveUrl)
            ->assertOk()
            ->assertSee('Daily Upload Limit Extended')
            ->assertSee('250 MB/day');

        $this->assertSame(250, $member->fresh()->daily_upload_limit_mb);

        // Previously blocked 10 MB upload now succeeds on subsequent request
        $this->actingAs($member->fresh())
            ->postJson("/api/cards/{$card->id}/attachments", ['file' => $tenMbFile])
            ->assertCreated();

        $this->assertDatabaseHas('upload_limit_requests', [
            'user_id' => $member->id,
            'requested_limit_mb' => 250,
            'status' => UploadLimitRequest::STATUS_APPROVED,
            'approved_limit_mb' => 250,
        ]);
    }

    public function test_configured_operator_email_can_manage_approvals_limit_requests_and_client_limits_in_portal(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $operator = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();

        config([
            'gtask.account_approval_email' => $operator->email,
            'gtask.upload_limit_request_email' => $operator->email,
            'gtask.approval_email' => $operator->email,
            'gtask.request_email' => $operator->email,
        ]);

        // Non-operator user does not get governance access
        $this->actingAs($member)
            ->getJson('/api/bootstrap')
            ->assertOk()
            ->assertJsonPath('is_platform_operator', false)
            ->assertJsonPath('governance', null);

        $this->actingAs($member)
            ->getJson('/api/governance')
            ->assertForbidden();

        // Pending account and pending upload limit request
        $pendingUser = User::create([
            'name' => 'Pending Client',
            'email' => 'pending-client@example.com',
            'handle' => 'pendingclient',
            'initials' => 'PC',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'is_approved' => false,
            'approved_at' => null,
            'password' => 'SecretPass123!',
        ]);

        $limitRequest = UploadLimitRequest::create([
            'user_id' => $member->id,
            'current_limit_mb' => 100,
            'requested_limit_mb' => 300,
            'used_bytes_at_request' => 98 * 1024 * 1024,
            'reason' => 'Need extra space for video files.',
            'status' => UploadLimitRequest::STATUS_PENDING,
        ]);

        // Operator gets governance state in bootstrap & dashboard UI
        $this->actingAs($operator)
            ->getJson('/api/bootstrap')
            ->assertOk()
            ->assertJsonPath('is_platform_operator', true)
            ->assertJsonPath('governance.pending_accounts_count', 1)
            ->assertJsonPath('governance.pending_limit_requests_count', 1);

        // Operator approves pending account
        $this->actingAs($operator)
            ->postJson("/api/governance/accounts/{$pendingUser->id}/approve")
            ->assertOk();
        $this->assertTrue($pendingUser->fresh()->is_approved);

        // Operator approves limit request with custom 400 MB/day
        $this->actingAs($operator)
            ->postJson("/api/governance/limit-requests/{$limitRequest->id}/approve", [
                'approved_limit_mb' => 400,
            ])
            ->assertOk();

        $this->assertSame(400, $member->fresh()->daily_upload_limit_mb);
        $this->assertSame(UploadLimitRequest::STATUS_APPROVED, $limitRequest->fresh()->status);

        // Operator directly extends client's daily upload limit to 600 MB/day
        $this->actingAs($operator)
            ->patchJson("/api/governance/clients/{$pendingUser->id}/upload-limit", [
                'daily_upload_limit_mb' => 600,
            ])
            ->assertOk();

        $this->assertSame(600, $pendingUser->fresh()->daily_upload_limit_mb);

        // Contact Us & WhatsApp links render on login & dashboard
        $this->actingAs($operator)
            ->get('/')
            ->assertOk()
            ->assertSee('https://glofora.com/contact-us.php')
            ->assertSee('+91 6282 152 002')
            ->assertSee('Limits &amp; Approvals', false);
    }
}
