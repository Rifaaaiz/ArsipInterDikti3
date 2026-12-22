<?php
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/tim-pengembang', fn () => view()->file(resource_path('views/Super_Admin/teamdev.blade.php')))
    ->name('teamdev');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::middleware('auth')->post('/logout', [AuthController::class, 'logout'])->name('logout');

require __DIR__.'/user.php';
require __DIR__.'/ketua_pokja.php';
require __DIR__.'/admin_tu.php';
require __DIR__.'/superadmin.php';