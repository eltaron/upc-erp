<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 23 — tenant control panel + themed public pages.
 * tenants.theme / profiles.theme: 'upc' | 'eng-nour' | 'modern'
 * (null = default by account type, resolved in App\Saas\SiteTheme).
 * tenants.site_published: tenant admin can unpublish the public site
 * (/site/{slug} + /profile/{slug} then 404; suspended tenants too).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('theme', 30)->nullable();
            $table->boolean('site_published')->default(true);
        });
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('theme', 30)->nullable();
        });

        // Backfill defaults: engineers get the elegant personal theme,
        // companies the UPC corporate theme.
        DB::table('tenants')->where('account_type', 'engineer')->update(['theme' => 'eng-nour']);
        DB::table('tenants')->whereNull('theme')->update(['theme' => 'upc']);
        DB::table('profiles')->where('type', 'engineer')->update(['theme' => 'eng-nour']);
        DB::table('profiles')->whereNull('theme')->update(['theme' => 'upc']);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['theme', 'site_published']);
        });
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('theme');
        });
    }
};
