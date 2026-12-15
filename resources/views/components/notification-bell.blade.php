@php
    $notificationViewer = auth()->user();
    $unreadNotificationCount = $notificationViewer?->unreadNotifications()->count() ?? 0;
    $recentNotifications = $notificationViewer?->notifications()->latest()->limit(5)->get() ?? collect();
    $notificationIndexRoute = $notificationViewer?->role?->slug === 'ketua_pokja'
        ? 'ketua.notifications.index'
        : 'user.notifications.index';
    $notificationOpenRoute = $notificationViewer?->role?->slug === 'ketua_pokja'
        ? 'ketua.notifications.open'
        : 'user.notifications.open';
@endphp

<details class="relative">
    <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 shadow-sm transition hover:border-blue-500 hover:text-blue-600" aria-label="Notifikasi, {{ $unreadNotificationCount }} belum dibaca">
        <i class="fa-regular fa-bell text-lg" aria-hidden="true"></i>
        @if ($unreadNotificationCount > 0)
            <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">
                {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
            </span>
        @endif
    </summary>
    <section class="absolute right-0 top-full z-50 mt-3 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-900">Notifikasi</h2>
            <span class="text-xs text-gray-500">{{ $unreadNotificationCount }} belum dibaca</span>
        </div>
        <div class="max-h-96 overflow-y-auto">
            @forelse ($recentNotifications as $notification)
                <form method="POST" action="{{ route($notificationOpenRoute, $notification->id) }}" class="border-b border-gray-100 last:border-b-0">
                    @csrf
                    <button type="submit" class="block w-full px-4 py-3 text-left transition hover:bg-slate-50 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/60' }}">
                        <span class="block text-sm font-semibold text-gray-900">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                        <span class="mt-1 block text-xs leading-5 text-gray-600">{{ $notification->data['message'] ?? '' }}</span>
                        <span class="mt-1 block text-[11px] text-gray-400">{{ $notification->created_at?->diffForHumans() }}</span>
                    </button>
                </form>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">Belum ada notifikasi.</p>
            @endforelse
        </div>
        <a href="{{ route($notificationIndexRoute) }}" class="block border-t border-gray-100 px-4 py-3 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
            Lihat semua notifikasi
        </a>
    </section>
</details>
