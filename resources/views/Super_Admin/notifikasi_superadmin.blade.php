<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Notifikasi - Super Admin</title>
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
        .sidebar-collapsed #superadmin-sidebar form button { justify-content: center; padding-left: 0.5rem; padding-right: 0.5rem; }
        @media (max-width: 767px) {
            #superadmin-sidebar { width: 256px; transform: translateX(-100%); }
            #superadmin-main { margin-left: 0; }
            .sidebar-mobile-open #superadmin-sidebar { transform: translateX(0); }
            .sidebar-collapsed { --sidebar-width: 0px; }
            #sidebar-resize-handle { display: none; }
        }
    </style>
</head>
<body class="flex min-h-screen bg-[#f4f7f6] font-sans text-gray-800">
    @include('Super_Admin.partials.sidebar_superadmin')
    <main id="superadmin-main" class="flex min-h-screen min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-between bg-[#f4f7f6] px-5 py-5 sm:px-8">
            <div class="flex items-center gap-3">
                <button id="sidebar-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 md:hidden">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm font-bold text-gray-900">{{ $user?->name ?? $user?->username ?? 'Super Admin' }}</span>
                <i class="fa-solid fa-circle-user text-2xl text-black" aria-hidden="true"></i>
            </div>
        </header>

        <div class="w-full max-w-400 flex-1 px-5 pb-10 sm:px-8">
            <header class="mb-6">
                <div class="flex items-center gap-4">
                    <a href="{{ route('superadmin.dashboard') }}" aria-label="Kembali ke Dashboard" class="inline-flex h-8 w-8 items-center justify-center text-black transition hover:text-blue-700">
                        <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i>
                    </a>
                    <h1 class="text-2xl font-bold text-black sm:text-3xl">Semua Notifikasi</h1>
                </div>
                <p class="mt-2 text-sm text-gray-500">Aktivitas penting Super Admin dalam 7 hari terakhir.</p>
            </header>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="divide-y divide-gray-100">
                    @forelse ($notifications as $notification)
                        @if ($notification['url'])
                            <a href="{{ $notification['url'] }}" class="flex items-start gap-4 px-5 py-4 transition hover:bg-blue-50 sm:px-6">
                        @else
                            <article class="flex items-start gap-4 px-5 py-4 sm:px-6">
                        @endif
                            <span class="mt-1 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $notification['category'] }}</span>
                                    <time class="text-xs text-gray-400" datetime="{{ $notification['occurred_at']?->toIso8601String() ?? '' }}">
                                        {{ $notification['occurred_at']?->format('d/m/Y H.i') ?? '-' }}
                                    </time>
                                </span>
                                <span class="mt-1 block text-sm leading-6 text-gray-800">{{ $notification['message'] }}</span>
                                @if ($notification['url'])
                                    <span class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-blue-600">
                                        Buka detail <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </span>
                                @endif
                            </span>
                        @if ($notification['url'])
                            </a>
                        @else
                            </article>
                        @endif
                    @empty
                        <p class="px-6 py-12 text-center text-sm text-gray-500">Belum ada notifikasi dalam 7 hari terakhir.</p>
                    @endforelse
                </div>

                <footer class="flex flex-col gap-4 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-gray-500">
                        Menampilkan {{ $notifications->firstItem() ?? 0 }}-{{ $notifications->lastItem() ?? 0 }} dari {{ $notifications->total() }} notifikasi
                    </p>
                    @if ($notifications->hasPages())
                        {{ $notifications->links() }}
                    @endif
                </footer>
            </section>
        </div>
    </main>

    <script nonce="{{ app('csp.nonce') }}">
        const pageBody = document.body;
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');
        const resizeHandle = document.getElementById('sidebar-resize-handle');
        const desktopQuery = window.matchMedia('(min-width: 768px)');
        const setSidebarWidth = (width) => {
            const boundedWidth = Math.min(380, Math.max(220, width));
            document.documentElement.style.setProperty('--sidebar-width', `${boundedWidth}px`);
            localStorage.setItem('superadmin-sidebar-width', String(boundedWidth));
        };
        const savedWidth = Number(localStorage.getItem('superadmin-sidebar-width'));

        if (savedWidth >= 220 && savedWidth <= 380) {
            document.documentElement.style.setProperty('--sidebar-width', `${savedWidth}px`);
        }

        const closeMobileSidebar = () => {
            pageBody.classList.remove('sidebar-mobile-open');
            sidebarBackdrop.classList.add('hidden');
            sidebarToggle.setAttribute('aria-expanded', 'false');
        };

        sidebarToggle.addEventListener('click', () => {
            pageBody.classList.add('sidebar-mobile-open');
            sidebarBackdrop.classList.remove('hidden');
            sidebarToggle.setAttribute('aria-expanded', 'true');
        });
        sidebarBackdrop.addEventListener('click', closeMobileSidebar);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeMobileSidebar();
        });
        resizeHandle.addEventListener('pointerdown', (event) => {
            if (!desktopQuery.matches) return;
            event.preventDefault();
            resizeHandle.setPointerCapture(event.pointerId);
            const updateWidth = (pointerEvent) => setSidebarWidth(pointerEvent.clientX);
            const stopResize = () => {
                resizeHandle.removeEventListener('pointermove', updateWidth);
                resizeHandle.removeEventListener('pointerup', stopResize);
                resizeHandle.removeEventListener('pointercancel', stopResize);
            };
            resizeHandle.addEventListener('pointermove', updateWidth);
            resizeHandle.addEventListener('pointerup', stopResize);
            resizeHandle.addEventListener('pointercancel', stopResize);
        });
    </script>
</body>
</html>
