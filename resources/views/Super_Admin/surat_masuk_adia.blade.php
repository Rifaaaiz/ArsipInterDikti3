<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Masuk {{ $pokja->name }} - Super Admin</title>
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
        $activeMenu = 'surat-masuk';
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
            @if (session('success'))
                <div role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
            @endif

            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-3xl font-bold text-black">Surat Masuk Terbaru {{ $pokja->name }}</h2>
                <span class="shrink-0 text-sm text-gray-500">{{ $suratMasuk->total() }} surat</span>
            </div>

            <div class="overflow-hidden rounded-lg border border-gray-300 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] border-collapse text-left">
                        <thead class="bg-gray-50">
                            <tr class="border-b border-gray-200">
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Nama Arsip</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Jenis Surat</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Sifat Surat</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Kode Klasifikasi</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Tanggal Persetujuan</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Tanggal Mulai</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Tanggal Selesai</th>
                                <th class="px-4 py-3 text-sm font-bold text-indigo-900">Status</th>
                                <th class="px-4 py-3 text-center text-sm font-bold text-indigo-900">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($suratMasuk as $item)
                                @php
                                    $arsip = $item->arsip;
                                    $status = match (strtolower((string) $item->status)) {
                                        'disetujui', 'acc' => 'Disetujui',
                                        'aktif' => 'Aktif',
                                        'selesai' => 'Selesai',
                                        default => ucfirst(str_replace('_', ' ', (string) $item->status)),
                                    };
                                    $isApproved = in_array(strtolower((string) $item->status), ['disetujui', 'aktif', 'acc'], true);
                                    $statusColor = $isApproved ? 'text-green-700' : 'text-gray-600';
                                    $statusDot = $isApproved ? 'bg-green-500' : 'bg-gray-400';
                                    $namaSurat = $item->nama_surat ?: $arsip?->nama_arsip;
                                    $tanggalPersetujuan = $item->validations->sortByDesc('validated_at')->first()?->validated_at;
                                @endphp
                                <tr class="text-sm text-gray-600 transition hover:bg-gray-50">
                                    <td class="px-4 py-2.5 font-medium">{{ $namaSurat ?: '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->kategori?->name ?? $arsip?->kategori?->name ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->sifatSurat?->name ?? $arsip?->sifatSurat?->name ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->klasifikasiArsip?->kode ?? $arsip?->klasifikasiArsip?->kode ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5">{{ $tanggalPersetujuan?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap {{ $statusColor }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}"></span>{{ $status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2">
                                        <div class="flex justify-center gap-1">
                                            <a href="{{ route('superadmin.surat-masuk.peminjaman.detail', [$pokja->slug, $item]) }}" class="rounded-md bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-blue-700">Lihat</a>
                                            <a href="{{ route('superadmin.surat-masuk.peminjaman.balas', [$pokja->slug, $item]) }}" class="rounded-md border border-blue-400 px-3 py-1.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">Balas</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-12 text-center text-sm text-gray-500">Belum ada surat peminjaman yang disetujui untuk Pokja {{ $pokja->name }}.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-5">{{ $suratMasuk->links() }}</div>
        </section>
    </main>
</body>
</html>
