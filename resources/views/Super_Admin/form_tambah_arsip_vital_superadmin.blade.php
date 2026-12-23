
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Arsip Vital - Super Admin</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-width: 256px; }
        #superadmin-sidebar { width: var(--sidebar-width); transition: width 200ms ease-out, transform 200ms ease-out; }
        #superadmin-main { margin-left: var(--sidebar-width); transition: margin-left 200ms ease-out; }
        .sidebar-collapsed { --sidebar-width: 76px; }
        .sidebar-collapsed [data-sidebar-label],
        .sidebar-collapsed [data-sidebar-heading] { display: none; }
        .sidebar-collapsed #sidebar-logo { justify-content: center; padding-left: 0; padding-right: 0; }
        .sidebar-collapsed #superadmin-sidebar nav > a,
        .sidebar-collapsed #superadmin-sidebar nav > div > button { justify-content: center; padding-left: 0.5rem; padding-right: 0.5rem; }
        .sidebar-collapsed #superadmin-sidebar nav > div > button > span { justify-content: center; }
        .sidebar-collapsed #superadmin-sidebar nav > div > button > i { display: none; }
        .sidebar-collapsed #superadmin-sidebar nav > div > div { display: none; }
        .sidebar-collapsed #superadmin-sidebar form button { justify-content: center; }
        @media (max-width: 767px) {
            #superadmin-sidebar { width: 256px; transform: translateX(-100%); }
            #superadmin-main { margin-left: 0; }
            .sidebar-mobile-open #superadmin-sidebar { transform: translateX(0); }
            .sidebar-collapsed { --sidebar-width: 0px; }
            #sidebar-resize-handle { display: none; }
        }
    </style>
