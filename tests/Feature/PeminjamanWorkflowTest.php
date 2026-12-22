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
            $table->unsignedSmallInteger('masa_aktif_tahun')->nullable();
            $table->string('masa_aktif_catatan')->nullable();
            $table->unsignedSmallInteger('masa_inaktif_tahun')->nullable();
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
            $table->string('file_type')->nullable();
            $table->integer('file_size')->nullable();
            $table->string('submission_token')->nullable()->unique();
            $table->string('tanda_tangan')->nullable();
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

    public function test_role_specific_archive_pages_render_shared_views_with_correct_routes(): void
    {
        $ketua = $this->user('ketua_pokja', 1, 'ketua-archive-pages');
        $this->actingAs($ketua)
            ->get(route('ketua.ajukan'))
            ->assertOk()
            ->assertSee(route('ketua.peminjaman.form'), false)
            ->assertSee(route('ketua.upload'), false);

        $this->actingAs($ketua)
            ->get(route('ketua.upload'))
            ->assertOk()
            ->assertSee(route('ketua.arsip.form'), false)
            ->assertSee(route('ketua.riwayat.arsip'), false);

        $this->actingAs($ketua)
            ->get(route('ketua.arsip.form'))
            ->assertOk()
            ->assertSee(route('ketua.arsip.store'), false)
            ->assertSee(route('ketua.upload'), false)
            ->assertSee('Nama Surat <span class="text-red-600" aria-hidden="true">*</span></label>', false)
            ->assertSee('File Arsip <span class="text-red-600" aria-hidden="true">*</span></label>', false)
            ->assertSee('Apakah Anda yakin untuk mengupload file arsip ini?')
            ->assertSee('Masa Aktif</label>', false)
            ->assertSee('Masa Inaktif</label>', false);

        $user = $this->user('user', 1, 'user-archive-pages');
        $uploadedArchive = Arsip::create([
            'nama_arsip' => 'Arsip Badge Biru',
            'pokja_id' => $user->pokja_id,
            'uploaded_by' => $user->id,
            'file_path' => 'arsip/badge-biru.pdf',
        ]);
        $this->actingAs($user)
            ->get('/dashboard-pokja')
            ->assertOk()
            ->assertSee('<header class="mb-6 flex items-center justify-between gap-4">', false)
            ->assertSee('<h2 class="text-2xl font-bold">Dashboard User</h2>', false)
            ->assertSee('fa-regular fa-bell');

        $this->actingAs($user)
            ->get(route('peminjaman.ajukan'))
            ->assertOk()
            ->assertSee(route('peminjaman.form'), false);

        $this->get(route('peminjaman.riwayat'))
            ->assertOk()
            ->assertSee('class="block pl-11 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium transition shadow-sm">Ajukan Peminjaman</a>', false);

        $uploadResponse = $this->actingAs($user)
            ->get(route('arsip.index'))
            ->assertOk()
            ->assertSee(route('arsip.form'), false)
            ->assertSee('font-semibold text-blue-600">Aktif</span>', false)
            ->assertSee('id="archive-detail-modal"', false)
            ->assertSee('data-archive-detail-button', false)
            ->assertSee('data-applicant="user-archive-pages - user pokja 1"', false)
            ->assertSee('data-file-url="' . route('pokja.arsip.history.file', $uploadedArchive) . '"', false);
        $uploadResponse
            ->assertSee('id="submenu-arsip" class="overflow-hidden transition-all duration-300 max-h-40"', false)
            ->assertSee('id="ikon-panah" class="fa-solid fa-chevron-right text-xs transition-transform duration-300 rotate-90"', false);

        $this->get(route('arsip.riwayat'))
            ->assertOk()
            ->assertSee('id="archive-detail-modal"', false)
            ->assertSee('data-archive-detail-button', false)
            ->assertSee('data-file-url="' . route('pokja.arsip.history.file', $uploadedArchive) . '"', false)
            ->assertSee(
                'href="' . route('arsip.index') . '" aria-label="Kembali ke Upload Arsip"',
                false
            )
            ->assertSee('class="block pl-11 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium transition shadow-sm">Upload File Arsip</a>', false);

        $this->actingAs($user)
            ->get(route('arsip.form'))
            ->assertOk()
            ->assertSee(route('arsip.store'), false)
            ->assertSee('Nama Surat <span class="text-red-600" aria-hidden="true">*</span></label>', false)
            ->assertSee('File Arsip <span class="text-red-600" aria-hidden="true">*</span></label>', false)
            ->assertSee('Apakah Anda yakin untuk mengupload file arsip ini?')
            ->assertSee('Masa Aktif</label>', false)
            ->assertSee('Masa Inaktif</label>', false)
            ->assertSee('class="block pl-11 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium transition shadow-sm">Upload File Arsip</a>', false);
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
        Storage::fake('arsip');
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $nomorDokumen = 'LD/III-01.02/2026';
        $starts = now()->toDateString();
        $ends = now()->addDays(4)->toDateString();

        $this->actingAs($admin)
            ->get(route('peminjaman.form'))
            ->assertOk()
            ->assertSee('name="nomor_dokumen"', false)
            ->assertSee('Masukkan nomor dokumen')
            ->assertSee('Tanggal Mulai <span class="text-red-600" aria-hidden="true">*</span></label>', false)
            ->assertSee('File Pengajuan <span class="text-red-600" aria-hidden="true">*</span></label>', false)
            ->assertSee('Apakah Anda yakin untuk mengajukan peminjaman ini?')
            ->assertSee('class="block pl-11 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium transition shadow-sm">Ajukan Peminjaman</a>', false);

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
        $this->assertTrue(Storage::disk('arsip')->exists($peminjaman->file_pengajuan));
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
            ->get(route('admin-tu.peminjaman.validasi', ['nomor_dokumen' => $nomorDokumen]))
            ->assertOk()
            ->assertSee('name="nomor_dokumen" value="' . $nomorDokumen . '"', false)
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
        $this->assertTrue(Storage::disk('arsip')->exists($balasan->attachment_path));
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

        $peminjaman->update([
            'status' => 'ditolak',
            'file_pengajuan' => 'peminjaman/detail-popup.pdf',
        ]);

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
            ->assertSee('File Pengajuan')
            ->assertSee('href="' . route('pokja.peminjaman.file', $peminjaman) . '"', false)
            ->assertSee('class="flex w-full items-center justify-center rounded-md bg-blue-600', false)
            ->assertSee('>Lihat File</a>', false)
            ->assertDontSee('Lihat File Pengajuan')
            ->assertDontSee('<!DOCTYPE html>', false);
    }

    public function test_recent_loan_history_opens_details_in_modal_and_active_page_returns_to_apply(): void
    {
        [$user] = $this->loanActors();
        $peminjaman = $this->createWaitingLoan($user, 'Riwayat peminjaman popup');
        $detailUrl = route('pokja.peminjaman.aktif.detail', $peminjaman);

        $historyResponse = $this->actingAs($user)
            ->get(route('peminjaman.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat peminjaman popup')
            ->assertSee('data-detail-url="' . $detailUrl . '"', false)
            ->assertSee('id="detail-peminjaman-modal"', false)
            ->assertDontSee('<a href="' . $detailUrl . '"', false);

        $this->assertStringContainsString('Lihat</button>', $historyResponse->getContent());

        $this->actingAs($user)
            ->get(route('pokja.peminjaman.aktif'))
            ->assertOk()
            ->assertSee(
                'href="' . route('peminjaman.ajukan') . '" aria-label="Kembali ke Ajukan Peminjaman"',
                false
            );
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

    public function test_history_files_open_details_modal_before_file(): void
    {
        Storage::fake('arsip');
        [$borrower] = $this->loanActors();
        $borrower->update(['name' => 'Nama Tampilan']);
        DB::table('pokjas')->where('id', $borrower->pokja_id)->update(['name' => 'Kelembagaan']);
        Storage::disk('arsip')->put('arsip/uji-popup.pdf', 'archive file');
        Storage::disk('arsip')->put('peminjaman/uji-popup.pdf', 'loan file');
        $archive = Arsip::create([
            'nama_arsip' => 'Arsip Uji Popup',
            'nomor_dokumen' => 'ND/POPUP/001',
            'kategori_arsip_id' => 1,
            'sifat_surat_id' => 1,
            'klasifikasi_arsip_id' => 1,
            'pokja_id' => $borrower->pokja_id,
            'uploaded_by' => $borrower->id,
            'file_path' => 'arsip/uji-popup.pdf',
            'status' => 'aktif',
        ]);
        Arsip::create([
            'nama_arsip' => 'Arsip Uji Inaktif',
            'kategori_arsip_id' => 1,
            'sifat_surat_id' => 1,
            'klasifikasi_arsip_id' => 1,
            'pokja_id' => $borrower->pokja_id,
            'tanggal_dokumen' => now()->subYears(6)->toDateString(),
            'status' => 'aktif',
        ]);
        $loan = $this->createWaitingLoan($borrower, 'Peminjaman Uji Popup');
        $loan->update([
            'status' => 'ditolak',
            'file_pengajuan' => 'peminjaman/uji-popup.pdf',
        ]);
        $archiveFileUrl = route('pokja.arsip.history.file', $archive);
        $loanFileUrl = route('pokja.peminjaman.file', $loan);
        $loanDetailUrl = route('pokja.peminjaman.aktif.detail', $loan);

        $allHistoryResponse = $this->actingAs($borrower)
            ->get(route('pokja.history'))
            ->assertOk()
            ->assertSee('data-detail-url="' . $loanDetailUrl . '"', false)
            ->assertSee('id="detail-peminjaman-modal"', false);

        $archiveResponse = $this->get(route('pokja.history', ['filter' => 'arsip']))
            ->assertOk();
        $archiveResponse
            ->assertSee('id="archive-detail-modal"', false)
            ->assertSee('data-name="Arsip Uji Popup"', false)
            ->assertSee('data-applicant="' . $borrower->username . ' - user pokja kelembagaan"', false)
            ->assertSee('data-status="Aktif"', false)
            ->assertSee('Status')
            ->assertSee('text-blue-600"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Aktif', false)
            ->assertSee('text-blue-600"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Inaktif', false)
            ->assertSee('data-file-url="' . $archiveFileUrl . '"', false)
            ->assertDontSee('href="' . $archiveFileUrl . '"', false);
        $this->assertMatchesRegularExpression(
            '/<dd data-archive-status[^>]*>.*?<\/dl>\s*<section class="border-t border-slate-200 px-5 py-5 sm:px-6">\s*<h2 class="mb-3 text-sm font-bold text-slate-900">File Arsip<\/h2>\s*<a data-archive-file-link[^>]*class="flex w-full/s',
            $archiveResponse->getContent()
        );
        $this->get(route('arsip.seluruh.metadata', $archive))
            ->assertOk()
            ->assertJsonPath('diajukan_oleh', $borrower->username . ' - user pokja kelembagaan');
        $this->assertMatchesRegularExpression(
            '/<th[^>]*>Tanggal Upload<\/th>\s*<th[^>]*>Status<\/th>/s',
            $archiveResponse->getContent()
        );

        $loanResponse = $this->get(route('pokja.history', ['filter' => 'peminjaman']))
            ->assertOk()
            ->assertSee('data-detail-url="' . $loanDetailUrl . '"', false)
            ->assertSee('text-slate-700"><span class="h-2 w-2 rounded-full bg-slate-500"></span>Selesai', false)
            ->assertDontSee('data-file-url="' . $loanFileUrl . '"', false)
            ->assertDontSee('href="' . $loanFileUrl . '"', false);

        $this->get($loanDetailUrl, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'text/html',
        ])
            ->assertOk()
            ->assertSee('Peminjaman Uji Popup')
            ->assertSee('Pengaju')
            ->assertDontSee('<!DOCTYPE html>', false);

        $this->get($archiveFileUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($loanFileUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $otherPokjaUser = $this->user('user', 2, 'other-pokja');
        $this->actingAs($otherPokjaUser)
            ->get($archiveFileUrl)
            ->assertNotFound();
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
        Storage::fake('arsip');
        [$admin, $ketua, $superadmin] = $this->loanActors();
        $otherAdmin = $this->user('user', 2, 'admin-other');
        $peminjaman = $this->createWaitingLoan($admin, 'Surat Rahasia');
        $this->approveForFinalValidation($peminjaman, $ketua);
        $this->actingAs($superadmin)->patch(
            route('superadmin.peminjaman.decision', $peminjaman),
            ['decision' => 'approve']
        );
        Storage::disk('arsip')->put('balasan-surat/private.pdf', 'private');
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
        Storage::fake('arsip');
        $adminTu = $this->user('admin_tu', null, 'admin-tu');
        $filePath = 'arsip/laporan-uji.pdf';
        $fileContents = "%PDF-1.4\nQA archive preview\n%%EOF";
        Storage::disk('arsip')->put($filePath, $fileContents);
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

    public function test_superadmin_can_create_pokja_and_admin_tu_users_without_hidden_fields(): void
    {
        $superadmin = $this->user('superadmin', null, 'superadmin');
        DB::table('pokjas')->insert([
            'id' => 1,
            'name' => 'QA Kelompok Kerja',
            'slug' => 'qa-kelompok-kerja',
        ]);
        $adminPokjaRole = Role::firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'Admin Pokja']
        );
        $adminTuRole = Role::firstOrCreate(
            ['slug' => 'admin_tu'],
            ['name' => 'Admin TU']
        );

        foreach ([
            [
                'username' => 'QA_pokjabaru',
                'role_id' => $adminPokjaRole->id,
                'pokja_id' => 1,
            ],
            [
                'username' => 'QA_admintu',
                'role_id' => $adminTuRole->id,
                'pokja_id' => '',
            ],
        ] as $userData) {
            $this->actingAs($superadmin)
                ->post(route('superadmin.users.store'), $userData + ['password' => '12345678'])
                ->assertRedirect(route('superadmin.users'))
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success', 'User berhasil ditambahkan.');

            $createdUser = User::where('username', $userData['username'])->firstOrFail();
            $this->assertSame($userData['username'], $createdUser->name);
            $this->assertSame('active', $createdUser->status);
            $this->assertSame($userData['pokja_id'] === '' ? null : 1, $createdUser->pokja_id);
        }

        $this->actingAs($superadmin)
            ->post(route('superadmin.users.store'), [
                'username' => 'QA_invalid_user',
                'password' => 'short',
                'role_id' => $adminTuRole->id,
                'pokja_id' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('password');

        $this->actingAs($superadmin)
            ->get(route('superadmin.users'))
            ->assertOk()
            ->assertSee('The password field must be at least 8 characters.')
            ->assertSee('role="alert"', false);

        \Illuminate\Support\Facades\Auth::logout();
        $this->post('/login', [
            'username' => 'QA_pokjabaru',
            'password' => '12345678',
        ])->assertRedirect('/dashboard-pokja');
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
            ->assertSee('class="whitespace-nowrap text-xs font-semibold text-blue-600 hover:underline"', false)
            ->assertSee(route('superadmin.notifications.index'), false);

        $notificationsPage = $this->actingAs($superadmin)
            ->get(route('superadmin.notifications.index'))
            ->assertOk()
            ->assertSee('Semua Notifikasi')
            ->assertSee('aria-label="Kembali ke Dashboard"', false)
            ->assertSee('fa-chevron-left')
            ->assertSee('id="sidebar-resize-handle"', false)
            ->assertSee('superadmin-sidebar-width')
            ->assertSee('class="w-full max-w-400 flex-1 px-5 pb-10 sm:px-8"', false)
            ->assertSee('Peminjaman dari Pokja');

        $this->assertSame(6, $notificationsPage->viewData('notifications')->total());
        $this->assertSame(6, substr_count($notificationsPage->getContent(), 'Buka detail'));
    }

    public function test_superadmin_can_view_archive_document_inline(): void
    {
        Storage::fake('arsip');
        $superadmin = $this->user('superadmin', null, 'superadmin');
        $filePath = 'arsip/laporan-superadmin-uji.pdf';
        $fileContents = "%PDF-1.4\nQA archive preview\n%%EOF";
        Storage::disk('arsip')->put($filePath, $fileContents);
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

    public function test_superadmin_archive_edit_uses_authorized_file_route(): void
    {
        Storage::fake('arsip');
        Schema::create('arsip_vitals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('arsip_id')->unique();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });
        $superadmin = $this->user('superadmin', null, 'superadmin');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'QA Surat', 'slug' => 'qa-surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'QA Biasa']);
        $filePath = 'arsip/QA_arsip-lama.pdf';
        Storage::disk('arsip')->put($filePath, 'QA file contents');
        $arsip = Arsip::create([
            'nama_arsip' => 'QA Arsip Edit',
            'kategori_arsip_id' => 1,
            'sifat_surat_id' => 1,
            'file_path' => $filePath,
            'status' => 'aktif',
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.edit', $arsip))
            ->assertOk()
            ->assertSee(route('superadmin.arsip.file.show', $arsip), false)
            ->assertDontSee(asset('storage/' . $filePath), false);

        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.file.show', $arsip))
            ->assertOk();

        $this->actingAs($superadmin)
            ->put(route('superadmin.arsip.update', $arsip), [
                'nama_arsip' => 'QA Arsip Diperbarui',
                'kategori_arsip_id' => 1,
                'sifat_surat_id' => 1,
                'tanggal_dokumen' => now()->toDateString(),
                'tanda_tangan' => 'digital',
                'file_arsip' => UploadedFile::fake()->createWithContent('QA_arsip-baru.pdf', "%PDF-1.4\nQA updated\n%%EOF"),
            ])
            ->assertRedirect(route('superadmin.arsip.laporan'))
            ->assertSessionHas('success', 'Arsip berhasil diperbarui.');

        $arsip->refresh();
        $this->assertNotSame($filePath, $arsip->file_path);
        Storage::disk('arsip')->assertMissing($filePath);
        Storage::disk('arsip')->assertExists($arsip->file_path);
        $updatedFileResponse = $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.file.show', $arsip))
            ->assertOk();
        $this->assertSame("%PDF-1.4\nQA updated\n%%EOF", $updatedFileResponse->streamedContent());
    }

    public function test_final_validation_date_filter_matches_loan_start_date(): void
    {
        [$borrower, $ketua] = $this->loanActors();
        $peminjaman = $this->createWaitingLoan($borrower, 'QA Tanggal Validasi');
        $peminjaman->update(['tanggal_mulai' => '2026-01-15']);
        $this->approveForFinalValidation($peminjaman, $ketua);
        $adminTu = $this->user('admin_tu', null, 'QA_admin_tu_filter');

        $response = $this->actingAs($adminTu)
            ->get(route('admin-tu.peminjaman.validasi', [
                'search' => 'QA Tanggal Validasi',
                'tanggal_dokumen' => '2026-01-15',
            ]))
            ->assertOk();

        $this->assertSame(1, $response->viewData('pengajuan')->total());
    }

    public function test_failed_superadmin_reply_keeps_loan_waiting_and_does_not_keep_uploaded_file(): void
    {
        Storage::fake('arsip');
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
        $this->assertSame([], Storage::disk('arsip')->allFiles('balasan-surat'));
    }

    public function test_superadmin_reply_activates_loan_without_changing_period_and_expiry_keeps_history(): void
    {
        Storage::fake('arsip');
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
        $this->assertTrue(Storage::disk('arsip')->exists($balasanSuperadmin->attachment_path));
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

        $peminjaman->update(['tanggal_selesai' => now()->toDateString()]);
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.detail', $peminjaman))
            ->assertOk()
            ->assertSee('Lihat lampiran balasan');
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.balasan.file', [$peminjaman, $balasanSuperadmin]))
            ->assertOk();

        $peminjaman->update(['tanggal_selesai' => now()->subDay()->toDateString()]);
        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);

        $this->assertSame('selesai', $peminjaman->fresh()->status);
        $this->assertDatabaseHas('peminjamans', ['id' => $peminjaman->id]);
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.detail', $peminjaman))
            ->assertOk()
            ->assertSee('Catatan dari Superadmin.')
            ->assertDontSee('Lihat lampiran balasan');
        $this->actingAs($admin)
            ->get(route('pokja.peminjaman.aktif.balasan.file', [$peminjaman, $balasanSuperadmin]))
            ->assertNotFound();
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
            ->assertSee('Hari ini')
            ->assertSee('Tandai semua dibaca')
            ->assertSee('Lihat detail')
            ->assertSee('fa-regular fa-bell')
            ->assertSee('id="logout-confirmation"', false)
            ->assertSee('Konfirmasi Logout');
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
        $this->assertStringContainsString('Tandai semua dibaca', $notificationBell);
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

    public function test_marking_all_notifications_read_only_updates_the_authenticated_user(): void
    {
        [$borrower, $chair] = $this->loanActors();
        $loan = $this->createWaitingLoan($borrower, 'Notifikasi baca semua');
        $loan->update([
            'status' => 'aktif',
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);
        $this->artisan('peminjaman:complete-expired')->assertExitCode(0);

        $borrowerNotification = $borrower->fresh()->notifications()->firstOrFail();
        $chairNotification = $chair->fresh()->notifications()->firstOrFail();

        $this->actingAs($borrower)
            ->from(route('user.notifications.index'))
            ->post(route('user.notifications.read-all'))
            ->assertRedirect(route('user.notifications.index'));
        $this->assertNotNull($borrowerNotification->fresh()->read_at);
        $this->assertSame(1, $chair->fresh()->unreadNotifications()->count());

        $this->actingAs($chair)
            ->from(route('ketua.notifications.index'))
            ->post(route('ketua.notifications.read-all'))
            ->assertRedirect(route('ketua.notifications.index'));
        $this->assertNotNull($chairNotification->fresh()->read_at);
        $this->assertSame(0, $chair->fresh()->unreadNotifications()->count());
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

        $activeArchive = (new Arsip())->forceFill([
            'id' => 1,
            'nama_arsip' => 'Arsip Aktif',
            'status' => 'aktif',
            'file_path' => 'arsip/dashboard.pdf',
            'created_at' => now(),
        ]);
        $activeArchive->setRelation('latestPeminjaman', null);
        $activeArchive->setRelation('kategori', null);
        $activeArchive->setRelation('sifatSurat', null);
        $activeArchive->setRelation('klasifikasiArsip', null);

        $html = view('User.dashboard_pokja', [
            'totalArsip' => 0,
            'peminjamanAktif' => 0,
            'uploadArsip' => 0,
            'arsipTerbaru' => collect([$activeArchive]),
        ])->render();

        $this->assertStringNotContainsString('> Surat Masuk<', $html);
        $this->assertStringNotContainsString('> Surat Keluar<', $html);
        $this->assertStringContainsString('Peminjaman Aktif', $html);
        $this->assertStringContainsString('font-semibold text-blue-600">Aktif</span>', $html);
        $this->assertStringContainsString('data-dashboard-archive-view', $html);
        $this->assertStringContainsString('id="dashboard-archive-detail-modal"', $html);
        $this->assertStringContainsString('data-file-url="' . route('pokja.arsip.history.file', 1) . '"', $html);
        $this->assertStringNotContainsString('href="/storage/arsip/dashboard.pdf"', $html);
        $this->assertMatchesRegularExpression(
            '/<dd data-dashboard-archive-status[^>]*>.*?<\/dl>\s*<section class="border-t border-slate-200 px-5 py-5 sm:px-6">\s*<h2 class="mb-3 text-sm font-bold text-slate-900">File Arsip<\/h2>\s*<a data-dashboard-archive-file[^>]*class="flex w-full/s',
            $html
        );
        $this->assertStringContainsString('images/logo-wuri.webp', $html);
        $this->assertStringNotContainsString('<i class="fa-solid fa-book-open', $html);
    }

    public function test_archive_document_number_accepts_255_and_rejects_256_characters(): void
    {
        Storage::fake('arsip');
        $superadmin = $this->user('superadmin', null, 'superadmin');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'Surat', 'slug' => 'surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'Biasa']);
        DB::table('klasifikasi_arsips')->insert(['id' => 1, 'kode' => 'KL-01', 'judul' => 'Umum']);

        $validPayload = [
            'nama_arsip' => 'Arsip 255',
            'nomor_dokumen' => str_repeat('A', 255),
            'kategori_arsip_id' => 1,
            'sifat_surat_id' => 1,
            'klasifikasi_arsip_id' => 1,
            'tanggal_dokumen' => now()->toDateString(),
            'tanda_tangan' => 'digital',
            'submission_token' => (string) \Illuminate\Support\Str::uuid(),
            'file_arsip' => UploadedFile::fake()->create('arsip.pdf', 10, 'application/pdf'),
        ];

        $this->actingAs($superadmin)
            ->post(route('superadmin.arsip.store'), $validPayload)
            ->assertRedirect(route('superadmin.arsip.laporan'));
        $this->assertDatabaseHas('arsips', [
            'nama_arsip' => 'Arsip 255',
            'nomor_dokumen' => str_repeat('A', 255),
        ]);

        $invalidPayload = $validPayload;
        $invalidPayload['nama_arsip'] = 'Arsip 256';
        $invalidPayload['nomor_dokumen'] = str_repeat('B', 256);
        $invalidPayload['submission_token'] = (string) \Illuminate\Support\Str::uuid();
        $invalidPayload['file_arsip'] = UploadedFile::fake()->create('arsip-256.pdf', 10, 'application/pdf');

        $beforeCount = Arsip::count();
        $this->actingAs($superadmin)
            ->post(route('superadmin.arsip.store'), $invalidPayload)
            ->assertSessionHasErrors('nomor_dokumen');
        $this->assertSame($beforeCount, Arsip::count());
    }

    public function test_superadmin_archive_upload_shows_indonesian_required_field_errors(): void
    {
        Storage::fake('arsip');
        $superadmin = $this->user('superadmin', null, 'QA_superadmin_required_fields');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'QA Surat', 'slug' => 'qa-surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'QA Biasa']);
        DB::table('klasifikasi_arsips')->insert(['id' => 1, 'kode' => 'QA.01', 'judul' => 'QA Umum']);

        $validFields = [
            'nama_arsip' => 'QA Arsip Wajib',
            'kategori_arsip_id' => 1,
            'sifat_surat_id' => 1,
            'klasifikasi_arsip_id' => 1,
            'tanggal_dokumen' => now()->toDateString(),
            'tanda_tangan' => 'digital',
            'file_arsip' => UploadedFile::fake()->create('QA_arsip.pdf', 10, 'application/pdf'),
        ];
        $missingFields = [
            'nama_arsip' => 'Nama surat wajib diisi.',
            'tanggal_dokumen' => 'Tanggal upload wajib diisi.',
            'tanda_tangan' => 'Tanda tangan wajib dipilih.',
            'file_arsip' => 'File arsip wajib diunggah.',
        ];

        foreach ($missingFields as $field => $message) {
            $payload = $validFields;
            unset($payload[$field]);
            $payload['submission_token'] = (string) \Illuminate\Support\Str::uuid();
            if ($field !== 'file_arsip') {
                $payload['file_arsip'] = UploadedFile::fake()->create('QA_arsip.pdf', 10, 'application/pdf');
            }

            $this->actingAs($superadmin)
                ->post(route('superadmin.arsip.store'), $payload)
                ->assertSessionHasErrors([$field => $message]);
        }

        $this->assertSame(0, Arsip::count());
        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.form'))
            ->assertOk()
            ->assertSee('novalidate', false)
            ->assertSee('File arsip wajib diunggah.');
    }

    public function test_admin_tu_archive_form_posts_missing_pokja_for_indonesian_validation(): void
    {
        Storage::fake('arsip');
        $adminTu = $this->user('admin_tu', null, 'QA_admin_tu_required_pokja');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'QA Surat', 'slug' => 'qa-surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'QA Biasa']);

        $this->actingAs($adminTu)
            ->post(route('admin-tu.arsip.store'), [
                'nama_arsip' => 'QA Arsip Tanpa Pokja',
                'kategori_arsip_id' => 1,
                'sifat_surat_id' => 1,
                'tanggal_dokumen' => now()->toDateString(),
                'file_arsip' => UploadedFile::fake()->create('QA_arsip.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'pokja_id' => 'Arsip tujuan / kelompok kerja wajib dipilih.',
            ]);

        $this->actingAs($adminTu)
            ->get(route('admin-tu.arsip.form'))
            ->assertOk()
            ->assertSee('novalidate', false);
        $this->assertSame(0, Arsip::count());
    }

    public function test_duplicate_archive_submission_token_returns_idempotent_success_message(): void
    {
        Storage::fake('arsip');
        $superadmin = $this->user('superadmin', null, 'QA_superadmin_duplicate_archive');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'QA Surat', 'slug' => 'qa-surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'QA Biasa']);
        DB::table('klasifikasi_arsips')->insert(['id' => 1, 'kode' => 'QA.01', 'judul' => 'QA Umum']);
        $token = (string) \Illuminate\Support\Str::uuid();
        $payload = [
            'nama_arsip' => 'QA Arsip Idempoten',
            'kategori_arsip_id' => 1,
            'sifat_surat_id' => 1,
            'klasifikasi_arsip_id' => 1,
            'tanggal_dokumen' => now()->toDateString(),
            'tanda_tangan' => 'digital',
            'submission_token' => $token,
            'file_arsip' => UploadedFile::fake()->create('QA_arsip-pertama.pdf', 10, 'application/pdf'),
        ];

        $this->actingAs($superadmin)
            ->post(route('superadmin.arsip.store'), $payload)
            ->assertRedirect(route('superadmin.arsip.laporan'));

        $payload['file_arsip'] = UploadedFile::fake()->create('QA_arsip-duplikat.pdf', 10, 'application/pdf');
        $this->actingAs($superadmin)
            ->post(route('superadmin.arsip.store'), $payload)
            ->assertRedirect(route('superadmin.arsip.laporan'))
            ->assertSessionHas('success', 'Pengiriman ganda diabaikan; arsip sudah tersimpan.');

        $this->assertSame(1, Arsip::count());
        $this->assertCount(1, Storage::disk('arsip')->allFiles('arsip'));
        $this->actingAs($superadmin)
            ->get(route('superadmin.arsip.form'))
            ->assertOk()
            ->assertSee('back_forward', false)
            ->assertSee('sessionStorage.setItem(storageKey', false);
    }

    public function test_pokja_archive_required_fields_use_server_validation_messages(): void
    {
        Storage::fake('arsip');
        $user = $this->user('user', 1, 'QA_user_required_fields');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'QA Surat', 'slug' => 'qa-surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'QA Biasa']);

        $validFields = [
            'nama_arsip' => 'QA Arsip Wajib',
            'jenis_surat_id' => 1,
            'sifat_surat_id' => 1,
            'tanggal_dokumen' => now()->toDateString(),
            'tanda_tangan' => 'digital',
            'file_arsip' => UploadedFile::fake()->create('QA_arsip.pdf', 10, 'application/pdf'),
        ];
        $missingFields = [
            'nama_arsip' => 'Nama surat wajib diisi.',
            'tanggal_dokumen' => 'Tanggal upload wajib diisi.',
            'tanda_tangan' => 'Tanda tangan wajib dipilih.',
            'file_arsip' => 'File arsip wajib diunggah.',
        ];

        foreach ($missingFields as $field => $message) {
            $payload = $validFields;
            unset($payload[$field]);
            if ($field !== 'file_arsip') {
                $payload['file_arsip'] = UploadedFile::fake()->create('QA_arsip.pdf', 10, 'application/pdf');
            }

            $this->actingAs($user)
                ->post(route('arsip.store'), $payload)
                ->assertSessionHasErrors([$field => $message]);
        }

        $this->assertSame(0, Arsip::count());
        $this->actingAs($user)
            ->get(route('arsip.form'))
            ->assertOk()
            ->assertSee('novalidate', false)
            ->assertDontSee('reportValidity()', false);
    }

    public function test_superadmin_cannot_delete_own_account_and_sees_error_message(): void
    {
        $superadmin = $this->user('superadmin', null, 'QA_self_delete');

        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.users.delete', $superadmin))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Anda tidak dapat menghapus akun yang sedang digunakan.');

        $this->actingAs($superadmin)
            ->from(route('superadmin.users'))
            ->delete(route('superadmin.users.delete', $superadmin))
            ->assertRedirect(route('superadmin.users'))
            ->assertSessionHasErrors([
                'user' => 'Anda tidak dapat menghapus akun yang sedang digunakan.',
            ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.users'))
            ->assertOk()
            ->assertSee('id="modal-error" class="flex', false)
            ->assertSee('Anda tidak dapat menghapus akun yang sedang digunakan.');

        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
    }

    public function test_invalid_jenis_surat_filter_returns_validation_error_not_dashboard(): void
    {
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'Surat', 'slug' => 'surat']);
        $admin = $this->user('user', 1, 'invalid-filter-user');

        $this->actingAs($admin)
            ->get(route('arsip.seluruh', ['jenis_surat_id' => 999999]))
            ->assertRedirect(route('arsip.seluruh'))
            ->assertSessionHasErrors('jenis_surat_id');
    }

    public function test_reply_attachment_size_formats_and_history_access_are_validated(): void
    {
        Storage::fake('arsip');
        [$borrower, $chair, $superadmin] = $this->loanActors();
        $peminjaman = $this->createWaitingLoan($borrower, 'Lampiran Uji');
        $peminjaman->update(['status' => 'disetujui']);

        $oversized = $this->actingAs($superadmin)->post(
            route('superadmin.peminjaman.balasan.store', $peminjaman),
            [
                'isi_balasan' => 'Lampiran terlalu besar',
                'lampiran_balasan' => UploadedFile::fake()->create('lampiran.pdf', 5121, 'application/pdf'),
            ]
        );
        $oversized->assertSessionHasErrors('lampiran_balasan');
        $this->assertSame(0, $peminjaman->balasans()->count());

        $pdfReply = $this->actingAs($superadmin)->post(
            route('superadmin.peminjaman.balasan.store', $peminjaman),
            [
                'isi_balasan' => 'Lampiran PDF',
                'lampiran_balasan' => UploadedFile::fake()->create('lampiran.pdf', 5120, 'application/pdf'),
            ]
        );
        $pdfReply->assertRedirect();
        $pdfBalasan = $peminjaman->fresh()->balasans()->firstOrFail();
        $this->assertNotNull($pdfBalasan->attachment_path);
        Storage::disk('arsip')->assertExists($pdfBalasan->attachment_path);

        $jpgReply = $this->actingAs($superadmin)->post(
            route('superadmin.peminjaman.balasan.store', $peminjaman),
            [
                'isi_balasan' => 'Lampiran JPG',
                'lampiran_balasan' => UploadedFile::fake()->create('lampiran.jpg', 100, 'image/jpeg'),
            ]
        );
        $jpgReply->assertRedirect();
        $jpgBalasan = $peminjaman->fresh()->balasans()->where('isi_balasan', 'Lampiran JPG')->firstOrFail();
        $this->assertNotNull($jpgBalasan->attachment_path);
        Storage::disk('arsip')->assertExists($jpgBalasan->attachment_path);

        $this->actingAs($superadmin)
            ->get(route('superadmin.peminjaman.balasan.file', [$peminjaman, $jpgBalasan]))
            ->assertOk();
    }

    public function test_reply_form_keeps_invalid_attachment_selected_for_browser_validation(): void
    {
        [$borrower, $chair, $superadmin] = $this->loanActors();
        DB::table('pokjas')->where('id', 1)->update([
            'slug' => 'anti-dosa-pendidikan-dan-integritas-akademik',
        ]);
        $peminjaman = $this->createWaitingLoan($borrower, 'QA Lampiran Form');
        $peminjaman->update(['status' => 'disetujui']);

        $this->actingAs($superadmin)
            ->get(route('superadmin.surat-masuk.peminjaman.balas', ['adia', $peminjaman]))
            ->assertOk()
            ->assertSee("error.textContent = 'Ukuran file maksimal 5 MB.';", false)
            ->assertSee('form?.addEventListener(\'submit\'', false)
            ->assertDontSee("input.value = '';", false);
    }

    public function test_admin_tu_archive_rejects_256_character_document_number(): void
    {
        Storage::fake('arsip');
        $adminTu = $this->user('admin_tu', null, 'QA_admin_tu_archive');
        DB::table('jenis_surats')->insert(['id' => 1, 'name' => 'QA Surat', 'slug' => 'qa-surat']);
        DB::table('sifat_surats')->insert(['id' => 1, 'name' => 'QA Biasa']);
        DB::table('pokjas')->insert(['id' => 1, 'name' => 'QA Pokja', 'slug' => 'qa-pokja']);

        $this->actingAs($adminTu)
            ->post(route('admin-tu.arsip.store'), [
                'nama_arsip' => 'QA Arsip Terlalu Panjang',
                'nomor_dokumen' => str_repeat('Q', 256),
                'kategori_arsip_id' => 1,
                'sifat_surat_id' => 1,
                'pokja_id' => 1,
                'tanggal_dokumen' => now()->toDateString(),
                'file_arsip' => UploadedFile::fake()->create('QA_arsip.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'nomor_dokumen' => 'Nomor dokumen maksimal 255 karakter.',
            ]);

        $this->assertSame(0, Arsip::count());
    }

    public function test_user_with_related_data_gets_delete_error_message(): void
    {
        [$borrower, $chair, $superadmin] = $this->loanActors();
        $this->createWaitingLoan($borrower, 'QA Data Terkait');

        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.users.delete', $borrower))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'User masih memiliki data terkait dan tidak dapat dihapus.');

        $this->actingAs($superadmin)
            ->from(route('superadmin.users'))
            ->delete(route('superadmin.users.delete', $borrower))
            ->assertRedirect(route('superadmin.users'))
            ->assertSessionHasErrors([
                'user' => 'User masih memiliki data terkait dan tidak dapat dihapus.',
            ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.users'))
            ->assertOk()
            ->assertSee('id="modal-error" class="flex', false)
            ->assertSee('User masih memiliki data terkait dan tidak dapat dihapus.');

        $this->assertDatabaseHas('users', ['id' => $borrower->id]);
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
        DB::table('klasifikasi_arsips')->insert([
            'id' => 1,
            'kode' => 'KL-01',
            'judul' => 'Umum',
            'masa_aktif_tahun' => 5,
        ]);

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