<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $t) {
            $t->json('ad_settings')->nullable();
        });
        Schema::create('ad_clients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('contact')->nullable();
            $t->string('plan');
            $t->date('starts');
            $t->date('ends');
            $t->json('targets');
            $t->json('creatives');
            $t->boolean('active')->default(true);
            $t->unsignedInteger('revision')->default(0);
            $t->timestamps();
        });
        Schema::create('ad_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ad_client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->dateTime('published_at')->index();
            $t->json('links');
            $t->string('poster')->nullable();
            $t->string('creative')->nullable();
            $t->timestamps();
        });
        Schema::table('cards', function (Blueprint $t) {
            $t->date('ad_day')->nullable();
            $t->unique(['workspace_id', 'ad_day']);
        });
        Schema::table('checklist_items', function (Blueprint $t) {
            $t->foreignId('ad_client_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('ad_channel')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('checklist_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('ad_client_id');
            $t->dropColumn('ad_channel');
        });
        Schema::table('cards', function (Blueprint $t) {
            $t->dropUnique(['workspace_id', 'ad_day']);
            $t->dropColumn('ad_day');
        });
        Schema::dropIfExists('ad_posts');
        Schema::dropIfExists('ad_clients');
        Schema::table('workspaces', fn (Blueprint $t) => $t->dropColumn('ad_settings'));
    }
};
