<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-plan trial length, editable from Platform Admin (was config-only). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('plans', 'trial_days')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->unsignedInteger('trial_days')->default(14);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('plans', 'trial_days')) {
            Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('trial_days'));
        }
    }
};
