<?php

namespace Tests\Feature;

use App\Models\CardComment;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardDiscussionThreadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_users_including_viewers_can_reply_to_comments_in_threads(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $viewer = User::where('role', User::ROLE_VIEWER)->firstOrFail();

        $card = Workspace::firstOrFail()->cards()->firstOrFail();

        // Admin posts top-level comment
        $this->actingAs($admin)->postJson("/api/cards/{$card->id}/comments", [
            'body' => 'Top level thread starter',
        ])->assertCreated();

        $parent = CardComment::where('card_id', $card->id)
            ->where('body', 'Top level thread starter')
            ->firstOrFail();

        // Viewer replies to the comment
        $replyRes = $this->actingAs($viewer)->postJson("/api/cards/{$card->id}/comments", [
            'body' => 'Client reply inside thread',
            'parent_id' => $parent->id,
        ])->assertCreated();

        $reply = CardComment::where('parent_id', $parent->id)->firstOrFail();
        $this->assertSame($viewer->id, $reply->user_id);

        // Replying to a reply attaches to root parent comment
        $this->actingAs($admin)->postJson("/api/cards/{$card->id}/comments", [
            'body' => 'Follow-up reply',
            'parent_id' => $reply->id,
        ])->assertCreated();

        $followUp = CardComment::where('body', 'Follow-up reply')->firstOrFail();
        $this->assertSame($parent->id, $followUp->parent_id);

        // Bootstrap serializes nested replies and total count
        $bootstrap = $this->actingAs($admin)->getJson('/api/bootstrap')->assertOk();
        $serializedCard = collect($bootstrap->json('workspaces.0.cards'))
            ->firstWhere('id', $card->id);

        $serializedThread = collect($serializedCard['comments'])->firstWhere('id', $parent->id);
        $this->assertCount(2, $serializedThread['replies']);
        $this->assertSame('Client reply inside thread', $serializedThread['replies'][0]['body']);

        // Deleting parent deletes its replies via cascade
        $this->actingAs($admin)->deleteJson("/api/comments/{$parent->id}")->assertOk();
        $this->assertDatabaseMissing('card_comments', ['id' => $reply->id]);
        $this->assertDatabaseMissing('card_comments', ['id' => $followUp->id]);
    }
}
