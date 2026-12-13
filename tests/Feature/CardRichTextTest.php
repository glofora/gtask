<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardRichTextTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_description_preserves_rich_text_and_sanitizes_xss(): void
    {
        $this->seed(DemoDataSeeder::class);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $workspace = Workspace::firstOrFail();
        $list = $workspace->lists()->firstOrFail();

        $dirtyHtml = '<h2>Scope</h2><p><strong>Launch</strong> checklist</p>'
            .'<ul><li>Item 1</li></ul>'
            .'<a href="https://glofora.com" onclick="alert(1)">Docs</a>'
            .'<a href="javascript:alert(2)">BadLink</a>'
            .'<script>alert("xss")</script>'
            .'<iframe src="https://evil.example"></iframe>';

        $res = $this->actingAs($admin)->postJson('/api/cards', [
            'workspace_id' => $workspace->id,
            'board_list_id' => $list->id,
            'title' => 'Rich Text Task',
            'description' => $dirtyHtml,
            'priority' => 'high',
        ])->assertCreated();

        $card = Card::findOrFail($res->json('created_card_id'));

        $this->assertStringContainsString('<h2>Scope</h2>', $card->description);
        $this->assertStringContainsString('<strong>Launch</strong>', $card->description);
        $this->assertStringContainsString('<ul><li>Item 1</li></ul>', $card->description);
        $this->assertStringContainsString('href="https://glofora.com"', $card->description);
        $this->assertStringContainsString('rel="noopener noreferrer"', $card->description);
        $this->assertStringNotContainsString('<script', $card->description);
        $this->assertStringNotContainsString('<iframe', $card->description);
        $this->assertStringNotContainsString('onclick', $card->description);
        $this->assertStringNotContainsString('javascript:', $card->description);
    }
}
