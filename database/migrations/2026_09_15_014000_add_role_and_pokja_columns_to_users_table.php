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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->unique()->after('name');
            }
            if (! Schema::hasColumn('users', 'role_id')) {
                $table->foreignId('role_id')->nullable()->after('username')->constrained('roles')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'pokja_id')) {
                $table->foreignId('pokja_id')->nullable()->after('role_id')->constrained('pokjas')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('active')->after('pokja_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pokja_id');
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['username', 'status']);
        });
    }
};
