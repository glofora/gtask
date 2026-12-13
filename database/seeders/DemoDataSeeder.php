<?php

namespace Database\Seeders;

use App\Models\BoardList;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\ChecklistItem;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            CardComment::query()->delete();
            ChecklistItem::query()->delete();
            DB::table('card_user')->delete();
            Card::query()->delete();
            BoardList::query()->delete();
            DB::table('workspace_user')->delete();
            Workspace::query()->delete();
            User::query()->delete();

            $rawPassword = (string) (config('gtask.seed_password') ?: Str::random(24));
            $password = Hash::make($rawPassword);

            $jibin = User::create([
                'name' => 'Jibin KR',
                'handle' => 'jibinkr',
                'initials' => 'JK',
                'job_title' => 'Founder & Lead Architect',
                'role' => User::ROLE_ADMIN,
                'avatar_color' => 'indigo',
                'email' => (string) config('gtask.seed_admin_email', 'jibin@gtask.test'),
                'password' => $password,
            ]);

            $anoop = User::create([
                'name' => 'Anoop Keechery',
                'handle' => 'anoopk',
                'initials' => 'AK',
                'job_title' => 'Operations & Editorial Lead',
                'role' => User::ROLE_MANAGER,
                'avatar_color' => 'emerald',
                'email' => 'anoop@gtask.test',
                'password' => $password,
            ]);

            $editorial = User::create([
                'name' => 'Editorial & Marketing Team',
                'handle' => 'uaevartha',
                'initials' => 'E&',
                'job_title' => 'Newsroom & Social Growth',
                'role' => User::ROLE_MEMBER,
                'avatar_color' => 'amber',
                'email' => 'editorial@gtask.test',
                'password' => $password,
            ]);

            $client = User::create([
                'name' => 'Client Guest',
                'handle' => 'phoenix_client',
                'initials' => 'CG',
                'job_title' => 'External Stakeholder',
                'role' => User::ROLE_VIEWER,
                'avatar_color' => 'rose',
                'email' => 'client@gtask.test',
                'password' => $password,
            ]);

            $allUsers = [$jibin->id, $anoop->id, $editorial->id, $client->id];

            // Workspace 1: UV
            $uv = Workspace::create([
                'code' => 'UV',
                'name' => 'UAE Vartha & News Middle East',
                'description' => 'Editorial desk, @uaevartha social growth, Next.js frontend migration & ad schedules',
                'theme_accent' => 'emerald',
                'position' => 1,
            ]);
            $uv->members()->sync($allUsers);

            $uvBacklog = $uv->lists()->create(['name' => 'Backlog', 'position' => 1]);
            $uvInProgress = $uv->lists()->create(['name' => 'In Progress', 'position' => 2]);
            $uvEditorialReview = $uv->lists()->create(['name' => 'Editorial Review', 'position' => 3]);
            $uv->lists()->create(['name' => 'Published', 'position' => 4]);

            // Workspace 2: GL
            $gl = Workspace::create([
                'code' => 'GL',
                'name' => 'Glofora Client Projects',
                'description' => 'Client web portals, Laravel PDF engines & Hostinger VPS deployments',
                'theme_accent' => 'indigo',
                'position' => 2,
            ]);
            $gl->members()->sync($allUsers);

            $gl->lists()->create(['name' => 'Backlog', 'position' => 1]);
            $glInProgress = $gl->lists()->create(['name' => 'In Progress', 'position' => 2]);
            $glClientQa = $gl->lists()->create(['name' => 'Client QA', 'position' => 3]);
            $gl->lists()->create(['name' => 'Deployed', 'position' => 4]);

            // Workspace 3: OP
            $op = Workspace::create([
                'code' => 'OP',
                'name' => 'Internal Operations',
                'description' => 'Meta Business Portfolio security, team SOPs & infrastructure audits',
                'theme_accent' => 'violet',
                'position' => 3,
            ]);
            $op->members()->sync($allUsers);

            $op->lists()->create(['name' => 'To Do', 'position' => 1]);
            $opInProgress = $op->lists()->create(['name' => 'In Progress', 'position' => 2]);
            $op->lists()->create(['name' => 'Completed', 'position' => 3]);

            $now = Carbon::now();

            // Card 1
            $card1 = Card::create([
                'workspace_id' => $uv->id,
                'board_list_id' => $uvBacklog->id,
                'title' => 'Q1 Client Ad Campaign Inventory & Sponsor Slots',
                'description' => 'Map header leaderboard and in-article native sponsor slots across UAE Vartha & News Middle East.',
                'priority' => 'low',
                'due_date' => '2026-12-17',
                'labels' => ['AdOps', 'Revenue'],
                'position' => 1,
            ]);
            $card1->assignees()->sync([$anoop->id]);

            // Card 2
            $card2 = Card::create([
                'workspace_id' => $uv->id,
                'board_list_id' => $uvInProgress->id,
                'title' => 'Next.js Frontend Migration & Malayalam Webfont Optimization',
                'description' => 'Migrate high-traffic UAE Vartha article templates to Next.js App Router with edge caching and sub-second LCP on mobile.',
                'priority' => 'high',
                'due_date' => '2026-12-13',
                'labels' => ['Next.js', 'Core Web Vitals', 'Frontend'],
                'position' => 1,
            ]);
            $card2->assignees()->sync([$jibin->id, $editorial->id]);
            $card2->checklistItems()->createMany([
                ['title' => 'Configure ISR caching for breaking news routes', 'is_completed' => true, 'position' => 1],
                ['title' => 'Optimize Noto Sans Malayalam variable font subsets', 'is_completed' => true, 'position' => 2],
                ['title' => 'Verify Google News XML sitemap schema', 'is_completed' => false, 'position' => 3],
            ]);
            CardComment::create([
                'card_id' => $card2->id,
                'user_id' => $jibin->id,
                'body' => 'Staging build is live. LCP dropped from 3.4s to 1.2s on 4G throttling.',
                'created_at' => $now->copy()->subHours(2),
                'updated_at' => $now->copy()->subHours(2),
            ]);
            CardComment::create([
                'card_id' => $card2->id,
                'user_id' => $anoop->id,
                'body' => '@Jibin Awesome! Let us verify ad slot placements before DNS cutover.',
                'created_at' => $now->copy()->subHour(),
                'updated_at' => $now->copy()->subHour(),
            ]);

            // Card 3
            $card3 = Card::create([
                'workspace_id' => $uv->id,
                'board_list_id' => $uvEditorialReview->id,
                'title' => '@uaevartha Daily Reel & GCC Market Digest Schedule',
                'description' => 'Coordinate 3 daily Instagram/Facebook reels and bilingual News Middle East evening summaries.',
                'priority' => 'medium',
                'due_date' => '2026-12-14',
                'labels' => ['@uaevartha', 'Social Growth', 'Editorial'],
                'position' => 1,
            ]);
            $card3->assignees()->sync([$anoop->id, $editorial->id]);
            $card3->checklistItems()->createMany([
                ['title' => 'Finalize Dubai RTA & aviation update templates', 'is_completed' => true, 'position' => 1],
                ['title' => 'Schedule sponsored banner slots for weekend edition', 'is_completed' => false, 'position' => 2],
            ]);
            CardComment::create([
                'card_id' => $card3->id,
                'user_id' => $editorial->id,
                'body' => 'Uploaded 5 reel templates to shared drive for @Anoop review.',
                'created_at' => $now->copy()->subHours(3),
                'updated_at' => $now->copy()->subHours(3),
            ]);

            // Card 4
            $card4 = Card::create([
                'workspace_id' => $gl->id,
                'board_list_id' => $glInProgress->id,
                'title' => 'Laravel Document & Letterhead Generator System',
                'description' => 'Build automated PDF letterhead generator with QR verification, digital signatures, and role-based approval logs.',
                'priority' => 'high',
                'due_date' => '2026-12-15',
                'labels' => ['Laravel', 'PDF Engine', 'Glofora'],
                'position' => 1,
            ]);
            $card4->assignees()->sync([$jibin->id]);
            $card4->checklistItems()->createMany([
                ['title' => 'Implement DomPDF custom header/footer margins', 'is_completed' => true, 'position' => 1],
                ['title' => 'Add dynamic QR verification hash per document', 'is_completed' => false, 'position' => 2],
            ]);
            CardComment::create([
                'card_id' => $card4->id,
                'user_id' => $client->id,
                'body' => 'Can we ensure the official stamp aligns bottom-right on multi-page letters?',
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay(),
            ]);
            CardComment::create([
                'card_id' => $card4->id,
                'user_id' => $jibin->id,
                'body' => '@Client Guest Yes, locked the stamp anchor to the final page footer block.',
                'created_at' => $now->copy()->subMinutes(45),
                'updated_at' => $now->copy()->subMinutes(45),
            ]);

            // Card 5
            $card5 = Card::create([
                'workspace_id' => $gl->id,
                'board_list_id' => $glClientQa->id,
                'title' => 'Phoenix Mindrise Website & Hostinger VPS Deployment',
                'description' => 'Complete responsive QA for Phoenix Mindrise coaching portal and configure SSL + automated backups on Hostinger.',
                'priority' => 'high',
                'due_date' => '2026-12-13',
                'labels' => ['Phoenix Mindrise', 'Hostinger', 'Launch'],
                'position' => 1,
            ]);
            $card5->assignees()->sync([$jibin->id, $anoop->id]);
            $card5->checklistItems()->createMany([
                ['title' => 'Point nameservers & force HTTPS redirect', 'is_completed' => true, 'position' => 1],
                ['title' => 'Test booking inquiry SMTP delivery', 'is_completed' => true, 'position' => 2],
            ]);
            CardComment::create([
                'card_id' => $card5->id,
                'user_id' => $client->id,
                'body' => 'Hero section and mobile booking flow look super clean!',
                'created_at' => $now->copy()->subHours(4),
                'updated_at' => $now->copy()->subHours(4),
            ]);

            // Card 6
            $card6 = Card::create([
                'workspace_id' => $op->id,
                'board_list_id' => $opInProgress->id,
                'title' => 'Meta Business Portfolio 2FA & Partner Access Audit',
                'description' => 'Enforce hardware/authenticator 2FA across all editorial pages and revoke legacy agency ad account tokens.',
                'priority' => 'high',
                'due_date' => '2026-12-14',
                'labels' => ['Security', 'Meta Business'],
                'position' => 1,
            ]);
            $card6->assignees()->sync([$jibin->id, $anoop->id]);
            $card6->checklistItems()->createMany([
                ['title' => 'Verify domain ownership in Meta Business Suite', 'is_completed' => true, 'position' => 1],
                ['title' => 'Audit admin permissions for @uaevartha page', 'is_completed' => false, 'position' => 2],
            ]);
        });
    }
}
