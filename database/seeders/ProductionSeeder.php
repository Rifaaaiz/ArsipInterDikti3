<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder untuk database production: hanya data master, TANPA akun default.
 * Jalankan: php artisan db:seed --class=ProductionSeeder --force
 * Akun superadmin pertama dibuat dengan: php artisan simarsip:create-superadmin
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePokjaSeeder::class,
            KategoriArsipSeeder::class,
            KlasifikasiArsipSeeder::class,
            // JraHierarchySeeder sengaja tidak dipanggil: seeder tersebut gagal di MySQL
            // strict mode (array $babSatu salah format) dan database yang sudah diuji
            // tidak pernah memuat data hierarki JRA.
        ]);
    }
}
