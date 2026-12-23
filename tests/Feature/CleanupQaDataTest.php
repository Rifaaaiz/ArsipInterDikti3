<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CleanupQaDataTest extends TestCase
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
        Storage::fake('arsip');

        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('username')->unique(); $t->string('name'); $t->string('password');
            $t->unsignedBigInteger('role_id')->nullable(); $t->string('status')->default('active'); $t->timestamps();
        });
        Schema::create('arsips', function (Blueprint $t): void {
            $t->id(); $t->string('nama_arsip'); $t->unsignedBigInteger('uploaded_by')->nullable();
            $t->string('file_path')->nullable(); $t->timestamp('deleted_at')->nullable(); $t->timestamps();
        });
        Schema::create('arsip_vitals', function (Blueprint $t): void {
            $t->id(); $t->unsignedBigInteger('arsip_id'); $t->timestamps();
        });
        Schema::create('peminjamans', function (Blueprint $t): void {
            $t->id(); $t->unsignedBigInteger('arsip_id')->nullable(); $t->unsignedBigInteger('user_id');
            $t->string('nama_surat'); $t->string('file_pengajuan')->nullable(); $t->timestamps();
        });
        Schema::create('peminjaman_validations', function (Blueprint $t): void {
            $t->id(); $t->unsignedBigInteger('peminjaman_id'); $t->unsignedBigInteger('validator_id'); $t->string('status');
        });
        Schema::create('surat_masuk_balasan', function (Blueprint $t): void {
            $t->id(); $t->unsignedBigInteger('arsip_id')->nullable(); $t->unsignedBigInteger('peminjaman_id')->nullable();
            $t->unsignedBigInteger('user_id'); $t->text('isi_balasan'); $t->string('attachment_path')->nullable(); $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t): void {
            $t->uuid('id')->primary(); $t->string('type'); $t->morphs('notifiable'); $t->json('data');
            $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('sessions', function (Blueprint $t): void {
            $t->string('id')->primary(); $t->foreignId('user_id')->nullable(); $t->longText('payload'); $t->integer('last_activity');
        });

        // Original accounts (must survive) and QA accounts.
        foreach ([1 => 'superadmin', 2 => 'adminpokja', 3 => 'ketuapokja', 4 => 'admintu',
            10 => 'QA_pokja', 11 => 'qa-ketua', 12 => 'QA_validator_real', 13 => 'quality_user'] as $id => $username) {
            DB::table('users')->insert(['id' => $id, 'username' => $username, 'name' => $username, 'password' => 'x']);
        }

        // Real data.
        DB::table('arsips')->insert(['id' => 100, 'nama_arsip' => 'Arsip asli', 'uploaded_by' => 2, 'file_path' => 'arsip/asli.pdf']);
        DB::table('peminjamans')->insert(['id' => 200, 'arsip_id' => 100, 'user_id' => 2, 'nama_surat' => 'Pinjam asli']);
        // QA data: archive + vital + loan + validations + reply + notification, sharing one file path with real data.
        DB::table('arsips')->insert(['id' => 101, 'nama_arsip' => 'QA arsip', 'uploaded_by' => 10, 'file_path' => 'arsip/qa.pdf']);
        DB::table('arsips')->insert(['id' => 102, 'nama_arsip' => 'QA arsip berbagi file', 'uploaded_by' => 10, 'file_path' => 'arsip/asli.pdf']);
        DB::table('arsip_vitals')->insert(['id' => 1, 'arsip_id' => 101]);
        DB::table('peminjamans')->insert(['id' => 201, 'arsip_id' => 101, 'user_id' => 10, 'nama_surat' => 'Pinjam QA', 'file_pengajuan' => 'pengajuan/qa.pdf']);
        DB::table('peminjaman_validations')->insert(['id' => 1, 'peminjaman_id' => 201, 'validator_id' => 11, 'status' => 'disetujui']);
        DB::table('peminjaman_validations')->insert(['id' => 2, 'peminjaman_id' => 201, 'validator_id' => 1, 'status' => 'disetujui']);
        DB::table('surat_masuk_balasan')->insert(['id' => 1, 'peminjaman_id' => 201, 'user_id' => 1, 'isi_balasan' => 'balas', 'attachment_path' => 'balasan/qa.png']);
        // QA validator that touched a real loan: conflict, account only deactivated.
        DB::table('peminjaman_validations')->insert(['id' => 3, 'peminjaman_id' => 200, 'validator_id' => 12, 'status' => 'disetujui']);

        DB::table('notifications')->insert([
            ['id' => 'n-qa-user', 'type' => 'X', 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => 10, 'data' => '{}'],
            ['id' => 'n-about-qa-loan', 'type' => 'X', 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => 1, 'data' => '{"peminjaman_id":201}'],
            ['id' => 'n-real', 'type' => 'X', 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => 1, 'data' => '{"peminjaman_id":200}'],
        ]);
        DB::table('sessions')->insert([
            ['id' => 's-qa', 'user_id' => 10, 'payload' => '', 'last_activity' => 0],
            ['id' => 's-real', 'user_id' => 1, 'payload' => '', 'last_activity' => 0],
        ]);

        foreach (['arsip/asli.pdf', 'arsip/qa.pdf', 'pengajuan/qa.pdf', 'balasan/qa.png'] as $path) {
            Storage::disk('arsip')->put($path, 'isi');
        }
    }

    public function test_dry_run_changes_nothing(): void
    {
        $this->artisan('simarsip:cleanup-qa')->assertExitCode(0);

        $this->assertSame(8, DB::table('users')->count());
        $this->assertSame(3, DB::table('arsips')->count());
        Storage::disk('arsip')->assertExists('arsip/qa.pdf');
        $this->assertSame([], Storage::disk('arsip')->files('_backup'));
    }

    public function test_execute_removes_only_qa_data_and_keeps_originals(): void
    {
        $this->artisan('simarsip:cleanup-qa', ['--execute' => true])->assertExitCode(0);

        // Originals and the non-matching "quality_user" survive; QA_pokja and qa-ketua are deleted.
        $this->assertEqualsCanonicalizing(
            ['superadmin', 'adminpokja', 'ketuapokja', 'admintu', 'QA_validator_real', 'quality_user'],
            DB::table('users')->pluck('username')->all()
        );
        $this->assertSame('inactive', DB::table('users')->where('username', 'QA_validator_real')->value('status'));
        $this->assertSame('active', DB::table('users')->where('username', 'superadmin')->value('status'));

        $this->assertSame([100], DB::table('arsips')->pluck('id')->all());
        $this->assertSame([200], DB::table('peminjamans')->pluck('id')->all());
        $this->assertSame([3], DB::table('peminjaman_validations')->pluck('id')->all());
        $this->assertSame(0, DB::table('surat_masuk_balasan')->count());
        $this->assertSame(0, DB::table('arsip_vitals')->count());
        $this->assertSame(['n-real'], DB::table('notifications')->pluck('id')->all());
        $this->assertSame(['s-real'], DB::table('sessions')->pluck('id')->all());

        // Files only used by QA rows are deleted; a file still used by real data is kept.
        Storage::disk('arsip')->assertExists('arsip/asli.pdf');
        Storage::disk('arsip')->assertMissing('arsip/qa.pdf');
        Storage::disk('arsip')->assertMissing('pengajuan/qa.pdf');
        Storage::disk('arsip')->assertMissing('balasan/qa.png');

        // A readable backup with the original rows was written before deleting.
        $backups = array_values(array_filter(Storage::disk('arsip')->files('_backup'), fn ($f) => str_contains($f, 'pre-qa-cleanup')));
        $this->assertCount(1, $backups);
        $dump = json_decode(gzdecode(Storage::disk('arsip')->get($backups[0])), true);
        $this->assertCount(8, $dump['users']);
        $this->assertCount(3, $dump['arsips']);
    }

    public function test_second_run_is_a_no_op_for_deleted_accounts(): void
    {
        $this->artisan('simarsip:cleanup-qa', ['--execute' => true])->assertExitCode(0);
        $this->artisan('simarsip:cleanup-qa', ['--execute' => true])->assertExitCode(0);

        $this->assertSame(6, DB::table('users')->count());
        $this->assertSame([100], DB::table('arsips')->pluck('id')->all());
    }

    public function test_execute_migration_runs_only_in_production_with_cloudinary_disk(): void
    {
        $migration = require database_path('migrations/2026_12_23_100000_execute_qa_cleanup.php');

        // Local/testing environment: nothing happens.
        $migration->up();
        $this->assertSame(8, DB::table('users')->count());

        $this->app['env'] = 'production';
        // Empty Cloudinary URL: the backup listing fails and is only logged, no network call.
        config(['filesystems.disks.arsip.driver' => 'cloudinary_private', 'cloudinary.cloud_url' => '']);
        $migration->up();

        $this->assertSame(6, DB::table('users')->count());
        $this->assertSame([100], DB::table('arsips')->pluck('id')->all());
    }
}
