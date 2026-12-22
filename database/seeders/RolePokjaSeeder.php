<?php

namespace Database\Seeders;

use App\Models\Pokja;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data master role dan pokja (tanpa akun pengguna). Aman dijalankan berulang.
 * Daftar sama dengan UserSeeder.
 */
class RolePokjaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'user' => 'User',
            'ketua_pokja' => 'Ketua Pokja',
            'admin_tu' => 'Admin TU',
            'superadmin' => 'Super Admin',
        ] as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        foreach ([
            'Kelembagaan dan Kemitraan',
            'Penjaminan Mutu',
            'Anti Dosa Pendidikan dan Integritas Akademik',
            'Sumber Daya',
            'Pembelajaran, Kemahasiswaan, dan Prestasi',
            'Sistem Informasi dan PDDikti',
            'Riset dan Pengabdian Masyarakat',
            'Perencanaan dan Keuangan',
            'Hukum, Kepegawaian, dan Tata Laksana',
            'Tata Usaha dan Barang Milik Negara',
            'Hubungan Masyarakat dan Kerja Sama',
        ] as $name) {
            Pokja::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
