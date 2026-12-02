<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catatan kunjungan halaman publik: dasar statistik traffic (hari + jam), klik per profesi, dan kota/kabupaten di dashboard admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->timestamp('visited_at')->index();
            $table->string('path', 190);
            $table->unsignedBigInteger('career_id')->nullable(); // terisi hanya di halaman detail karier (dihitung sebagai "klik" profesi)
            $table->string('visitor', 40);                       // hash IP + browser, bukan IP asli
            $table->string('city', 80)->nullable();              // hasil perkiraan dari alamat IP
            $table->string('region', 80)->nullable();
            $table->string('country', 2)->nullable();

            $table->index(['career_id', 'visited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
