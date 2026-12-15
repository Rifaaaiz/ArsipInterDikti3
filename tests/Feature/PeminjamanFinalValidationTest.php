<?php

namespace Tests\Feature;

use App\Models\Peminjaman;
use App\Models\PeminjamanValidation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PeminjamanFinalValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('pokja_id')->nullable();
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('pokjas', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
        });
        Schema::create('jenis_surats', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
        });
        Schema::create('arsips', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kategori_arsip_id')->nullable();
            $table->unsignedBigInteger('pokja_id')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('peminjamans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('arsip_id')->nullable();
            $table->unsignedBigInteger('kategori_id')->nullable();
            $table->string('nama_surat')->nullable();
            $table->string('status');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
        Schema::create('peminjaman_validations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('peminjaman_id');
            $table->unsignedBigInteger('validator_id');
            $table->string('status');
            $table->string('alasan_penolakan')->nullable();
            $table->dateTime('validated_at')->nullable();
        });
    }

    public function test_accepted_request_leaves_validation_queue_and_cannot_be_decided_twice(): void
    {
        [$adminTu, $peminjaman] = $this->readyForFinalValidation();
        $superadmin = $this->user(Role::create(['name' => 'Superadmin', 'slug' => 'superadmin']), 'superadmin');

        $dashboard = $this->actingAs($superadmin)->get(route('superadmin.dashboard'))->assertOk();
        $this->assertTrue($dashboard->viewData('peminjamanTerbaru')->contains('id', $peminjaman->id));

        $this->actingAs($adminTu)
            ->from(route('admin-tu.peminjaman.validasi'))
            ->patch(route('admin-tu.peminjaman.decision', $peminjaman), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('admin-tu.peminjaman.validasi'))
            ->assertSessionHas('success', 'Usulan peminjaman berhasil diterima.');

        $this->assertSame('disetujui', $peminjaman->fresh()->status);
        $this->assertSame(2, PeminjamanValidation::where('peminjaman_id', $peminjaman->id)->count());
        $this->assertFalse(Peminjaman::readyForFinalValidation()->whereKey($peminjaman->id)->exists());

        $dashboard = $this->actingAs($superadmin)->get(route('superadmin.dashboard'))->assertOk();
        $this->assertFalse($dashboard->viewData('peminjamanTerbaru')->contains('id', $peminjaman->id));

        $this->actingAs($adminTu)
            ->from(route('admin-tu.peminjaman.validasi'))
            ->patch(route('admin-tu.peminjaman.decision', $peminjaman), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('admin-tu.peminjaman.validasi'))
            ->assertSessionHas('error', 'Usulan peminjaman sudah diproses sebelumnya.');

        $this->assertSame(2, PeminjamanValidation::where('peminjaman_id', $peminjaman->id)->count());
    }

    public function test_rejected_request_keeps_reason_and_leaves_validation_queue(): void
    {
        [$adminTu, $peminjaman] = $this->readyForFinalValidation();
        $superadmin = $this->user(Role::create(['name' => 'Superadmin', 'slug' => 'superadmin']), 'superadmin');

        $this->actingAs($adminTu)
            ->from(route('admin-tu.peminjaman.validasi'))
            ->patch(route('admin-tu.peminjaman.decision', $peminjaman), [
                'decision' => 'reject',
                'alasan' => 'Dokumen belum lengkap.',
            ])
            ->assertRedirect(route('admin-tu.peminjaman.validasi'))
            ->assertSessionHas('success', 'Usulan peminjaman berhasil ditolak.');

        $this->assertSame('ditolak', $peminjaman->fresh()->status);
        $this->assertDatabaseHas('peminjaman_validations', [
            'peminjaman_id' => $peminjaman->id,
            'validator_id' => $adminTu->id,
            'status' => 'ditolak',
            'alasan_penolakan' => 'Dokumen belum lengkap.',
        ]);
        $this->assertFalse(Peminjaman::readyForFinalValidation()->whereKey($peminjaman->id)->exists());

        $dashboard = $this->actingAs($superadmin)->get(route('superadmin.dashboard'))->assertOk();
        $this->assertFalse($dashboard->viewData('peminjamanTerbaru')->contains('id', $peminjaman->id));
    }

    private function readyForFinalValidation(): array
    {
        $ketuaRole = Role::create(['name' => 'Ketua Pokja', 'slug' => 'ketua_pokja']);
        $adminTuRole = Role::create(['name' => 'Admin TU', 'slug' => 'admin_tu']);
        $requester = $this->user($ketuaRole, 'requester');
        $ketua = $this->user($ketuaRole, 'ketua');
        $adminTu = $this->user($adminTuRole, 'admin-tu');
        $peminjaman = Peminjaman::create([
            'user_id' => $requester->id,
            'nama_surat' => 'Permohonan arsip uji',
            'status' => 'menunggu_validasi',
        ]);

        PeminjamanValidation::create([
            'peminjaman_id' => $peminjaman->id,
            'validator_id' => $ketua->id,
            'status' => 'disetujui',
            'validated_at' => now(),
        ]);

        return [$adminTu, $peminjaman];
    }

    private function user(Role $role, string $username): User
    {
        return User::create([
            'name' => $username,
            'username' => $username,
            'password' => 'password',
            'role_id' => $role->id,
        ]);
    }
}
