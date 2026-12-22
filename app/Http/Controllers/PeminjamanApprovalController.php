<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeminjamanDecisionRequest;
use App\Models\Arsip;
use App\Models\KategoriArsip;
use App\Models\KlasifikasiArsip;
use App\Models\Peminjaman;
use App\Models\PeminjamanValidation;
use App\Models\Pokja;
use App\Models\SifatSurat;
use App\Services\PeminjamanDecisionService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PeminjamanApprovalController extends Controller
{
    public function tuActiveLoans()
    {
        $user = Auth::user();

        $peminjamans = Peminjaman::with(['user.role', 'user.pokja', 'kategori', 'arsip'])
            ->activeNow()
            ->latest('tanggal_mulai')
            ->paginate(10);

        return view('Admin_TU.peminjaman_aktif_admintu', compact('peminjamans', 'user'));
    }

    public function tuArchiveReport(Request $request)
    {
        $namaSurat = $this->normalizeSearch($request->query('search'));
        $nomorDokumen = $this->normalizeSearch($request->query('nomor_dokumen'));
        $searchTokens = $this->searchTokens($namaSurat);
        $kodeKlasifikasi = trim((string) $request->query('kode_klasifikasi', ''));
        if ($request->query('pakai_klasifikasi') === '0') {
            $kodeKlasifikasi = '';
        }
        $tanggalDokumen = $request->query('tanggal');
        $kategoriId = $request->integer('kategori_id') ?: null;
        $sifatSuratId = $request->integer('sifat_surat_id') ?: null;
        $pokjaId = $request->integer('pokja_id') ?: null;

        $arsips = Arsip::with(['pokja', 'kategori', 'uploader', 'klasifikasiArsip', 'sifatSurat'])
            ->whereNotIn('status', ['dihapus'])
            ->when($searchTokens !== [], function ($query) use ($searchTokens) {
                foreach ($searchTokens as $token) {
                    $pattern = $this->searchLikePattern($token);

                    $query->where(function ($tokenQuery) use ($pattern) {
                        $tokenQuery->whereRaw('LOWER(arsips.nama_arsip) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(arsips.nomor_dokumen) LIKE ?', [$pattern])
                            ->orWhereHas('klasifikasiArsip', function ($klasifikasiQuery) use ($pattern) {
                                $klasifikasiQuery->whereRaw('LOWER(kode) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(judul) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(uraian) LIKE ?', [$pattern]);
                            })
                            ->orWhereHas('kategori', fn ($kategoriQuery) => $kategoriQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('pokja', fn ($pokjaQuery) => $pokjaQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]));
                    });
                }
            })
            ->when($nomorDokumen !== '', fn ($query) => $query->whereRaw(
                'LOWER(arsips.nomor_dokumen) LIKE ?',
                [$this->searchLikePattern(mb_strtolower($nomorDokumen))]
            ))
            ->when($kodeKlasifikasi !== '', fn ($query) => $query->whereHas('klasifikasiArsip', fn ($klasifikasi) => $klasifikasi->whereRaw('LOWER(kode) = ?', [mb_strtolower($kodeKlasifikasi)])))
            ->when($tanggalDokumen, fn ($query) => $query->whereDate('tanggal_dokumen', $tanggalDokumen))
            ->when($kategoriId, fn ($query) => $query->where('kategori_arsip_id', $kategoriId))
            ->when($sifatSuratId, fn ($query) => $query->where('sifat_surat_id', $sifatSuratId))
            ->when($pokjaId, fn ($query) => $query->where('pokja_id', $pokjaId))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $arsips->getCollection()->each(function (Arsip $arsip): void {
            $klasifikasi = $arsip->klasifikasiArsip;

            if (! $klasifikasi || $klasifikasi->masa_aktif_tahun === null) {
                $arsip->setAttribute('retensi_status', null);
                $arsip->setAttribute('retensi_keterangan', $klasifikasi?->keterangan);

                return;
            }

            $tanggalAcuan = $arsip->tanggal_dokumen ?? $arsip->created_at;
            $masihAktif = Carbon::parse($tanggalAcuan)->addYears($klasifikasi->masa_aktif_tahun)->endOfDay()->isFuture();

            $arsip->setAttribute('retensi_status', $masihAktif ? 'Aktif' : 'Inaktif');
            $arsip->setAttribute('retensi_keterangan', $masihAktif ? 'Masih Aktif' : $klasifikasi->keterangan);
        });

        $pokjas = Pokja::orderBy('name')->get();
        $kategoris = KategoriArsip::orderBy('name')->get();
        $sifatSurats = SifatSurat::orderBy('name')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();
        $totalArsip = Arsip::whereNotIn('status', ['dihapus'])->count();
        $totalArsipPokja = $pokjaId
            ? Arsip::where('pokja_id', $pokjaId)->whereNotIn('status', ['dihapus'])->count()
            : $totalArsip;

        return view('Admin_TU.laporanarsip_admintu', compact(
            'arsips',
            'pokjas',
            'kategoris',
            'sifatSurats',
            'namaSurat',
            'kodeKlasifikasi',
            'tanggalDokumen',
            'kategoriId',
            'pokjaId',
            'totalArsip',
            'totalArsipPokja'
        ) + ['filters' => [
            'search' => $namaSurat,
            'nomorDokumen' => $nomorDokumen,
            'tanggal' => $tanggalDokumen,
            'kategoriId' => $kategoriId,
            'sifatSuratId' => $sifatSuratId,
            'pokjaId' => $pokjaId,
            'kodeKlasifikasi' => $kodeKlasifikasi,
        ], 'klasifikasis' => $klasifikasis]);
    }

    public function showTuArchiveFile(Arsip $arsip)
    {
        abort_unless($arsip->status !== 'dihapus', 404);
        abort_unless($arsip->file_path && Storage::disk('arsip')->exists($arsip->file_path), 404);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('arsip');

        return $disk->response(
            $arsip->file_path,
            basename($arsip->file_path),
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    public function tuDashboard()
    {
        $menungguValidasi = Peminjaman::with([
            'user.role',
            'user.pokja',
            'kategori',
            'sifatSurat',
            'klasifikasiArsip',
            'arsip.kategori',
            'arsip.sifatSurat',
            'arsip.klasifikasiArsip',
            'arsip.pokja',
        ])
            ->readyForFinalValidation()
            ->latest('created_at')
            ->limit(5)
            ->get();

        $peminjamanAktif = Peminjaman::with(['user.role', 'user.pokja', 'kategori', 'arsip'])
            ->activeNow()
            ->latest('tanggal_mulai')
            ->limit(5)
            ->get();

        $totalPeminjamanAktif = Peminjaman::activeNow()->count();
        $totalMenungguValidasi = Peminjaman::readyForFinalValidation()->count();
        $totalArsip = Arsip::whereNotIn('status', ['dihapus'])->count();

        return view('Admin_TU.dashboard_admintu', compact(
            'menungguValidasi',
            'peminjamanAktif',
            'totalPeminjamanAktif',
            'totalMenungguValidasi',
            'totalArsip'
        ));
    }

    public function tuArchiveForm()
    {
        return view('Admin_TU.form_upload_admintu', [
            'kategoris' => KategoriArsip::orderBy('name')->get(),
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
            'pokjas' => Pokja::orderBy('name')->get(),
        ]);
    }

    public function storeTuArchive(Request $request)
    {
        $validatedData = $request->validate([
            'nama_arsip' => ['required', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'kategori_arsip_id' => ['required', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['required', 'exists:sifat_surats,id'],
            'klasifikasi_arsip_id' => ['nullable', 'exists:klasifikasi_arsips,id'],
            'pokja_id' => ['required', 'exists:pokjas,id'],
            'tanggal_dokumen' => ['required', 'date'],
            'file_arsip' => ['required', 'file', 'mimes:pdf,doc,docx,zip,rar,jpg,jpeg,png,gif,bmp,webp', 'max:5120'],
        ], [
            'file_arsip.max' => 'Ukuran file maksimal 5 MB.',
            'pokja_id.required' => 'Arsip tujuan / kelompok kerja wajib dipilih.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 255 karakter.',
        ]);

        $file = $request->file('file_arsip');
        $storedPath = null;

        try {
            DB::transaction(function () use ($file, $validatedData, &$storedPath) {
                $storedPath = $file->store('arsip', 'arsip');

                Arsip::create([
                    'nomor_dokumen' => $validatedData['nomor_dokumen'] ?? null,
                    'nama_arsip' => $validatedData['nama_arsip'],
                    'kategori_arsip_id' => $validatedData['kategori_arsip_id'],
                    'sifat_surat_id' => $validatedData['sifat_surat_id'],
                    'klasifikasi_arsip_id' => $validatedData['klasifikasi_arsip_id'] ?? null,
                    'pokja_id' => $validatedData['pokja_id'],
                    'tanggal_dokumen' => $validatedData['tanggal_dokumen'],
                    'file_path' => $storedPath,
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'status' => 'aktif',
                    'uploaded_by' => Auth::id(),
                ]);
            });
        } catch (\Throwable $e) {
            if ($storedPath && Storage::disk('arsip')->exists($storedPath)) {
                Storage::disk('arsip')->delete($storedPath);
            }

            throw $e;
        }

        return redirect()->route('admin-tu.laporan.arsip')->with('success', 'Arsip berhasil ditambahkan.');
    }

    public function ketuaIndex(Request $request)
    {
        $user = Auth::user();

        $pengajuan = Peminjaman::with([
            'user',
            'kategori',
            'sifatSurat',
            'klasifikasiArsip',
            'arsip.kategori',
            'arsip.pokja',
            'arsip.sifatSurat',
            'arsip.klasifikasiArsip',
        ])
            ->needsKetuaValidation()
            ->whereHas('user', function ($query) use ($user) {
                $query->where('pokja_id', $user->pokja_id);
            })
            ->where('user_id', '!=', $user->id)
            ->when(! $user->pokja_id, fn ($query) => $query->whereRaw('1 = 0'))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('Ketua_Pokja.validasi_upload_ketuapokja', compact('pengajuan'));
    }

    public function ketuaApproveAll()
    {
        $user = Auth::user();

        abort_unless(
            $user && $user->role && $user->role->slug === 'ketua_pokja',
            403,
            'Hanya Ketua Pokja yang berhak memvalidasi usulan.'
        );
        abort_if(! $user->pokja_id, 403, 'Akun Ketua Pokja belum terhubung dengan Pokja.');

        $approvedCount = DB::transaction(function () use ($user) {
            $pengajuan = Peminjaman::needsKetuaValidation()
                ->where('user_id', '!=', $user->id)
                ->whereHas('user', function ($query) use ($user) {
                    $query->where('pokja_id', $user->pokja_id);
                })
                ->lockForUpdate()
                ->get();

            foreach ($pengajuan as $peminjaman) {
                PeminjamanValidation::create([
                    'peminjaman_id' => $peminjaman->id,
                    'validator_id' => $user->id,
                    'status' => 'disetujui',
                    'alasan_penolakan' => null,
                    'validated_at' => now(),
                ]);
            }

            return $pengajuan->count();
        });

        if ($approvedCount === 0) {
            return back()->with('info', 'Tidak ada usulan yang menunggu validasi.');
        }

        return back()->with('success', 'Berhasil menerima semua usulan surat!');
    }

    public function ketuaDecision(PeminjamanDecisionRequest $request, Peminjaman $peminjaman, PeminjamanDecisionService $decisionService)
    {
        $user = Auth::user();

        abort_unless($user && $user->role && $user->role->slug === 'ketua_pokja', 403, 'Hanya Ketua Pokja yang berhak membuka halaman validasi ini.');
        abort_if(! $user->pokja_id, 403, 'Akun Ketua Pokja belum terhubung dengan Pokja.');
        abort_if(! $peminjaman->user, 404, 'Data pengaju peminjaman tidak ditemukan.');
        abort_if($peminjaman->user_id === $user->id, 403, 'Ketua Pokja tidak dapat memvalidasi pengajuannya sendiri.');
        abort_if((int) $peminjaman->user->pokja_id !== (int) $user->pokja_id, 403, 'Pengajuan ini bukan milik pokja yang Anda kelola.');
        abort_unless($peminjaman->status === 'menunggu_validasi', 409, 'Peminjaman sudah diproses sebelumnya.');
        abort_unless(
            Peminjaman::needsKetuaValidation()->whereKey($peminjaman->id)->exists(),
            403,
            'Pengajuan ini tidak sedang menunggu validasi Ketua Pokja.'
        );

        $isApprove = $request->isApproved();
        $decisionService->decideAsKetua(
            $peminjaman,
            $user,
            $isApprove,
            $request->rejectionReason()
        );

        return back()->with(
            'success',
            $isApprove
                ? 'Usulan disetujui Ketua Pokja dan diteruskan ke Admin TU/Superadmin untuk keputusan akhir.'
                : 'Peminjaman ditolak.'
        );
    }

    public function tuIndex(Request $request)
    {
        $user = Auth::user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'peminjaman_id' => ['nullable', 'integer', 'exists:peminjamans,id'],
            'kategori_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'pokja_id' => ['nullable', 'integer', 'exists:pokjas,id'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
        ]);
        $search = $this->normalizeSearch($filters['search'] ?? null);
        $nomorDokumen = $this->normalizeSearch($filters['nomor_dokumen'] ?? null);
        $nomorDokumenPattern = $nomorDokumen !== ''
            ? $this->searchLikePattern(mb_strtolower($nomorDokumen))
            : null;
        $peminjamanId = $filters['peminjaman_id'] ?? null;
        $searchPatterns = array_map(fn ($token) => $this->searchLikePattern($token), $this->searchTokens($search));
        $kategoriId = $filters['kategori_id'] ?? null;
        $sifatSuratId = $filters['sifat_surat_id'] ?? null;
        $pokjaId = $filters['pokja_id'] ?? null;
        $tanggalDokumen = $filters['tanggal_dokumen'] ?? null;
        $klasifikasiId = $filters['klasifikasi_arsip_id'] ?? null;

        $pengajuan = Peminjaman::with([
            'user.role',
            'user.pokja',
            'kategori',
            'sifatSurat',
            'klasifikasiArsip',
            'arsip.kategori',
            'arsip.pokja',
            'arsip.sifatSurat',
            'arsip.klasifikasiArsip',
        ])
            ->readyForFinalValidation()
            ->when($peminjamanId, fn ($query) => $query->whereKey($peminjamanId))
            ->when($nomorDokumenPattern !== null, function ($query) use ($nomorDokumenPattern) {
                $query->where(function ($numberQuery) use ($nomorDokumenPattern) {
                    $numberQuery->whereRaw('LOWER(peminjamans.nomor_dokumen) LIKE ?', [$nomorDokumenPattern])
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nomor_dokumen) LIKE ?', [$nomorDokumenPattern]));
                });
            })
            ->when($searchPatterns !== [], function ($query) use ($searchPatterns) {
                foreach ($searchPatterns as $pattern) {
                    $query->where(function ($searchQuery) use ($pattern) {
                        $searchQuery->whereRaw('LOWER(nama_surat) LIKE ?', [$pattern])
                            ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nama_arsip) LIKE ?', [$pattern]))
                            ->orWhereHas('kategori', fn ($kategoriQuery) => $kategoriQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('sifatSurat', fn ($sifatQuery) => $sifatQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('klasifikasiArsip', function ($klasifikasiQuery) use ($pattern) {
                                $klasifikasiQuery->whereRaw('LOWER(kode) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(judul) LIKE ?', [$pattern]);
                            })
                            ->orWhereHas('arsip.sifatSurat', fn ($sifatQuery) => $sifatQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('arsip.klasifikasiArsip', function ($klasifikasiQuery) use ($pattern) {
                                $klasifikasiQuery->whereRaw('LOWER(kode) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(judul) LIKE ?', [$pattern]);
                            })
                            ->orWhereHas('arsip.pokja', fn ($pokjaQuery) => $pokjaQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('user', function ($userQuery) use ($pattern) {
                                $userQuery->whereRaw('LOWER(name) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(username) LIKE ?', [$pattern])
                                    ->orWhereHas('pokja', fn ($pokjaQuery) => $pokjaQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]));
                            });
                    });
                }
            })
            ->when($kategoriId, function ($query) use ($kategoriId) {
                $query->where(function ($kategoriQuery) use ($kategoriId) {
                    $kategoriQuery->where('kategori_id', $kategoriId)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('kategori_arsip_id', $kategoriId));
                });
            })
            ->when($sifatSuratId, function ($query) use ($sifatSuratId) {
                $query->where(function ($sifatQuery) use ($sifatSuratId) {
                    $sifatQuery->where('sifat_surat_id', $sifatSuratId)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('sifat_surat_id', $sifatSuratId));
                });
            })
            ->when($tanggalDokumen, function ($query) use ($tanggalDokumen) {
                $query->where(function ($dateQuery) use ($tanggalDokumen) {
                    $dateQuery->whereDate('peminjamans.tanggal_mulai', $tanggalDokumen)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereDate('tanggal_dokumen', $tanggalDokumen));
                });
            })
            ->when($klasifikasiId, function ($query) use ($klasifikasiId) {
                $query->where(function ($klasifikasiQuery) use ($klasifikasiId) {
                    $klasifikasiQuery->where('klasifikasi_arsip_id', $klasifikasiId)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('klasifikasi_arsip_id', $klasifikasiId));
                });
            })
            ->when($pokjaId, function ($query) use ($pokjaId) {
                $query->where(function ($pokjaQuery) use ($pokjaId) {
                    $pokjaQuery->whereHas('user', function ($userQuery) use ($pokjaId) {
                        $userQuery->where('pokja_id', $pokjaId);
                    })->orWhereHas('arsip', function ($arsipQuery) use ($pokjaId) {
                        $arsipQuery->where('pokja_id', $pokjaId);
                    });
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $kategoris = KategoriArsip::orderBy('name')->get();
        $pokjas = Pokja::orderBy('name')->get();

        $view = Auth::user()->role?->slug === 'superadmin'
            ? 'Super_Admin.validasi_peminjaman_superadmin'
            : 'Admin_TU.validasi_admintu';

        return view($view, [
            'pengajuan' => $pengajuan,
            'kategoris' => $kategoris,
            'pokjas' => $pokjas,
            'kategoriId' => $kategoriId,
            'pokjaId' => $pokjaId,
            'user' => $user,
            'search' => $search,
            'nomorDokumen' => $nomorDokumen,
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
            'sifatSuratId' => $sifatSuratId,
            'tanggalDokumen' => $tanggalDokumen,
            'klasifikasiId' => $klasifikasiId,
        ]);
    }

    public function tuDecision(PeminjamanDecisionRequest $request, Peminjaman $peminjaman, PeminjamanDecisionService $decisionService)
    {
        $user = Auth::user();

        abort_unless(
            $user && in_array($user->role?->slug, ['admin_tu', 'superadmin'], true),
            403,
            'Hanya Admin TU atau Superadmin yang dapat memberikan keputusan akhir.'
        );
        $isApprove = $request->isApproved();
        $decided = $decisionService->decideAsFinal(
            $peminjaman,
            $user,
            $isApprove,
            $request->rejectionReason()
        );

        if (! $decided) {
            return back()->with('error', 'Usulan peminjaman sudah diproses sebelumnya.');
        }

        return back()->with(
            'success',
            $isApprove ? 'Usulan peminjaman berhasil diterima.' : 'Usulan peminjaman berhasil ditolak.'
        );
    }

    public function showSubmissionFile(Peminjaman $peminjaman)
    {
        $user = Auth::user();
        $role = $user?->role?->slug;
        $belongsToPokja = $user?->pokja_id
            && $peminjaman->user()->where('pokja_id', $user->pokja_id)->exists();

        abort_unless(
            in_array($role, ['admin_tu', 'superadmin'], true)
            || (in_array($role, ['user', 'ketua_pokja'], true) && $belongsToPokja),
            404
        );

        $peminjaman->loadMissing('arsip');
        $filePath = $peminjaman->file_pengajuan ?: $peminjaman->arsip?->file_path;
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('arsip');
        abort_unless($filePath && $disk->exists($filePath), 404);

        return $disk->response(
            $filePath,
            basename($filePath),
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }
}
