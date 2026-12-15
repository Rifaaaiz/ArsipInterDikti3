<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\Peminjaman;
use App\Models\Pokja;
use App\Models\Role;
use App\Models\SuratMasukBalasan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PeminjamanWorkflowTest extends TestCase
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
        Schema::create('pokjas', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username')->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('pokja_id')->nullable();
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('jenis_surats', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
        });
        Schema::create('sifat_surats', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('klasifikasi_arsips', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->nullable();
            $table->string('judul')->nullable();
            $table->string('uraian')->nullable();
            $table->integer('bab_urutan')->nullable();
            $table->integer('urutan')->nullable();
            $table->integer('nomor')->nullable();
        });
        Schema::create('arsips', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pokja_id')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->unsignedBigInteger('kategori_arsip_id')->nullable();
            $table->unsignedBigInteger('sifat_surat_id')->nullable();
            $table->unsignedBigInteger('klasifikasi_arsip_id')->nullable();
            $table->string('nama_arsip')->nullable();
            $table->string('nomor_dokumen')->nullable();
            $table->date('tanggal_dokumen')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->default('aktif');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('peminjamans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('arsip_id')->nullable();
            $table->string('nama_surat');
            $table->string('nomor_dokumen')->nullable();
            $table->unsignedBigInteger('kategori_id');
            $table->unsignedBigInteger('sifat_surat_id')->nullable();
            $table->unsignedBigInteger('klasifikasi_arsip_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->text('keperluan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('keterangan')->nullable();
            $table->string('file_pengajuan')->nullable();
            $table->string('status');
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
        Schema::create('surat_masuk_balasan', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('arsip_id')->nullable();
            $table->unsignedBigInteger('peminjaman_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('sender_pokja_id')->nullable();
            $table->unsignedBigInteger('recipient_pokja_id')->nullable();
            $table->text('isi_balasan');
            $table->string('attachment_path')->nullable();
            $table->timestamps();
        });
    }

    public function test_user_role_login_and_route_access_remain_compatible(): void
    {
        $user = $this->user('user', 1, 'legacy-user-account');

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect('/dashboard-pokja');

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard-pokja')->assertOk();
        $this->get('/admin-tu')->assertForbidden();
        $this->get('/ketua-pokja')->assertForbidden();
        $this->get('/super-admin')->assertForbidden();
    }

    public function test_role_migration_preserves_role_id_and_user_relationship(): void
    {
        DB::table('roles')->insert([
            'id' => 77,
            'name' => 'Admin Pokja',
            'slug' => 'admin_pokja',
        ]);
        $user = $this->user('admin_tu', null, 'migration-user');
        DB::table('users')->where('id', $user->id)->update(['role_id' => 77]);

        $migration = require database_path('migrations/2026_12_15_000000_rename_admin_pokja_role_to_user.php');
        $migration->up();

        $this->assertDatabaseHas('roles', ['id' => 77, 'name' => 'User', 'slug' => 'user']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role_id' => 77]);

        $migration->down();

        $this->assertDatabaseHas('roles', ['id' => 77, 'name' => 'Admin Pokja', 'slug' => 'admin_pokja']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role_id' => 77]);
    }

    public function test_superadmin_validation_can_filter_by_direct_or_linked_archive_document_number(): void
    {
        [$borrower, $ketua, $superadmin] = $this->loanActors();
        $linkedArsip = Arsip::create([
            'nama_arsip' => 'Arsip Nomor Filter',
            'nomor_dokumen' => 'DOC-FILTER-LINKED',
            'status' => 'aktif',
        ]);
        $directLoan = $this->createWaitingLoan($borrower, 'Usulan Nomor Langsung');
        $directLoan->update(['nomor_dokumen' => 'DOC-FILTER-DIRECT']);
        $linkedLoan = $this->createWaitingLoan($borrower, 'Usulan Nomor Arsip');
        $linkedLoan->update(['arsip_id' => $linkedArsip->id]);
        $unrelatedLoan = $this->createWaitingLoan($borrower, 'Usulan Nomor Lain');
        $unrelatedLoan->update(['nomor_dokumen' => 'OTHER-001']);

        foreach ([$directLoan, $linkedLoan, $unrelatedLoan] as $peminjaman) {
            $this->approveForFinalValidation($peminjaman, $ketua);
        }

        $this->actingAs($superadmin)
            ->get(route('superadmin.peminjaman.validasi', ['nomor_dokumen' => 'DOC-FILTER']))
            ->assertOk()
            ->assertSee('name="nomor_dokumen" value="DOC-FILTER"', false)
            ->assertSee('Usulan Nomor Langsung')
            ->assertSee('Arsip Nomor Filter')
            ->assertSee('DOC-FILTER-LINKED')
            ->assertDontSee('Usulan Nomor Lain');
    }

    public function test_superadmin_approval_and_reply_activate_loan_and_user_can_only_view(): void
    {
        Storage::fake('public');
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $nomorDokumen = 'LD/III-01.02/2026';
        $starts = now()->toDateString();
        $ends = now()->addDays(4)->toDateString();

        $this->actingAs($admin)
            ->get(route('peminjaman.form'))
            ->assertOk()
            ->assertSee('name="nomor_dokumen"', false)
            ->assertSee('Masukkan nomor dokumen');

        $this->actingAs($admin)
            ->post(route('peminjaman.store'), [
                'nama_surat' => 'Permohonan Arsip Uji',
                'nomor_dokumen' => $nomorDokumen,
                'kategori_id' => 1,
                'sifat_surat_id' => 1,
                'klasifikasi_arsip_id' => 1,
                'tanggal_mulai' => $starts,
                'tanggal_selesai' => $ends,
                'keterangan' => 'Keperluan verifikasi.',
                'file_pengajuan' => UploadedFile::fake()->create('permohonan.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('peminjaman.ajukan'));

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame($admin->id, $peminjaman->user_id);
        $this->assertSame($nomorDokumen, $peminjaman->nomor_dokumen);
        $this->assertSame('menunggu_validasi', $peminjaman->status);
        $this->assertSame($starts, $peminjaman->tanggal_mulai->toDateString());
        $this->assertSame($ends, $peminjaman->tanggal_selesai->toDateString());
        $this->assertDatabaseHas('peminjamans', ['id' => $peminjaman->id, 'nomor_dokumen' => $nomorDokumen]);
        $this->actingAs($admin)
            ->get(route('peminjaman.ajukan'))
            ->assertOk()
            ->assertSee($nomorDokumen);
        $this->assertTrue(Storage::disk('public')->exists($peminjaman->file_pengajuan));
        $this->actingAs($admin);
        $dashboard = $this->get('/dashboard-pokja')->assertOk();
        $this->assertDashboardActiveLoanCount($dashboard->getContent(), 0);
        $this->actingAs($ketua)
            ->get(route('ketua.dashboard'))
            ->assertOk()
            ->assertSee('Permohonan Arsip Uji')
            ->assertSee(route('ketua.peminjaman.file', $peminjaman));
        $activePage = $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertSee('Permohonan Arsip Uji')
            ->assertSee('Menunggu')
            ->assertDontSee('Kirim Balasan');
        $this->assertSame(2, substr_count($activePage->getContent(), 'Peminjaman Aktif'));

        $this->actingAs($ketua)
            ->get(route('ketua.peminjaman.validasi'))
            ->assertOk()
            ->assertSee('Permohonan Arsip Uji')
            ->assertSee($nomorDokumen)
            ->assertSee('Keperluan verifikasi.');
        $this->actingAs($ketua)
            ->get(route('ketua.peminjaman.file', $peminjaman))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($ketua)
            ->patch(route('ketua.peminjaman.decision', $peminjaman), ['decision' => 'approve'])
            ->assertRedirect();

        $adminTu = $this->user('admin_tu', null, 'admin-tu-review');
        $this->actingAs($adminTu)
            ->get(route('admin-tu.peminjaman.validasi'))
            ->assertOk()
            ->assertSee($nomorDokumen);

        $this->actingAs($superadmin)
            ->get(route('superadmin.peminjaman.validasi'))
            ->assertOk()
            ->assertSee('Permohonan Arsip Uji')
            ->assertSee($nomorDokumen)
            ->assertSee(route('superadmin.peminjaman.file', $peminjaman));
        $this->actingAs($superadmin)
            ->get(route('superadmin.peminjaman.file', $peminjaman))
            ->assertOk();
        $this->actingAs($superadmin)
            ->patch(route('superadmin.peminjaman.decision', $peminjaman), ['decision' => 'approve'])
            ->assertRedirect();

        $this->assertSame('disetujui', $peminjaman->fresh()->status);
        $this->assertFalse(Peminjaman::activeNow()->whereKey($peminjaman->id)->exists());
        DB::table('pokjas')->where('id', $admin->pokja_id)->update([
            'name' => 'Kelembagaan dan Kemitraan',
            'slug' => 'kelembagaan-dan-kemitraan',
        ]);
        $this->actingAs($superadmin)
            ->get(route('superadmin.surat-masuk', 'kelembagaan-dan-kemitraan'))
            ->assertOk()
            ->assertSee('id="sidebar-resize-handle"', false)
            ->assertSee('id="sidebar-resize-height"', false)
            ->assertDontSee('aria-label="Buka navigasi"', false)
            ->assertDontSee('fa-bars')
            ->assertSee('Surat Masuk Terbaru Kelembagaan dan Kemitraan')
            ->assertSee('text-3xl font-bold text-black')
            ->assertSee('text-sm font-bold text-indigo-900')
            ->assertSee('<tr class="text-sm text-gray-600 transition hover:bg-gray-50">', false)
            ->assertSee('Disetujui Superadmin')
            ->assertSee('text-blue-700')
            ->assertSee('bg-blue-500')
            ->assertDontSee('rounded-full px-2.5 py-1');
        $this->actingAs($superadmin)
            ->get(route('superadmin.surat-masuk.peminjaman.detail', ['kelembagaan-dan-kemitraan', $peminjaman]))
            ->assertOk()
            ->assertSee($nomorDokumen)
            ->assertSee('aria-label="Kembali ke Surat Masuk"', false)
            ->assertSee('<svg ', false)
            ->assertDontSee('fa-chevron-left', false)
            ->assertDontSee('>Kembali</a>', false);
        $this->actingAs($superadmin)
            ->get(route('superadmin.surat-masuk.peminjaman.balas', ['kelembagaan-dan-kemitraan', $peminjaman]))
            ->assertOk()
            ->assertSee($nomorDokumen)
            ->assertSee('aria-label="Kembali ke Surat Masuk"', false)
            ->assertDontSee('Kembali ke Surat Masuk</a>', false);
        $this->actingAs($admin);
        $dashboard = $this->get('/dashboard-pokja')->assertOk();
        $this->assertDashboardActiveLoanCount($dashboard->getContent(), 0);
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertSee('Permohonan Arsip Uji')
            ->assertSee('Menunggu')
            ->assertSee('Belum ada balasan')
            ->assertDontSee('Kirim Balasan');

        $this->actingAs($superadmin)
            ->post(route('superadmin.peminjaman.balasan.store', $peminjaman), [
                'isi_balasan' => 'Balasan untuk pengajuan arsip.',
                'lampiran_balasan' => UploadedFile::fake()->create('balasan.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect();

        $balasan = SuratMasukBalasan::firstOrFail();
        $this->assertSame($peminjaman->id, $balasan->peminjaman_id);
        $this->assertNull($balasan->arsip_id);
        $this->assertSame($superadmin->id, $balasan->user_id);
        $this->assertNull($balasan->sender_pokja_id);
        $this->assertNotNull($balasan->created_at);
        $this->assertTrue(Storage::disk('public')->exists($balasan->attachment_path));
        $this->assertSame('aktif', $peminjaman->fresh()->status);
        $this->assertSame($starts, $peminjaman->fresh()->tanggal_mulai->toDateString());
        $this->assertSame($ends, $peminjaman->fresh()->tanggal_selesai->toDateString());
        $this->actingAs($superadmin)
            ->get(route('superadmin.surat-masuk', 'kelembagaan-dan-kemitraan'))
            ->assertOk()
            ->assertSee('Aktif')
            ->assertSee('text-green-700')
            ->assertSee('bg-green-500')
            ->assertDontSee('rounded-full px-2.5 py-1');
        $outgoingPage = $this->actingAs($superadmin)
            ->get(route('superadmin.surat-keluar', 'kelembagaan-dan-kemitraan'))
            ->assertOk()
            ->assertSee('Surat Keluar Kelembagaan dan Kemitraan')
            ->assertSee('text-3xl font-bold text-black')
            ->assertSee('data-date-filter', false)
            ->assertSee('data-date-placeholder', false)
            ->assertSee('Tanggal Dokumen');
        $this->assertStringNotContainsString('text-xl font-bold text-gray-900 sm:text-2xl">Surat Keluar', $outgoingPage->getContent());

        DB::table('pokjas')->where('id', $admin->pokja_id)->update([
            'name' => 'Anti Dosa Pendidikan dan Integritas Akademik',
            'slug' => 'anti-dosa-pendidikan-dan-integritas-akademik',
        ]);
        $this->actingAs($superadmin)
            ->get(route('superadmin.surat-masuk.adia'))
            ->assertOk()
            ->assertSee('Surat Masuk Terbaru Anti Dosa Pendidikan dan Integritas Akademik')
            ->assertSee('text-3xl font-bold text-black')
            ->assertSee('text-sm font-bold text-indigo-900')
            ->assertSee('<tr class="text-sm text-gray-600 transition hover:bg-gray-50">', false);

        $dashboard = $this->actingAs($admin)
            ->get('/dashboard-pokja')
            ->assertOk();
        $this->assertDashboardActiveLoanCount($dashboard->getContent(), 1);
        $activePage = $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertSee('Permohonan Arsip Uji')
            ->assertSee('5 hari')
            ->assertSee('Aktif')
            ->assertSee('Balasan untuk pengajuan arsip.')
            ->assertSee('Lihat lampiran')
            ->assertDontSee('Kirim Balasan');
        $this->assertSame(2, substr_count($activePage->getContent(), 'Peminjaman Aktif'));
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.detail', $peminjaman))
            ->assertOk()
            ->assertSee($nomorDokumen)
            ->assertSee('Balasan untuk pengajuan arsip.')
            ->assertSee('Lihat lampiran balasan')
            ->assertSee('<svg ', false)
            ->assertDontSee('fa-chevron-left', false)
            ->assertDontSee('Kirim Balasan');
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.balasan.file', [$peminjaman, $balasan]))
            ->assertOk();
        $this->assertFalse(Route::has('pokja.peminjaman.aktif.balas.store'));
        $this->assertDatabaseCount('surat_masuk_balasan', 1);
    }

    public function test_user_can_open_application_details_in_modal_fragment(): void
    {
        [$admin] = $this->loanActors();
        $peminjaman = $this->createWaitingLoan($admin, 'Permohonan detail popup');

        $this->actingAs($admin)
            ->get(route('peminjaman.ajukan'))
            ->assertOk()
            ->assertSee('data-detail-url="' . route('pokja.peminjaman.aktif.detail', $peminjaman) . '"', false)
            ->assertSee('id="detail-peminjaman-modal"', false)
            ->assertSee('text-yellow-600', false);

        $peminjaman->update(['status' => 'ditolak']);

        $this->actingAs($admin)
            ->get(route('peminjaman.ajukan'))
            ->assertOk()
            ->assertSee('text-red-600', false);

        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.detail', $peminjaman), [
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'text/html',
            ])
            ->assertOk()
            ->assertSee('Permohonan detail popup')
            ->assertSee('Nomor Dokumen')
            ->assertSee('Keterangan / Keperluan')
            ->assertDontSee('<!DOCTYPE html>', false);
    }

    public function test_document_number_is_shown_in_user_and_chair_loan_history(): void
    {
        [$borrower, $chair] = $this->loanActors();
        $nomorDokumen = 'ND/POKJA/2026-04';
        $peminjaman = $this->createWaitingLoan($borrower, 'Permohonan riwayat');
        $peminjaman->update([
            'nomor_dokumen' => $nomorDokumen,
            'status' => 'ditolak',
        ]);

        $this->actingAs($borrower)
            ->get(route('pokja.history', ['filter' => 'peminjaman']))
            ->assertOk()
            ->assertSee($nomorDokumen);

        $this->actingAs($chair)
            ->get(route('ketua.history', ['filter' => 'peminjaman']))
            ->assertOk()
            ->assertSee($nomorDokumen);
    }

    public function test_rejected_application_keeps_reason_and_never_reaches_next_stage(): void
    {
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $ketuaRejected = $this->createWaitingLoan($admin, 'Ditolak Ketua');

        $this->actingAs($ketua)
            ->patch(route('ketua.peminjaman.decision', $ketuaRejected), [
                'decision' => 'reject',
                'alasan' => 'Dokumen pendukung belum lengkap.',
            ])
            ->assertRedirect();

        $this->assertSame('ditolak', $ketuaRejected->fresh()->status);
        $this->assertDatabaseHas('peminjaman_validations', [
            'peminjaman_id' => $ketuaRejected->id,
            'validator_id' => $ketua->id,
            'status' => 'ditolak',
            'alasan_penolakan' => 'Dokumen pendukung belum lengkap.',
        ]);

        $superadminRejected = $this->createWaitingLoan($admin, 'Ditolak Superadmin');
        $this->approveForFinalValidation($superadminRejected, $ketua);
        $this->actingAs($superadmin)
            ->patch(route('superadmin.peminjaman.decision', $superadminRejected), [
                'decision' => 'reject',
                'alasan' => 'Persyaratan belum memenuhi ketentuan.',
            ])
            ->assertRedirect();

        $this->assertSame('ditolak', $superadminRejected->fresh()->status);
        $this->assertDatabaseHas('peminjaman_validations', [
            'peminjaman_id' => $superadminRejected->id,
            'validator_id' => $superadmin->id,
            'status' => 'ditolak',
            'alasan_penolakan' => 'Persyaratan belum memenuhi ketentuan.',
        ]);
        $this->actingAs($superadmin)
            ->get(route('superadmin.peminjaman.validasi'))
            ->assertOk()
            ->assertDontSee('Ditolak Ketua')
            ->assertDontSee('Ditolak Superadmin');
        $this->actingAs($admin)
            ->get(route('peminjaman.ajukan'))
            ->assertOk()
            ->assertSee('Dokumen pendukung belum lengkap.')
            ->assertSee('Persyaratan belum memenuhi ketentuan.');
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertDontSee('Ditolak Ketua')
            ->assertDontSee('Ditolak Superadmin');
    }

    public function test_pokja_cannot_access_another_groups_application_or_reply_file(): void
    {
        Storage::fake('public');
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $otherAdmin = $this->user('user', 2, 'admin-other');
        $peminjaman = $this->createWaitingLoan($admin, 'Surat Rahasia');
        $this->approveForFinalValidation($peminjaman, $ketua);
        $this->actingAs($superadmin)->patch(
            route('superadmin.peminjaman.decision', $peminjaman),
            ['decision' => 'approve']
        );
        Storage::disk('public')->put('balasan-surat/private.pdf', 'private');
        $superadminReply = SuratMasukBalasan::create([
            'peminjaman_id' => $peminjaman->id,
            'user_id' => $superadmin->id,
            'isi_balasan' => 'Lampiran rahasia.',
            'attachment_path' => 'balasan-surat/private.pdf',
        ]);

        $this->actingAs($otherAdmin)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertDontSee('Surat Rahasia');
        $this->actingAs($otherAdmin)
            ->get(route('pokja.peminjaman.aktif.detail', $peminjaman))
            ->assertNotFound();
        $this->actingAs($otherAdmin)
            ->get(route('pokja.peminjaman.file', $peminjaman))
            ->assertNotFound();
        $this->actingAs($otherAdmin)
            ->get(route('pokja.peminjaman.aktif.balasan.file', [$peminjaman, $superadminReply]))
            ->assertNotFound();
        $this->assertFalse(Route::has('pokja.peminjaman.aktif.balas.store'));
    }

    public function test_admin_tu_can_view_archive_document_from_archive_report(): void
    {
        Storage::fake('public');
        $adminTu = $this->user('admin_tu', null, 'admin-tu');
        $filePath = 'arsip/laporan-uji.pdf';
        $fileContents = "%PDF-1.4\nQA archive preview\n%%EOF";
        Storage::disk('public')->put($filePath, $fileContents);
        $arsip = Arsip::create([
            'nama_arsip' => 'Arsip QA',
            'file_path' => $filePath,
            'status' => 'aktif',
        ]);

        $this->actingAs($adminTu)
            ->get(route('admin-tu.laporan.arsip'))
            ->assertOk()
            ->assertSee(route('admin-tu.laporan.arsip.file', $arsip), false);

        $response = $this->actingAs($adminTu)
            ->get(route('admin-tu.laporan.arsip.file', $arsip));

        $response->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame($fileContents, $response->streamedContent());

        $arsip->update(['file_path' => 'arsip/missing.pdf']);
        $this->actingAs($adminTu)
            ->get(route('admin-tu.laporan.arsip.file', $arsip))
            ->assertNotFound();
    }

    public function test_superadmin_dashboard_archive_links_open_the_unfiltered_archive_report(): void
    {
        $superadmin = $this->user('superadmin', null, 'superadmin');
        Arsip::create([
            'nama_arsip' => 'Arsip TU Superadmin',
            'status' => 'aktif',
        ]);

        $dashboard = $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'));
        $dashboard
            ->assertOk()
            ->assertSee('Total Arsip')
            ->assertSee('Arsip Terbaru')
            ->assertSee('images/logo-wuri.webp')
            ->assertSee('fa-regular fa-bell');
        $this->assertSame(
            3,
            substr_count($dashboard->getContent(), 'href="' . route('superadmin.arsip.laporan') . '"')
        );

        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.laporan'))
            ->assertOk()
            ->assertSee('Arsip TU Superadmin');
    }

    public function test_superadmin_dashboard_tables_show_archive_and_loan_document_numbers(): void
    {
        [$borrower, $ketua, $superadmin] = $this->loanActors();
        $arsip = Arsip::create([
            'nama_arsip' => 'Arsip dengan Nomor',
            'nomor_dokumen' => 'ARSIP/001',
            'status' => 'aktif',
        ]);
        $linkedLoan = $this->createWaitingLoan($borrower, 'Usulan Arsip Tertaut');
        $linkedLoan->update(['arsip_id' => $arsip->id]);
        $directLoan = $this->createWaitingLoan($borrower, 'Usulan Nomor Langsung');
        $directLoan->update(['nomor_dokumen' => 'PINJAM/002']);

        $this->approveForFinalValidation($linkedLoan, $ketua);
        $this->approveForFinalValidation($directLoan, $ketua);

        $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Nomor Dokumen')
            ->assertSee('ARSIP/001')
            ->assertSee('PINJAM/002');
    }

    public function test_superadmin_archive_report_and_deletion_show_document_numbers(): void
    {
        $superadmin = $this->user('superadmin', null, 'superadmin');
        $uploadForm = $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.form'))
            ->assertOk()
            ->assertSee('archive-upload-panel')
            ->assertSee('transition-opacity duration-200 ease-out')
            ->assertSee('data-select-chevron', false)
            ->assertSee('transition-transform duration-200 ease-out')
            ->assertSee('translate-y-2 scale-[0.98]')
            ->assertSee('data-sidebar-archive-toggle', false);
        $this->assertMatchesRegularExpression('/<button[^>]*data-sidebar-archive-toggle[^>]*class="[^"]*text-gray-200[^"]*"/', $uploadForm->getContent());
        $this->assertMatchesRegularExpression('/<a href="' . preg_quote(route('superadmin.arsip.laporan'), '/') . '"\s+aria-current="page"\s+class="[^"]*bg-blue-600[^"]*">Laporan Arsip<\/a>/', $uploadForm->getContent());

        Arsip::create([
            'nama_arsip' => 'Arsip Nomor Superadmin',
            'nomor_dokumen' => 'ARSIP/SUPER/001',
            'status' => 'aktif',
        ]);
        Arsip::create([
            'nama_arsip' => 'Arsip Nomor Lain',
            'nomor_dokumen' => 'ARSIP/SUPER/002',
            'status' => 'aktif',
        ]);

        $reportPage = $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.laporan', ['nomor_dokumen' => 'SUPER/001']))
            ->assertOk()
            ->assertSee('Nomor Dokumen')
            ->assertSee('name="nomor_dokumen" value="SUPER/001"', false)
            ->assertSee('Tanggal Upload')
            ->assertSee('data-date-placeholder', false)
            ->assertSee('xl:col-span-4 xl:grid-cols-3')
            ->assertSee('xl:col-start-5')
            ->assertSee('ARSIP/SUPER/001')
            ->assertDontSee('Arsip Nomor Lain');
        $this->assertMatchesRegularExpression('/<button[^>]*data-sidebar-archive-toggle[^>]*class="[^"]*text-gray-200[^"]*"/', $reportPage->getContent());
        $this->assertMatchesRegularExpression('/<a href="' . preg_quote(route('superadmin.arsip.laporan'), '/') . '"\s+aria-current="page"\s+class="[^"]*bg-blue-600[^"]*">Laporan Arsip<\/a>/', $reportPage->getContent());

        $deletionPage = $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.penghapusan', ['nomor_dokumen' => 'SUPER/001']))
            ->assertOk()
            ->assertSee('Nomor Dokumen')
            ->assertSee('name="nomor_dokumen" value="SUPER/001"', false)
            ->assertSee('Tanggal Upload')
            ->assertSee('data-date-placeholder', false)
            ->assertSee('xl:col-span-4 xl:grid-cols-3')
            ->assertSee('xl:col-start-5')
            ->assertSee('ARSIP/SUPER/001')
            ->assertDontSee('Arsip Nomor Lain');
        $this->assertMatchesRegularExpression('/<button[^>]*data-sidebar-archive-toggle[^>]*class="[^"]*text-gray-200[^"]*"/', $deletionPage->getContent());
        $this->assertMatchesRegularExpression('/<a href="' . preg_quote(route('superadmin.arsip.penghapusan'), '/') . '"\s+aria-current="page"\s+class="[^"]*bg-blue-600[^"]*">Penghapusan Arsip<\/a>/', $deletionPage->getContent());
    }

    public function test_superadmin_vital_sidebar_highlights_active_submenu_without_parent(): void
    {
        foreach ([
            'superadmin.arsip-vital.aktif' => 'Aktif',
            'superadmin.arsip-vital.inaktif' => 'Inaktif',
        ] as $routeName => $activeLabel) {
            $route = new \Illuminate\Routing\Route(['GET'], '/', static fn () => null);
            $route->name($routeName);
            $route->bind($this->app['request']);
            $this->app['request']->setRouteResolver(static fn () => $route);

            $html = view('Super_Admin.partials.sidebar_superadmin', ['pokjas' => collect()])->render();

            $this->assertMatchesRegularExpression('/<button[^>]*data-sidebar-vital-toggle[^>]*class="[^"]*text-gray-200[^"]*"/', $html);
            $this->assertMatchesRegularExpression('/<a href="' . preg_quote(route($routeName), '/') . '"\s+aria-current="page"\s+class="[^"]*bg-blue-600[^"]*">' . $activeLabel . '<\/a>/', $html);
        }

        Pokja::create(['name' => 'ADIA', 'slug' => 'adia']);
        Pokja::create(['name' => 'Sumber Daya', 'slug' => 'sumber-daya']);
        $superadmin = $this->user('superadmin', null, 'superadmin');
        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip-vital.create'))
            ->assertOk()
            ->assertSee('ADIA')
            ->assertSee('Sumber Daya');
    }

    public function test_superadmin_can_edit_user_details_and_optional_password(): void
    {
        $superadmin = $this->user('superadmin', null, 'superadmin');
        $user = $this->user('user', 1, 'edit-target');
        $adminTuRole = Role::firstOrCreate(
            ['slug' => 'admin_tu'],
            ['name' => 'Admin TU']
        );

        $this->actingAs($superadmin)
            ->get(route('superadmin.users'))
            ->assertOk()
            ->assertSee('Edit User')
            ->assertSee('data-edit-action="' . route('superadmin.users.update', $user) . '"', false);

        $this->actingAs($superadmin)
            ->put(route('superadmin.users.update', $user), [
                'name' => 'User Updated',
                'username' => 'edit-target-updated',
                'password' => 'newsecurepass123',
                'role_id' => $adminTuRole->id,
                'pokja_id' => '',
                'status' => 'inactive',
            ])
            ->assertRedirect(route('superadmin.users'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('User Updated', $user->name);
        $this->assertSame('edit-target-updated', $user->username);
        $this->assertSame('edit-target-updated@simarsip.local', $user->email);
        $this->assertSame($adminTuRole->id, $user->role_id);
        $this->assertNull($user->pokja_id);
        $this->assertSame('inactive', $user->status);
        $this->assertTrue(Hash::check('newsecurepass123', $user->password));

        $this->actingAs($superadmin)
            ->put(route('superadmin.users.update', $user), [
                'name' => 'User Updated',
                'username' => 'edit-target-updated',
                'password' => '',
                'role_id' => $adminTuRole->id,
                'pokja_id' => '',
                'status' => 'inactive',
            ])
            ->assertRedirect(route('superadmin.users'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newsecurepass123', $user->fresh()->password));
    }

    public function test_superadmin_cannot_disable_own_account_when_editing_users(): void
    {
        $superadmin = $this->user('superadmin', null, 'superadmin');

        $this->actingAs($superadmin)
            ->from(route('superadmin.users'))
            ->put(route('superadmin.users.update', $superadmin), [
                'name' => $superadmin->name,
                'username' => $superadmin->username,
                'password' => '',
                'role_id' => $superadmin->role_id,
                'pokja_id' => '',
                'status' => 'inactive',
            ])
            ->assertRedirect(route('superadmin.users'))
            ->assertSessionHasErrors('role_id');

        $this->assertSame('active', $superadmin->fresh()->status);
    }

    public function test_superadmin_can_open_all_dashboard_notifications(): void
    {
        [$borrower, $ketua, $superadmin] = $this->loanActors();

        for ($number = 1; $number <= 6; $number++) {
            $peminjaman = $this->createWaitingLoan($borrower, 'Usulan Notifikasi ' . $number);
            $this->approveForFinalValidation($peminjaman, $ketua);
        }

        $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Lihat Semua Notifikasi')
            ->assertSee(route('superadmin.notifications.index'), false);

        $notificationsPage = $this->actingAs($superadmin)
            ->get(route('superadmin.notifications.index'))
            ->assertOk()
            ->assertSee('Semua Notifikasi')
            ->assertSee('aria-label="Kembali ke Dashboard"', false)
            ->assertSee('fa-chevron-left')
            ->assertSee('id="sidebar-resize-handle"', false)
            ->assertSee('superadmin-sidebar-width')
            ->assertSee('Peminjaman dari Pokja');

        $this->assertSame(6, $notificationsPage->viewData('notifications')->total());
        $this->assertSame(6, substr_count($notificationsPage->getContent(), 'Buka detail'));
    }

    public function test_superadmin_can_view_archive_document_inline(): void
    {
        Storage::fake('public');
        $superadmin = $this->user('superadmin', null, 'superadmin');
        $filePath = 'arsip/laporan-superadmin-uji.pdf';
        $fileContents = "%PDF-1.4\nQA archive preview\n%%EOF";
        Storage::disk('public')->put($filePath, $fileContents);
        $arsip = Arsip::create([
            'nama_arsip' => 'Arsip QA Superadmin',
            'file_path' => $filePath,
            'status' => 'aktif',
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee(route('superadmin.arsip.file.show', $arsip), false);

        $response = $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.file.show', $arsip));

        $response->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame($fileContents, $response->streamedContent());

        $arsip->update(['status' => 'dihapus']);
        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.file.show', $arsip))
            ->assertNotFound();
    }

    public function test_failed_superadmin_reply_keeps_loan_waiting_and_does_not_keep_uploaded_file(): void
    {
        Storage::fake('public');
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $peminjaman = $this->createWaitingLoan($admin);
        $this->approveForFinalValidation($peminjaman, $ketua);
        $this->actingAs($superadmin)->patch(
            route('superadmin.peminjaman.decision', $peminjaman),
            ['decision' => 'approve']
        );

        DB::unprepared("
            CREATE TRIGGER reject_test_loan_reply
            BEFORE INSERT ON surat_masuk_balasan
            BEGIN
                SELECT RAISE(FAIL, 'simulated database failure');
            END
        ");

        $this->actingAs($superadmin)
            ->post(route('superadmin.peminjaman.balasan.store', $peminjaman), [
                'isi_balasan' => 'Balasan gagal.',
                'lampiran_balasan' => UploadedFile::fake()->create('gagal.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHas('error', 'Balasan gagal disimpan. Periode peminjaman tidak berubah.');

        $this->assertSame('disetujui', $peminjaman->fresh()->status);
        $this->assertDatabaseCount('surat_masuk_balasan', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('balasan-surat'));
    }

    public function test_superadmin_reply_activates_loan_without_changing_period_and_expiry_keeps_history(): void
    {
        Storage::fake('public');
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $peminjaman = $this->createWaitingLoan($admin, 'Permohonan masa aktif');
        $peminjaman->update([
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
        ]);
        $this->approveForFinalValidation($peminjaman, $ketua);
        $this->actingAs($superadmin)->patch(
            route('superadmin.peminjaman.decision', $peminjaman),
            ['decision' => 'approve']
        );

        $startDate = $peminjaman->fresh()->tanggal_mulai->toDateString();
        $endDate = $peminjaman->fresh()->tanggal_selesai->toDateString();
        $this->actingAs($superadmin)
            ->post(route('superadmin.peminjaman.balasan.store', $peminjaman), [
                'isi_balasan' => 'Catatan dari Superadmin.',
                'lampiran_balasan' => UploadedFile::fake()->create('catatan-superadmin.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertSame('aktif', $peminjaman->fresh()->status);
        $this->assertSame($startDate, $peminjaman->fresh()->tanggal_mulai->toDateString());
        $this->assertSame($endDate, $peminjaman->fresh()->tanggal_selesai->toDateString());
        $this->assertTrue(Peminjaman::activeNow()->whereKey($peminjaman->id)->exists());
        $balasanSuperadmin = SuratMasukBalasan::firstOrFail();
        $this->assertTrue(Storage::disk('public')->exists($balasanSuperadmin->attachment_path));
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertSee('Permohonan masa aktif')
            ->assertSee('Catatan dari Superadmin.');
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.detail', $peminjaman))
            ->assertOk()
            ->assertSee('Catatan dari Superadmin.')
            ->assertSee('Lihat lampiran balasan');
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.balasan.file', [$peminjaman, $balasanSuperadmin]))
            ->assertOk();

        $peminjaman->update(['tanggal_selesai' => now()->subDay()->toDateString()]);
        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);

        $this->assertSame('selesai', $peminjaman->fresh()->status);
        $this->assertDatabaseHas('peminjamans', ['id' => $peminjaman->id]);
    }

    public function test_expired_active_loan_notifies_borrower_and_only_related_chair_once(): void
    {
        [$borrower, $chair] = $this->loanActors();
        $unrelatedChair = $this->user('ketua_pokja', 2, 'unrelated-chair');
        $loan = $this->createWaitingLoan($borrower, 'Arsip Uji Berakhir');
        $loan->update([
            'status' => 'aktif',
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);
        $loan->update(['status' => 'aktif']);
        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);

        $this->assertSame('selesai', $loan->fresh()->status);
        $this->assertSame('Selesai', $loan->fresh()->display_status);
        $this->assertCount(1, $borrower->notifications);
        $this->assertCount(1, $chair->notifications);
        $this->assertCount(0, $unrelatedChair->notifications);
        $this->assertSame(
            'Masa Peminjaman Arsip Telah Selesai',
            $borrower->notifications->first()->data['title']
        );
        $this->assertStringContainsString(
            '"Arsip Uji Berakhir"',
            $borrower->notifications->first()->data['message']
        );
        $this->assertSame(
            'Masa Peminjaman Arsip Telah Berakhir',
            $chair->notifications->first()->data['title']
        );
        $this->assertStringContainsString(
            '"qa-user"',
            $chair->notifications->first()->data['message']
        );
    }

    public function test_unexpired_rejected_cancelled_and_returned_loans_receive_no_expiry_notification(): void
    {
        [$borrower] = $this->loanActors();
        $unexpired = $this->createWaitingLoan($borrower, 'Belum Berakhir');
        $unexpired->update([
            'status' => 'aktif',
            'tanggal_selesai' => now()->toDateString(),
        ]);

        foreach (['menunggu_validasi', 'disetujui', 'ditolak', 'dibatalkan', 'dikembalikan'] as $status) {
            $loan = $this->createWaitingLoan($borrower, 'Status ' . $status);
            $loan->update([
                'status' => $status,
                'tanggal_selesai' => now()->subDay()->toDateString(),
            ]);
        }

        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);

        $this->assertCount(0, $borrower->fresh()->notifications);
        $this->assertSame('aktif', $unexpired->fresh()->status);
    }

    public function test_notification_history_is_private_and_opening_marks_it_read_and_opens_role_detail(): void
    {
        [$borrower, $chair] = $this->loanActors();
        $otherUser = $this->user('user', 2, 'other-pokja-user');
        $otherChair = $this->user('ketua_pokja', 2, 'other-pokja-chair');
        $loan = $this->createWaitingLoan($borrower, 'Arsip Notifikasi');
        $loan->update([
            'status' => 'aktif',
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);
        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);
        $borrowerNotification = $borrower->fresh()->notifications->firstOrFail();
        $chairNotification = $chair->fresh()->notifications->firstOrFail();

        $userNotificationsPage = $this->actingAs($borrower)
            ->get(route('user.notifications.index'))
            ->assertOk()
            ->assertSee('Riwayat Notifikasi')
            ->assertSee('Arsip Notifikasi')
            ->assertSee('data-role-sidebar', false)
            ->assertSee('Seluruh Arsip')
            ->assertSee('images/logo-wuri.webp')
            ->assertSee('SIMARSIP')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('fa-chevron-left')
            ->assertSee('id="logout-confirmation"', false)
            ->assertSee('Konfirmasi Logout')
            ->assertDontSee('fa-bell');
        preg_match('/<nav\b[^>]*data-sidebar-navigation[^>]*>(.*?)<\/nav>/s', $userNotificationsPage->getContent(), $userNavigation);
        $this->assertArrayHasKey(1, $userNavigation);
        $this->assertStringNotContainsString('Notifikasi', $userNavigation[1]);

        $this->actingAs($otherUser)
            ->get(route('user.notifications.index'))
            ->assertOk()
            ->assertDontSee('Arsip Notifikasi');
        $chairNotificationsPage = $this->actingAs($otherChair)
            ->get(route('ketua.notifications.index'))
            ->assertOk()
            ->assertDontSee('Arsip Notifikasi')
            ->assertSee('data-role-sidebar', false)
            ->assertSee('Seluruh Arsip')
            ->assertSee('images/logo-wuri.webp')
            ->assertSee('SIMARSIP')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('fa-chevron-left')
            ->assertSee('id="logout-confirmation"', false)
            ->assertSee('Konfirmasi Logout')
            ->assertDontSee('fa-bell');
        preg_match('/<nav\b[^>]*data-sidebar-navigation[^>]*>(.*?)<\/nav>/s', $chairNotificationsPage->getContent(), $chairNavigation);
        $this->assertArrayHasKey(1, $chairNavigation);
        $this->assertStringNotContainsString('Notifikasi', $chairNavigation[1]);
        $this->actingAs($borrower);
        $notificationBell = view('components.notification-bell')->render();
        $this->assertStringContainsString(
            '1 belum dibaca',
            $notificationBell
        );
        $this->assertStringContainsString('fa-regular fa-bell', $notificationBell);
        $this->assertStringNotContainsString('images/logo-wuri.webp', $notificationBell);
        $this->actingAs($otherUser)
            ->post(route('user.notifications.open', $borrowerNotification->id))
            ->assertNotFound();

        $this->actingAs($borrower)
            ->post(route('user.notifications.open', $borrowerNotification->id))
            ->assertRedirect(route('pokja.peminjaman.aktif.detail', $loan));
        $this->assertNotNull($borrowerNotification->fresh()->read_at);
        $this->assertSame(0, $borrower->fresh()->unreadNotifications()->count());
        $this->actingAs($borrower);
        $this->assertStringContainsString(
            '0 belum dibaca',
            view('components.notification-bell')->render()
        );

        $this->actingAs($chair)
            ->post(route('ketua.notifications.open', $chairNotification->id))
            ->assertRedirect(route('ketua.peminjaman.detail', $loan));
        $this->assertNotNull($chairNotification->fresh()->read_at);
        $this->actingAs($chair)
            ->get(route('ketua.peminjaman.detail', $loan))
            ->assertOk()
            ->assertSee('Detail Peminjaman')
            ->assertSee('qa-user');
        $this->actingAs($chair)
            ->get(route('ketua.dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi');
    }

    public function test_user_has_no_inter_pokja_mail_routes_or_sidebar_entries(): void
    {
        $this->assertFalse(Route::has('pokja.surat-masuk'));
        $this->assertFalse(Route::has('pokja.surat-keluar'));
        $this->assertFalse(Route::has('pokja.surat-masuk.balas'));
        $this->assertFalse(Route::has('pokja.peminjaman.aktif.balas'));
        $this->assertFalse(Route::has('pokja.peminjaman.aktif.balas.store'));
        $this->get('/dashboard-pokja/surat-masuk')->assertNotFound();
        $this->get('/dashboard-pokja/surat-keluar')->assertNotFound();

        $html = view('User.dashboard_pokja', [
            'totalArsip' => 0,
            'peminjamanAktif' => 0,
            'uploadArsip' => 0,
            'arsipTerbaru' => collect(),
        ])->render();

        $this->assertStringNotContainsString('> Surat Masuk<', $html);
        $this->assertStringNotContainsString('> Surat Keluar<', $html);
        $this->assertStringContainsString('Peminjaman Aktif', $html);
        $this->assertStringContainsString('images/logo-wuri.webp', $html);
        $this->assertStringNotContainsString('<i class="fa-solid fa-book-open', $html);
    }

    public function test_superuser_sidebar_uses_full_labels_without_team_icons(): void
    {
        $pokjas = collect([
            ['id' => 1, 'name' => 'ADIA', 'slug' => 'anti-dosa-pendidikan-dan-integritas-akademik'],
            ['id' => 2, 'name' => 'Sumber Daya', 'slug' => 'sumber-daya'],
            ['id' => 3, 'name' => 'Penjamin Mutu', 'slug' => 'penjaminan-mutu'],
        ])->map(fn (array $attributes) => (new Pokja())->forceFill($attributes));

        $html = view('Super_Admin.partials.sidebar_superadmin', ['pokjas' => $pokjas])->render();

        $this->assertStringContainsString('Anti Dosa Pendidikan dan Integritas Akademik', $html);
        $this->assertStringContainsString('Sumber Daya', $html);
        $this->assertStringContainsString('Penjamin Mutu', $html);
        $this->assertStringNotContainsString('fa-people-group', $html);
        $this->assertStringContainsString('images/logo-wuri.webp', $html);
        $this->assertStringContainsString('alt="Logo SIMARSIP"', $html);
        $this->assertStringContainsString('class="h-10 w-10 rounded-lg object-contain"', $html);
        $this->assertStringContainsString('id="logout-confirmation"', $html);
        $this->assertStringNotContainsString('<i class="fa-solid fa-book-open', $html);
        $this->assertStringNotContainsString('fa-solid fa-house', $html);
        $this->assertStringNotContainsString('fa-solid fa-users', $html);
        $this->assertStringNotContainsString('fa-solid fa-gear', $html);
    }

    private function assertDashboardActiveLoanCount(string $html, int $count): void
    {
        $this->assertMatchesRegularExpression(
            '/<p class="text-slate-500 text-sm font-semibold mb-2">Peminjaman Aktif<\/p>\s*<p class="text-3xl font-bold text-slate-800">' . $count . '<\/p>/',
            $html
        );
        $this->assertSame(1, substr_count($html, 'Peminjaman Aktif'));
    }

    private function loanActors(): array
    {
        $admin = $this->user('user', 1, 'qa-user');
        $ketua = $this->user('ketua_pokja', 1, 'ketua-pokja');
        $superadmin = $this->user('superadmin', null, 'superadmin');
        $this->user('admin_tu', null, 'admin-tu');

        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'Surat Dinas']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'Biasa']);
        DB::table('klasifikasi_arsips')->insert(['id' => 1, 'kode' => 'KL-01', 'judul' => 'Umum']);

        return [$admin, $ketua, $superadmin];
    }

    private function user(string $roleSlug, ?int $pokjaId, string $username): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => ucwords(str_replace('_', ' ', $roleSlug))]
        );

        if ($pokjaId !== null) {
            DB::table('pokjas')->updateOrInsert(
                ['id' => $pokjaId],
                ['name' => 'Pokja ' . $pokjaId, 'slug' => 'pokja-' . $pokjaId]
            );
        }

        return User::create([
            'username' => $username,
            'name' => $username,
            'email' => $username . '@example.test',
            'password' => 'password',
            'role_id' => $role->id,
            'pokja_id' => $pokjaId,
            'status' => 'active',
        ]);
    }

    private function createWaitingLoan(User $admin, string $name = 'Permohonan ditolak'): Peminjaman
    {
        return Peminjaman::create([
            'nama_surat' => $name,
            'kategori_id' => 1,
            'sifat_surat_id' => 1,
            'klasifikasi_arsip_id' => 1,
            'user_id' => $admin->id,
            'keperluan' => 'Keperluan uji.',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(4)->toDateString(),
            'keterangan' => 'Keperluan uji.',
            'status' => 'menunggu_validasi',
        ]);
    }

    private function approveForFinalValidation(Peminjaman $peminjaman, User $ketua): void
    {
        $this->actingAs($ketua)
            ->patch(route('ketua.peminjaman.decision', $peminjaman), ['decision' => 'approve'])
            ->assertRedirect();
    }
}