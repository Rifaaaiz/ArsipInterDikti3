<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasColumn('roles', 'slug')) {
            return;
        }

        $legacyRole = DB::table('roles')->where('slug', 'admin_pokja')->first();
        $userRole = DB::table('roles')->where('slug', 'user')->first();

        if ($legacyRole && $userRole) {
            throw new RuntimeException('Cannot rename admin_pokja role: a separate user role already exists.');
        }

        if ($legacyRole) {
            DB::table('roles')
                ->where('id', $legacyRole->id)
                ->update(['slug' => 'user', 'name' => 'User']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasColumn('roles', 'slug')) {
            return;
        }

        $userRole = DB::table('roles')->where('slug', 'user')->first();
        $legacyRole = DB::table('roles')->where('slug', 'admin_pokja')->first();

        if ($userRole && $legacyRole) {
            throw new RuntimeException('Cannot restore admin_pokja role: a separate legacy role already exists.');
        }

        if ($userRole) {
            DB::table('roles')
                ->where('id', $userRole->id)
                ->update(['slug' => 'admin_pokja', 'name' => 'Admin Pokja']);
        }
    }
};
