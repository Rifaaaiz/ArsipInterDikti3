@php
    $isKetuaPokja = $isKetuaPokja ?? false;
    $dashboardUrl = $isKetuaPokja ? route('ketua.dashboard') : url('/dashboard-pokja');
    $ajukanUrl = $isKetuaPokja ? route('ketua.ajukan') : route('peminjaman.ajukan');
    $uploadUrl = $isKetuaPokja ? route('ketua.upload') : route('arsip.index');
    $profileUrl = $isKetuaPokja ? url('/ketua-pokja/profil') : url('/dashboard-pokja/profil');
    $historyUrl = $isKetuaPokja ? route('ketua.history') : route('pokja.history');
    $archivesUrl = $isKetuaPokja ? route('ketua.arsip.seluruh') : route('arsip.seluruh');
    $peminjamanFormUrl = $isKetuaPokja ? route('ketua.peminjaman.form') : route('peminjaman.form');
    $peminjamanHistoryUrl = $isKetuaPokja ? route('ketua.riwayat.peminjaman') : route('peminjaman.riwayat');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Peminjaman - SIMARSIP</title>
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
                        <!-- Panah menghadap ke bawah karena sub-menu sedang aktif dibuka -->
                        <i id="ikon-panah" class="fa-solid fa-chevron-right text-xs transition-transform duration-300 rotate-90"></i>
                    </button>
                    
                    <!-- Sub-menu Terbuka -->
                    <div id="submenu-arsip" class="overflow-hidden transition-all duration-300 max-h-40">
                        <div class="flex flex-col gap-1 pt-1 pb-2">
                            <!-- Menu Aktif (Biru Solid) - Padding kiri pl-11 agar teks sejajar, tanpa margin luar -->
                            <a href="{{ $ajukanUrl }}" class="block pl-11 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium transition shadow-sm">Ajukan Peminjaman</a>
                            <a href="{{ $uploadUrl }}" class="block pl-11 py-2 text-sm font-medium text-gray-300 hover:text-white transition">Upload File Arsip</a>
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
    <main class="ml-64 flex min-h-screen min-w-0 flex-1 flex-col">  

        <!-- KONTEN UTAMA -->
        <div class="box-border w-full min-w-0 max-w-none p-5 sm:p-8">
            <h2 class="text-2xl font-bold mb-6 text-gray-900">Ajukan Peminjaman Arsip</h2>

            <!-- Tombol Aksi -->
            <div class="flex gap-4 mb-10 w-full">
                <button class="flex-1 flex items-center justify-center gap-2 bg-transparent border border-blue-600 text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-blue-50 transition shadow-sm">
                    Download Template <i class="fa-solid fa-arrow-down ml-1 text-sm"></i>
                </button>
                <a href="{{ $peminjamanFormUrl }}" class="flex-1 flex items-center justify-center gap-2 bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition shadow-sm">
                    Ajukan Peminjaman <i class="fa-solid fa-arrow-right ml-1 text-sm"></i>
                </a>
            </div>

            <h3 class="text-2xl font-bold mb-4 text-gray-900">Riwayat Upload Arsip Terakhir</h3>

            @if (session('success'))
                <div class="mb-6 rounded-lg bg-green-100 border border-green-200 px-4 py-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif
            
            <!-- Tabel Riwayat Peminjaman -->
            <div class="bg-white rounded-xl overflow-hidden shadow-sm border border-gray-200 mb-8"><div class="overflow-x-auto">
                <table class="w-full min-w-262.5 text-left border-collapse">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Nama Arsip</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Nomor Dokumen</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Jenis Surat</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Sifat Surat</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Kode Klasifikasi</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Tanggal Mulai</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Tanggal Selesai</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Status</th>
                            <th class="py-4 px-6 text-sm font-bold text-gray-700">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">

                        @forelse ($dataPeminjaman as $peminjaman)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-4 px-6 text-sm text-gray-800">
                                    {{ $peminjaman->arsip?->nama_arsip ?? $peminjaman->nama_surat }}
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    {{ $peminjaman->nomor_dokumen ?: $peminjaman->arsip?->nomor_dokumen ?: '-' }}
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    {{ $peminjaman->kategori?->name ?? $peminjaman->arsip?->kategori?->name ?? '-' }}
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    {{ $peminjaman->arsip?->sifatSurat?->name ?? '-' }}
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    {{ $peminjaman->arsip?->klasifikasiArsip?->kode ?? '-' }}
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600 whitespace-nowrap">
                                    {{ $peminjaman->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600 whitespace-nowrap">
                                    {{ $peminjaman->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-4 px-6 text-sm">
                                    @php
                                        $status = in_array($peminjaman->status, ['menunggu_validasi', 'disetujui'], true)
                                            ? 'Menunggu'
                                            : $peminjaman->display_status;
                                        $statusStyles = [
                                            'Ditolak' => ['text' => 'text-red-600', 'dot' => 'bg-red-500'],
                                            'Diterima' => ['text' => 'text-green-600', 'dot' => 'bg-green-500'],
                                            'Menunggu' => ['text' => 'text-yellow-600', 'dot' => 'bg-yellow-500'],
                                            'Aktif' => ['text' => 'text-blue-600', 'dot' => 'bg-blue-500'],
                                            'Selesai' => ['text' => 'text-gray-600', 'dot' => 'bg-gray-500'],
                                            'Dikembalikan' => ['text' => 'text-gray-600', 'dot' => 'bg-gray-500'],
                                        ];
                                        $statusStyle = $statusStyles[$status] ?? ['text' => 'text-gray-600', 'dot' => 'bg-gray-500'];
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 font-medium {{ $statusStyle['text'] }}">
                                        <span class="h-2 w-2 rounded-full {{ $statusStyle['dot'] }}"></span>{{ $status }}
                                    </span>
                                    @if ($peminjaman->status === 'ditolak')
                                        @php($alasanPenolakan = $peminjaman->validations->where('status', 'ditolak')->sortByDesc('validated_at')->first()?->alasan_penolakan)
                                        @if ($alasanPenolakan)
                                            <p class="mt-2 max-w-xs whitespace-pre-line text-xs text-red-700">Alasan: {{ $alasanPenolakan }}</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-sm">
                                    <button type="button" data-detail-url="{{ route($isKetuaPokja ? 'ketua.peminjaman.detail' : 'pokja.peminjaman.aktif.detail', $peminjaman) }}" class="bg-blue-600 text-white px-4 py-1.5 rounded text-sm font-medium hover:bg-blue-700 transition">Lihat</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-gray-500">
                                    Belum ada data yang tersedia.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
                </div>
                
                <!-- Link Lihat Semua -->
                <div class="p-4 border-t border-gray-200 text-center">
                    <a href="{{ $peminjamanHistoryUrl }}" class="text-blue-600 text-sm font-semibold hover:underline">Lihat Semua</a>
                </div>
            </div>

            @if ($dataPeminjaman->hasPages())
                <div class="pb-8 flex justify-center">
                    @php($pages = $dataPeminjaman->getUrlRange(max(1, min($dataPeminjaman->currentPage(), $dataPeminjaman->lastPage()) - 2), min($dataPeminjaman->lastPage(), $dataPeminjaman->currentPage() + 2)))
                    <nav class="flex items-center gap-2" aria-label="Pagination">
                        @if ($dataPeminjaman->onFirstPage())<span class="rounded border border-gray-200 px-3 py-2 text-gray-300">‹</span>@else<a href="{{ $dataPeminjaman->previousPageUrl() }}" class="rounded border border-gray-300 px-3 py-2 text-gray-700 hover:bg-gray-50">‹</a>@endif
                        @foreach ($pages as $page => $url)<a href="{{ $url }}" @class(['rounded px-3 py-2 text-sm font-semibold', 'bg-blue-600 text-white' => $page === $dataPeminjaman->currentPage(), 'border border-gray-300 text-gray-700 hover:bg-gray-50' => $page !== $dataPeminjaman->currentPage()])>{{ $page }}</a>@endforeach
                        @if ($dataPeminjaman->hasMorePages())<a href="{{ $dataPeminjaman->nextPageUrl() }}" class="rounded border border-gray-300 px-3 py-2 text-gray-700 hover:bg-gray-50">›</a>@else<span class="rounded border border-gray-200 px-3 py-2 text-gray-300">›</span>@endif
                    </nav>
                </div>
            @endif

        </div>
    </main>

    <div id="detail-peminjaman-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/50 p-4 opacity-0 transition-opacity duration-200" aria-hidden="true">
        <section data-detail-modal-panel role="dialog" aria-modal="true" aria-labelledby="detail-peminjaman-title" class="flex max-h-[90vh] w-full max-w-3xl translate-y-2 scale-[.98] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl transition duration-200">
            <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="detail-peminjaman-title" class="text-lg font-bold text-slate-900">Detail Peminjaman</h2>
                <button type="button" data-detail-modal-close class="rounded-md px-2 text-2xl leading-none text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup detail">&times;</button>
            </header>
            <div id="detail-peminjaman-content" class="min-h-0 overflow-y-auto p-5 sm:p-6" aria-live="polite"></div>
            <footer class="flex justify-end border-t border-slate-200 px-5 py-3">
                <button type="button" data-detail-modal-close class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Tutup</button>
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

        const detailModal = document.getElementById('detail-peminjaman-modal');
        const detailModalPanel = detailModal.querySelector('[data-detail-modal-panel]');
        const detailModalContent = document.getElementById('detail-peminjaman-content');
        let detailRequest = null;
        let detailCloseTimer = null;
        let detailOpener = null;

        function closeDetailModal() {
            if (detailModal.classList.contains('hidden')) return;

            detailRequest?.abort();
            detailRequest = null;
            detailModal.setAttribute('aria-hidden', 'true');
            detailModal.classList.add('opacity-0');
            detailModalPanel.classList.add('translate-y-2', 'scale-[.98]');
            document.body.classList.remove('overflow-hidden');
            window.clearTimeout(detailCloseTimer);
            detailCloseTimer = window.setTimeout(() => {
                detailModal.classList.add('hidden');
                detailModal.classList.remove('flex');
                detailOpener?.focus();
            }, 200);
        }

        async function openDetailModal(url, opener) {
            window.clearTimeout(detailCloseTimer);
            detailRequest?.abort();
            detailRequest = new AbortController();
            detailOpener = opener;

            detailModal.classList.remove('hidden');
            detailModal.classList.add('flex');
            detailModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            detailModalContent.innerHTML = '<p class="py-8 text-center text-sm text-slate-500">Memuat detail peminjaman…</p>';
            detailModal.querySelector('[data-detail-modal-close]').focus();
            window.requestAnimationFrame(() => {
                if (detailModal.getAttribute('aria-hidden') !== 'false') return;
                detailModal.classList.remove('opacity-0');
                detailModalPanel.classList.remove('translate-y-2', 'scale-[.98]');
            });

            const request = detailRequest;

            try {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: request.signal,
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const html = await response.text();
                if (detailRequest === request && !request.signal.aborted) {
                    detailModalContent.innerHTML = html;
                }
            } catch (error) {
                if (error.name === 'AbortError') return;
                if (detailRequest === request) {
                    detailModalContent.textContent = 'Detail peminjaman gagal dimuat. Silakan tutup popup dan coba lagi.';
                }
            }
        }

        document.addEventListener('click', function (event) {
            const detailButton = event.target.closest('[data-detail-url]');
            if (detailButton) {
                openDetailModal(detailButton.dataset.detailUrl, detailButton);
                return;
            }

            if (event.target === detailModal || event.target.closest('[data-detail-modal-close]')) {
                closeDetailModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !detailModal.classList.contains('hidden')) {
                closeDetailModal();
            }
        });
    </script>

    <x-logout-confirmation />
</body>
</html>
