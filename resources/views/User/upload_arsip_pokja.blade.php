@php
    $isKetuaPokja = $isKetuaPokja ?? false;
    $dashboardUrl = $isKetuaPokja ? route('ketua.dashboard') : url('/dashboard-pokja');
    $ajukanUrl = $isKetuaPokja ? route('ketua.ajukan') : route('peminjaman.ajukan');
    $uploadUrl = $isKetuaPokja ? route('ketua.upload') : route('arsip.index');
    $profileUrl = $isKetuaPokja ? url('/ketua-pokja/profil') : url('/dashboard-pokja/profil');
    $historyUrl = $isKetuaPokja ? route('ketua.history') : route('pokja.history');
    $archivesUrl = $isKetuaPokja ? route('ketua.arsip.seluruh') : route('arsip.seluruh');
    $uploadFormUrl = $isKetuaPokja ? route('ketua.arsip.form') : route('arsip.form');
    $archiveHistoryUrl = $isKetuaPokja ? route('ketua.riwayat.arsip') : route('arsip.riwayat');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload File Arsip - SIMARSIP</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f4f4f5] flex font-sans text-gray-800">

    <!-- SIDEBAR KIRI -->
    <aside class="w-64 bg-[#0a1120] text-white min-h-screen flex flex-col justify-between fixed top-0 left-0 z-20">
        <div>
            <!-- Logo -->
            <div class="flex items-center gap-3 px-6 py-6 mb-2">
                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-book-open text-blue-600 text-sm"></i>
                </div>
                <h1 class="text-xl font-bold tracking-wider text-gray-200">SIMARSIP</h1>
            </div>

            <!-- Menu -->
            <nav class="px-4 space-y-1">
                <a href="{{ $dashboardUrl }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white hover:bg-gray-800 rounded-lg transition">
                        <svg class="w-4 h-4 fill-none stroke-current stroke-2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline stroke-linecap="round" stroke-linejoin="round" points="9 22 9 12 15 12 15 22"></polyline>
                        </svg> 
                        Dashboard
                </a>
                
                <div class="pt-2">
                    <button data-action="toggleMenuArsip" class="w-full flex items-center justify-between px-4 py-3 text-sm font-semibold text-gray-200 transition-colors focus:outline-none">
                        <span class="flex items-center gap-3"><i class="fa-regular fa-folder"></i> Arsip Pokja</span>
                        <i id="ikon-panah" class="fa-solid fa-chevron-right text-xs transition-transform duration-300 rotate-90"></i>
                    </button>
                    
                    <div id="submenu-arsip" class="overflow-hidden transition-all duration-300 max-h-40">
                        <div class="flex flex-col gap-2 pt-1 pb-2">
                            <a href="{{ $ajukanUrl }}" class="block pl-11 py-1.5 text-sm font-medium text-gray-300 hover:text-white transition">Ajukan Peminjaman</a>
                            <a href="{{ $uploadUrl }}" class="block pl-11 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium transition shadow-sm">Upload File Arsip</a>
                        </div>
                    </div>
                </div>

                 <a href="{{ $profileUrl }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white transition">
                    <i class="fa-regular fa-user"></i> Profil
                </a>
                <a href="{{ $historyUrl }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white transition">
                    <i class="fa-regular fa-clock"></i> History
                </a>
                <a href="{{ $archivesUrl }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
                    <i class="fa-regular fa-folder-open"></i> Seluruh Arsip
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white transition">
                    <i class="fa-regular fa-file-lines"></i> Panduan Penggunaan
                </a>
            </nav>
        </div>
        <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition flex items-center gap-2">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                    </button>
                </form>
    </aside>

    <!-- AREA KONTEN UTAMA -->
    <main class="flex-1 ml-64 flex flex-col min-h-screen">

        <!-- KONTEN UTAMA -->
        <div class="p-8 w-full">
            <h2 class="text-2xl font-bold mb-6 text-gray-900">Upload Arsip</h2>

            {{-- PESAN SUKSES --}}
            @if (session('success'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Tombol Aksi -->
            <div class="flex gap-4 mb-10 w-full">
                <button class="flex-1 flex items-center justify-center gap-2 bg-transparent border border-blue-600 text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-blue-50 transition shadow-sm">
                    Download Template <i class="fa-solid fa-arrow-down ml-1 text-sm"></i>
                </button>
                <a href="{{ $uploadFormUrl }}" class="flex-1 flex items-center justify-center gap-2 bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition shadow-sm">
                    Upload Arsip <i class="fa-solid fa-arrow-right ml-1 text-sm"></i>
                </a>
            </div>

            <h3 class="text-xl font-bold mb-4 text-gray-900">Riwayat Upload Arsip Terakhir</h3>

            <!-- Tabel Riwayat Upload Arsip -->
            <div class="bg-white rounded-xl overflow-hidden shadow-sm border border-gray-200 mb-6">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Nama Arsip</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Nomor Dokumen</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Jenis Surat</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Sifat Surat</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Kode Klasifikasi</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Tanggal Upload</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Status</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($arsips as $arsip)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-4 px-6 text-sm text-gray-600 font-medium">{{ $arsip->nama_arsip }}</td>
                                <td class="py-4 px-6 text-sm text-gray-500">{{ $arsip->nomor_dokumen ?: '-' }}</td>
                                <td class="py-4 px-6 text-sm text-gray-500">{{ optional($arsip->kategori)->name ?? '-' }}</td>
                                <td class="py-4 px-6 text-sm text-gray-500">{{ $arsip->sifatSurat?->name ?? '-' }}</td>
                                <td class="py-4 px-6 text-sm text-gray-500">{{ $arsip->klasifikasiArsip?->kode ?? 'DT.04.01' }}</td>
                                <td class="py-4 px-6 text-sm text-gray-500">{{ $arsip->created_at?->format('d/m/Y') ?? '-' }}</td>
                                <td class="py-4 px-6 text-sm">
                                    <span class="font-semibold text-blue-600">Aktif</span>
                                </td>
                                <td class="py-4 px-6">
                                    @if ($arsip->file_path)
                                    <button type="button" data-archive-detail-button
                                        data-name="{{ $arsip->nama_arsip ?? '-' }}"
                                        data-applicant="{{ $arsip->applicant_label }}"
                                        data-number="{{ $arsip->nomor_dokumen ?: '-' }}"
                                        data-type="{{ $arsip->kategori?->name ?? '-' }}"
                                        data-nature="{{ $arsip->sifatSurat?->name ?? '-' }}"
                                        data-classification="{{ $arsip->klasifikasiArsip?->kode ?? 'DT.04.01' }}"
                                        data-uploaded="{{ $arsip->created_at?->format('d/m/Y') ?? '-' }}"
                                        data-status="Aktif"
                                        data-file-url="{{ route('pokja.arsip.history.file', $arsip->id) }}"
                                        class="inline-block rounded-md bg-blue-600 px-4 py-1.5 text-sm font-medium text-white transition hover:bg-blue-700" aria-haspopup="dialog">
                                        Lihat
                                    </button>
                                @else
                                    <span class="text-sm text-gray-400">File tidak tersedia</span>
                                @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-gray-500">
                                    Belum ada arsip yang diupload.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                
                <!-- Link Lihat Semua -->
                <div class="p-4 border-t border-gray-100 text-center">
                    <a href="{{ $archiveHistoryUrl }}" class="text-blue-600 text-sm font-semibold hover:underline">Lihat Semua</a>
                </div>
            </div>

            <!-- Pagination aman di dalam tag main, didorong ke kanan -->
            @if ($arsips instanceof \Illuminate\Contracts\Pagination\Paginator)
                <div class="pb-8 flex justify-end">
                    @if ($arsips->hasPages())<nav class="flex justify-center gap-2" aria-label="Pagination">@foreach ($arsips->getUrlRange(max(1, min($arsips->currentPage(), $arsips->lastPage()) - 2), min($arsips->lastPage(), $arsips->currentPage() + 2)) as $page => $url)<a href="{{ $url }}" @class(['rounded px-3 py-2 text-sm font-semibold', 'bg-blue-600 text-white' => $page === $arsips->currentPage(), 'border border-gray-300 text-gray-700' => $page !== $arsips->currentPage()])>{{ $page }}</a>@endforeach</nav>@endif
                </div>
            @endif

        </div>
    </main>

    <div id="archive-detail-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/50 p-4 opacity-0 transition-opacity duration-200" aria-hidden="true">
        <section data-archive-detail-panel role="dialog" aria-modal="true" aria-labelledby="archive-detail-title" class="flex max-h-[90vh] w-full max-w-2xl translate-y-2 scale-[.98] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl transition duration-200">
            <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="archive-detail-title" class="text-lg font-bold text-slate-900">Detail Arsip</h2>
                <button type="button" data-archive-detail-close class="rounded-md px-2 text-2xl leading-none text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup detail">&times;</button>
            </header>
            <dl class="grid grid-cols-1 gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                <div><dt class="text-sm font-medium text-slate-500">Nama Arsip</dt><dd data-archive-name class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Diajukan Oleh</dt><dd data-archive-applicant class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Nomor Dokumen</dt><dd data-archive-number class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Jenis Surat</dt><dd data-archive-type class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Sifat Surat</dt><dd data-archive-nature class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Kode Klasifikasi</dt><dd data-archive-classification class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Tanggal Upload</dt><dd data-archive-uploaded class="mt-1 text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Status</dt><dd data-archive-status class="mt-1 text-sm font-semibold text-slate-800"></dd></div>
            </dl>
            <section class="border-t border-slate-200 px-5 py-5 sm:px-6">
                <h2 class="mb-3 text-sm font-bold text-slate-900">File Arsip</h2>
                <a data-archive-file-link target="_blank" rel="noopener noreferrer" class="flex w-full items-center justify-center rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">Lihat File</a>
            </section>
            <footer class="flex justify-end gap-3 border-t border-slate-200 px-5 py-3">
                <button type="button" data-archive-detail-close class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Tutup</button>
            </footer>
        </section>
    </div>

    <!-- SCRIPT ANIMASI MENU -->
    <script nonce="{{ app('csp.nonce') }}">
        function toggleMenuArsip() {
            const submenu = document.getElementById('submenu-arsip');
            const ikonPanah = document.getElementById('ikon-panah');

            if (submenu.classList.contains('max-h-0')) {
                submenu.classList.remove('max-h-0');
                submenu.classList.add('max-h-40');
                ikonPanah.classList.add('rotate-90');
            } else {
                submenu.classList.remove('max-h-40');
                submenu.classList.add('max-h-0');
                ikonPanah.classList.remove('rotate-90');
            }
        }

        const archiveDetailModal = document.getElementById('archive-detail-modal');
        const archiveDetailPanel = archiveDetailModal.querySelector('[data-archive-detail-panel]');
        let archiveDetailOpener = null;

        function closeArchiveDetailModal() {
            archiveDetailModal.classList.add('hidden', 'opacity-0');
            archiveDetailModal.classList.remove('flex');
            archiveDetailModal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
            archiveDetailOpener?.focus();
        }

        document.querySelectorAll('[data-archive-detail-button]').forEach((button) => {
            button.addEventListener('click', () => {
                archiveDetailOpener = button;
                archiveDetailModal.querySelector('[data-archive-name]').textContent = button.dataset.name;
                archiveDetailModal.querySelector('[data-archive-applicant]').textContent = button.dataset.applicant;
                archiveDetailModal.querySelector('[data-archive-number]').textContent = button.dataset.number;
                archiveDetailModal.querySelector('[data-archive-type]').textContent = button.dataset.type;
                archiveDetailModal.querySelector('[data-archive-nature]').textContent = button.dataset.nature;
                archiveDetailModal.querySelector('[data-archive-classification]').textContent = button.dataset.classification;
                archiveDetailModal.querySelector('[data-archive-uploaded]').textContent = button.dataset.uploaded;
                archiveDetailModal.querySelector('[data-archive-status]').textContent = button.dataset.status;
                archiveDetailModal.querySelector('[data-archive-file-link]').href = button.dataset.fileUrl;
                archiveDetailModal.classList.remove('hidden');
                archiveDetailModal.classList.add('flex');
                archiveDetailModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                archiveDetailModal.querySelector('[data-archive-detail-close]').focus();
                requestAnimationFrame(() => {
                    archiveDetailModal.classList.remove('opacity-0');
                    archiveDetailPanel.classList.remove('translate-y-2', 'scale-[.98]');
                });
            });
        });

        archiveDetailModal.querySelectorAll('[data-archive-detail-close]').forEach((button) => {
            button.addEventListener('click', closeArchiveDetailModal);
        });
        archiveDetailModal.addEventListener('click', (event) => {
            if (event.target === archiveDetailModal) closeArchiveDetailModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !archiveDetailModal.classList.contains('hidden')) {
                closeArchiveDetailModal();
            }
        });
    </script>
    <x-logout-confirmation />
</body>
</html>
