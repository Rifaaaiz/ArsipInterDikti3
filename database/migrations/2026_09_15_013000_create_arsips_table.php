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
        if (Schema::hasTable('arsips')) {
            return;
        }

        // Kolom klasifikasi_arsip_id, sifat_surat(_id), submission_token, tanda_tangan
        // dan keterangan ditambahkan oleh migration setelahnya.
        Schema::create('arsips', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_dokumen')->nullable();
            $table->string('nama_arsip');
            $table->foreignId('kategori_arsip_id')->nullable()->constrained('jenis_surats')->nullOnDelete();
            $table->foreignId('pokja_id')->nullable()->constrained('pokjas')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_dokumen')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('status')->default('aktif');
            $table->date('masa_retensi_sampai')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsips');
    }
};
