<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - SIMARSIP</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 flex font-sans text-slate-800">

    <aside class="w-64 bg-[#0a1120] text-white min-h-screen flex flex-col justify-between fixed top-0 left-0">
        <div>
            <div class="flex items-center gap-3 px-6 py-6 mb-2">
                <img src="{{ asset('images/logo-wuri.webp') }}" alt="Logo SIMARSIP" class="h-10 w-10 rounded-lg object-contain">
                <h1 class="text-xl font-bold tracking-wider text-gray-200">SIMARSIP</h1>
            </div>

            <nav class="px-4 space-y-1">
                <a href="/dashboard-pokja" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold bg-blue-600 text-white rounded-lg transition shadow-sm">
                    <svg class="w-4 h-4 fill-none stroke-current stroke-2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline stroke-linecap="round" stroke-linejoin="round" points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Dashboard
                </a>

                <div class="pt-2">
                    <button data-action="toggleMenuArsip" class="w-full flex items-center justify-between px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white transition-colors focus:outline-none">
                        <span class="flex items-center gap-3"><i class="fa-regular fa-folder"></i> Arsip Pokja</span>
                        <i id="ikon-panah" class="fa-solid fa-chevron-right text-xs transition-transform duration-300"></i>
                    </button>

                    <div id="submenu-arsip" class="overflow-hidden transition-all duration-300 max-h-0">
                        <div class="flex flex-col gap-2 pt-1 pb-2">
                            <a href="/dashboard-pokja/ajukan" class="block pl-11 py-1.5 text-sm font-medium text-gray-300 hover:text-white transition">Ajukan Peminjaman</a>
                            <a href="/dashboard-pokja/upload" class="block pl-11 py-1.5 text-sm font-medium text-gray-300 hover:text-white transition">Upload File Arsip</a>
                        </div>
                    </div>
                </div>

                 <a href="/dashboard-pokja/profil" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white transition">
                    <i class="fa-regular fa-user"></i> Profil
                </a>
                <a href="/dashboard-pokja/history" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 hover:text-white transition">
                    <i class="fa-regular fa-clock"></i> History
                </a>
                <a href="{{ route('arsip.seluruh') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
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

    <main class="flex-1 ml-64 flex flex-col min-h-screen">

        <div class="p-8">
        <header class="mb-6 flex items-center justify-between gap-4">
            <h2 class="text-2xl font-bold">Dashboard User</h2>
                <x-notification-bell />
            </header>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <a href="/dashboard-pokja/history" class="block bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md hover:border-blue-300 transition group">
                    <p class="text-slate-500 text-sm font-semibold mb-2">Total Arsip Pokja</p>
                    <p class="text-3xl font-bold text-slate-800">{{ $totalArsip }}</p>
                    <p class="text-xs text-slate-400 mt-2">Dokumen</p>
                </a>

                <a href="{{ route('pokja.peminjaman.aktif') }}" class="block bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md hover:border-blue-300 transition group">
                    <p class="text-slate-500 text-sm font-semibold mb-2">Peminjaman Aktif</p>
                    <p class="text-3xl font-bold text-slate-800">{{ $peminjamanAktif }}</p>
                    <p class="text-xs text-slate-400 mt-2">Peminjaman</p>
                </a>

                <a href="/dashboard-pokja/upload" class="block bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md hover:border-blue-300 transition group">
                    <p class="text-slate-500 text-sm font-semibold mb-2">Upload Arsip</p>
                    <p class="text-3xl font-bold text-slate-800">{{ $uploadArsip }}</p>
                    <p class="text-xs text-slate-400 mt-2">Dokumen</p>
                </a>
            </div>

            <div class="mb-8">
                <h3 class="text-lg font-bold mb-4">Aksi Cepat</h3>
                <div class="flex flex-wrap gap-4">
                    <a href="{{ route('peminjaman.ajukan') }}" class="flex items-center gap-2 bg-emerald-100 text-emerald-700 px-5 py-2.5 rounded-xl font-semibold hover:bg-emerald-200 transition shadow-sm border border-emerald-200">
                        <i class="fa-solid fa-file-circle-plus"></i> Ajukan Peminjaman Arsip
                    </a>
                    <a href="{{ route('arsip.index') }}" class="flex items-center gap-2 bg-blue-100 text-blue-700 px-5 py-2.5 rounded-xl font-semibold hover:bg-blue-200 transition shadow-sm border border-blue-200">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Upload File Arsip Pokja
                    </a>
                </div>
            </div>

            <div>
                <h3 class="text-lg font-bold mb-4">Arsip Terbaru Pokja</h3>
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                    <table class="w-full min-w-262.5 text-left border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Nama Arsip</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Nomor Dokumen</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Jenis Surat</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Sifat Surat</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Kode Klasifikasi</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Tanggal Upload</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Status</th>
                                <th class="py-3 px-6 text-sm font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($arsipTerbaru as $arsip)
                                @php
                                    $peminjamanTerbaru = $arsip->latestPeminjaman;
                                    $statusArsip = $peminjamanTerbaru?->display_status ?? ucfirst((string) ($arsip->status ?? 'Tidak diketahui'));
                                    $statusClass = match (strtolower($statusArsip)) {
                                        'aktif' => 'text-blue-600',
                                        'diterima', 'disetujui' => 'bg-blue-100 text-blue-700',
                                        'selesai', 'dikembalikan' => 'bg-slate-100 text-slate-700',
                                        'ditolak', 'dihapus' => 'bg-red-600 text-white',
                                        default => 'bg-amber-100 text-amber-700',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-6 text-sm text-slate-800">{{ $arsip->nama_arsip }}</td>
                                    <td class="py-3 px-6 text-sm text-slate-600">{{ $arsip->nomor_dokumen ?: '-' }}</td>
                                    <td class="py-3 px-6 text-sm text-slate-600">{{ optional($arsip->kategori)->name ?? '-' }}</td>
                                    <td class="py-3 px-6 text-sm text-slate-600">{{ $arsip->sifatSurat?->name ?? '-' }}</td>
                                    <td class="py-3 px-6 text-sm text-slate-600">{{ $arsip->klasifikasiArsip?->kode ?? '-' }}</td>
                                    <td class="py-3 px-6 text-sm text-slate-600">{{ $arsip->created_at?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="py-3 px-6 text-sm">
                                        @if (strtolower($statusArsip) === 'aktif')
                                            <span class="font-semibold {{ $statusClass }}">{{ $statusArsip }}</span>
                                        @else
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">{{ $statusArsip }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-6">
                                        @if ($arsip->file_path)
                                            <button type="button" data-dashboard-archive-view
                                                data-name="{{ $arsip->nama_arsip ?? '-' }}"
                                                data-number="{{ $arsip->nomor_dokumen ?: '-' }}"
                                                data-type="{{ $arsip->kategori?->name ?? '-' }}"
                                                data-nature="{{ $arsip->sifatSurat?->name ?? '-' }}"
                                                data-classification="{{ $arsip->klasifikasiArsip?->kode ?? '-' }}"
                                                data-uploaded="{{ $arsip->created_at?->format('d/m/Y') ?? '-' }}"
                                                data-status="{{ $statusArsip }}"
                                                data-file-url="{{ route('pokja.arsip.history.file', $arsip->id) }}"
                                                class="inline-flex items-center justify-center rounded-md bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-700">Lihat</button>
                                        @else
                                            <button type="button" disabled class="inline-flex items-center justify-center rounded-md bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white opacity-60">Lihat</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 px-6 text-sm text-slate-500 text-center">
                                        Belum ada arsip yang diunggah.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                    <div class="p-4 border-t border-slate-200 text-center">
                        <a href="{{ route('arsip.riwayat') }}" class="text-blue-600 text-sm font-semibold hover:underline">Lihat Semua</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div id="dashboard-archive-detail-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/50 p-4 opacity-0 transition-opacity duration-200" aria-hidden="true">
        <section data-dashboard-archive-panel role="dialog" aria-modal="true" aria-labelledby="dashboard-archive-detail-title" class="flex max-h-[90vh] w-full max-w-2xl translate-y-2 scale-[.98] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl transition duration-200">
            <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="dashboard-archive-detail-title" class="text-lg font-bold text-slate-900">Detail Arsip</h2>
                <button type="button" data-dashboard-archive-close class="rounded-md px-2 text-2xl leading-none text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" aria-label="Tutup detail">&times;</button>
            </header>
            <dl class="grid grid-cols-1 gap-5 overflow-y-auto p-5 sm:grid-cols-2 sm:p-6">
                <div><dt class="text-sm font-medium text-slate-500">Nama Arsip</dt><dd data-dashboard-archive-name class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Nomor Dokumen</dt><dd data-dashboard-archive-number class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Jenis Surat</dt><dd data-dashboard-archive-type class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Sifat Surat</dt><dd data-dashboard-archive-nature class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Kode Klasifikasi</dt><dd data-dashboard-archive-classification class="mt-1 break-words text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Tanggal Upload</dt><dd data-dashboard-archive-uploaded class="mt-1 text-sm text-slate-800"></dd></div>
                <div><dt class="text-sm font-medium text-slate-500">Status</dt><dd data-dashboard-archive-status class="mt-1 text-sm font-semibold text-slate-800"></dd></div>
            </dl>
            <section class="border-t border-slate-200 px-5 py-5 sm:px-6">
                <h2 class="mb-3 text-sm font-bold text-slate-900">File Arsip</h2>
                <a data-dashboard-archive-file target="_blank" rel="noopener noreferrer" class="flex w-full items-center justify-center rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">Lihat File</a>
            </section>
            <footer class="flex justify-end gap-3 border-t border-slate-200 px-5 py-3">
                <button type="button" data-dashboard-archive-close class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Tutup</button>
            </footer>
        </section>
    </div>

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

        const dashboardArchiveModal = document.getElementById('dashboard-archive-detail-modal');
        const dashboardArchivePanel = dashboardArchiveModal.querySelector('[data-dashboard-archive-panel]');
        let dashboardArchiveOpener = null;

        function closeDashboardArchiveModal() {
            dashboardArchiveModal.classList.add('hidden', 'opacity-0');
            dashboardArchiveModal.classList.remove('flex');
            dashboardArchiveModal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
            dashboardArchiveOpener?.focus();
        }

        document.querySelectorAll('[data-dashboard-archive-view]').forEach((button) => {
            button.addEventListener('click', () => {
                dashboardArchiveOpener = button;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-name]').textContent = button.dataset.name;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-number]').textContent = button.dataset.number;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-type]').textContent = button.dataset.type;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-nature]').textContent = button.dataset.nature;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-classification]').textContent = button.dataset.classification;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-uploaded]').textContent = button.dataset.uploaded;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-status]').textContent = button.dataset.status;
                dashboardArchiveModal.querySelector('[data-dashboard-archive-file]').href = button.dataset.fileUrl;
                dashboardArchiveModal.classList.remove('hidden');
                dashboardArchiveModal.classList.add('flex');
                dashboardArchiveModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                dashboardArchiveModal.querySelector('[data-dashboard-archive-close]').focus();
                requestAnimationFrame(() => {
                    dashboardArchiveModal.classList.remove('opacity-0');
                    dashboardArchivePanel.classList.remove('translate-y-2', 'scale-[.98]');
                });
            });
        });

        dashboardArchiveModal.querySelectorAll('[data-dashboard-archive-close]').forEach((button) => {
            button.addEventListener('click', closeDashboardArchiveModal);
        });
        dashboardArchiveModal.addEventListener('click', (event) => {
            if (event.target === dashboardArchiveModal) closeDashboardArchiveModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !dashboardArchiveModal.classList.contains('hidden')) {
                closeDashboardArchiveModal();
            }
        });
    </script>
    <x-logout-confirmation />
</body>
</html>