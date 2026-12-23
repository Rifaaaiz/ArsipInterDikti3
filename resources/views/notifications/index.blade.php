<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - SIMARSIP</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="flex min-h-screen bg-slate-100 font-sans text-slate-800">
    @php
        $isKetua = auth()->user()?->role?->slug === 'ketua_pokja';
        $notificationOpenRoute = $isKetua ? 'ketua.notifications.open' : 'user.notifications.open';
        $notificationMarkAllReadRoute = $isKetua ? 'ketua.notifications.read-all' : 'user.notifications.read-all';
        $backUrl = $isKetua ? route('ketua.dashboard') : url('/dashboard-pokja');
        $notificationGroups = $notifications->getCollection()->groupBy(
            fn ($notification) => $notification->created_at?->toDateString() ?? 'unknown'
        );
    @endphp
    <aside data-role-sidebar class="fixed left-0 top-0 flex min-h-screen w-64 flex-col justify-between bg-[#0a1120] text-white">
        <div>
            <div class="mb-2 flex items-center gap-3 px-6 py-6">
                <img src="{{ asset('images/logo-wuri.webp') }}" alt="Logo SIMARSIP" class="h-10 w-10 rounded-lg object-contain">
                <h1 class="text-xl font-bold tracking-wider text-gray-200">SIMARSIP</h1>
            </div>

            <nav data-sidebar-navigation class="space-y-1 px-4">
                <a href="{{ $isKetua ? route('ketua.dashboard') : url('/dashboard-pokja') }}" aria-current="page" class="flex items-center gap-3 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition">
                    <svg class="h-4 w-4 fill-none stroke-current stroke-2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline stroke-linecap="round" stroke-linejoin="round" points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Dashboard
                </a>

                @if ($isKetua)
                    <a href="{{ route('ketua.peminjaman.validasi') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
                        <i class="fa-regular fa-circle-check" aria-hidden="true"></i> Validasi Upload
                    </a>
                @else
                    <div class="pt-2">
                        <button type="button" data-action="toggleMenuArsip" aria-expanded="false" class="flex w-full items-center justify-between px-4 py-3 text-sm font-semibold text-gray-200 transition-colors hover:text-white focus:outline-none">
                            <span class="flex items-center gap-3"><i class="fa-regular fa-folder" aria-hidden="true"></i> Arsip Pokja</span>
                            <i id="ikon-panah-notifikasi" class="fa-solid fa-chevron-right text-xs transition-transform duration-300" aria-hidden="true"></i>
                        </button>
                        <div id="submenu-arsip-notifikasi" class="max-h-0 overflow-hidden transition-all duration-300">
                            <div class="flex flex-col gap-2 pb-2 pt-1">
                                <a href="{{ route('peminjaman.ajukan') }}" class="block py-1.5 pl-11 text-sm font-medium text-gray-300 transition hover:text-white">Ajukan Peminjaman</a>
                                <a href="{{ route('arsip.index') }}" class="block py-1.5 pl-11 text-sm font-medium text-gray-300 transition hover:text-white">Upload File Arsip</a>
                            </div>
                        </div>
                    </div>
                @endif

                <a href="{{ $isKetua ? url('/ketua-pokja/profil') : url('/dashboard-pokja/profil') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
                    <i class="fa-regular fa-user" aria-hidden="true"></i> Profil
                </a>
                <a href="{{ $isKetua ? route('ketua.history') : route('pokja.history') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i> History
                </a>
                <a href="{{ $isKetua ? route('ketua.arsip.seluruh') : route('arsip.seluruh') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i> Seluruh Arsip
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-gray-200 transition hover:text-white">
                    <i class="fa-regular fa-file-lines" aria-hidden="true"></i> Panduan Penggunaan
                </a>
            </nav>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-red-600 transition hover:bg-red-50">
                <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Logout
            </button>
        </form>
    </aside>

    <main class="ml-64 flex min-h-screen min-w-0 flex-1 flex-col">
        <div class="p-8">
            <header class="mb-6">
                <div class="flex items-center gap-4">
                    <a href="{{ $backUrl }}" aria-label="Kembali ke Dashboard" class="inline-flex h-8 w-8 items-center justify-center text-black transition hover:text-blue-700">
                        <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i>
                    </a>
                    <h1 class="text-2xl font-bold text-black sm:text-3xl">Riwayat Notifikasi</h1>
                </div>
            </header>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="divide-y divide-slate-100">
                    @forelse ($notificationGroups as $notificationDate => $groupNotifications)
                        @php
                            $groupCreatedAt = $groupNotifications->first()?->created_at;
                            $groupLabel = $notificationDate === now()->toDateString()
                                ? 'Hari ini'
                                : ($groupCreatedAt?->locale('id')->translatedFormat('d M Y') ?? 'Tanggal tidak tersedia');
                        @endphp
                        <div class="flex items-center justify-between gap-4 border-b border-slate-200 bg-slate-50 px-5 py-4 sm:px-6">
                            <h2 class="text-lg font-bold text-slate-800">{{ $groupLabel }}</h2>
                            @if ($loop->first && $unreadNotificationCount > 0)
                                <form method="POST" action="{{ route($notificationMarkAllReadRoute) }}">
                                    @csrf
                                    <button type="submit" class="shrink-0 text-sm font-semibold text-blue-700 transition hover:text-blue-800">Tandai semua dibaca</button>
                                </form>
                            @endif
                        </div>
                        @foreach ($groupNotifications as $notification)
                            <form method="POST" action="{{ route($notificationOpenRoute, $notification->id) }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-5 px-5 py-5 text-left transition hover:bg-slate-50 sm:px-6 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/50' }}">
                                    <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                        <i class="fa-regular fa-bell text-lg" aria-hidden="true"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                        <span class="mt-1 block text-sm leading-6 text-slate-600">{{ $notification->data['message'] ?? '' }}</span>
                                    </span>
                                    <span class="flex shrink-0 flex-col items-end gap-2">
                                        <time class="text-xs text-slate-400">{{ $notification->created_at?->locale('id')->translatedFormat('d M') ?? '-' }}</time>
                                        <span class="inline-flex items-center gap-1 text-sm font-semibold text-blue-700">
                                            Lihat detail <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                        </span>
                                    </span>
                                </button>
                            </form>
                        @endforeach
                    @empty
                        <p class="px-6 py-12 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
                    @endforelse
                </div>

                @if ($notifications->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $notifications->links() }}
                    </div>
                @endif
            </section>
        </div>
    </main>
    <script nonce="{{ app('csp.nonce') }}">
        function toggleMenuArsip() {
            const submenu = document.getElementById('submenu-arsip-notifikasi');
            const icon = document.getElementById('ikon-panah-notifikasi');
            const button = icon.closest('button');
            const expanded = button.getAttribute('aria-expanded') === 'true';
            submenu.classList.toggle('max-h-0', expanded);
            submenu.classList.toggle('max-h-96', !expanded);
            icon.classList.toggle('rotate-90', !expanded);
            button.setAttribute('aria-expanded', String(!expanded));
        }
    </script>
    <x-logout-confirmation />
</body>
</html>
