@php
    $sidebarRoute = request()->route()?->getName() ?? '';
    $sidebarPokjas = collect($pokjas ?? [])->sortBy(fn ($pokja) => match ($pokja->slug) {
        'anti-dosa-pendidikan-dan-integritas-akademik' => 0,
        'penjaminan-mutu' => 1,
        default => 2,
    })->values();
    $sidebarPokjaSlug = request()->route('pokjaSlug');

    if ($sidebarRoute === 'superadmin.surat-masuk.adia') {
        $sidebarPokjaSlug = 'anti-dosa-pendidikan-dan-integritas-akademik';
    }

    $sidebarActiveMenu = str_starts_with($sidebarRoute, 'superadmin.surat-masuk')
        ? 'surat-masuk'
        : (str_starts_with($sidebarRoute, 'superadmin.surat-keluar') ? 'surat-keluar' : null);
    $sidebarArchiveOpen = str_starts_with($sidebarRoute, 'superadmin.arsip.');
    $sidebarArchiveActive = $sidebarArchiveOpen
        && ! in_array($sidebarRoute, [
            'superadmin.arsip.form',
            'superadmin.arsip.laporan',
            'superadmin.arsip.edit',
            'superadmin.arsip.penghapusan',
        ], true);
    $sidebarVitalOpen = str_starts_with($sidebarRoute, 'superadmin.arsip-vital.');
    $sidebarVitalActive = $sidebarVitalOpen
        && ! in_array($sidebarRoute, ['superadmin.arsip-vital.aktif', 'superadmin.arsip-vital.inaktif'], true);
