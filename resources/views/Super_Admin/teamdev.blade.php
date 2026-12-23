<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tim Pengembang SIMARSIP</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f3f4f6] font-sans text-slate-900">
    <main class="mx-auto max-w-5xl px-5 pb-12 pt-6 sm:px-7 lg:px-8">
        <header class="mb-8">
            <a href="{{ route('login') }}" aria-label="Kembali ke halaman login SIMARSIP" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-black transition hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                <x-back-icon />
            </a>
        </header>

        <section class="mb-7">
            <h1 class="max-w-3xl text-2xl font-bold leading-tight text-slate-950 sm:text-3xl">
                Sistem Informasi Manajemen Arsip Lembaga Layanan Pendidikan Tinggi Wilayah III Jakarta
            </h1>
            <p class="mt-3 max-w-3xl text-sm leading-relaxed text-slate-700 sm:text-base">
                SIMARSIP membantu pengelolaan arsip secara digital, mulai dari penyimpanan dokumen, klasifikasi arsip, hingga proses peminjaman dan pemantauan arsip.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="#kontributor" class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <i class="fa-solid fa-users" aria-hidden="true"></i> Lihat Kontributor
                </a>
                <a href="#riwayat-aplikasi" class="inline-flex items-center gap-2 rounded-md border border-blue-600 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i> Riwayat Aplikasi
                </a>
            </div>
        </section>

        <section aria-labelledby="fungsi-sistem-title">
            <div class="mb-3 flex items-center justify-between gap-4">
                <h2 id="fungsi-sistem-title" class="text-sm font-bold text-blue-700">Fungsi Sistem</h2>
                <p class="text-right text-sm font-bold text-slate-900">Apa Yang Dikelola Simarsip</p>
            </div>
            <div class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2">
                <article class="rounded-lg border border-blue-300 bg-transparent p-4">
                    <span class="mb-3 inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-100 text-blue-700">
                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-sm font-bold">Pengelolaan Arsip</h3>
                    <p class="mt-2 pl-2 text-xs leading-relaxed text-slate-700 sm:text-sm">
                        Pengunggahan, penyimpanan, pengelompokan, dan pencarian dokumen arsip secara digital.
                    </p>
                </article>

                <article class="rounded-lg border border-blue-300 bg-transparent p-4">
                    <span class="mb-3 inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-100 text-blue-700">
                        <i class="fa-solid fa-flag" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-sm font-bold">Peminjaman Arsip</h3>
                    <p class="mt-2 pl-2 text-xs leading-relaxed text-slate-700 sm:text-sm">
                        Pengajuan peminjaman, verifikasi, persetujuan, dan pemantauan status peminjaman arsip.
                    </p>
                </article>

                <article class="rounded-lg border border-blue-300 bg-transparent p-4">
                    <span class="mb-3 inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-100 text-blue-700">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-sm font-bold">Pengelolaan Arsip Vital</h3>
                    <p class="mt-2 pl-2 text-xs leading-relaxed text-slate-700 sm:text-sm">
                        Pencatatan, klasifikasi, pengelolaan, dan pemantauan status arsip vital.
                    </p>
                </article>

                <article class="rounded-lg border border-blue-300 bg-transparent p-4">
                    <span class="mb-3 inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-100 text-blue-700">
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-sm font-bold">Laporan dan Monitoring</h3>
                    <p class="mt-2 pl-2 text-xs leading-relaxed text-slate-700 sm:text-sm">
                        Pemantauan aktivitas pengelolaan arsip, riwayat peminjaman, dan penyajian informasi laporan.
                    </p>
                </article>
            </div>
        </section>

        <section id="kontributor" class="mt-8 scroll-mt-6" aria-labelledby="kontributor-title">
            <p class="text-xs font-bold text-blue-700">Credit</p>
            <h2 id="kontributor-title" class="mt-1 text-xl font-bold text-slate-950">Kontributor</h2>
            <article class="mt-3 w-36 overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm">
                <img src="{{ asset('images/gweh.png') }}" alt="Foto Developer Utama" class="h-40 w-full object-cover object-top">
                <div class="p-2">
                    <span class="inline-flex rounded-sm bg-blue-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Developer Utama</span>
                    <p class="mt-1.5 text-[10px] text-slate-700">Universitas Krisnadwipayana</p>
                </div>
            </article>
        </section>

        <section id="riwayat-aplikasi" class="mt-8 scroll-mt-6" aria-labelledby="riwayat-title">
            <p class="text-xs font-bold text-blue-700">Informasi</p>
            <h2 id="riwayat-title" class="mt-1 text-xl font-bold text-slate-950">Riwayat Aplikasi</h2>
            <article class="mt-3 rounded-lg border border-blue-200 bg-white/70 p-4">
                <h3 class="text-sm font-bold text-slate-900">Pengembangan SIMARSIP</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-700">
                    SIMARSIP dikembangkan untuk mendukung digitalisasi pengelolaan arsip di LLDikti Wilayah III, termasuk pengelolaan dokumen, peminjaman, arsip vital, serta laporan dan monitoring.
                </p>
            </article>
        </section>
    </main>
</body>
</html>