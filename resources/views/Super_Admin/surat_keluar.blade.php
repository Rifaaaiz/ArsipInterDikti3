<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keluar {{ $pokja->name }} - Super Admin</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-width: 16rem; --sidebar-height: 100dvh; }
        #superadmin-sidebar { width: var(--sidebar-width); transition: width 200ms ease-out, height 200ms ease-out, transform 200ms ease-out; }
        #superadmin-main { margin-left: var(--sidebar-width); transition: margin-left 200ms ease-out; }
        @media (min-width: 768px) {
            #superadmin-sidebar { transform: translateX(0); }
        }
        @media (max-width: 767px) {
            #superadmin-sidebar { width: 16rem; height: 100dvh !important; }
            #superadmin-main { margin-left: 0; }
            #sidebar-resize-handle, #sidebar-resize-height { display: none; }
        }
    </style>
</head>
<body class="flex min-h-screen bg-[#f4f7f6] font-sans text-gray-800">
    @php
        $activePokja = $pokja;
        $activeMenu = 'surat-keluar';
    @endphp
    @include('Super_Admin.partials.sidebar_superadmin')

    <main id="superadmin-main" class="flex min-h-screen min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-end gap-4 bg-[#f4f7f6] px-5 py-5 sm:px-8">
            <div class="flex shrink-0 items-center gap-3">
                <span class="text-sm font-bold text-gray-900">{{ $user?->name ?? 'Super Admin' }}</span>
                <i class="fa-solid fa-circle-user text-2xl text-black" aria-hidden="true"></i>
            </div>
        </header>
        <section class="w-full min-w-0 flex-1 px-5 pb-10 sm:px-8">
            <div class="w-full">
            <h2 class="mb-6 text-3xl font-bold text-black">Surat Keluar {{ $pokja->name }}</h2>
            <form method="GET" action="{{ route('superadmin.surat-keluar', $pokja->slug) }}" class="mb-6 w-full rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Nama Surat" aria-label="Nama Surat"
                        class="h-10 w-full rounded-md border border-gray-300 px-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                    <select name="jenis_surat_id" aria-label="Jenis Surat" class="h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        <option value="">Jenis Surat</option>
                        @foreach ($jenisSurats as $jenis)
                            <option value="{{ $jenis->id }}" @selected(($filters['jenis_surat_id'] ?? '') == $jenis->id)>{{ $jenis->name }}</option>
                        @endforeach
                    </select>
                    <select name="klasifikasi_arsip_id" aria-label="Kode Klasifikasi" class="h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        <option value="">Kode Klasifikasi</option>
                        @foreach ($klasifikasis as $klasifikasi)
                            <option value="{{ $klasifikasi->id }}" @selected(($filters['klasifikasi_arsip_id'] ?? '') == $klasifikasi->id)>{{ $klasifikasi->kode }} — {{ $klasifikasi->judul }}</option>
                        @endforeach
                    </select>
                    <div class="relative w-full">
                        <input type="date" name="tanggal_dokumen" value="{{ $filters['tanggal_dokumen'] ?? '' }}" aria-label="Tanggal Dokumen" data-date-filter
                            class="h-10 w-full rounded-md border border-gray-300 px-3 pr-9 text-sm {{ !empty($filters['tanggal_dokumen']) ? 'text-gray-700' : 'text-transparent' }} focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-500 {{ !empty($filters['tanggal_dokumen']) ? 'hidden' : '' }}" data-date-placeholder aria-hidden="true">Tanggal Dokumen</span>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="h-10 flex-1 rounded-md bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700">Filter</button>
                        <a href="{{ route('superadmin.surat-keluar', $pokja->slug) }}" class="flex h-10 items-center rounded-md border border-gray-300 px-4 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">Reset</a>
                    </div>
                </div>
            </form>

            <div class="mt-6 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] border-collapse text-left">
                        <thead class="bg-gray-50">
                            <tr class="border-b border-gray-200">
                                <th class="px-4 py-3 text-xs font-bold text-indigo-900">Nama Arsip</th>
                                <th class="px-4 py-3 text-xs font-bold text-indigo-900">Jenis Surat</th>
                                <th class="px-4 py-3 text-xs font-bold text-indigo-900">Kode Klasifikasi</th>
                                <th class="px-4 py-3 text-xs font-bold text-indigo-900">Tanggal Balasan</th>
                                <th class="px-4 py-3 text-xs font-bold text-indigo-900">Tanggal Selesai</th>
                                <th class="px-4 py-3 text-xs font-bold text-indigo-900">Status</th>
                                <th class="px-4 py-3 text-center text-xs font-bold text-indigo-900">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($suratKeluar as $item)
                                @php
                                    $arsip = $item->arsip;
                                    $status = 'Terkirim';
                                    $statusColor = 'text-green-700';
                                    $statusDot = 'bg-green-500';
                                    $filePath = $item->file_pengajuan ?: $arsip?->file_path;
                                    $lastReply = $item->balasans->last();
                                @endphp
                                <tr class="text-xs text-gray-600 transition hover:bg-gray-50">
                                    <td class="px-4 py-2.5 font-medium">{{ $item->nama_surat ?: $arsip?->nama_arsip ?: '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->kategori?->name ?? $arsip?->kategori?->name ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->klasifikasiArsip?->kode ?? $arsip?->klasifikasiArsip?->kode ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5">{{ $lastReply?->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5">{{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap {{ $statusColor }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $status }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-center">
                                        <a href="{{ route('superadmin.surat-masuk.peminjaman.detail', [$pokja->slug, $item]) }}" class="inline-flex rounded-md bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700">Lihat</a>
                                        @if ($filePath)
                                            <a href="{{ route('superadmin.surat-masuk.peminjaman.file', [$pokja->slug, $item]) }}" target="_blank" rel="noopener noreferrer" class="ml-1 inline-flex rounded-md border border-blue-500 px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-50">File</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-12 text-center text-sm text-gray-500">Belum ada data surat keluar untuk Pokja {{ $pokja->name }}.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-6">{{ $suratKeluar->links() }}</div>
            </div>
        </section>
    </main>
<style>
    .filter-dropdown-control {
        transition: border-color 180ms ease, box-shadow 180ms ease;
    }

    .filter-dropdown-control:focus {
        box-shadow: 0 0 0 3px rgb(37 99 235 / 14%);
    }

    .filter-dropdown-indicator,
    [data-klasifikasi-trigger] .fa-chevron-down {
        transition: rotate 180ms ease;
    }

    .filter-dropdown-indicator[data-filter-dropdown-open="true"],
    [data-klasifikasi-trigger][aria-expanded="true"] .fa-chevron-down {
        rotate: 180deg;
    }
</style>

<script nonce="{{ app('csp.nonce') }}">
    (() => {
        const dateFilter = document.querySelector('[data-date-filter]');
        const datePlaceholder = document.querySelector('[data-date-placeholder]');

        if (dateFilter && datePlaceholder) {
            const updateDatePlaceholder = () => {
                const hasDate = Boolean(dateFilter.value);
                dateFilter.classList.toggle('text-transparent', !hasDate);
                dateFilter.classList.toggle('text-gray-700', hasDate);
                datePlaceholder.classList.toggle('hidden', hasDate);
            };

            dateFilter.addEventListener('input', updateDatePlaceholder);
            dateFilter.addEventListener('change', updateDatePlaceholder);
            updateDatePlaceholder();
        }

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const filterForms = Array.from(document.forms).filter((form) => form.method.toLowerCase() === 'get');

        filterForms.forEach((form) => {
            form.querySelectorAll('select').forEach((select) => {
                select.classList.add('filter-dropdown-control');

                const indicator = select.parentElement?.querySelector(':scope > .fa-chevron-down');
                if (!indicator) return;

                indicator.classList.add('filter-dropdown-indicator');
                select.addEventListener('focus', () => indicator.dataset.filterDropdownOpen = 'true');
                select.addEventListener('blur', () => delete indicator.dataset.filterDropdownOpen);
            });

            form.querySelectorAll('[data-klasifikasi-trigger]').forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    if (prefersReducedMotion) return;

                    window.requestAnimationFrame(() => {
                        if (trigger.getAttribute('aria-expanded') !== 'true') return;

                        const root = trigger.closest('[data-klasifikasi-root]');
                        const modal = root?.querySelector('[data-klasifikasi-modal]');
                        const panel = modal?.querySelector('[data-klasifikasi-panel], section');
                        if (!modal || !panel || modal.classList.contains('hidden')) return;

                        modal.classList.remove('opacity-0');
                        modal.getAnimations().forEach((animation) => animation.cancel());
                        panel.getAnimations().forEach((animation) => animation.cancel());

                        modal.animate(
                            [{ opacity: 0 }, { opacity: 1 }],
                            { duration: 180, easing: 'ease-out' }
                        );

                        const panelHeight = panel.getBoundingClientRect().height;
                        panel.animate(
                            [
                                { height: '0px', opacity: 0, transform: 'translateY(8px)' },
                                { height: `${panelHeight}px`, opacity: 1, transform: 'translateY(0)' },
                            ],
                            { duration: 220, easing: 'ease-out' }
                        );
                    });
                });
            });
        });
    })();
</script>
@include('components.date-filter-picker')
</body>
</html>