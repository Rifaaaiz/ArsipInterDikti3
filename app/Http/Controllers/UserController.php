<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

use App\Models\Arsip;
use App\Models\Peminjaman;
use App\Models\KategoriArsip;
use App\Models\KlasifikasiArsip;
use App\Models\SifatSurat;
use App\Models\SuratMasukBalasan;
use App\Models\User;

class UserController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();

        // Pastikan user punya pokja
        $pokjaId = $user->pokja_id;

        // Total arsip milik Pokja yang sedang login
        $totalArsip = Arsip::where('pokja_id', $pokjaId)
            ->whereNotIn('status', ['dihapus'])
            ->count();

        $peminjamanAktif = Peminjaman::whereHas('user', function ($query) use ($pokjaId) {
            $query->where('pokja_id', $pokjaId);
        })
            ->activeNow()
            ->count();

        // Hitung arsip Pokja yang benar-benar memiliki file tersimpan.
        $uploadArsip = Arsip::where('pokja_id', $pokjaId)
            ->whereNotIn('status', ['dihapus'])
            ->whereNotNull('file_path')
            ->count();

        $arsipTerbaru = Arsip::with(['kategori', 'klasifikasiArsip', 'sifatSurat', 'latestPeminjaman'])
            ->where('pokja_id', $pokjaId)
            ->whereNotIn('status', ['dihapus'])
            ->latest()
            ->take(5)
            ->get();

        return view('User.dashboard_pokja', compact(
            'totalArsip',
            'peminjamanAktif',
            'uploadArsip',
            'arsipTerbaru'
        ));
    }

    public function upload()
    {
        $user = Auth::user();
        $pokjaId = $user->pokja_id;

        // Daftar arsip milik Pokja yang sedang login, arsip terbaru di atas.
        // Relasi kategori arsip di Model Arsip bernama "kategori", bukan
        // "kategoriArsip", jadi eager-load-nya harus mengikuti nama itu.
        $arsips = Arsip::with(['kategori', 'sifatSurat', 'klasifikasiArsip', 'uploader.role', 'pokja'])
            ->where('pokja_id', $pokjaId)
            ->whereNotIn('status', ['dihapus'])
            ->latest()
            ->paginate(10);
        $this->attachArchiveApplicantLabels($arsips);

        return view('User.upload_arsip_pokja', compact('arsips'));
    }

    private function formatApplicantLabel(?string $username, ?string $roleSlug, ?string $pokjaName): string
    {
        $role = mb_strtolower(str_replace('_', ' ', trim((string) $roleSlug)));
        if ($role === 'ketua pokja') {
            $role = 'ketua';
        }

        $pokja = preg_replace('/^pokja\s+/i', '', trim((string) $pokjaName)) ?? '';
        $roleAndPokja = trim($role . ($pokja !== '' ? ' pokja ' . mb_strtolower($pokja) : ''));

        return $username
            ? trim($username) . ($roleAndPokja !== '' ? ' - ' . $roleAndPokja : '')
            : '-';
    }

    private function attachArchiveApplicantLabels(LengthAwarePaginator $archives): void
    {
        foreach ($archives as $archive) {
            $archive->setAttribute('applicant_label', $this->formatApplicantLabel(
                $archive->uploader?->username,
                $archive->uploader?->role?->slug,
                $archive->pokja?->name
            ));
        }
    }

    public function seluruhArsip(Request $request)
    {
        try {
            $filters = $request->validate([
                'nama_surat' => ['nullable', 'string', 'max:255'],
                'nomor_dokumen' => ['nullable', 'string', 'max:255'],
                'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
                'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
                'tanda_tangan' => ['nullable', 'in:digital,konvensional'],
                'tanggal_dokumen' => ['nullable', 'date'],
                'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
            ], [
                'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
                'jenis_surat_id.exists' => 'Jenis surat yang dipilih tidak tersedia.',
                'sifat_surat_id.integer' => 'Sifat surat yang dipilih tidak valid.',
                'sifat_surat_id.exists' => 'Sifat surat yang dipilih tidak tersedia.',
            ]);
        } catch (ValidationException $exception) {
            $routeName = Auth::user()?->role?->slug === 'ketua_pokja'
                ? 'ketua.arsip.seluruh'
                : 'arsip.seluruh';

            return redirect()
                ->route($routeName)
                ->withErrors($exception->errors())
                ->withInput();
        }
        $query = Arsip::query()
            ->select([
                'id',
                'nama_arsip',
                'nomor_dokumen',
                'kategori_arsip_id',
                'sifat_surat_id',
                'pokja_id',
                'uploaded_by',
                'klasifikasi_arsip_id',
                'tanggal_dokumen',
                'created_at',
                'status',
            ])
            ->with(['kategori', 'sifatSurat', 'pokja', 'klasifikasiArsip'])
            ->whereNotIn('status', ['dihapus']);

        foreach (['nama_surat' => 'nama_arsip', 'nomor_dokumen' => 'nomor_dokumen'] as $filter => $column) {
            $value = $this->normalizeSearch($filters[$filter] ?? '');
            if ($value !== '') {
                $query->whereRaw(
                    'LOWER(' . $column . ') LIKE ?',
                    [$this->searchLikePattern(mb_strtolower($value))]
                );
            }
        }

        $arsips = $query
            ->when($filters['jenis_surat_id'] ?? null, fn ($builder, $id) => $builder->where('kategori_arsip_id', $id))
            ->when($filters['sifat_surat_id'] ?? null, fn ($builder, $id) => $builder->where('sifat_surat_id', $id))
            ->when($filters['tanda_tangan'] ?? null, fn ($builder, $value) => $builder->where('tanda_tangan', $value))
            ->when($filters['tanggal_dokumen'] ?? null, fn ($builder, $date) => $builder->whereDate('tanggal_dokumen', $date))
            ->when($filters['klasifikasi_arsip_id'] ?? null, fn ($builder, $id) => $builder->where('klasifikasi_arsip_id', $id))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $view = Auth::user()->role?->slug === 'ketua_pokja'
            ? 'Ketua_Pokja.seluruh_arsip_ketuapokja'
            : 'User.seluruh_arsip_pokja';

        return view($view, [
            'arsips' => $arsips,
            'jenisSurats' => KategoriArsip::orderBy('name')->get(),
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
            'filters' => $filters,
        ]);
    }

    public function metadataSeluruhArsip(string $arsipId)
    {
        $arsip = Arsip::query()
            ->select([
                'id',
                'nama_arsip',
                'nomor_dokumen',
                'kategori_arsip_id',
                'sifat_surat_id',
                'pokja_id',
                'uploaded_by',
                'klasifikasi_arsip_id',
                'tanggal_dokumen',
                'created_at',
                'tanda_tangan',
                'keterangan',
                'status',
            ])
            ->with([
                'kategori:id,name',
                'sifatSurat:id,name',
                'pokja:id,name',
                'uploader:id,username,role_id,pokja_id',
                'uploader.role:id,slug',
                'uploader.pokja:id,name',
                'klasifikasiArsip:id,kode,masa_aktif_tahun,masa_aktif_catatan,masa_inaktif_tahun',
            ])
            ->whereNotIn('status', ['dihapus'])
            ->findOrFail($arsipId);
        $klasifikasi = $arsip->klasifikasiArsip;

        $masaAktif = null;
        if ($klasifikasi) {
            if ($klasifikasi->masa_aktif_tahun !== null) {
                $masaAktif = $klasifikasi->masa_aktif_tahun . ' tahun';
                if ($klasifikasi->masa_aktif_catatan) {
                    $masaAktif .= ' (' . $klasifikasi->masa_aktif_catatan . ')';
                }
            } else {
                $masaAktif = $klasifikasi->masa_aktif_catatan ?: null;
            }
        }

        return response()->json([
            'nama_arsip' => $arsip->nama_arsip,
            'diajukan_oleh' => $this->formatApplicantLabel(
                $arsip->uploader?->username,
                $arsip->uploader?->role?->slug,
                $arsip->uploader?->pokja?->name
            ),
            'nomor_dokumen' => $arsip->nomor_dokumen,
            'jenis_surat' => $arsip->kategori?->name,
            'kategori' => $arsip->kategori?->name,
            'sifat_surat' => $arsip->sifatSurat?->name,
            'pokja' => $arsip->pokja?->name,
            'kode_klasifikasi' => $klasifikasi?->kode,
            'tanggal_upload' => $arsip->created_at?->format('d/m/Y'),
            'masa_aktif' => $masaAktif,
            'masa_inaktif' => $klasifikasi?->masa_inaktif_tahun !== null
                ? $klasifikasi->masa_inaktif_tahun . ' tahun'
                : null,
            'tanda_tangan' => $arsip->tanda_tangan,
            'keterangan' => $arsip->keterangan,
            'status' => $arsip->status,
        ]);
    }

    public function history(Request $request)
    {
        $user = Auth::user();
        $filters = $request->validate([
            'filter' => ['nullable', 'in:semua,arsip,peminjaman'],
            'search' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
        ]);
        $filter = $filters['filter'] ?? 'semua';
        $search = $this->normalizeSearch($filters['search'] ?? '');
        $searchPatterns = array_map(
            fn ($token) => $this->searchLikePattern($token),
            $this->searchTokens($search)
        );
        $nomorDokumen = $this->normalizeSearch($filters['nomor_dokumen'] ?? '');
        $nomorDokumenPattern = $nomorDokumen === ''
            ? null
            : $this->searchLikePattern(mb_strtolower($nomorDokumen));

        $arsipQuery = DB::table('arsips as arsip')
            ->leftJoin('jenis_surats as jenis_arsip', 'jenis_arsip.id', '=', 'arsip.kategori_arsip_id')
            ->leftJoin('sifat_surats as sifat_arsip', 'sifat_arsip.id', '=', 'arsip.sifat_surat_id')
            ->leftJoin('klasifikasi_arsips as klasifikasi_arsip', 'klasifikasi_arsip.id', '=', 'arsip.klasifikasi_arsip_id')
            ->leftJoin('users as pengaju_arsip', 'pengaju_arsip.id', '=', 'arsip.uploaded_by')
            ->leftJoin('roles as role_pengaju_arsip', 'role_pengaju_arsip.id', '=', 'pengaju_arsip.role_id')
            ->leftJoin('pokjas as pokja_pengaju_arsip', 'pokja_pengaju_arsip.id', '=', 'pengaju_arsip.pokja_id')
            ->where('arsip.pokja_id', $user->pokja_id)
            ->whereNotIn('arsip.status', ['dihapus'])
            ->when($searchPatterns !== [], function ($query) use ($searchPatterns) {
                foreach ($searchPatterns as $pattern) {
                    $query->where(function ($searchQuery) use ($pattern) {
                        $searchQuery->whereRaw('LOWER(arsip.nama_arsip) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(jenis_arsip.name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(sifat_arsip.name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_arsip.kode) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_arsip.judul) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_arsip.uraian) LIKE ?', [$pattern]);
                    });
                }
            })
            ->when($nomorDokumenPattern !== null, fn ($query) => $query->whereRaw('LOWER(arsip.nomor_dokumen) LIKE ?', [$nomorDokumenPattern]))
            ->when($filters['jenis_surat_id'] ?? null, fn ($query, $id) => $query->where('arsip.kategori_arsip_id', $id))
            ->when($filters['sifat_surat_id'] ?? null, fn ($query, $id) => $query->where('arsip.sifat_surat_id', $id))
            ->when($filters['tanggal_dokumen'] ?? null, fn ($query, $date) => $query->whereDate('arsip.tanggal_dokumen', $date))
            ->when($filters['klasifikasi_arsip_id'] ?? null, fn ($query, $id) => $query->where('arsip.klasifikasi_arsip_id', $id))
            ->select([
                DB::raw("'arsip' as jenis"),
                'arsip.id',
                'arsip.nama_arsip as nama',
                'pengaju_arsip.username as username_pengaju',
                'role_pengaju_arsip.slug as role_pengaju',
                'pokja_pengaju_arsip.name as nama_pokja_pengaju',
                'arsip.nomor_dokumen',
                'jenis_arsip.name as jenis_surat',
                'sifat_arsip.name as sifat_surat',
                'klasifikasi_arsip.kode as kode_klasifikasi',
                'arsip.created_at as tanggal_upload',
                'arsip.tanggal_dokumen',
                'klasifikasi_arsip.masa_aktif_tahun',
                'arsip.status',
                'arsip.file_path',
            ]);

        $today = now()->toDateString();
        $peminjamanQuery = DB::table('peminjamans')
            ->join('users as peminjam_user', 'peminjam_user.id', '=', 'peminjamans.user_id')
            ->leftJoin('roles as peminjam_role', 'peminjam_role.id', '=', 'peminjam_user.role_id')
            ->leftJoin('pokjas as pokja_peminjam', 'pokja_peminjam.id', '=', 'peminjam_user.pokja_id')
            ->leftJoin('arsips as arsip_peminjaman', 'arsip_peminjaman.id', '=', 'peminjamans.arsip_id')
            ->leftJoin('jenis_surats as jenis_peminjaman', 'jenis_peminjaman.id', '=', 'peminjamans.kategori_id')
            ->leftJoin('jenis_surats as jenis_arsip_peminjaman', 'jenis_arsip_peminjaman.id', '=', 'arsip_peminjaman.kategori_arsip_id')
            ->leftJoin('sifat_surats as sifat_peminjaman', 'sifat_peminjaman.id', '=', 'peminjamans.sifat_surat_id')
            ->leftJoin('sifat_surats as sifat_arsip_peminjaman', 'sifat_arsip_peminjaman.id', '=', 'arsip_peminjaman.sifat_surat_id')
            ->leftJoin('klasifikasi_arsips as klasifikasi_peminjaman', 'klasifikasi_peminjaman.id', '=', 'peminjamans.klasifikasi_arsip_id')
            ->leftJoin('klasifikasi_arsips as klasifikasi_arsip_peminjaman', 'klasifikasi_arsip_peminjaman.id', '=', 'arsip_peminjaman.klasifikasi_arsip_id')
            ->where('peminjam_user.pokja_id', $user->pokja_id ?? 0)
            ->where(function ($query) use ($today) {
                $query->whereIn('peminjamans.status', ['ditolak', 'selesai', 'dikembalikan'])
                    ->orWhere(function ($expiredQuery) use ($today) {
                        $expiredQuery->where('peminjamans.status', 'aktif')
                            ->whereDate('peminjamans.tanggal_selesai', '<', $today);
                    });
            })
            ->when($searchPatterns !== [], function ($query) use ($searchPatterns) {
                foreach ($searchPatterns as $pattern) {
                    $query->where(function ($searchQuery) use ($pattern) {
                        $searchQuery->whereRaw('LOWER(peminjamans.nama_surat) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(arsip_peminjaman.nama_arsip) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(jenis_peminjaman.name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(jenis_arsip_peminjaman.name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(sifat_peminjaman.name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(sifat_arsip_peminjaman.name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_peminjaman.kode) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_arsip_peminjaman.kode) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_peminjaman.judul) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_arsip_peminjaman.judul) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_peminjaman.uraian) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(klasifikasi_arsip_peminjaman.uraian) LIKE ?', [$pattern]);
                    });
                }
            })
            ->when($nomorDokumenPattern !== null, function ($query) use ($nomorDokumenPattern) {
                $query->where(function ($numberQuery) use ($nomorDokumenPattern) {
                    $numberQuery->whereRaw('LOWER(peminjamans.nomor_dokumen) LIKE ?', [$nomorDokumenPattern])
                        ->orWhereRaw('LOWER(arsip_peminjaman.nomor_dokumen) LIKE ?', [$nomorDokumenPattern]);
                });
            })
            ->when($filters['jenis_surat_id'] ?? null, function ($query, $id) {
                $query->where(function ($subQuery) use ($id) {
                    $subQuery->where('peminjamans.kategori_id', $id)
                        ->orWhere('arsip_peminjaman.kategori_arsip_id', $id);
                });
            })
            ->when($filters['sifat_surat_id'] ?? null, function ($query, $id) {
                $query->where(function ($subQuery) use ($id) {
                    $subQuery->where('peminjamans.sifat_surat_id', $id)
                        ->orWhere('arsip_peminjaman.sifat_surat_id', $id);
                });
            })
            ->when($filters['tanggal_dokumen'] ?? null, fn ($query, $date) => $query->whereDate('arsip_peminjaman.tanggal_dokumen', $date))
            ->when($filters['klasifikasi_arsip_id'] ?? null, function ($query, $id) {
                $query->where(function ($subQuery) use ($id) {
                    $subQuery->where('peminjamans.klasifikasi_arsip_id', $id)
                        ->orWhere('arsip_peminjaman.klasifikasi_arsip_id', $id);
                });
            })
            ->select([
                DB::raw("'peminjaman' as jenis"),
                'peminjamans.id',
                DB::raw('COALESCE(arsip_peminjaman.nama_arsip, peminjamans.nama_surat) as nama'),
                'peminjam_user.username as username_pengaju',
                'peminjam_role.slug as role_pengaju',
                'pokja_peminjam.name as nama_pokja_pengaju',
                DB::raw('COALESCE(peminjamans.nomor_dokumen, arsip_peminjaman.nomor_dokumen) as nomor_dokumen'),
                DB::raw('COALESCE(jenis_peminjaman.name, jenis_arsip_peminjaman.name) as jenis_surat'),
                DB::raw('COALESCE(sifat_peminjaman.name, sifat_arsip_peminjaman.name) as sifat_surat'),
                DB::raw('COALESCE(klasifikasi_peminjaman.kode, klasifikasi_arsip_peminjaman.kode) as kode_klasifikasi'),
                'peminjamans.updated_at as tanggal_upload',
                DB::raw('NULL as tanggal_dokumen'),
                DB::raw('NULL as masa_aktif_tahun'),
                DB::raw("CASE WHEN peminjamans.status = 'aktif' AND peminjamans.tanggal_selesai < '{$today}' THEN 'selesai' ELSE peminjamans.status END as status"),
                DB::raw('COALESCE(arsip_peminjaman.file_path, peminjamans.file_pengajuan) as file_path'),
            ]);

        $historyQuery = match ($filter) {
            'arsip' => $arsipQuery,
            'peminjaman' => $peminjamanQuery,
            default => $arsipQuery->unionAll($peminjamanQuery),
        };

        $history = DB::query()
            ->fromSub($historyQuery, 'history')
            ->orderByDesc('tanggal_upload')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $history->getCollection()->transform(function ($item) {
            $item->nama_pengaju = $this->formatApplicantLabel(
                $item->username_pengaju,
                $item->role_pengaju,
                $item->nama_pokja_pengaju
            );

            if ($item->jenis === 'peminjaman') {
                $item->status_tampilan = 'Selesai';

                return $item;
            }

            if ($item->masa_aktif_tahun === null) {
                $item->status_tampilan = '-';

                return $item;
            }

            $tanggalAcuan = $item->tanggal_dokumen ?? $item->tanggal_upload;
            if (! $tanggalAcuan) {
                $item->status_tampilan = '-';

                return $item;
            }

            $masihAktif = \Illuminate\Support\Carbon::parse($tanggalAcuan)
                ->addYears((int) $item->masa_aktif_tahun)
                ->endOfDay()
                ->isFuture();
            $item->status_tampilan = $masihAktif ? 'Aktif' : 'Inaktif';

            return $item;
        });

        $jenisSurats = KategoriArsip::orderBy('name')->get();
        $sifatSurats = SifatSurat::orderBy('name')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();

        return view('User.history_pokja', compact(
            'history',
            'filter',
            'filters',
            'search',
            'jenisSurats',
            'sifatSurats',
            'klasifikasis'
        ));
    }

    public function showHistoryArchiveFile(Arsip $arsip)
    {
        $user = Auth::user();

        abort_unless(
            $user?->pokja_id
                && (int) $arsip->pokja_id === (int) $user->pokja_id
                && $arsip->status !== 'dihapus',
            404
        );

        $disk = Storage::disk('arsip');
        abort_unless($arsip->file_path && $disk->exists($arsip->file_path), 404);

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

    public function profil()
    {
        return view('User.profile_pokja');
    }

    public function formUpload()
    {
        $user = Auth::user();
        $jenisSurats = KategoriArsip::orderBy('name')->get();
        $sifatSurats = SifatSurat::orderBy('name')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();

        return view('User.form_upload_pokja', [
            'jenisSurats' => $jenisSurats,
            'kategoris' => $jenisSurats,
            'klasifikasis' => $klasifikasis,
            'sifatSurats' => $sifatSurats,
            'isKetuaPokja' => $user?->role?->slug === 'ketua_pokja',
        ]);
    }

    public function storeArsip(Request $request)
    {
        $user = Auth::user();
        $pokjaId = $user->pokja_id;

        if (! $request->filled('jenis_surat_id') && $request->filled('kategori_arsip_id')) {
            $request->merge(['jenis_surat_id' => $request->input('kategori_arsip_id')]);
        }

        if (! $pokjaId) {
            return back()->withErrors([
                'pokja_id' => 'Akun Anda belum terhubung dengan Pokja manapun. Hubungi Super Admin untuk mengatur Pokja Anda.',
            ]);
        }

        $isKetuaPokja = $user->role?->slug === 'ketua_pokja';
        $validatedData = $request->validate([
            'nama_arsip' => ['required', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['required', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['required', 'integer', 'exists:sifat_surats,id'],
            'tanggal_dokumen' => ['required', 'date'],
            'tanda_tangan' => $isKetuaPokja
                ? ['nullable', 'in:digital,konvensional']
                : ['required', 'in:digital,konvensional'],
            'keterangan' => ['nullable', 'string', 'max:10000'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
            'file_arsip' => ['required', 'file', 'mimes:pdf,doc,docx,zip,rar', 'max:5120'],
        ], [
            'nama_arsip.required' => 'Nama surat wajib diisi.',
            'nama_arsip.string' => 'Nama surat harus berupa teks.',
            'nama_arsip.max' => 'Nama surat maksimal 255 karakter.',
            'nomor_dokumen.string' => 'Nomor dokumen harus berupa teks.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 255 karakter.',
            'jenis_surat_id.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat yang dipilih tidak tersedia.',
            'sifat_surat_id.required' => 'Sifat surat wajib dipilih.',
            'sifat_surat_id.integer' => 'Sifat surat yang dipilih tidak valid.',
            'sifat_surat_id.exists' => 'Sifat surat yang dipilih tidak tersedia.',
            'tanggal_dokumen.required' => 'Tanggal upload wajib diisi.',
            'tanggal_dokumen.date' => 'Tanggal upload tidak valid.',
            'tanda_tangan.required' => 'Tanda tangan wajib dipilih.',
            'tanda_tangan.in' => 'Pilihan tanda tangan tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 10000 karakter.',
            'klasifikasi_arsip_id.integer' => 'Kode klasifikasi yang dipilih tidak valid.',
            'klasifikasi_arsip_id.exists' => 'Kode klasifikasi yang dipilih tidak tersedia.',
            'file_arsip.required' => 'File arsip wajib diunggah.',
            'file_arsip.file' => 'File arsip yang diunggah tidak valid.',
            'file_arsip.mimes' => 'File arsip harus berformat PDF, DOC, DOCX, ZIP, atau RAR.',
            'file_arsip.max' => 'Ukuran file maksimal 5 MB.',
        ], [
            'nama_arsip' => 'nama surat',
            'nomor_dokumen' => 'nomor dokumen',
            'jenis_surat_id' => 'jenis surat',
            'sifat_surat_id' => 'sifat surat',
            'tanggal_dokumen' => 'tanggal upload',
            'tanda_tangan' => 'tanda tangan',
            'keterangan' => 'keterangan',
            'klasifikasi_arsip_id' => 'kode klasifikasi',
            'file_arsip' => 'file arsip',
        ]);

        $klasifikasi = isset($validatedData['klasifikasi_arsip_id'])
            ? KlasifikasiArsip::query()->findOrFail($validatedData['klasifikasi_arsip_id'])
            : null;
        $tanggalDokumen = $validatedData['tanggal_dokumen'];
        $file = $request->file('file_arsip');
        $storedPath = null;

        try {
            DB::transaction(function () use ($file, $validatedData, $pokjaId, $user, $klasifikasi, $tanggalDokumen, &$storedPath) {
                $storedPath = $file->store('arsip', 'arsip');

                Arsip::create([
                    'nama_arsip' => $validatedData['nama_arsip'],
                    'nomor_dokumen' => $validatedData['nomor_dokumen'] ?? null,
                    'kategori_arsip_id' => $validatedData['jenis_surat_id'],
                    'sifat_surat_id' => $validatedData['sifat_surat_id'],
                    'klasifikasi_arsip_id' => $klasifikasi?->id,
                    'pokja_id' => $pokjaId,
                    'tanggal_dokumen' => $tanggalDokumen,
                    'tanda_tangan' => $validatedData['tanda_tangan'] ?? null,
                    'keterangan' => $validatedData['keterangan'] ?? null,
                    'file_path' => $storedPath,
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'status' => 'aktif',
                    'uploaded_by' => $user->id,
                ]);
            });
        } catch (\Throwable $e) {
            if ($storedPath && Storage::disk('arsip')->exists($storedPath)) {
                Storage::disk('arsip')->delete($storedPath);
            }

            throw $e;
        }

        $redirectRoute = $user && $user->role && $user->role->slug === 'ketua_pokja'
            ? 'ketua.upload'
            : 'arsip.index';

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Arsip berhasil diupload.');
    }

    public function riwayatPeminjamanTerakhir(Request $request)
    {
        $user = Auth::user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'tanda_tangan' => ['nullable', 'in:digital,konvensional'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
        ]);

        $search = $this->normalizeSearch($filters['search'] ?? '');
        $searchPatterns = array_map(fn ($token) => $this->searchLikePattern($token), $this->searchTokens($search));
        $nomorDokumen = $this->normalizeSearch($filters['nomor_dokumen'] ?? '');
        $nomorDokumenPattern = $nomorDokumen === ''
            ? null
            : $this->searchLikePattern(mb_strtolower($nomorDokumen));

        $riwayatPeminjaman = Peminjaman::with([
                'arsip.kategori',
                'arsip.sifatSurat',
                'arsip.klasifikasiArsip',
                'kategori',
                'sifatSurat',
                'klasifikasiArsip',
                'user',
            ])
            ->whereHas('user', function ($query) use ($user) {
                $query->where('pokja_id', $user?->pokja_id);
            })
            ->when($searchPatterns !== [], function ($query) use ($searchPatterns) {
                foreach ($searchPatterns as $pattern) {
                    $query->where(function ($searchQuery) use ($pattern) {
                        $searchQuery->whereRaw('LOWER(peminjamans.nama_surat) LIKE ?', [$pattern])
                            ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nama_arsip) LIKE ?', [$pattern]))
                            ->orWhereHas('kategori', fn ($kategoriQuery) => $kategoriQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('klasifikasiArsip', fn ($klasifikasiQuery) => $klasifikasiQuery->where(function ($subQuery) use ($pattern) {
                                $subQuery->whereRaw('LOWER(kode) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(judul) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(uraian) LIKE ?', [$pattern]);
                            }));
                    });
                }
            })
            ->when($nomorDokumenPattern !== null, fn ($query) => $query->whereHas(
                'arsip',
                fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nomor_dokumen) LIKE ?', [$nomorDokumenPattern])
            ))
            ->when($filters['jenis_surat_id'] ?? null, function ($query, $id) {
                $query->where(function ($sub) use ($id) {
                    $sub->where('peminjamans.kategori_id', $id)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('kategori_arsip_id', $id));
                });
            })
            ->when($filters['sifat_surat_id'] ?? null, function ($query, $id) {
                $query->where(function ($sub) use ($id) {
                    $sub->where('peminjamans.sifat_surat_id', $id)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('sifat_surat_id', $id));
                });
            })
            ->when($filters['tanda_tangan'] ?? null, fn ($query, $value) => $query->whereHas(
                'arsip',
                fn ($arsipQuery) => $arsipQuery->where('tanda_tangan', $value)
            ))
            ->when($filters['tanggal_dokumen'] ?? null, function ($query, $date) {
                $dateString = \Carbon\Carbon::parse($date)->toDateString();
                $query->where(function ($sub) use ($dateString) {
                    $sub->whereDate('peminjamans.tanggal_mulai', $dateString)
                        ->orWhereDate('peminjamans.tanggal_selesai', $dateString)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereDate('tanggal_dokumen', $dateString));
                });
            })
            ->when($filters['klasifikasi_arsip_id'] ?? null, function ($query, $id) {
                $query->where(function ($sub) use ($id) {
                    $sub->where('peminjamans.klasifikasi_arsip_id', $id)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('klasifikasi_arsip_id', $id));
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $jenisSurats = KategoriArsip::orderBy('name')->get();
        $sifatSurats = \App\Models\SifatSurat::orderBy('name')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();

        return view(
            'User.riwayat_peminjaman_terakhir_pokja',
            [
                'riwayatPeminjaman' => $riwayatPeminjaman,
                'kategoris' => $jenisSurats,
                'jenisSurats' => $jenisSurats,
                'sifatSurats' => $sifatSurats,
                'klasifikasis' => $klasifikasis,
                'filters' => $filters,
                'search' => $search,
            ]
        );
    }

    public function riwayatArsipTerakhir(Request $request)
    {
        $user = Auth::user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'tanda_tangan' => ['nullable', 'in:digital,konvensional'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
        ]);

        $search = $this->normalizeSearch($filters['search'] ?? '');
        $searchPatterns = array_map(fn ($token) => $this->searchLikePattern($token), $this->searchTokens($search));
        $nomorDokumen = $this->normalizeSearch($filters['nomor_dokumen'] ?? '');
        $nomorDokumenPattern = $nomorDokumen === ''
            ? null
            : $this->searchLikePattern(mb_strtolower($nomorDokumen));

        $riwayatArsip = Arsip::with(['kategori', 'sifatSurat', 'klasifikasiArsip', 'uploader.role', 'pokja'])
            ->where('pokja_id', $user?->pokja_id)
            ->whereNotIn('status', ['dihapus'])
            ->when($searchPatterns !== [], function ($query) use ($searchPatterns) {
                foreach ($searchPatterns as $pattern) {
                    $query->where(function ($searchQuery) use ($pattern) {
                        $searchQuery->whereRaw('LOWER(nama_arsip) LIKE ?', [$pattern])
                            ->orWhereHas('kategori', fn ($kategoriQuery) => $kategoriQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('sifatSurat', fn ($sifatQuery) => $sifatQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                            ->orWhereHas('klasifikasiArsip', function ($klasifikasiQuery) use ($pattern) {
                                $klasifikasiQuery->whereRaw('LOWER(kode) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(judul) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(uraian) LIKE ?', [$pattern]);
                            });
                    });
                }
            })
            ->when($nomorDokumenPattern !== null, fn ($query) => $query->whereRaw('LOWER(nomor_dokumen) LIKE ?', [$nomorDokumenPattern]))
            ->when($filters['tanda_tangan'] ?? null, fn ($query, $value) => $query->where('tanda_tangan', $value))
            ->when($filters['jenis_surat_id'] ?? null, fn ($query, $id) => $query->where('kategori_arsip_id', $id))
            ->when($filters['sifat_surat_id'] ?? null, fn ($query, $id) => $query->where('sifat_surat_id', $id))
            ->when($filters['klasifikasi_arsip_id'] ?? null, fn ($query, $id) => $query->where('klasifikasi_arsip_id', $id))
            ->when($filters['tanggal_dokumen'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_dokumen', $date))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();
        $this->attachArchiveApplicantLabels($riwayatArsip);

        return view(
            'User.riwayat_arsip_terakhir_pokja',
            [
                'riwayatArsip' => $riwayatArsip,
                'jenisSurats' => KategoriArsip::orderBy('name')->get(),
                'sifatSurats' => SifatSurat::orderBy('name')->get(),
                'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
                'filters' => $filters,
                'search' => $search,
            ]
        );
    }

    public function peminjamanAktif(Request $request)
    {
        $user = Auth::user();

        $filters = $request->validate([
            'nama_surat' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'tanda_tangan' => ['nullable', 'in:digital,konvensional'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
        ]);
        $nomorDokumen = $this->normalizeSearch($filters['nomor_dokumen'] ?? '');

        $peminjamanQuery = Peminjaman::with([
            'user',
            'kategori',
            'sifatSurat',
            'klasifikasiArsip',
            'arsip.kategori',
            'arsip.sifatSurat',
            'arsip.klasifikasiArsip',
            'balasans.user.role',
        ])
            ->whereHas('user', function ($query) use ($user) {
                $query->where('pokja_id', $user->pokja_id);
            })
            ->where(function ($statusQuery) {
                $statusQuery->whereIn('status', ['menunggu_validasi', 'disetujui'])
                    ->orWhere(function ($activeQuery) {
                        $activeQuery->where('status', 'aktif')
                            ->whereDate('tanggal_selesai', '>=', now()->toDateString());
                    });
            });

        if (! $user || ! $user->pokja_id) {
            $peminjamanQuery->whereRaw('1 = 0');
        }

        $peminjamans = $peminjamanQuery
            ->when($filters['nama_surat'] ?? null, function ($query, $namaSurat) {
                $pattern = '%' . mb_strtolower(trim($namaSurat)) . '%';
                $query->where(function ($nameQuery) use ($pattern) {
                    $nameQuery->whereRaw('LOWER(peminjamans.nama_surat) LIKE ?', [$pattern])
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nama_arsip) LIKE ?', [$pattern]));
                });
            })
            ->when($nomorDokumen !== '', function ($query) use ($nomorDokumen) {
                $pattern = $this->searchLikePattern(mb_strtolower($nomorDokumen));
                $query->where(function ($numberQuery) use ($pattern) {
                    $numberQuery->whereRaw('LOWER(peminjamans.nomor_dokumen) LIKE ?', [$pattern])
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nomor_dokumen) LIKE ?', [$pattern]));
                });
            })
            ->when($filters['jenis_surat_id'] ?? null, function ($query, $id) {
                $query->where(function ($sub) use ($id) {
                    $sub->where('peminjamans.kategori_id', $id)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('kategori_arsip_id', $id));
                });
            })
            ->when($filters['sifat_surat_id'] ?? null, function ($query, $id) {
                $query->where(function ($sifatQuery) use ($id) {
                    $sifatQuery->where('peminjamans.sifat_surat_id', $id)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('sifat_surat_id', $id));
                });
            })
            ->when($filters['tanda_tangan'] ?? null, fn ($query, $value) => $query->whereHas(
                'arsip',
                fn ($arsipQuery) => $arsipQuery->where('tanda_tangan', $value)
            ))
            ->when($filters['tanggal_dokumen'] ?? null, function ($query, $date) {
                $formattedDate = \Carbon\Carbon::parse($date)->toDateString();
                // Tanggal dokumen merupakan atribut arsip, bukan periode peminjaman.
                $query->whereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereDate('tanggal_dokumen', $formattedDate));
            })
            ->when($filters['klasifikasi_arsip_id'] ?? null, function ($query, $id) {
                $query->where(function ($klasifikasiQuery) use ($id) {
                    $klasifikasiQuery->where('peminjamans.klasifikasi_arsip_id', $id)
                        ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('klasifikasi_arsip_id', $id));
                });
            })
            ->latest('tanggal_mulai')
            ->paginate(10)
            ->withQueryString();

        $jenisSurats = KategoriArsip::orderBy('name')->get();
        $kategoris = $jenisSurats;
        $sifatSurats = SifatSurat::orderBy('id')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();

        return view('User.peminjaman_aktif_pokja', compact(
            'peminjamans',
            'filters',
            'jenisSurats',
            'kategoris',
            'sifatSurats',
            'klasifikasis'
        ));
    }

    public function detailPeminjamanAktif(Peminjaman $peminjaman)
    {
        $user = Auth::user();
        abort_unless($user?->pokja_id, 404);
        abort_unless(
            $peminjaman->user()->where('pokja_id', $user->pokja_id)->exists(),
            404
        );

        $peminjaman->load([
            'user',
            'kategori',
            'sifatSurat',
            'klasifikasiArsip',
            'validations.validator',
            'arsip.kategori',
            'arsip.sifatSurat',
            'arsip.klasifikasiArsip',
            'balasans.user.role',
        ]);

        return view('User.detail_peminjaman_pokja', [
            'peminjaman' => $peminjaman,
            'user' => $user,
        ]);
    }

    public function showPeminjamanReplyFile(Peminjaman $peminjaman, SuratMasukBalasan $balasan)
    {
        $user = Auth::user();
        abort_unless(
            $user?->pokja_id
                && $peminjaman->user()->where('pokja_id', $user->pokja_id)->exists(),
            404
        );
        abort_unless($peminjaman->hasAvailableReplyAttachment(), 404);

        $balasan = $peminjaman->balasans()
            ->whereKey($balasan->getKey())
            ->whereNotNull('attachment_path')
            ->whereHas('user.role', fn ($query) => $query->whereIn('slug', ['user', 'superadmin']))
            ->with('user.role')
            ->firstOrFail();

        abort_unless(
            $balasan->user?->role?->slug === 'superadmin'
                || (
                    $balasan->user?->role?->slug === 'user'
                    && (int) $balasan->user?->pokja_id === (int) $user->pokja_id
                ),
            404
        );

        abort_unless(
            $balasan->attachment_path
                && Storage::disk('arsip')->exists($balasan->attachment_path),
            404
        );

        return Storage::disk('arsip')->response(
            $balasan->attachment_path,
            basename($balasan->attachment_path),
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    public function ajukan()
    {
        $user = Auth::user();

        $dataPeminjaman = Peminjaman::with([
                'kategori',
                'arsip.kategori',
                'arsip.sifatSurat',
                'arsip.klasifikasiArsip',
                'validations.validator.role',
            ])
            ->where('user_id', Auth::id())
            ->whereHas('user', fn ($query) => $query->where('pokja_id', $user?->pokja_id))
            ->latest()
            ->paginate(10);

        return view(
            'User.ajukan_peminjaman',
            compact('dataPeminjaman')
        );
    }

    public function formPeminjaman()
    {
        $user = Auth::user();

        $arsips = Arsip::where('pokja_id', $user->pokja_id)
            ->where('status', 'aktif')
            ->with('kategori')
            ->latest()
            ->get();

        $kategoris = \App\Models\KategoriArsip::orderBy('name')->get();
        $sifatSurats = SifatSurat::orderBy('name')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();

        return view('User.form_peminjaman_pokja', compact(
            'arsips',
            'kategoris',
            'sifatSurats',
            'klasifikasis'
        ));
    }


    public function storePeminjaman(Request $request)
    {
        $user = Auth::user();

        $validatedData = $request->validate([
            'arsip_id' => [
                'nullable',
                'integer',
                Rule::exists('arsips', 'id')
                    ->where('pokja_id', $user->pokja_id)
                    ->where('status', 'aktif')
                    ->whereNull('deleted_at'),
            ],
            'nama_surat' => 'required|string|max:255',
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'kategori_id' => 'required|exists:jenis_surats,id',
            'sifat_surat_id' => 'nullable|exists:sifat_surats,id',
            'klasifikasi_arsip_id' => 'nullable|exists:klasifikasi_arsips,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'keterangan' => 'required|string',
            'file_pengajuan' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip,rar', 'max:5120'],
        ], [
            'nomor_dokumen.string' => 'Nomor dokumen harus berupa teks.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 255 karakter.',
            'file_pengajuan.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $keterangan = trim((string) ($validatedData['keterangan'] ?? $request->input('keperluan', '')));

        $filePath = null;

        try {
            DB::transaction(function () use ($request, $user, $validatedData, $keterangan, &$filePath) {
                if ($request->hasFile('file_pengajuan')) {
                    $filePath = $request
                        ->file('file_pengajuan')
                        ->store('pengajuan-peminjaman', 'arsip');
                    if (! is_string($filePath) || $filePath === '') {
                        throw new \RuntimeException('File pengajuan gagal disimpan.');
                    }
                }

                Peminjaman::create([
                    'arsip_id' => $validatedData['arsip_id'] ?? null,
                    'nama_surat' => $validatedData['nama_surat'],
                    'nomor_dokumen' => $validatedData['nomor_dokumen'] ?? null,
                    'kategori_id' => $validatedData['kategori_id'],
                    'sifat_surat_id' => $validatedData['sifat_surat_id'] ?? null,
                    'klasifikasi_arsip_id' => $validatedData['klasifikasi_arsip_id'] ?? null,
                    'user_id' => $user->id,
                    'keperluan' => $keterangan,
                    'tanggal_mulai' => $validatedData['tanggal_mulai'],
                    'tanggal_selesai' => $validatedData['tanggal_selesai'],
                    'keterangan' => $keterangan,
                    'file_pengajuan' => $filePath,
                    'status' => 'menunggu_validasi',
                ]);
            });
        } catch (\Throwable $e) {
            if ($filePath && Storage::disk('arsip')->exists($filePath)) {
                Storage::disk('arsip')->delete($filePath);
            }

            throw $e;
        }

        return redirect()
            ->route($user->role?->slug === 'ketua_pokja'
                ? 'ketua.ajukan'
                : 'peminjaman.ajukan')
            ->with(
                'success',
                'Pengajuan peminjaman berhasil dikirim dan menunggu approval Admin TU/Superadmin.'
            );
    }
}