@endphp
<aside id="superadmin-sidebar" class="fixed left-0 top-0 z-30 flex h-screen w-64 -translate-x-full flex-col bg-[#0a1120] text-white transition-transform duration-200 md:translate-x-0" style="height: var(--sidebar-height, 100dvh)">
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div id="sidebar-logo" class="mb-2 flex items-center gap-3 px-6 py-6">
            <img src="{{ asset('images/logo-wuri.webp') }}" alt="Logo SIMARSIP" class="h-10 w-10 rounded-lg object-contain">
            <h1 data-sidebar-label class="text-xl font-bold tracking-wider text-gray-200">SIMARSIP</h1>
        </div>
        <nav class="space-y-1 px-4 pb-4">
            <a href="{{ route('superadmin.dashboard') }}" @if ($sidebarRoute === 'superadmin.dashboard') aria-current="page" @endif class="mt-1 flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-semibold transition {{ $sidebarRoute === 'superadmin.dashboard' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-200 hover:bg-gray-800 hover:text-white' }}">
                <svg class="h-4 w-4 fill-none stroke-current stroke-2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7M5 9v11a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9" /></svg><span data-sidebar-label>Dashboard</span>
            </a>

            <div class="pt-1">
                <button type="button" data-sidebar-archive-toggle aria-expanded="{{ $sidebarArchiveOpen ? 'true' : 'false' }}" class="flex w-full items-center justify-between rounded-lg px-4 py-3 text-sm font-semibold transition {{ $sidebarArchiveActive ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-200 hover:bg-gray-800 hover:text-white' }}">
                    <span class="flex items-center gap-3"><i class="fa-regular fa-folder w-5" aria-hidden="true"></i><span data-sidebar-label>Kelola Arsip</span></span>
                    <i class="fa-solid fa-chevron-right text-xs transition-transform duration-300 {{ $sidebarArchiveOpen ? 'rotate-90' : '' }}" data-sidebar-archive-icon aria-hidden="true"></i>
                </button>
                <div class="overflow-hidden transition-all duration-300 {{ $sidebarArchiveOpen ? 'max-h-40' : 'max-h-0' }}" data-sidebar-archive-submenu>
                    <div class="flex flex-col gap-1 py-1">
                        <a href="{{ route('superadmin.arsip.penghapusan') }}" @if ($sidebarRoute === 'superadmin.arsip.penghapusan') aria-current="page" @endif class="mx-2 block rounded-lg px-4 py-2.5 pl-8 text-sm font-medium transition {{ $sidebarRoute === 'superadmin.arsip.penghapusan' ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">Penghapusan Arsip</a>
                        <a href="{{ route('superadmin.arsip.laporan') }}" @if ($sidebarRoute === 'superadmin.arsip.laporan' || $sidebarRoute === 'superadmin.arsip.edit' || $sidebarRoute === 'superadmin.arsip.form') aria-current="page" @endif class="mx-2 block rounded-lg px-4 py-2.5 pl-8 text-sm font-medium transition {{ $sidebarRoute === 'superadmin.arsip.laporan' || $sidebarRoute === 'superadmin.arsip.edit' || $sidebarRoute === 'superadmin.arsip.form' ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">Laporan Arsip</a>
                    </div>
                </div>
            </div>

            <a href="{{ route('superadmin.peminjaman.validasi') }}" @if ($sidebarRoute === 'superadmin.peminjaman.validasi' || $sidebarRoute === 'superadmin.peminjaman.decision') aria-current="page" @endif class="mt-1 flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium transition {{ str_starts_with($sidebarRoute, 'superadmin.peminjaman.validasi') ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                <i class="fa-regular fa-circle-check w-5" aria-hidden="true"></i><span data-sidebar-label>Validasi Peminjaman</span>
            </a>

            <a href="{{ route('superadmin.users') }}" @if (str_starts_with($sidebarRoute, 'superadmin.users')) aria-current="page" @endif class="mt-1 flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium transition {{ str_starts_with($sidebarRoute, 'superadmin.users') ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                <i class="fa-regular fa-address-book w-5" aria-hidden="true"></i><span data-sidebar-label>Kelola User</span>
            </a>

            <div class="pt-1">
                <button type="button" data-sidebar-vital-toggle aria-expanded="{{ $sidebarVitalOpen ? 'true' : 'false' }}" class="flex w-full items-center justify-between rounded-lg px-4 py-3 text-sm font-semibold transition {{ $sidebarVitalActive ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-200 hover:bg-gray-800 hover:text-white' }}">
                    <span class="flex items-center gap-3"><i class="fa-regular fa-folder w-5" aria-hidden="true"></i><span data-sidebar-label>Arsip Vital</span></span>
                    <i class="fa-solid fa-chevron-right text-xs transition-transform duration-300 {{ $sidebarVitalOpen ? 'rotate-90' : '' }}" data-sidebar-vital-icon aria-hidden="true"></i>
                </button>
                <div class="overflow-hidden transition-all duration-300 {{ $sidebarVitalOpen ? 'max-h-40' : 'max-h-0' }}" data-sidebar-vital-submenu>
                    <div class="flex flex-col gap-1 py-1">
                        <a href="{{ route('superadmin.arsip-vital.aktif') }}" @if ($sidebarRoute === 'superadmin.arsip-vital.aktif') aria-current="page" @endif class="mx-2 block rounded-lg px-4 py-2.5 pl-8 text-sm font-medium transition {{ $sidebarRoute === 'superadmin.arsip-vital.aktif' ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">Aktif</a>
                        <a href="{{ route('superadmin.arsip-vital.inaktif') }}" @if ($sidebarRoute === 'superadmin.arsip-vital.inaktif') aria-current="page" @endif class="mx-2 block rounded-lg px-4 py-2.5 pl-8 text-sm font-medium transition {{ $sidebarRoute === 'superadmin.arsip-vital.inaktif' ? 'bg-blue-600 font-semibold text-white shadow-sm' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">Inaktif</a>
                    </div>
                </div>
            </div>

            <p data-sidebar-heading class="px-4 pb-1 pt-4 text-xs font-bold uppercase tracking-wider text-gray-400">Tim Pokja</p>
            @foreach ($sidebarPokjas as $menuPokja)
                @php
                    $isCurrentPokja = $sidebarPokjaSlug !== null && $sidebarPokjaSlug === $menuPokja->slug;
                    $pokjaMenuOpen = $isCurrentPokja && $sidebarActiveMenu !== null;
                    $suratMasukUrl = $menuPokja->slug === 'anti-dosa-pendidikan-dan-integritas-akademik'
                        ? route('superadmin.surat-masuk.adia')
                        : route('superadmin.surat-masuk', $menuPokja->slug);
                    $menuPokjaTitle = match ($menuPokja->slug) {
                        'anti-dosa-pendidikan-dan-integritas-akademik' => 'Anti Dosa Pendidikan dan Integritas Akademik',
                        'penjaminan-mutu' => 'Penjamin Mutu',
                        'sumber-daya' => 'Sumber Daya',
                        default => $menuPokja->name,
                    };
                @endphp
                <div>
                    <button type="button" data-pokja-menu-toggle="{{ $menuPokja->id }}" aria-expanded="{{ $pokjaMenuOpen ? 'true' : 'false' }}" class="flex w-full items-center justify-between rounded-lg px-4 py-2.5 text-left text-sm font-medium transition {{ $isCurrentPokja ? 'text-white' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">
                        <span data-sidebar-label class="min-w-0 flex-1">{{ $menuPokjaTitle }}</span>
                        <i class="fa-solid fa-chevron-right ml-3 shrink-0 text-[10px] transition-transform {{ $pokjaMenuOpen ? 'rotate-90' : '' }}" aria-hidden="true"></i>
                    </button>
                    <div data-pokja-submenu="{{ $menuPokja->id }}" class="overflow-hidden transition-all duration-300 {{ $pokjaMenuOpen ? 'max-h-40' : 'max-h-0' }}">
                        <div class="flex flex-col gap-1 py-1">
                            <a href="{{ $suratMasukUrl }}" @if ($isCurrentPokja && $sidebarActiveMenu === 'surat-masuk') aria-current="page" @endif class="mx-2 block rounded-lg py-1.5 pl-10 text-sm font-medium transition {{ $isCurrentPokja && $sidebarActiveMenu === 'surat-masuk' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">Surat Masuk</a>
                            <a href="{{ route('superadmin.surat-keluar', $menuPokja->slug) }}" @if ($isCurrentPokja && $sidebarActiveMenu === 'surat-keluar') aria-current="page" @endif class="mx-2 block rounded-lg py-1.5 pl-10 text-sm font-medium transition {{ $isCurrentPokja && $sidebarActiveMenu === 'surat-keluar' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-800 hover:text-white' }}">Surat Keluar</a>
                        </div>
                    </div>
                </div>
            @endforeach
            <a href="#" title="Panduan Penggunaan" class="mt-3 flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium text-gray-300 transition hover:bg-gray-800 hover:text-white">
                <i class="fa-regular fa-file-lines w-5" aria-hidden="true"></i><span data-sidebar-label>Panduan Penggunaan</span>
            </a>
            <a href="#" title="Pengaturan Sistem" class="mt-1 flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium text-gray-300 transition hover:bg-gray-800 hover:text-white">
                <svg class="h-4 w-4 fill-none stroke-current stroke-[1.8]" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.14 12.94c.04-.31.06-.62.06-.94s-.02-.63-.06-.94l2.03-1.58-2-3.46-2.4.98a7.1 7.1 0 0 0-1.63-.94L14.75 3h-4.5l-.38 3.06c-.59.23-1.13.55-1.63.94l-2.4-.98-2 3.46 2.03 1.58a7.5 7.5 0 0 0 0 1.88l-2.03 1.58 2 3.46 2.4-.98c.5.39 1.04.71 1.63.94L10.25 21h4.5l.38-3.06c.59-.23 1.13-.55 1.63-.94l2.4.98 2-3.46-2.02-1.58Z" /><circle cx="12.5" cy="12" r="3" /></svg><span data-sidebar-label>Pengaturan Sistem</span>
            </a>
        </nav>
    </div>
    <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-800 p-4">
        @csrf
        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-4 py-2.5 text-left text-sm font-semibold text-red-400 transition hover:bg-red-950 hover:text-red-300">
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span data-sidebar-label>Logout</span>
        </button>
    </form>
    @if (request()->routeIs('superadmin.dashboard', 'superadmin.notifications.index', 'superadmin.arsip.*', 'superadmin.arsip-vital.*', 'superadmin.users*', 'superadmin.peminjaman.create', 'superadmin.peminjaman.aktif', 'superadmin.peminjaman.validasi', 'superadmin.surat-masuk*', 'superadmin.surat-keluar*'))
        <button id="sidebar-resize-handle" type="button" aria-label="Ubah lebar sidebar" title="Tarik untuk mengubah lebar sidebar" class="absolute right-0 top-0 h-full w-1.5 cursor-col-resize bg-transparent transition hover:bg-blue-500/60"></button>
    @endif
    @if (request()->routeIs('superadmin.surat-masuk*', 'superadmin.surat-keluar*', 'superadmin.arsip-vital.*'))
        <button id="sidebar-resize-height" type="button" aria-label="Ubah tinggi sidebar" title="Tarik untuk mengubah tinggi sidebar" class="absolute bottom-0 left-0 h-1.5 w-full cursor-row-resize bg-transparent transition hover:bg-blue-500/60"></button>
    @endif
