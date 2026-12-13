<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GTaskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_bootstrap_loads_seeded_workspaces_cards_and_users(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $response = $this->actingAs($admin)->getJson('/api/bootstrap');

        $response->assertOk()
            ->assertJsonPath('active_user.handle', 'jibinkr')
            ->assertJsonPath('active_user.role', 'admin')
            ->assertJsonCount(4, 'users')
            ->assertJsonCount(3, 'workspaces');

        $workspaces = $response->json('workspaces');
        $totalCards = collect($workspaces)->sum(fn ($ws) => count($ws['cards']));
        $this->assertSame(6, $totalCards);
    }

    public function test_rbac_viewer_can_comment_but_cannot_mutate_boards_or_cards(): void
    {
        $viewer = User::where('role', User::ROLE_VIEWER)->firstOrFail();
        $this->actingAs($viewer);

        $workspace = Workspace::firstOrFail();
        $list = $workspace->lists()->firstOrFail();
        $card = $workspace->cards()->firstOrFail();

        $this->postJson('/api/workspaces', [
            'name' => 'Unauthorized WS',
            'theme_accent' => 'emerald',
        ])->assertForbidden();

        $this->postJson("/api/workspaces/{$workspace->id}/lists", [
            'name' => 'Unauthorized List',
        ])->assertForbidden();

        $this->postJson('/api/cards', [
            'workspace_id' => $workspace->id,
            'board_list_id' => $list->id,
            'title' => 'Viewer Card',
            'priority' => 'low',
        ])->assertForbidden();

        $this->patchJson("/api/cards/{$card->id}/move", [
            'board_list_id' => $list->id,
        ])->assertForbidden();

        $this->deleteJson("/api/cards/{$card->id}")->assertForbidden();

        // Viewer CAN post review comments
        $this->postJson("/api/cards/{$card->id}/comments", [
            'body' => 'Client review: looks ready for launch.',
        ])->assertCreated();

        $this->assertDatabaseHas('card_comments', [
            'card_id' => $card->id,
            'user_id' => $viewer->id,
            'body' => 'Client review: looks ready for launch.',
        ]);
    }

    public function test_rbac_member_can_create_move_and_check_cards_but_cannot_delete_or_manage_lists(): void
    {
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();
        $this->actingAs($member);

        $workspace = Workspace::where('code', 'UV')->firstOrFail();
        $backlog = $workspace->lists()->where('name', 'Backlog')->firstOrFail();
        $inProgress = $workspace->lists()->where('name', 'In Progress')->firstOrFail();

        $createRes = $this->postJson('/api/cards', [
            'workspace_id' => $workspace->id,
            'board_list_id' => $backlog->id,
            'title' => 'Publish evening reel',
            'description' => 'Prepare captions and audio.',
            'priority' => 'medium',
            'due_date' => '2026-12-16',
            'labels' => ['Social', 'Reel'],
        ])->assertCreated();

        $cardId = $createRes->json('created_card_id');

        $this->patchJson("/api/cards/{$cardId}/move", [
            'board_list_id' => $inProgress->id,
        ])->assertOk();

        $this->assertDatabaseHas('cards', [
            'id' => $cardId,
            'board_list_id' => $inProgress->id,
        ]);

        $this->postJson("/api/cards/{$cardId}/checklists", [
            'title' => 'Export 9:16 video',
        ])->assertCreated();

        $item = ChecklistItem::where('card_id', $cardId)->firstOrFail();
        $this->patchJson("/api/checklists/{$item->id}", ['is_completed' => true])->assertOk();
        $this->assertTrue($item->fresh()->is_completed);

        $this->deleteJson("/api/cards/{$cardId}")->assertForbidden();
        $this->postJson("/api/workspaces/{$workspace->id}/lists", ['name' => 'Blocked List'])->assertForbidden();
        $this->patchJson("/api/users/{$member->id}/role", ['role' => User::ROLE_ADMIN])->assertForbidden();
    }

    public function test_rbac_manager_cannot_alter_admin_roles_or_delete_workspaces(): void
    {
        $manager = User::where('role', User::ROLE_MANAGER)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $member = User::where('role', User::ROLE_MEMBER)->firstOrFail();

        $this->actingAs($manager);
        $workspace = Workspace::firstOrFail();

        $this->deleteJson("/api/workspaces/{$workspace->id}")->assertForbidden();
        $this->patchJson("/api/users/{$admin->id}/role", ['role' => User::ROLE_MEMBER])->assertForbidden();
        $this->patchJson("/api/users/{$member->id}/role", ['role' => User::ROLE_ADMIN])->assertForbidden();

        $this->patchJson("/api/users/{$member->id}/role", ['role' => User::ROLE_VIEWER])->assertOk();
        $this->assertSame(User::ROLE_VIEWER, $member->fresh()->role);

        $this->postJson("/api/workspaces/{$workspace->id}/lists", ['name' => 'Approved'])->assertCreated();
    }

    public function test_admin_can_create_edit_and_delete_workspace_and_export_import_reset(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->actingAs($admin);

        $wsRes = $this->postJson('/api/workspaces', [
            'name' => 'Phoenix Client Launch',
            'description' => 'Launch tracking',
            'theme_accent' => 'sky',
            'member_ids' => [$admin->id],
        ])->assertCreated();

        $wsId = $wsRes->json('created_workspace_id');
        $this->assertDatabaseHas('workspaces', ['id' => $wsId, 'code' => 'PC']);

        $this->putJson("/api/workspaces/{$wsId}", [
            'name' => 'Phoenix Launch Hub',
            'code' => 'PHX',
            'description' => 'Updated scope',
            'theme_accent' => 'amber',
            'member_ids' => [$admin->id],
        ])->assertOk();

        $this->assertDatabaseHas('workspaces', ['id' => $wsId, 'code' => 'PHX', 'theme_accent' => 'amber']);

        $exportRes = $this->get('/api/export')->assertOk();
        $exported = json_decode($exportRes->getContent(), true);
        $this->assertSame('gTask', $exported['app']);
        $this->assertCount(4, $exported['workspaces']);

        $this->deleteJson("/api/workspaces/{$wsId}")->assertOk();
        $this->assertDatabaseMissing('workspaces', ['id' => $wsId]);

        // In production (demo_mode=false), reset-demo is forbidden
        config(['gtask.demo_mode' => false]);
        $this->postJson('/api/reset-demo')->assertForbidden();

        // When demo_mode=true, admin can reset demo data
        config(['gtask.demo_mode' => true]);
        $resetRes = $this->postJson('/api/reset-demo')->assertOk();
        $resetRes->assertJsonCount(3, 'state.workspaces');

        $importRes = $this->postJson('/api/import', $exported)->assertOk();
        $importRes->assertJsonCount(4, 'state.workspaces');
    }
}
