<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tambahan statistik traffic: pengunjung datang dari mana (Google, Instagram, WhatsApp, dst.) dan memakai perangkat apa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->string('source', 40)->nullable()->after('country'); // Google, Instagram, WhatsApp, Langsung, atau nama situs asal
            $table->string('device', 10)->nullable()->after('source');  // mobile | tablet | desktop
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->dropColumn(['source', 'device']);
        });
    }
};
