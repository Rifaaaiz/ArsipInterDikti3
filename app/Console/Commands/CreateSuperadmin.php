<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperadmin extends Command
{
    protected $signature = 'simarsip:create-superadmin {username} {--name=Super Admin} {--email=} {--password-stdin : Baca password dari STDIN (baris 1 = password, baris 2 = konfirmasi)}';

    protected $description = 'Buat akun superadmin; password diminta secara interaktif (tidak tampil di layar/log)';

    public function handle(): int
    {
        $role = Role::where('slug', 'superadmin')->first();
        if (! $role) {
            $this->error('Role superadmin belum ada. Jalankan: php artisan db:seed --class=ProductionSeeder --force');

            return self::FAILURE;
        }

        $username = (string) $this->argument('username');
        if (User::where('username', $username)->exists()) {
            $this->error("Username {$username} sudah dipakai.");

            return self::FAILURE;
        }

        if ($this->option('password-stdin')) {
            $password = rtrim((string) fgets(STDIN), "\r\n");
            $confirm = rtrim((string) fgets(STDIN), "\r\n");
        } else {
            $password = (string) $this->secret('Password (min. 12 karakter, huruf besar-kecil, angka, simbol)');
            $confirm = (string) $this->secret('Ulangi password');
        }

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirm],
            ['password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()]]
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => (string) $this->option('name'),
            'username' => $username,
            'email' => $this->option('email') ?: $username.'@simarsip.local',
            'password' => Hash::make($password),
            'role_id' => $role->id,
            'pokja_id' => null,
            'status' => 'active',
        ]);

        $this->info("Superadmin {$username} dibuat.");

        return self::SUCCESS;
    }
}
