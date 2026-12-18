@php
    $notificationViewer = auth()->user();
    $unreadNotificationCount = $notificationViewer?->unreadNotifications()->count() ?? 0;
    $recentNotifications = $notificationViewer?->notifications()->latest()->limit(5)->get() ?? collect();
    $recentNotificationGroups = $recentNotifications->groupBy(
        fn ($notification) => $notification->created_at?->toDateString() ?? 'unknown'
    );
    $notificationIndexRoute = $notificationViewer?->role?->slug === 'ketua_pokja'
        ? 'ketua.notifications.index'
        : 'user.notifications.index';
    $notificationOpenRoute = $notificationViewer?->role?->slug === 'ketua_pokja'
        ? 'ketua.notifications.open'
        : 'user.notifications.open';
    $notificationMarkAllReadRoute = $notificationViewer?->role?->slug === 'ketua_pokja'
        ? 'ketua.notifications.read-all'
        : 'user.notifications.read-all';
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
    <section class="absolute right-0 top-full z-50 mt-3 w-[38rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl">
        <div class="max-h-[70vh] overflow-y-auto">
            @forelse ($recentNotificationGroups as $notificationDate => $groupNotifications)
                @php
                    $groupCreatedAt = $groupNotifications->first()?->created_at;
                    $groupLabel = $notificationDate === now()->toDateString()
                        ? 'Hari ini'
                        : ($groupCreatedAt?->locale('id')->translatedFormat('d M Y') ?? 'Tanggal tidak tersedia');
                @endphp
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <h2 class="text-base font-bold text-slate-800">{{ $groupLabel }}</h2>
                    @if ($loop->first && $unreadNotificationCount > 0)
                        <form method="POST" action="{{ route($notificationMarkAllReadRoute) }}">
                            @csrf
                            <button type="submit" class="shrink-0 text-xs font-semibold text-blue-700 transition hover:text-blue-800">Tandai semua dibaca</button>
                        </form>
                    @endif
                </div>
                @foreach ($groupNotifications as $notification)
                    <form method="POST" action="{{ route($notificationOpenRoute, $notification->id) }}" class="border-b border-slate-100 last:border-b-0">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-4 px-5 py-4 text-left transition hover:bg-slate-50 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/50' }}">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                <span class="mt-1 block text-xs leading-5 text-slate-600">{{ $notification->data['message'] ?? '' }}</span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-2">
                                <time class="text-xs text-slate-400">{{ $notification->created_at?->locale('id')->translatedFormat('d M') ?? '-' }}</time>
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700">
                                    Lihat detail <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </span>
                            </span>
                        </button>
                    </form>
                @endforeach
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">Belum ada notifikasi.</p>
            @endforelse
        </div>
        <a href="{{ route($notificationIndexRoute) }}" class="block border-t border-gray-100 px-4 py-3 text-center text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
            Lihat semua notifikasi
        </a>
    </section>
</details>