</aside>
<div id="sidebar-backdrop" class="fixed inset-0 z-20 hidden bg-black/50 md:hidden"></div>
@if (request()->routeIs('superadmin.surat-masuk*', 'superadmin.surat-keluar*', 'superadmin.arsip-vital.*'))
    <script nonce="{{ app('csp.nonce') }}">
        document.addEventListener('DOMContentLoaded', () => {
            const widthHandle = document.getElementById('sidebar-resize-handle');
            const heightHandle = document.getElementById('sidebar-resize-height');
            const desktopQuery = window.matchMedia('(min-width: 768px)');

            const setWidth = (width) => {
                const boundedWidth = Math.min(380, Math.max(220, width));
                document.documentElement.style.setProperty('--sidebar-width', `${boundedWidth}px`);
                localStorage.setItem('superadmin-sidebar-width', String(boundedWidth));
            };
            const setHeight = (height) => {
                const minHeight = Math.min(320, window.innerHeight);
                const boundedHeight = Math.min(window.innerHeight, Math.max(minHeight, height));
                document.documentElement.style.setProperty('--sidebar-height', `${boundedHeight}px`);
                localStorage.setItem('superadmin-sidebar-height', String(boundedHeight));
            };
            const savedWidth = Number(localStorage.getItem('superadmin-sidebar-width'));
            const savedHeight = Number(localStorage.getItem('superadmin-sidebar-height'));

            if (savedWidth >= 220 && savedWidth <= 380) setWidth(savedWidth);
            if (savedHeight >= Math.min(320, window.innerHeight) && savedHeight <= window.innerHeight) setHeight(savedHeight);

            const startResize = (handle, updateSize) => {
                handle.addEventListener('pointerdown', (event) => {
                    if (!desktopQuery.matches) return;
                    event.preventDefault();
                    handle.setPointerCapture(event.pointerId);
                    const update = (pointerEvent) => updateSize(pointerEvent);
                    const stop = () => {
                        handle.removeEventListener('pointermove', update);
                        handle.removeEventListener('pointerup', stop);
                        handle.removeEventListener('pointercancel', stop);
                    };
                    handle.addEventListener('pointermove', update);
                    handle.addEventListener('pointerup', stop);
                    handle.addEventListener('pointercancel', stop);
                });
            };

            startResize(widthHandle, (event) => setWidth(event.clientX));
            startResize(heightHandle, (event) => setHeight(event.clientY));

            window.addEventListener('resize', () => {
                if (desktopQuery.matches && Number(localStorage.getItem('superadmin-sidebar-height')) > window.innerHeight) {
                    setHeight(window.innerHeight);
                }
            });
        });
    </script>