</head>
<body class="flex min-h-screen bg-[#f4f7f9] font-sans text-gray-800">
    @include('Super_Admin.partials.sidebar_superadmin')
    <main id="superadmin-main" class="flex min-h-screen min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-end gap-4 bg-[#f4f7f9] px-5 py-5 sm:px-8">
            <div class="flex items-center gap-3">
                <span class="text-sm font-bold text-gray-900">{{ $user?->name ?? 'Super Admin' }}</span>
                <i class="fa-solid fa-circle-user text-2xl text-black" aria-hidden="true"></i>
            </div>
        </header>

        <section class="w-full min-w-0 flex-1 px-5 pb-10 sm:px-8">
            <div class="mb-6 flex items-center gap-3">
                <a href="{{ route('superadmin.arsip-vital.aktif') }}" aria-label="Kembali ke Surat Vital Aktif" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-black transition hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                    <x-back-icon />
                </a>
                <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">Tambah Arsip Vital</h1>
            </div>

            <div class="w-full rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                @if ($errors->any())
                    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('superadmin.arsip-vital.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

                    <div class="mb-5">
                        <label for="nama_arsip" class="mb-1.5 block text-sm font-bold text-slate-800">Nama Surat <span class="text-red-600">*</span></label>
                        <input type="text" id="nama_arsip" name="nama_arsip" value="{{ old('nama_arsip') }}" placeholder="Nama Surat" required class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        @error('nama_arsip')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
                        <div>
                            <label for="nomor_dokumen" class="mb-1.5 block text-sm font-bold text-slate-800">Nomor Dokumen</label>
                            <input type="text" id="nomor_dokumen" name="nomor_dokumen" value="{{ old('nomor_dokumen') }}" placeholder="Nomor Dokumen" maxlength="255" class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            @error('nomor_dokumen')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="kategori_arsip_id" class="mb-1.5 block text-sm font-bold text-slate-800">Jenis Surat <span class="text-red-600">*</span></label>
                            <select id="kategori_arsip_id" name="kategori_arsip_id" required class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                <option value="">Pilih Jenis Surat</option>
                                @foreach ($kategoris as $kategori)
                                    <option value="{{ $kategori->id }}" @selected((string) old('kategori_arsip_id') === (string) $kategori->id)>{{ $kategori->name }}</option>
                                @endforeach
                            </select>
                            @error('kategori_arsip_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="sifat_surat_id" class="mb-1.5 block text-sm font-bold text-slate-800">Sifat Surat <span class="text-red-600">*</span></label>
                            <select id="sifat_surat_id" name="sifat_surat_id" required class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                <option value="">Pilih Sifat Surat</option>
                                @foreach ($sifatSurats as $sifatSurat)
                                    <option value="{{ $sifatSurat->id }}" @selected((string) old('sifat_surat_id') === (string) $sifatSurat->id)>{{ $sifatSurat->name }}</option>
                                @endforeach
                            </select>
                            @error('sifat_surat_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="tanggal_dokumen" class="mb-1.5 block text-sm font-bold text-slate-800">Tanggal Upload <span class="text-red-600">*</span></label>
                            <input type="date" id="tanggal_dokumen" name="tanggal_dokumen" value="{{ old('tanggal_dokumen', now()->format('Y-m-d')) }}" required class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            @error('tanggal_dokumen')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mb-5">
                        @php
                            $klasifikasiValue = old('klasifikasi_arsip_id', '');
                            $selectedKlasifikasi = $klasifikasis->first(fn ($item) => (string) $item->id === (string) $klasifikasiValue);
                        @endphp
                        <label class="mb-1.5 block text-sm font-bold text-slate-800">Kode Klasifikasi</label>
                        <div class="relative" data-klasifikasi-root="superadmin-vital-create-klasifikasi">
                            <input type="hidden" name="klasifikasi_arsip_id" value="{{ $klasifikasiValue }}" data-klasifikasi-value>
                            <button type="button" data-klasifikasi-trigger aria-expanded="false" aria-controls="vital-create-klasifikasi-modal" class="flex w-full items-center justify-between rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-left text-sm text-slate-700 transition hover:border-blue-600 focus:border-blue-600 focus:outline-none">
                                <span data-klasifikasi-label class="truncate">{{ $selectedKlasifikasi ? $selectedKlasifikasi->kode . ' - ' . ($selectedKlasifikasi->judul ?? $selectedKlasifikasi->uraian ?? '-') : 'Pilih Kode Klasifikasi' }}</span>
                                <i class="fa-solid fa-chevron-down ml-3 shrink-0 text-xs text-slate-500" aria-hidden="true"></i>
                            </button>
                            <div id="vital-create-klasifikasi-modal" class="fixed inset-0 z-[100] hidden p-4 sm:p-6" data-klasifikasi-modal role="dialog" aria-modal="true" aria-label="Pilih Kode Klasifikasi">
                                <button type="button" class="fixed inset-0 cursor-default bg-slate-950/45" data-klasifikasi-close aria-label="Tutup pemilih kode klasifikasi"></button>
                                <section class="relative mx-auto flex max-h-[88vh] w-full max-w-[1100px] flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-[0_20px_60px_rgba(15,23,42,0.18)]">
                                    <div class="sticky top-0 z-10 border-b border-slate-200 bg-white px-4 pb-3 pt-5 sm:px-6">
                                        <div class="flex gap-3">
                                            <input type="search" data-klasifikasi-search placeholder="Cari Kode Klasifikasi" aria-label="Cari Kode Klasifikasi" class="h-[42px] min-w-0 flex-1 rounded-md border border-slate-300 bg-slate-50 px-4 text-sm text-slate-800 placeholder:text-slate-500 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                                            <button type="button" data-klasifikasi-clear class="shrink-0 rounded-md border border-slate-300 px-3 text-sm font-medium text-slate-700 transition hover:border-blue-500 hover:text-blue-600">Hapus pilihan</button>
                                        </div>
                                    </div>
                                    <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-6 pt-4 sm:px-6">
                                        @foreach ($klasifikasis->groupBy(fn ($item) => ($item->bab_urutan ?? 999) . '|' . trim((string) ($item->bab ?? ''))) as $group)
                                            @php $first = $group->first(); @endphp
                                            <div class="mb-6" data-klasifikasi-group>
                                                <h3 class="mb-3 text-sm font-bold text-slate-700">{{ $first->bab ?? 'BAB' }}</h3>
                                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                                    @foreach ($group as $item)
                                                        @php $itemLabel = $item->kode . ' - ' . ($item->judul ?? $item->uraian ?? '-'); @endphp
                                                        <button type="button" data-klasifikasi-option data-value="{{ $item->id }}" data-label="{{ $itemLabel }}" data-search="{{ strtolower($item->kode . ' ' . ($item->judul ?? '') . ' ' . ($item->uraian ?? '')) }}" class="rounded-lg border border-slate-200 bg-white p-3 text-left text-sm text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">
                                                            <span class="block font-bold text-slate-900">{{ $item->kode }}</span>
                                                            <span class="block text-xs text-slate-600">{{ $item->judul ?? $item->uraian ?? '-' }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                        <p class="hidden py-8 text-center text-sm text-slate-500" data-klasifikasi-empty>Tidak ditemukan kode klasifikasi.</p>
                                    </div>
                                </section>
                            </div>
                        </div>
                        @error('klasifikasi_arsip_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <fieldset>
                            <legend class="mb-2 block text-sm font-bold text-slate-800">Tanda Tangan <span class="text-red-600">*</span></legend>
                            <div class="flex flex-wrap gap-5">
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="radio" name="tanda_tangan" value="digital" required @checked(old('tanda_tangan') === 'digital') class="h-4 w-4 accent-blue-600">
                                    <span>Digital</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="radio" name="tanda_tangan" value="konvensional" required @checked(old('tanda_tangan') === 'konvensional') class="h-4 w-4 accent-blue-600">
                                    <span>Konvensional</span>
                                </label>
                            </div>
                            @error('tanda_tangan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 block text-sm font-bold text-slate-800">Status <span class="text-red-600">*</span></legend>
                            <div class="flex flex-wrap gap-5">
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="radio" name="status" value="aktif" required @checked(old('status', 'aktif') === 'aktif') class="h-4 w-4 accent-blue-600">
                                    <span>Aktif</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                    <input type="radio" name="status" value="inaktif" required @checked(old('status') === 'inaktif') class="h-4 w-4 accent-blue-600">
                                    <span>Inaktif</span>
                                </label>
                            </div>
                            @error('status')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </fieldset>
                    </div>

                    <div class="mb-5">
                        <label for="keterangan" class="mb-1.5 block text-sm font-bold text-slate-800">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" rows="4" placeholder="Keterangan" class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">{{ old('keterangan') }}</textarea>
                        @error('keterangan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-5">
                        <label for="file_arsip" class="mb-1.5 block text-sm font-bold text-slate-800">Upload File <span class="text-red-600">*</span></label>
                        <label class="relative flex min-h-44 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center transition hover:border-blue-500 hover:bg-blue-50/40">
                            <input type="file" id="file_arsip" name="file_arsip" accept=".pdf,.doc,.docx,.zip,.rar,.jpg,.jpeg,.png,.gif,.bmp,.webp" required class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                            <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-blue-600"><i class="fa-solid fa-cloud-arrow-up text-xl" aria-hidden="true"></i></span>
                            <span class="text-base font-semibold text-slate-800">Select File</span>
                            <span id="selected-file-name" class="mt-1 text-sm text-slate-500">Upload File Kearsipan Disini (PDF, Doc, DOCX, ZIP, RAR - Maks 5 Mb)</span>
                        </label>
                        <p class="mt-2 text-xs text-slate-500">Maximal upload file 5 MB. (Jika Lebih Bisa Di Kompress Filenya Terlebih Dahulu)</p>
                        @error('file_arsip')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="flex w-full items-center justify-center gap-3 rounded-lg bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700">
                        <span>Submit Arsip Vital</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </section>
    </main>
    <script nonce="{{ app('csp.nonce') }}">
        const fileInput = document.getElementById('file_arsip');
        const fileNameLabel = document.getElementById('selected-file-name');
        fileInput?.addEventListener('change', () => {
            fileNameLabel.textContent = fileInput.files?.[0]?.name || 'Upload File Kearsipan Disini (PDF, Doc, DOCX, ZIP, RAR - Maks 5 Mb)';
        });

        document.querySelectorAll('[data-klasifikasi-root]').forEach((root) => {
            const trigger = root.querySelector('[data-klasifikasi-trigger]');
            const modal = root.querySelector('[data-klasifikasi-modal]');
            const closeButton = root.querySelector('[data-klasifikasi-close]');
            const input = root.querySelector('[data-klasifikasi-value]');
            const label = root.querySelector('[data-klasifikasi-label]');
            const search = root.querySelector('[data-klasifikasi-search]');
            const clearButton = root.querySelector('[data-klasifikasi-clear]');
            const options = Array.from(root.querySelectorAll('[data-klasifikasi-option]'));
            const emptyState = root.querySelector('[data-klasifikasi-empty]');

            if (!trigger || !modal || !input || !label || !search) return;

            const close = () => {
                modal.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('overflow-hidden');
            };

            const applyFilter = () => {
                const query = search.value.trim().toLowerCase();
                let visibleCount = 0;

                options.forEach((option) => {
                    const matches = !query || (option.dataset.search || '').includes(query);
                    option.classList.toggle('hidden', !matches);
                    visibleCount += Number(matches);
                });

                root.querySelectorAll('[data-klasifikasi-group]').forEach((group) => {
                    const visibleOption = Array.from(group.querySelectorAll('[data-klasifikasi-option]'))
                        .some((option) => !option.classList.contains('hidden'));
                    group.classList.toggle('hidden', !visibleOption);
                });
                emptyState?.classList.toggle('hidden', visibleCount > 0);
            };

            trigger.addEventListener('click', () => {
                modal.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
                search.value = '';
                applyFilter();
                window.setTimeout(() => search.focus(), 50);
            });

            closeButton?.addEventListener('click', close);
            search.addEventListener('input', applyFilter);
            clearButton?.addEventListener('click', () => {
                input.value = '';
                label.textContent = 'Pilih Kode Klasifikasi';
                close();
            });

            options.forEach((option) => {
                option.addEventListener('click', () => {
                    input.value = option.dataset.value || '';
                    label.textContent = option.dataset.label || 'Pilih Kode Klasifikasi';
                    close();
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) close();
            });
        });
    </script>
</body>
</html>