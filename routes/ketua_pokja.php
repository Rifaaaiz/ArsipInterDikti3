<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\KetuaPokjaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PeminjamanApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:ketua_pokja'])->prefix('ketua-pokja')->group(function () {
    Route::get('/', [KetuaPokjaController::class, 'dashboard'])->name('ketua.dashboard');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('ketua.notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('ketua.notifications.read-all');
    Route::post('/notifikasi/{notificationId}', [NotificationController::class, 'open'])->name('ketua.notifications.open');
    Route::get('/ajukan', [KetuaPokjaController::class, 'ajukan'])->name('ketua.ajukan');
    Route::get('/upload', [KetuaPokjaController::class, 'upload'])->name('ketua.upload');
    Route::get('/validasi', [PeminjamanApprovalController::class, 'ketuaIndex'])->name('ketua.peminjaman.validasi');
    Route::post('/validasi/terima-semua', [PeminjamanApprovalController::class, 'ketuaApproveAll'])->name('ketua.peminjaman.approve-all');
    Route::patch('/validasi/{peminjaman}', [PeminjamanApprovalController::class, 'ketuaDecision'])->name('ketua.peminjaman.decision');
    Route::get('/peminjaman/{peminjaman}/file', [PeminjamanApprovalController::class, 'showSubmissionFile'])->name('ketua.peminjaman.file');
    Route::get('/history', [KetuaPokjaController::class, 'history'])->name('ketua.history');
    Route::get('/arsip/{arsip}/file', [UserController::class, 'showHistoryArchiveFile'])->name('ketua.arsip.file');
    Route::get('/seluruh-arsip', [UserController::class, 'seluruhArsip'])->name('ketua.arsip.seluruh');
    Route::get('/seluruh-arsip/{arsipId}/metadata', [UserController::class, 'metadataSeluruhArsip'])->name('ketua.arsip.seluruh.metadata');
    Route::get('/profil', fn () => view('Ketua_Pokja.profile_ketuapokja'));
    Route::get('/form-peminjaman', [UserController::class, 'formPeminjaman'])->name('ketua.peminjaman.form');
    Route::post('/form-peminjaman', [UserController::class, 'storePeminjaman'])->name('ketua.peminjaman.store');
    Route::get('/form-upload', [UserController::class, 'formUpload'])->name('ketua.arsip.form');
    Route::post('/form-upload', [UserController::class, 'storeArsip'])->name('ketua.arsip.store');
    Route::get('/peminjaman-aktif', [KetuaPokjaController::class, 'peminjamanAktif'])->name('ketua.peminjaman.aktif');
    Route::get('/peminjaman/{peminjaman}', [KetuaPokjaController::class, 'detailPeminjaman'])->name('ketua.peminjaman.detail');
    Route::get('/riwayat-arsip-terakhir', [KetuaPokjaController::class, 'riwayatArsipTerakhir'])->name('ketua.riwayat.arsip');
    Route::get('/riwayat-peminjaman-terakhir', [KetuaPokjaController::class, 'riwayatPeminjamanTerakhir'])->name('ketua.riwayat.peminjaman');
});
