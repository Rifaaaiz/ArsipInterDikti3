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
        if (Schema::hasTable('pokjas')) {
            return;
        }

        Schema::create('pokjas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pokjas');
    }
};
