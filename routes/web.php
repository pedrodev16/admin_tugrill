<?php
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => redirect('/admin'));
Route::get('/login', [AdminController::class, 'loginForm'])->name('login');
Route::post('/login', [AdminController::class, 'login']);
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AdminController::class, 'logout']);
    Route::get('/admin', [AdminController::class, 'index']);
    Route::post('/admin/settings', [AdminController::class, 'settings']);
    Route::post('/admin/options', [AdminController::class, 'options']);
    Route::post('/admin/products', [AdminController::class, 'saveProduct']);
    Route::post('/admin/products/{id}/delete', [AdminController::class, 'deleteProduct']);
});
