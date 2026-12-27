<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_authenticated_admin_sees_gtask_workspace(): void
    {
        $this->seed(DemoDataSeeder::class);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $response = $this->actingAs($admin)->get('/');

        $response->assertStatus(200);
        $response->assertSee('gTask');
        $response->assertSee('href="https://github.com/glofora/gtask"', false);
        $response->assertSee('UAE Vartha');
        $response->assertSee('Share on WhatsApp');
        $response->assertSee('setBoardMode');
    }
}
