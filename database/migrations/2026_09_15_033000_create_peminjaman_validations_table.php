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
        if (Schema::hasTable('peminjaman_validations')) {
            return;
        }

        Schema::create('peminjaman_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjamans')->cascadeOnDelete();
            $table->foreignId('validator_id')->constrained('users')->cascadeOnDelete();
            $table->string('status');
            $table->string('alasan_penolakan', 500)->nullable();
            $table->timestamp('validated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman_validations');
    }
};
