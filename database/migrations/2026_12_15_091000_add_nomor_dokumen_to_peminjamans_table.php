<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('peminjamans') && ! Schema::hasColumn('peminjamans', 'nomor_dokumen')) {
            Schema::table('peminjamans', function (Blueprint $table): void {
                $table->string('nomor_dokumen')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('peminjamans') && Schema::hasColumn('peminjamans', 'nomor_dokumen')) {
            Schema::table('peminjamans', function (Blueprint $table): void {
                $table->dropColumn('nomor_dokumen');
            });
        }
    }
};
