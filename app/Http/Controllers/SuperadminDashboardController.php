<?php

namespace App\Http\Controllers;

use App\Models\Arsip;
use App\Models\Peminjaman;
use App\Models\Pokja;
use App\Models\User;
use App\Models\KategoriArsip;
use App\Models\KlasifikasiArsip;
use App\Models\SifatSurat;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class SuperadminDashboardController extends Controller
{
    public function users(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $roleId = $request->integer('role_id') ?: null;
        $pokjaId = $request->integer('pokja_id') ?: null;
        $deleteMode = filter_var($request->query('delete_mode', false), FILTER_VALIDATE_BOOLEAN);

        $users = User::with(['role', 'pokja'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('name', 'like', '%' . $search . '%')
                        ->orWhere('username', 'like', '%' . $search . '%');
                });
            })
            ->when($roleId, fn ($query) => $query->where('role_id', $roleId))
            ->when($pokjaId, fn ($query) => $query->where('pokja_id', $pokjaId))
            ->latest('created_at')
            ->paginate(10);
        $users->appends($request->query());

        return view('Super_Admin.kelola_user_superadmin', [
            'users' => $users,
            'roles' => \App\Models\Role::orderBy('name')->get(),
            'pokjas' => Pokja::orderBy('name')->get(),
            'filters' => compact('search', 'roleId', 'pokjaId'),
            'deleteMode' => $deleteMode,
        ]);
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'pokja_id' => ['nullable', 'exists:pokjas,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ], [
            'username.unique' => 'Username sudah digunakan.',
        ]);

        $role = \App\Models\Role::findOrFail($validated['role_id']);
        $pokjaId = in_array($role->slug, ['user', 'ketua_pokja'], true)
            ? $validated['pokja_id']
            : null;

        if (in_array($role->slug, ['user', 'ketua_pokja'], true) && ! $pokjaId) {
            return back()->withInput()->withErrors(['pokja_id' => 'Pokja wajib dipilih untuk role ini.']);
        }

        User::create([
            'name' => ($validated['name'] ?? null) ?: $validated['username'],
            'username' => $validated['username'],
            'email' => $validated['username'] . '@simarsip.local',
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
            'pokja_id' => $pokjaId,
            'status' => $validated['status'] ?? 'active',
        ]);

        return redirect()->route('superadmin.users')->with('success', 'User berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User $user)
    {
        abort_unless(Auth::user()?->role?->slug === 'superadmin', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'pokja_id' => ['nullable', 'exists:pokjas,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'username.unique' => 'Username sudah digunakan.',
        ]);

        $role = \App\Models\Role::findOrFail($validated['role_id']);
        if ($user->is(Auth::user()) && ($role->slug !== 'superadmin' || $validated['status'] !== 'active')) {
            return back()->withInput()->withErrors([
                'role_id' => 'Akun Super Admin yang sedang digunakan tidak dapat dinonaktifkan atau diganti role.',
            ]);
        }

        $pokjaId = in_array($role->slug, ['user', 'ketua_pokja'], true)
            ? ($validated['pokja_id'] ?? null)
            : null;

        if (in_array($role->slug, ['user', 'ketua_pokja'], true) && ! $pokjaId) {
            return back()->withInput()->withErrors(['pokja_id' => 'Pokja wajib dipilih untuk role ini.']);
        }

        $attributes = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['username'] . '@simarsip.local',
            'role_id' => $validated['role_id'],
            'pokja_id' => $pokjaId,
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = Hash::make($validated['password']);
        }

        $user->update($attributes);

        return redirect()->route('superadmin.users')->with('success', 'User berhasil diperbarui.');
    }

    public function deleteUser(Request $request, User $user)
    {
        abort_unless(Auth::user()?->role?->slug === 'superadmin', 403);

        if ($user->is(Auth::user())) {
            $message = 'Anda tidak dapat menghapus akun yang sedang digunakan.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['user' => $message]);
        }

        if ($user->peminjamans()->exists() || $user->arsips()->exists() || $user->validations()->exists()) {
            $message = 'User masih memiliki data terkait dan tidak dapat dihapus.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['user' => $message]);
        }

        $user->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'User berhasil dihapus.'])
            : back()->with('success', 'User berhasil dihapus.');
    }

    public function activeLoans(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'pokja_id' => ['nullable', 'integer', 'exists:pokjas,id'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
        ]);
        $search = $this->normalizeSearch($filters['search'] ?? null);
        $searchPatterns = array_map(fn ($token) => $this->searchLikePattern($token), $this->searchTokens($search));
        $jenisSuratId = $filters['jenis_surat_id'] ?? null;
        $sifatSuratId = $filters['sifat_surat_id'] ?? null;
        $pokjaId = $filters['pokja_id'] ?? null;
        $tanggalDokumen = $filters['tanggal_dokumen'] ?? null;
        $klasifikasiId = $filters['klasifikasi_arsip_id'] ?? null;

        $peminjamans = Peminjaman::with([
                'user.role',
                'user.pokja',
                'kategori',
                'sifatSurat',
                'klasifikasiArsip',
                'balasans.user',
                'arsip.kategori',
                'arsip.sifatSurat',
                'arsip.klasifikasiArsip',
            ])
            ->activeNow()
            ->when($pokjaId, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('pokja_id', $pokjaId)))
            ->when($searchPatterns !== [], function ($query) use ($searchPatterns) {
                foreach ($searchPatterns as $pattern) {
                    $query->where(function ($searchQuery) use ($pattern) {
                        $searchQuery->whereRaw('LOWER(nama_surat) LIKE ?', [$pattern])
                            ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereRaw('LOWER(nama_arsip) LIKE ?', [$pattern]));
                    });
                }
            })
            ->when($jenisSuratId, fn ($query) => $query->where(function ($jenisQuery) use ($jenisSuratId) {
                $jenisQuery->where('peminjamans.kategori_id', $jenisSuratId)
                    ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('kategori_arsip_id', $jenisSuratId));
            }))
            ->when($sifatSuratId, fn ($query) => $query->where(function ($sifatQuery) use ($sifatSuratId) {
                $sifatQuery->where('peminjamans.sifat_surat_id', $sifatSuratId)
                    ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('sifat_surat_id', $sifatSuratId));
            }))
            ->when($tanggalDokumen, fn ($query) => $query->whereHas('arsip', fn ($arsipQuery) => $arsipQuery->whereDate('tanggal_dokumen', $tanggalDokumen)))
            ->when($klasifikasiId, fn ($query) => $query->where(function ($klasifikasiQuery) use ($klasifikasiId) {
                $klasifikasiQuery->where('peminjamans.klasifikasi_arsip_id', $klasifikasiId)
                    ->orWhereHas('arsip', fn ($arsipQuery) => $arsipQuery->where('klasifikasi_arsip_id', $klasifikasiId));
            }))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('Super_Admin.peminjaman_aktif_superadmin', [
            'peminjamans' => $peminjamans,
            'search' => $search,
            'filters' => $filters,
            'jenisSurats' => KategoriArsip::orderBy('name')->get(),
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'pokjas' => Pokja::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
        ]);
    }

    public function createArchive(Request $request)
    {
        $selectedPokjaId = $request->validate([
            'pokja_id' => ['nullable', 'integer', 'exists:pokjas,id'],
        ])['pokja_id'] ?? null;
        $kategoris = KategoriArsip::orderBy('name')->get();
        $sifatSurats = SifatSurat::orderBy('name')->get();
        $klasifikasis = KlasifikasiArsip::orderedForSelection()->get();
        $pokjas = Pokja::orderBy('name')->get();
        $arsip = null;
        $isEdit = false;
        $submissionToken = old('submission_token', (string) Str::uuid());

        return view('Super_Admin.form_upload_superadmin', compact(
            'kategoris',
            'sifatSurats',
            'klasifikasis',
            'pokjas',
            'arsip',
            'isEdit',
            'selectedPokjaId',
            'submissionToken'
        ));
    }

    public function storeArchive(Request $request)
    {
        $validatedData = $request->validate([
            'nama_arsip' => ['required', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'kategori_arsip_id' => ['required', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['required', 'exists:sifat_surats,id'],
            'klasifikasi_arsip_id' => ['required', 'exists:klasifikasi_arsips,id'],
            'pokja_id' => ['nullable', 'exists:pokjas,id'],
            'tanggal_dokumen' => ['required', 'date'],
            'tanda_tangan' => ['required', 'in:digital,konvensional'],
            'keterangan' => ['nullable', 'string'],
            'file_arsip' => ['required', 'file', 'mimes:pdf,doc,docx,zip,rar,jpg,jpeg,png,gif,bmp,webp', 'max:5120'],
            'submission_token' => ['required', 'uuid'],
        ], [
            'file_arsip.max' => 'Ukuran file maksimal 5 MB.',
            'nama_arsip.required' => 'Nama surat wajib diisi.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 255 karakter.',
            'tanggal_dokumen.required' => 'Tanggal upload wajib diisi.',
            'tanda_tangan.required' => 'Tanda tangan wajib dipilih.',
            'file_arsip.required' => 'File arsip wajib diunggah.',
        ]);

        $klasifikasi = KlasifikasiArsip::query()->findOrFail($validatedData['klasifikasi_arsip_id']);
        $file = $request->file('file_arsip');
        $storedPath = null;

        try {
            DB::transaction(function () use ($file, $validatedData, $klasifikasi, &$storedPath) {
                $storedPath = $file->store('arsip', 'arsip');
                if (! is_string($storedPath) || $storedPath === '') {
                    throw new \RuntimeException('File arsip gagal disimpan.');
                }

                Arsip::create([
                    'nomor_dokumen' => $validatedData['nomor_dokumen'] ?? null,
                    'nama_arsip' => $validatedData['nama_arsip'],
                    'kategori_arsip_id' => $validatedData['kategori_arsip_id'],
                    'sifat_surat_id' => $validatedData['sifat_surat_id'],
                    'klasifikasi_arsip_id' => $klasifikasi->id,
                    'pokja_id' => $validatedData['pokja_id'] ?? null,
                    'tanggal_dokumen' => $validatedData['tanggal_dokumen'],
                    'tanda_tangan' => $validatedData['tanda_tangan'],
                    'keterangan' => $validatedData['keterangan'] ?? null,
                    'file_path' => $storedPath,
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'status' => 'aktif',
                    'uploaded_by' => Auth::id(),
                    'submission_token' => $validatedData['submission_token'],
                ]);
            });
        } catch (QueryException $exception) {
            if ($storedPath && Storage::disk('arsip')->exists($storedPath)) {
                Storage::disk('arsip')->delete($storedPath);
            }

            $existingArchive = Arsip::where('submission_token', $validatedData['submission_token'])->first();
            if ($existingArchive) {
                if (! $existingArchive->pokja_id) {
                    return redirect()
                        ->route('superadmin.arsip.laporan')
                        ->with('success', 'Pengiriman ganda diabaikan; arsip sudah tersimpan.');
                }

                return redirect()
                    ->route('superadmin.surat-masuk', Pokja::findOrFail($existingArchive->pokja_id)->slug)
                    ->with('success', 'Pengiriman ganda diabaikan; arsip sudah tersimpan.');
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($storedPath && Storage::disk('arsip')->exists($storedPath)) {
                Storage::disk('arsip')->delete($storedPath);
            }

            throw $exception;
        }

        if (! ($validatedData['pokja_id'] ?? null)) {
            return redirect()
                ->route('superadmin.arsip.laporan')
                ->with('success', 'Arsip berhasil diunggah.');
        }

        return redirect()
            ->route('superadmin.surat-masuk', Pokja::findOrFail($validatedData['pokja_id'])->slug)
            ->with('success', 'Arsip berhasil dikirim ke kelompok kerja.');
    }

    public function editArchive(Request $request, Arsip $arsip)
    {
        $arsip->load(['kategori', 'pokja', 'klasifikasiArsip', 'sifatSurat', 'arsipVital']);
        $returnToVital = $request->query('return_to') === 'arsip-vital' && $arsip->arsipVital !== null;

        return view('Super_Admin.form_edit_superadmin', [
            'arsip' => $arsip,
            'kategoris' => KategoriArsip::orderBy('name')->get(),
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
            'pokjas' => Pokja::orderBy('name')->get(),
            'isEdit' => true,
            'returnToVital' => $returnToVital,
            'returnQuery' => $returnToVital ? $request->query('return_query', '') : '',
        ]);
    }

    public function updateArchive(Request $request, Arsip $arsip)
    {
        $validatedData = $request->validate([
            'nama_arsip' => ['required', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'kategori_arsip_id' => ['required', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['required', 'exists:sifat_surats,id'],
            'klasifikasi_arsip_id' => ['nullable', 'exists:klasifikasi_arsips,id'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'tanda_tangan' => ['nullable', 'in:digital,konvensional'],
            'keterangan' => ['nullable', 'string'],
            'file_arsip' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip,rar,jpg,jpeg,png,gif,bmp,webp', 'max:5120'],
            'remove_existing_file' => ['nullable', 'boolean'],
            'return_to' => ['nullable', 'in:arsip-vital'],
            'return_query' => ['nullable', 'string', 'max:2000'],
        ], [
            'file_arsip.max' => 'Ukuran file maksimal 5 MB.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 255 karakter.',
        ]);

        $newFilePath = $arsip->file_path;
        $oldFilePath = $arsip->file_path;
        $removeExistingFile = $request->boolean('remove_existing_file');

        if ($request->hasFile('file_arsip')) {
            $file = $request->file('file_arsip');
            $newFilePath = $file->store('arsip', 'arsip');
            if (! is_string($newFilePath) || $newFilePath === '') {
                throw new \RuntimeException('File arsip gagal disimpan.');
            }
        }

        if ($removeExistingFile && ! $request->hasFile('file_arsip')) {
            $newFilePath = null;
        }

        try {
            DB::transaction(function () use ($request, $arsip, $validatedData, $newFilePath, $oldFilePath, $removeExistingFile) {
                $arsip->update([
                    'nama_arsip' => $validatedData['nama_arsip'],
                    'nomor_dokumen' => $validatedData['nomor_dokumen'] ?? null,
                    'kategori_arsip_id' => $validatedData['kategori_arsip_id'],
                    'sifat_surat_id' => $validatedData['sifat_surat_id'],
                    'klasifikasi_arsip_id' => $validatedData['klasifikasi_arsip_id'] ?? null,
                    'tanggal_dokumen' => $validatedData['tanggal_dokumen'] ?? $arsip->tanggal_dokumen,
                    'tanda_tangan' => $validatedData['tanda_tangan'] ?? $arsip->tanda_tangan,
                    'keterangan' => $validatedData['keterangan'] ?? null,
                    'file_path' => $newFilePath,
                    'file_type' => $request->hasFile('file_arsip') ? $request->file('file_arsip')->getClientOriginalExtension() : ($removeExistingFile ? null : $arsip->file_type),
                    'file_size' => $request->hasFile('file_arsip') ? $request->file('file_arsip')->getSize() : ($removeExistingFile ? null : $arsip->file_size),
                ]);

                if (($request->hasFile('file_arsip') || $removeExistingFile) && $oldFilePath && $oldFilePath !== $newFilePath && Storage::disk('arsip')->exists($oldFilePath)) {
                    Storage::disk('arsip')->delete($oldFilePath);
                }
            });
        } catch (\Throwable $exception) {
            if ($request->hasFile('file_arsip') && $newFilePath && Storage::disk('arsip')->exists($newFilePath)) {
                Storage::disk('arsip')->delete($newFilePath);
            }

            throw $exception;
        }

        if (($validatedData['return_to'] ?? null) === 'arsip-vital' && $arsip->arsipVital()->exists()) {
            parse_str($validatedData['return_query'] ?? '', $requestedReturnFilters);
            $allowedFilters = ['nama_arsip', 'nomor_dokumen', 'jenis_surat_id', 'sifat_surat_id', 'tanggal_upload', 'klasifikasi_arsip_id', 'page'];
            $returnFilters = [];

            foreach ($allowedFilters as $filter) {
                $value = $requestedReturnFilters[$filter] ?? null;
                if (! is_scalar($value)) {
                    continue;
                }

                $value = (string) $value;
                if (strlen($value) <= 255 && ($filter !== 'page' || ctype_digit($value))) {
                    $returnFilters[$filter] = $value;
                }
            }

            return redirect()
                ->route('superadmin.arsip-vital.aktif', $returnFilters)
                ->with('success', 'Arsip berhasil diperbarui.');
        }

        return redirect()->route('superadmin.arsip.laporan')->with('success', 'Arsip berhasil diperbarui.');
    }

    public function deleteArchiveFile(Request $request, Arsip $arsip)
    {
        if (! $arsip->file_path) {
            return response()->json(['success' => false, 'message' => 'Arsip tidak memiliki file.']);
        }

        $filePath = $arsip->file_path;

        DB::transaction(fn () => $arsip->update([
            'file_path' => null,
            'file_type' => null,
            'file_size' => null,
        ]));

        if (Storage::disk('arsip')->exists($filePath)) {
            Storage::disk('arsip')->delete($filePath);
        }

        return response()->json(['success' => true, 'message' => 'File arsip berhasil dihapus.']);
    }

    public function archiveReport(Request $request)
    {
        $filters = $this->archiveFilters($request);
        $arsips = $this->archiveQuery($request)->paginate(10)->withQueryString();

        return view('Super_Admin.laporan_arsip_superadmin', [
            'arsips' => $arsips,
            'kategoris' => KategoriArsip::orderBy('name')->get(),
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
            'pokjas' => Pokja::orderBy('name')->get(),
            ...$this->archiveStatistics(),
            'filters' => $filters,
        ]);
    }

    public function showArchiveFile(Arsip $arsip)
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('arsip');

        abort_unless($arsip->status !== 'dihapus', 404);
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

    public function deletionArchive(Request $request)
    {
        $request->merge(['sumber' => $request->query('sumber', 'semua')]);

        return view('Super_Admin.penghapusan_arsip_superadmin', [
            'arsips' => $this->archiveQuery($request)->paginate(10)->withQueryString(),
            'kategoris' => KategoriArsip::orderBy('name')->get(),
            'sifatSurats' => SifatSurat::orderBy('name')->get(),
            'klasifikasis' => KlasifikasiArsip::orderedForSelection()->get(),
            'pokjas' => Pokja::orderBy('name')->get(),
            ...$this->archiveStatistics(),
            'filters' => $this->archiveFilters($request),
        ]);
    }

    public function deleteArchive(Arsip $arsip)
    {
        $filePath = $arsip->file_path;

        try {
            DB::transaction(fn () => $arsip->delete());

            if ($filePath && Storage::disk('arsip')->exists($filePath) && ! Storage::disk('arsip')->delete($filePath)) {
                DB::transaction(fn () => $arsip->restore());

                return back()->withErrors(['arsip' => 'File arsip tidak dapat dihapus dari storage.']);
            }
        } catch (\Throwable $exception) {
            if ($arsip->trashed()) {
                DB::transaction(fn () => $arsip->restore());
            }

            throw $exception;
        }

        return back()->with('success', 'Arsip berhasil dihapus.');
    }

    private function archiveQuery(Request $request)
    {
        $filters = $this->archiveFilters($request);

        return Arsip::with(['kategori', 'sifatSurat', 'klasifikasiArsip', 'pokja', 'uploader.role'])
            ->whereNotIn('status', ['dihapus'])
            ->when($filters['search'] !== '', fn ($builder) => $builder->where('nama_arsip', 'like', '%' . $filters['search'] . '%'))
            ->when($filters['nomorDokumen'] !== '', fn ($builder) => $builder->whereRaw(
                'LOWER(nomor_dokumen) LIKE ?',
                [$this->searchLikePattern(mb_strtolower($filters['nomorDokumen']))]
            ))
            ->when($filters['tanggal'], fn ($builder) => $builder->whereDate('created_at', $filters['tanggal']))
            ->when($filters['kategoriId'], fn ($builder) => $builder->where('kategori_arsip_id', $filters['kategoriId']))
            ->when($filters['sifatSuratId'], fn ($builder) => $builder->where('sifat_surat_id', $filters['sifatSuratId']))
            ->when($filters['klasifikasiId'], fn ($builder) => $builder->where('klasifikasi_arsip_id', $filters['klasifikasiId']))
            ->when($filters['pokjaId'], fn ($builder) => $builder->where('pokja_id', $filters['pokjaId']))
            ->when($filters['source'] === 'kelompok_kerja', fn ($builder) => $builder->whereNotNull('pokja_id'))
            ->when($filters['source'] === 'tu', function ($builder) {
                $builder->whereNull('pokja_id')->whereHas('uploader.role', fn ($role) => $role->where('slug', 'admin_tu'));
            })
            ->latest('created_at');
    }

    private function archiveFilters(Request $request): array
    {
        $source = $request->query('sumber', 'semua');
        $validated = $request->validate([
            'kategori_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
            'pokja_id' => ['nullable', 'integer', 'exists:pokjas,id'],
            'tanggal' => ['nullable', 'date'],
        ], [
            'kategori_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'kategori_id.exists' => 'Jenis surat yang dipilih tidak tersedia.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat yang dipilih tidak tersedia.',
        ]);

        return [
            'search' => trim((string) $request->query('search', '')),
            'nomorDokumen' => trim((string) $request->query('nomor_dokumen', '')),
            'tanggal' => $validated['tanggal'] ?? null,
            'kategoriId' => $validated['kategori_id'] ?? $validated['jenis_surat_id'] ?? null,
            'sifatSuratId' => $validated['sifat_surat_id'] ?? null,
            'klasifikasiId' => $validated['klasifikasi_arsip_id'] ?? null,
            'pokjaId' => $validated['pokja_id'] ?? null,
            'source' => in_array($source, ['semua', 'kelompok_kerja', 'tu'], true) ? $source : 'semua',
        ];
    }

    private function archiveStatistics(): array
    {
        $activeArchives = Arsip::whereNotIn('status', ['dihapus']);

        return [
            'totalArsip' => (clone $activeArchives)->count(),
            'totalArsipPokja' => (clone $activeArchives)->whereNotNull('pokja_id')->count(),
            'totalArsipTu' => (clone $activeArchives)
                ->whereNull('pokja_id')
                ->whereHas('uploader.role', fn ($role) => $role->where('slug', 'admin_tu'))
                ->count(),
        ];
    }

    public function notifications(Request $request)
    {
        $feed = $this->buildSuperadminNotificationFeed(null);
        $items = $feed['notifications'];
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $notifications = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('Super_Admin.notifikasi_superadmin', [
            'notifications' => $notifications,
            'user' => Auth::user(),
            'pokjas' => Pokja::orderBy('name')->get(),
        ]);
    }

    public function dashboard()
    {
        $user = Auth::user();
        $totalArsip = Arsip::whereNotIn('status', ['dihapus'])->count();

        // Reuse scope yang sudah ada di Model Peminjaman (sama seperti
        // yang dipakai PeminjamanApprovalController::tuDashboard()),
        // supaya definisi "aktif" konsisten di seluruh dashboard.
        $totalPeminjamanAktif = Peminjaman::activeNow()->count();

        $totalUserAktif = User::where('status', 'active')
            ->whereHas('role', function ($query) {
                $query->whereIn('slug', ['user', 'ketua_pokja', 'admin_tu']);
            })
            ->count();

        $totalPokja = Pokja::count();
        $pokjas = Pokja::orderBy('name')->get();

        $arsipTerbaru = Arsip::with(['kategori', 'pokja'])
            ->whereNotIn('status', ['dihapus'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $peminjamanTerbaru = Peminjaman::with(['user.pokja', 'kategori', 'arsip'])
            ->readyForFinalValidation()
            ->latest('created_at')
            ->take(5)
            ->get();

        $notificationFeed = $this->buildSuperadminNotificationFeed();

        return view('Super_Admin.dashboard_superadmin', compact(
            'user',
            'totalArsip',
            'totalPeminjamanAktif',
            'totalUserAktif',
            'totalPokja',
            'pokjas',
            'arsipTerbaru',
            'peminjamanTerbaru'
        ) + $notificationFeed);
    }

    private function buildSuperadminNotificationFeed(?int $limitPerCategory = 5): array
    {
        $notificationSince = now()->subDays(7);
        $ketuaApproval = fn ($query) => $query
            ->where('status', 'disetujui')
            ->where('validated_at', '>=', $notificationSince)
            ->whereHas('validator.role', fn ($role) => $role->where('slug', 'ketua_pokja'));
        $pendingValidationCount = Peminjaman::readyForFinalValidation()
            ->whereHas('validations', $ketuaApproval)
            ->count();
        $pendingValidationQuery = Peminjaman::with([
                'user.pokja',
                'validations' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->whereHas('validator.role', fn ($role) => $role->where('slug', 'ketua_pokja'))
                    ->with('validator.role')
                    ->latest('validated_at'),
            ])
            ->readyForFinalValidation()
            ->whereHas('validations', $ketuaApproval)
            ->withMax(['validations as ketua_validated_at' => $ketuaApproval], 'validated_at')
            ->orderByDesc('ketua_validated_at')
            ->when($limitPerCategory !== null, fn ($query) => $query->limit($limitPerCategory));
        $pendingValidationNotifications = $pendingValidationQuery->get();

        $adminTuApproval = fn ($query) => $query
            ->where('status', 'disetujui')
            ->where('validated_at', '>=', $notificationSince)
            ->whereHas('validator.role', fn ($role) => $role->where('slug', 'admin_tu'));
        $suratMasukQuery = Peminjaman::query()
            ->whereIn('status', ['disetujui', 'aktif', 'selesai'])
            ->whereHas('user.pokja')
            ->whereHas('validations', $adminTuApproval);
        $suratMasukNotificationCount = (clone $suratMasukQuery)->count();
        $suratMasukTerbaru = (clone $suratMasukQuery)
            ->with([
                'user.pokja',
                'validations' => fn ($query) => $query
                    ->where('status', 'disetujui')
                    ->whereHas('validator.role', fn ($role) => $role->where('slug', 'admin_tu'))
                    ->with('validator.role')
                    ->latest('validated_at'),
            ])
            ->withMax(['validations as admin_tu_validated_at' => $adminTuApproval], 'validated_at')
            ->orderByDesc('admin_tu_validated_at')
            ->when($limitPerCategory !== null, fn ($query) => $query->limit($limitPerCategory))
            ->get();

        $adminTuRejection = fn ($query) => $query
            ->where('status', 'ditolak')
            ->where('validated_at', '>=', $notificationSince)
            ->whereHas('validator.role', fn ($role) => $role->where('slug', 'admin_tu'));
        $rejectedByAdminTuQuery = Peminjaman::query()
            ->where('status', 'ditolak')
            ->whereHas('validations', $adminTuRejection);
        $rejectedByAdminTuCount = (clone $rejectedByAdminTuQuery)->count();
        $rejectedByAdminTu = (clone $rejectedByAdminTuQuery)
            ->with([
                'user.pokja',
                'validations' => fn ($query) => $query
                    ->where('status', 'ditolak')
                    ->whereHas('validator.role', fn ($role) => $role->where('slug', 'admin_tu'))
                    ->with('validator.role')
                    ->latest('validated_at'),
            ])
            ->withMax(['validations as admin_tu_validated_at' => $adminTuRejection], 'validated_at')
            ->orderByDesc('admin_tu_validated_at')
            ->when($limitPerCategory !== null, fn ($query) => $query->limit($limitPerCategory))
            ->get();

        $notifications = $pendingValidationNotifications->map(fn (Peminjaman $peminjaman) => [
            'category' => 'Peminjaman',
            'message' => 'Peminjaman dari Pokja ' . ($peminjaman->user?->pokja?->name ?? '-') . ' menunggu validasi Super Admin',
            'occurred_at' => $peminjaman->validations->first()?->validated_at ?? $peminjaman->created_at,
            'url' => route('superadmin.peminjaman.validasi', ['peminjaman_id' => $peminjaman->id]),
        ])->concat($suratMasukTerbaru->map(fn (Peminjaman $peminjaman) => [
            'category' => 'Validasi Peminjaman',
            'message' => 'Surat peminjaman "' . ($peminjaman->nama_surat ?? '-') . '" dari Pokja ' . ($peminjaman->user?->pokja?->name ?? '-') . ' telah disetujui oleh Admin TU.',
            'occurred_at' => $peminjaman->validations->first()?->validated_at ?? $peminjaman->created_at,
            'url' => route('superadmin.surat-masuk.peminjaman.detail', [
                $peminjaman->user->pokja->slug,
                $peminjaman,
            ]),
        ]))->concat($rejectedByAdminTu->map(fn (Peminjaman $peminjaman) => [
            'category' => 'Validasi Peminjaman',
            'message' => 'Surat peminjaman "' . ($peminjaman->nama_surat ?? '-') . '" dari Pokja ' . ($peminjaman->user?->pokja?->name ?? '-') . ' ditolak oleh Admin TU.'
                . ($peminjaman->validations->first()?->alasan_penolakan ? ' Alasan: ' . $peminjaman->validations->first()->alasan_penolakan : ''),
            'occurred_at' => $peminjaman->validations->first()?->validated_at ?? $peminjaman->created_at,
            'url' => null,
        ]))
            ->sortByDesc('occurred_at')
            ->values();

        if ($limitPerCategory !== null) {
            $notifications = $notifications->take($limitPerCategory)->values();
        }

        $notificationCount = $pendingValidationCount + $suratMasukNotificationCount + $rejectedByAdminTuCount;

        return compact(
            'notifications',
            'notificationCount',
            'pendingValidationCount',
            'suratMasukNotificationCount'
        );
    }
}