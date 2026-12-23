<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Peminjaman - SIMARSIP</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800">
    <main class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6">
        <header class="mb-6 flex items-center justify-between gap-4">
            <a href="{{ route('ketua.notifications.index') }}" aria-label="Kembali ke riwayat notifikasi" class="inline-flex h-9 w-9 items-center justify-center rounded-md text-slate-700 transition hover:bg-white hover:text-blue-700">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            </a>
            <span class="text-sm font-semibold text-slate-700">{{ $user->name }}</span>
        </header>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold text-slate-900">Detail Peminjaman</h1>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">{{ $peminjaman->display_status }}</span>
            </div>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-slate-500">Nama Arsip</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $peminjaman->arsip?->nama_arsip ?? $peminjaman->nama_surat ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Peminjam</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $peminjaman->user?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Nomor Dokumen</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $peminjaman->nomor_dokumen ?: $peminjaman->arsip?->nomor_dokumen ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Jenis Surat</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $peminjaman->kategori?->name ?? $peminjaman->arsip?->kategori?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Kode Klasifikasi</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $peminjaman->klasifikasiArsip?->kode ?? $peminjaman->arsip?->klasifikasiArsip?->kode ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Tanggal Mulai</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $peminjaman->tanggal_mulai?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Tanggal Pengembalian</dt>
                    <dd class="mt-1 text-sm text-slate-800">{{ $peminjaman->tanggal_selesai?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-sm font-medium text-slate-500">Keperluan</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-slate-800">{{ $peminjaman->keterangan ?: $peminjaman->keperluan ?: '-' }}</dd>
                </div>
            </dl>

            @if ($peminjaman->file_pengajuan)
                <a href="{{ route('ketua.peminjaman.file', $peminjaman) }}" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Lihat File Pengajuan
                </a>
            @endif
        </section>
    </main>
</body>
</html>
