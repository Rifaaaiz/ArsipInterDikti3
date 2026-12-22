<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Dibuat ulang (Desember 2026) karena file migration asli hilang dari repository.
 * Struktur mengikuti database yang sudah berjalan. Dijaga dengan hasTable/hasColumn
 * sehingga aman pada database yang sudah memiliki tabel ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tabel awalnya bernama kategori_arsips lalu diganti menjadi jenis_surats;
        // nama index unik lama dipertahankan agar sama dengan database berjalan.
        if (Schema::hasTable('jenis_surats') || Schema::hasTable('kategori_arsips')) {
            return;
        }

        Schema::create('jenis_surats', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique('kategori_arsips_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_surats');
    }
};
