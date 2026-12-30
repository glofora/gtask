<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_clients', function (Blueprint $table) {
            $table->date('paused_on')->nullable();
            $table->date('resumed_on')->nullable();
        });
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->date('ad_paused_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('checklist_items', fn (Blueprint $table) => $table->dropColumn('ad_paused_on'));
        Schema::table('ad_clients', fn (Blueprint $table) => $table->dropColumn(['paused_on', 'resumed_on']));
    }
};
