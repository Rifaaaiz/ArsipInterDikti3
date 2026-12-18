<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $notifications = $user->notifications()
            ->latest()
            ->paginate(20);
        $unreadNotificationCount = $user->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'unreadNotificationCount'));
    }

    public function markAllRead(): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function open(string $notificationId): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $notification = $user->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $peminjamanId = filter_var(
            $notification->data['peminjaman_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        abort_unless($peminjamanId, 404);

        $peminjaman = Peminjaman::with('user')->findOrFail($peminjamanId);

        if ($user->role?->slug === 'user') {
            abort_unless((int) $peminjaman->user_id === (int) $user->id, 404);
            $destination = route('pokja.peminjaman.aktif.detail', $peminjaman);
        } elseif ($user->role?->slug === 'ketua_pokja') {
            abort_unless(
                $user->pokja_id
                    && (int) $peminjaman->user?->pokja_id === (int) $user->pokja_id,
                404
            );
            $destination = route('ketua.peminjaman.detail', $peminjaman);
        } else {
            abort(404);
        }

        $notification->markAsRead();

        return redirect($destination);
    }
}
