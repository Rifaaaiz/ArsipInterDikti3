<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('arsips')) {
            return;
        }

        if (! Schema::hasColumn('arsips', 'nomor_dokumen')) {
            Schema::table('arsips', function (Blueprint $table): void {
                $table->string('nomor_dokumen', 255)->nullable();
            });

            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE arsips MODIFY nomor_dokumen VARCHAR(255) NULL');
        }
    }

    public function down(): void
    {
        // Keep the column and existing document numbers unchanged.
    }
};
