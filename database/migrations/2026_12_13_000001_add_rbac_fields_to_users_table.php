<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('handle')->unique()->after('name');
            $table->string('initials', 4)->after('handle');
            $table->string('job_title')->nullable()->after('initials');
            $table->string('role')->default('member')->after('job_title');
            $table->string('avatar_color')->default('indigo')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['handle', 'initials', 'job_title', 'role', 'avatar_color']);
        });
    }
};
