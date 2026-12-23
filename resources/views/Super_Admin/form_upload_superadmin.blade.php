<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Arsip - Super Admin</title>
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
        @keyframes archive-form-enter {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .archive-upload-panel { animation: archive-form-enter 300ms ease-out both; }
        @media (max-width: 767px) {
            #superadmin-sidebar { width: 256px; transform: translateX(-100%); }
            #superadmin-main { margin-left: 0; }
            .sidebar-mobile-open #superadmin-sidebar { transform: translateX(0); }
            .sidebar-collapsed { --sidebar-width: 0px; }
            #sidebar-resize-handle { display: none; }
        }
        @media (prefers-reduced-motion: reduce) {
            .archive-upload-panel { animation: none; }
        }
    </style>
</head>
<body class="bg-[#f4f7f9] flex font-sans text-gray-800">
    @php
        $arsipForm = $arsip ?? null;
        $isEdit = (bool) ($isEdit ?? false);
        $kategoris = collect($kategoris ?? []);
        $sifatSurats = collect($sifatSurats ?? []);
        $pokjas = collect($pokjas ?? []);
        $klasifikasis = collect($klasifikasis ?? []);
    @endphp
    @include('Super_Admin.partials.sidebar_superadmin')
    <main id="superadmin-main" class="flex min-h-screen w-full min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-end bg-[#f4f7f9] px-5 py-5 sm:px-8">
            <div class="flex items-center gap-3">
                <span class="text-sm font-bold text-gray-900">{{ auth()->user()?->name ?? 'Super Admin' }}</span>
                <i class="fa-solid fa-circle-user text-2xl text-black" aria-hidden="true"></i>
            </div>
        </header>

        <div class="w-full min-w-0 flex-1 px-5 pb-10 sm:px-8">
            <div class="mb-6 flex items-center gap-3">
                <a href="{{ route('superadmin.arsip.laporan') }}" aria-label="Kembali ke Laporan Arsip" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-black transition hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                    <x-back-icon />
                </a>
                <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">Form Upload Arsip</h1>
            </div>

            <div class="archive-upload-panel w-full rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="mb-6 text-xl font-bold text-gray-900">{{ $isEdit ? 'Perbarui Arsip' : 'Form Upload Arsip' }}</h2>

                @if ($errors->any())
                    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ $isEdit ? route('superadmin.arsip.update', $arsipForm) : route('superadmin.arsip.store') }}" method="POST" enctype="multipart/form-data" data-archive-upload-form novalidate>
                    @csrf
                    @unless ($isEdit)
                        <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                    @endunless
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-5">
                        <label for="nama_arsip" class="mb-1.5 block text-sm font-bold text-slate-800">Nama Surat <span class="text-red-600">*</span></label>
                        <input type="text" id="nama_arsip" name="nama_arsip" value="{{ old('nama_arsip', $arsipForm?->nama_arsip) }}" placeholder="Nama Surat" required class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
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
                            <div class="relative">
                                <select id="kategori_arsip_id" name="kategori_arsip_id" required class="w-full appearance-none rounded-md border border-slate-300 bg-slate-50 px-4 py-3 pr-10 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                    <option value="" disabled {{ old('kategori_arsip_id', $arsipForm?->kategori_arsip_id) ? '' : 'selected' }}>Pilih Jenis Surat</option>
                                    @foreach ($kategoris as $kategori)
                                        <option value="{{ $kategori->id }}" @selected((string) old('kategori_arsip_id', $arsipForm?->kategori_arsip_id) === (string) $kategori->id)>{{ $kategori->name }}</option>
                                    @endforeach
                                </select>
                                <i data-select-chevron class="fa-solid fa-chevron-down pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs text-slate-500 transition-transform duration-200 ease-out"></i>
                            </div>
                            @error('kategori_arsip_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="sifat_surat_id" class="mb-1.5 block text-sm font-bold text-slate-800">Sifat Surat <span class="text-red-600">*</span></label>
                            <div class="relative">
                                <select id="sifat_surat_id" name="sifat_surat_id" required class="w-full appearance-none rounded-md border border-slate-300 bg-slate-50 px-4 py-3 pr-10 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                    <option value="" disabled {{ old('sifat_surat_id', $arsipForm?->sifat_surat_id) ? '' : 'selected' }}>Pilih Sifat Surat</option>
                                    @foreach ($sifatSurats as $sifatSurat)
                                        <option value="{{ $sifatSurat->id }}" @selected((string) old('sifat_surat_id', $arsipForm?->sifat_surat_id) === (string) $sifatSurat->id)>{{ $sifatSurat->name }}</option>
                                    @endforeach
                                </select>
                                <i data-select-chevron class="fa-solid fa-chevron-down pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs text-slate-500 transition-transform duration-200 ease-out"></i>
                            </div>
                            @error('sifat_surat_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="tanggal_dokumen" class="mb-1.5 block text-sm font-bold text-slate-800">Tanggal Upload <span class="text-red-600">*</span></label>
                            <input type="date" id="tanggal_dokumen" name="tanggal_dokumen" value="{{ old('tanggal_dokumen', now()->format('Y-m-d')) }}" required class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            @error('tanggal_dokumen')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mb-5">
                        <label for="pokja_id" class="mb-1.5 block text-sm font-bold text-slate-800">Kelompok Kerja <span class="text-slate-500">(Opsional)</span></label>
                        <div class="relative">
                            <select id="pokja_id" name="pokja_id" class="w-full appearance-none rounded-md border border-slate-300 bg-slate-50 px-4 py-3 pr-10 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                <option value="" {{ old('pokja_id', $arsipForm?->pokja_id ?? $selectedPokjaId ?? null) ? '' : 'selected' }}>Pilih Kelompok Kerja</option>
                                @foreach ($pokjas as $pokja)
                                    <option value="{{ $pokja->id }}" @selected((string) old('pokja_id', $arsipForm?->pokja_id ?? $selectedPokjaId ?? null) === (string) $pokja->id)>{{ $pokja->name }}</option>
                                @endforeach
                            </select>
                            <i data-select-chevron class="fa-solid fa-chevron-down pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs text-slate-500 transition-transform duration-200 ease-out"></i>
                        </div>
                        @error('pokja_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-5">
                        <label class="mb-1.5 block text-sm font-bold text-slate-800">Kode Klasifikasi <span class="text-red-600">*</span></label>
                        @php
                            $klasifikasiValue = old('klasifikasi_arsip_id', $arsipForm?->klasifikasi_arsip_id ?? '');
                            $selectedKlasifikasi = $klasifikasis->first(fn ($item) => (string) $item->id === (string) $klasifikasiValue);
                            $selectedMasaAktif = $selectedKlasifikasi?->masa_aktif_catatan
                                ?: ($selectedKlasifikasi?->masa_aktif_tahun !== null ? $selectedKlasifikasi->masa_aktif_tahun . ' tahun' : '');
                            $selectedMasaInaktif = $selectedKlasifikasi?->masa_inaktif_tahun !== null
                                ? $selectedKlasifikasi->masa_inaktif_tahun . ' tahun'
                                : '';
                        @endphp
                        <div class="relative" data-klasifikasi-root="admin-tu-klasifikasi">
                            <input type="hidden" name="klasifikasi_arsip_id" value="{{ $klasifikasiValue }}" data-klasifikasi-value>
                            <button type="button" data-klasifikasi-trigger aria-expanded="false" class="flex w-full items-center justify-between rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-left text-sm text-slate-700 transition hover:border-blue-600 focus:border-blue-600 focus:outline-none">
                                <span data-klasifikasi-label>{{ $selectedKlasifikasi ? $selectedKlasifikasi->kode . ' - ' . ($selectedKlasifikasi->judul ?? $selectedKlasifikasi->uraian ?? '-') : 'Pilih Kode Klasifikasi' }}</span>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-500 transition-transform duration-200 ease-out"></i>
                            </button>

                            <div class="fixed inset-0 z-[100] hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200 ease-out sm:p-6" data-klasifikasi-modal role="dialog" aria-modal="true" aria-label="Pilih Kode Klasifikasi">
                                <button type="button" class="fixed inset-0 cursor-default bg-slate-950/45" data-klasifikasi-close aria-label="Tutup pemilih kode klasifikasi"></button>
                                <section class="relative mx-auto flex max-h-[88vh] w-full max-w-[1100px] translate-y-2 scale-[0.98] flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-[0_20px_60px_rgba(15,23,42,0.18)] transition duration-200 ease-out">
                                    <div class="sticky top-0 z-10 border-b border-slate-200 bg-white px-4 pb-3 pt-5 sm:px-6">
                                        <div class="flex gap-3">
                                            <input type="search" data-klasifikasi-search placeholder="Cari Kode Klasifikasi" class="h-[42px] min-w-0 flex-1 rounded-md border border-slate-300 bg-slate-50 px-4 text-sm text-slate-800 placeholder:text-slate-500 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
                                            <button type="button" data-klasifikasi-clear class="shrink-0 rounded-md border border-slate-300 px-3 text-sm font-medium text-slate-700 transition hover:border-blue-500 hover:text-blue-600">Hapus pilihan</button>
                                        </div>
                                    </div>
                                    <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-6 pt-4 sm:px-6">
                                        @foreach ($klasifikasis->groupBy(fn ($item) => ($item->bab_urutan ?? 999) . '|' . trim((string) ($item->bab ?? ''))) as $group)
                                            @php $first = $group->first(); @endphp
                                            <div class="mb-6">
                                                <h3 class="mb-3 text-sm font-bold text-slate-700">{{ $first->bab ?? 'BAB' }}</h3>
                                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                                    @foreach ($group as $item)
                                                        <button type="button" data-klasifikasi-option data-value="{{ $item->id }}" data-label="{{ $item->kode }} - {{ $item->judul ?? $item->uraian ?? '-' }}" data-masa-aktif="{{ $item->masa_aktif_catatan ?: ($item->masa_aktif_tahun !== null ? $item->masa_aktif_tahun . ' tahun' : '') }}" data-masa-inaktif="{{ $item->masa_inaktif_tahun !== null ? $item->masa_inaktif_tahun . ' tahun' : '' }}" class="rounded-lg border border-slate-200 bg-white p-3 text-left text-sm text-slate-700 transition hover:border-blue-300 hover:bg-blue-50">
                                                            <span class="block font-bold text-slate-900">{{ $item->kode }}</span>
                                                            <span class="block text-xs text-slate-600">{{ $item->judul ?? $item->uraian ?? '-' }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            </div>
                        </div>
                        <p id="klasifikasi-required-error" class="mt-1 hidden text-sm text-red-600" data-klasifikasi-required-error>Pilih Kode Klasifikasi.</p>
                        @error('klasifikasi_arsip_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label for="masa_aktif_display" class="mb-1.5 block text-sm font-bold text-slate-800">Masa Aktif</label>
                            <input type="text" id="masa_aktif_display" value="{{ $selectedMasaAktif }}" readonly class="w-full rounded-md border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-700">
                        </div>
                        <div>
                            <label for="masa_inaktif_display" class="mb-1.5 block text-sm font-bold text-slate-800">Masa Inaktif</label>
                            <input type="text" id="masa_inaktif_display" value="{{ $selectedMasaInaktif }}" readonly class="w-full rounded-md border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-700">
                        </div>
                    </div>

                    <fieldset class="mb-5">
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

                    <div class="mb-5">
                        <label for="keterangan" class="mb-1.5 block text-sm font-bold text-slate-800">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" rows="4" placeholder="Keterangan" class="w-full rounded-md border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">{{ old('keterangan') }}</textarea>
                        @error('keterangan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-5">
                        <label for="file_arsip" class="mb-1.5 block text-sm font-bold text-slate-800">Upload File <span class="text-red-600">{{ $isEdit ? '' : '*' }}</span></label>
                        <label class="relative flex min-h-44 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center transition hover:border-blue-500 hover:bg-blue-50/40">
                            <input type="file" id="file_arsip" name="file_arsip" accept=".pdf,.doc,.docx,.zip,.rar,.jpg,.jpeg,.png,.gif,.bmp,.webp" {{ $isEdit ? '' : 'required' }} class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                            <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-blue-600"><i class="fa-solid fa-cloud-arrow-up text-xl"></i></span>
                            <span class="text-base font-semibold text-slate-800">Select File</span>
                            <span id="selected-file-name" class="mt-1 text-sm text-slate-500">Upload File Kearsipan Disini (PDF, Doc, DOCX, ZIP, RAR - Maks 5 Mb)</span>
                            @if ($isEdit && $arsipForm?->file_path)
                                <span class="mt-2 text-xs text-slate-500">Kosongkan jika ingin mempertahankan file yang tersimpan.</span>
                            @endif
                        </label>
                        <p class="mt-2 text-xs text-slate-500">Maximal upload file 5 MB. (Jika Lebih Bisa Di Kompress Filenya Terlebih Dahulu)</p>
                        @error('file_arsip')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col-reverse gap-3 pt-3 sm:flex-row">
                        <a href="{{ route('superadmin.arsip.laporan') }}" class="flex items-center justify-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 sm:w-1/3">Batal</a>
                        <button type="submit" class="flex w-full items-center justify-center gap-3 rounded-lg bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700">
                            <span>{{ $isEdit ? 'Perbarui Arsip' : 'Submit Arsip' }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script nonce="{{ app('csp.nonce') }}">
        const sidebarResizeHandle = document.getElementById('sidebar-resize-handle');
        const isMobileViewport = () => window.matchMedia('(max-width: 767px)').matches;

        let resizingSidebar = false;
        sidebarResizeHandle.addEventListener('pointerdown', (event) => {
            if (isMobileViewport()) return;
            resizingSidebar = true;
            sidebarResizeHandle.setPointerCapture(event.pointerId);
            document.body.classList.remove('sidebar-collapsed');
            document.body.style.userSelect = 'none';
        });
        sidebarResizeHandle.addEventListener('pointermove', (event) => {
            if (!resizingSidebar) return;
            const width = Math.min(360, Math.max(220, event.clientX));
            document.body.style.setProperty('--sidebar-width', `${width}px`);
        });
        sidebarResizeHandle.addEventListener('pointerup', () => {
            resizingSidebar = false;
            document.body.style.userSelect = '';
        });

        window.toggleSidebarMenu = (submenuId, iconId) => {
            const submenu = document.getElementById(submenuId);
            const icon = document.getElementById(iconId);
            const button = icon?.closest('button');
            if (!submenu || !icon || !button) return;

            const isOpen = Number.parseFloat(window.getComputedStyle(submenu).maxHeight) > 0;
            submenu.style.maxHeight = isOpen ? '0px' : `${submenu.scrollHeight}px`;
            icon.classList.toggle('rotate-90', !isOpen);
            button.setAttribute('aria-expanded', String(!isOpen));
        };

        const fileInput = document.getElementById('file_arsip');
        const fileNameLabel = document.getElementById('selected-file-name');
        document.querySelectorAll('select').forEach((select) => {
            const chevron = select.parentElement.querySelector('[data-select-chevron]');
            if (!chevron) return;

            select.addEventListener('focus', () => chevron.classList.add('rotate-180'));
            select.addEventListener('blur', () => chevron.classList.remove('rotate-180'));
            select.addEventListener('change', () => chevron.classList.remove('rotate-180'));
        });

        if (fileInput && fileNameLabel) {
            fileInput.addEventListener('change', () => {
                fileNameLabel.textContent = fileInput.files?.[0]?.name || 'Upload File Kearsipan Disini (PDF, Doc, DOCX, ZIP, RAR - Maks 5 Mb)';
            });
        }

        const archiveUploadForm = document.querySelector('[data-archive-upload-form]');
        const submissionTokenInput = archiveUploadForm?.querySelector('[name="submission_token"]');
        if (submissionTokenInput) {
            const navigationEntry = performance.getEntriesByType('navigation')[0];
            const storageKey = `superadmin-archive-token:${location.pathname}${location.search}`;
            if (navigationEntry?.type === 'back_forward') {
                submissionTokenInput.value = sessionStorage.getItem(storageKey) || submissionTokenInput.value;
            }
            sessionStorage.setItem(storageKey, submissionTokenInput.value);
        }

        document.querySelectorAll('[data-klasifikasi-root]').forEach((root) => {
            const trigger = root.querySelector('[data-klasifikasi-trigger]');
            const modal = root.querySelector('[data-klasifikasi-modal]');
            const panel = modal?.querySelector('section');
            const closeButton = root.querySelector('[data-klasifikasi-close]');
            const input = root.querySelector('[data-klasifikasi-value]');
            const label = root.querySelector('[data-klasifikasi-label]');
            const search = root.querySelector('[data-klasifikasi-search]');
            const clearButton = root.querySelector('[data-klasifikasi-clear]');
            const options = root.querySelectorAll('[data-klasifikasi-option]');
            const masaAktif = document.getElementById('masa_aktif_display');
            const masaInaktif = document.getElementById('masa_inaktif_display');

            if (!trigger || !modal || !panel || !input || !label || !search || !masaAktif || !masaInaktif) return;
            let closeTimer;

            const close = () => {
                trigger.setAttribute('aria-expanded', 'false');
                trigger.querySelector('i')?.classList.remove('rotate-180');
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0');
                panel.classList.add('translate-y-2', 'scale-[0.98]');
                panel.classList.remove('translate-y-0', 'scale-100');
                document.body.classList.remove('overflow-hidden');
                window.clearTimeout(closeTimer);
                closeTimer = window.setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }, 200);
            };

            const applyFilter = () => {
                const query = search.value.trim().toLowerCase();
                options.forEach((option) => {
                    const text = (option.dataset.label || '').toLowerCase();
                    option.style.display = query && !text.includes(query) ? 'none' : '';
                });
            };

            trigger.addEventListener('click', () => {
                window.clearTimeout(closeTimer);
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                trigger.setAttribute('aria-expanded', 'true');
                trigger.querySelector('i')?.classList.add('rotate-180');
                document.body.classList.add('overflow-hidden');
                panel.classList.remove('translate-y-2', 'scale-[0.98]');
                panel.classList.add('translate-y-0', 'scale-100');
                requestAnimationFrame(() => {
                    modal.classList.remove('opacity-0');
                    modal.classList.add('opacity-100');
                });
                setTimeout(() => search.focus(), 50);
            });

            closeButton.addEventListener('click', close);
            search.addEventListener('input', applyFilter);
            clearButton?.addEventListener('click', () => {
                input.value = '';
                label.textContent = 'Pilih Kode Klasifikasi';
                masaAktif.value = '';
                masaInaktif.value = '';
                close();
            });

            options.forEach((option) => {
                option.addEventListener('click', () => {
                    const value = option.dataset.value || '';
                    const text = option.dataset.label || 'Pilih Kode Klasifikasi';
                    input.value = value;
                    label.textContent = text;
                    root.querySelector('[data-klasifikasi-required-error]')?.classList.add('hidden');
                    masaAktif.value = option.dataset.masaAktif || '';
                    masaInaktif.value = option.dataset.masaInaktif || '';
                    close();
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) close();
            });
        });

        document.querySelector('[data-archive-upload-form]')?.addEventListener('submit', (event) => {
            const form = event.currentTarget;
            const klasifikasiInput = form.querySelector('[data-klasifikasi-value]');
            if (!klasifikasiInput?.value) {
                event.preventDefault();
                form.querySelector('[data-klasifikasi-required-error]')?.classList.remove('hidden');
                form.querySelector('[data-klasifikasi-trigger]')?.click();
                return;
            }

            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
                submitButton.querySelector('span').textContent = 'Menyimpan...';
            }
        });
    </script>
</body>
</html>
