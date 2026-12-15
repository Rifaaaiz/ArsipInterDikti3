<?php

use App\Http\Controllers\PeminjamanApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin_tu'])->prefix('admin-tu')->group(function () {
    Route::get('/', [PeminjamanApprovalController::class, 'tuDashboard'])->name('admin-tu.dashboard');
    Route::get('/arsip/tambah', [PeminjamanApprovalController::class, 'tuArchiveForm'])->name('admin-tu.arsip.form');
    Route::post('/arsip/tambah', [PeminjamanApprovalController::class, 'storeTuArchive'])->name('admin-tu.arsip.store');
    Route::get('/validasi', [PeminjamanApprovalController::class, 'tuIndex'])->name('admin-tu.peminjaman.validasi');
    Route::patch('/validasi/{peminjaman}', [PeminjamanApprovalController::class, 'tuDecision'])->name('admin-tu.peminjaman.decision');
    Route::get('/peminjaman/{peminjaman}/file', [PeminjamanApprovalController::class, 'showSubmissionFile'])->name('admin-tu.peminjaman.file');
    Route::get('/peminjaman-aktif', [PeminjamanApprovalController::class, 'tuActiveLoans'])->name('admin-tu.peminjaman.aktif');
    Route::get('/profil', fn () => view('Admin_TU.profile_admintu'));
    Route::get('/laporan-arsip', [PeminjamanApprovalController::class, 'tuArchiveReport'])->name('admin-tu.laporan.arsip');
    Route::get('/laporan-arsip/{arsip}/file', [PeminjamanApprovalController::class, 'showTuArchiveFile'])->name('admin-tu.laporan.arsip.file');
});
