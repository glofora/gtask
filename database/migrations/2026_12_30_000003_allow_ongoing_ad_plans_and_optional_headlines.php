<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_clients', fn (Blueprint $table) => $table->date('ends')->nullable()->change());
        Schema::table('ad_posts', fn (Blueprint $table) => $table->string('title')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('ad_clients')->whereNull('ends')->exists()) {
            throw new RuntimeException('Set end dates for ongoing plans before rolling back.');
        }
        DB::table('ad_posts')->whereNull('title')->update(['title' => '']);
        Schema::table('ad_posts', fn (Blueprint $table) => $table->string('title')->nullable(false)->change());
        Schema::table('ad_clients', fn (Blueprint $table) => $table->date('ends')->nullable(false)->change());
    }
};
