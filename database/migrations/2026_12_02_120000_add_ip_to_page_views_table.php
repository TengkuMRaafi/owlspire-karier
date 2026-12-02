<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Alamat IP hanya disimpan untuk pengunjung dari luar Indonesia, supaya admin bisa melihat siapa dan dari mana (ikut terhapus oleh traffic:prune). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->string('ip', 45)->nullable()->after('country');
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->dropColumn('ip');
        });
    }
};