@endif
<script nonce="{{ app('csp.nonce') }}">
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelector('[data-sidebar-archive-toggle]')?.addEventListener('click', (event) => {
            const button = event.currentTarget;
            const submenu = document.querySelector('[data-sidebar-archive-submenu]');
            const icon = document.querySelector('[data-sidebar-archive-icon]');
            const expanded = button.getAttribute('aria-expanded') === 'true';
            submenu.classList.toggle('max-h-0', expanded);
            submenu.classList.toggle('max-h-40', !expanded);
            icon.classList.toggle('rotate-90', !expanded);
            button.setAttribute('aria-expanded', String(!expanded));
        });

        document.querySelector('[data-sidebar-vital-toggle]')?.addEventListener('click', (event) => {
            const button = event.currentTarget;
            const submenu = document.querySelector('[data-sidebar-vital-submenu]');
            const icon = document.querySelector('[data-sidebar-vital-icon]');
            const expanded = button.getAttribute('aria-expanded') === 'true';
            submenu.classList.toggle('max-h-0', expanded);
            submenu.classList.toggle('max-h-40', !expanded);
            icon.classList.toggle('rotate-90', !expanded);
            button.setAttribute('aria-expanded', String(!expanded));
        });

        document.querySelectorAll('[data-pokja-menu-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const id = button.dataset.pokjaMenuToggle;
                const submenu = document.querySelector(`[data-pokja-submenu="${id}"]`);
                const icon = button.querySelector('i.fa-chevron-right');
                const expanded = button.getAttribute('aria-expanded') === 'true';
                submenu.classList.toggle('max-h-0', expanded);
                submenu.classList.toggle('max-h-40', !expanded);
                icon.classList.toggle('rotate-90', !expanded);
                button.setAttribute('aria-expanded', String(!expanded));
            });
        });
    });
</script>
@once
    <x-logout-confirmation />
@endonce
