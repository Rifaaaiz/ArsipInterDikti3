<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PeminjamanApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:user'])
    ->prefix('dashboard-pokja')
    ->group(function () {
        Route::get('/', [UserController::class, 'dashboard']);
        Route::get('/notifikasi', [NotificationController::class, 'index'])->name('user.notifications.index');
        Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('user.notifications.read-all');
        Route::post('/notifikasi/{notificationId}', [NotificationController::class, 'open'])->name('user.notifications.open');
        Route::get('/ajukan', [UserController::class, 'ajukan'])->name('peminjaman.ajukan');
        Route::get('/upload', [UserController::class, 'upload'])->name('arsip.index');
        Route::get('/seluruh-arsip', [UserController::class, 'seluruhArsip'])->name('arsip.seluruh');
        Route::get('/seluruh-arsip/{arsipId}/metadata', [UserController::class, 'metadataSeluruhArsip'])->name('arsip.seluruh.metadata');
        Route::get('/history', [UserController::class, 'history'])->name('pokja.history');
        Route::get('/history/arsip/{arsip}/file', [UserController::class, 'showHistoryArchiveFile'])->name('pokja.arsip.history.file');
        Route::get('/profil', [UserController::class, 'profil']);
        Route::get('/form-peminjaman-pokja', [UserController::class, 'formPeminjaman'])->name('peminjaman.form');
        Route::post('/form-peminjaman-pokja', [UserController::class, 'storePeminjaman'])->name('peminjaman.store');
        Route::get('/form-upload-pokja', [UserController::class, 'formUpload'])->name('arsip.form');
        Route::post('/form-upload-pokja', [UserController::class, 'storeArsip'])->name('arsip.store');
        Route::get('/riwayat-peminjaman-terakhir-pokja', [UserController::class, 'riwayatPeminjamanTerakhir'])->name('peminjaman.riwayat');
        Route::get('/riwayat-arsip-terakhir-pokja', [UserController::class, 'riwayatArsipTerakhir'])->name('arsip.riwayat');
        Route::get('/peminjaman-aktif', [UserController::class, 'peminjamanAktif'])->name('pokja.peminjaman.aktif');
        Route::get('/peminjaman-aktif/{peminjaman}', [UserController::class, 'detailPeminjamanAktif'])->name('pokja.peminjaman.aktif.detail');
        Route::get('/peminjaman/{peminjaman}/file', [PeminjamanApprovalController::class, 'showSubmissionFile'])->name('pokja.peminjaman.file');
        Route::get('/peminjaman-aktif/{peminjaman}/balasan/{balasan}/file', [UserController::class, 'showPeminjamanReplyFile'])->name('pokja.peminjaman.aktif.balasan.file');
    });
