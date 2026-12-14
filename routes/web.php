<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;

/*--------------------------------------------------------------------------
| Autenticación interna (sin registro público libre)
|--------------------------------------------------------------------------*/
Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('guest');
Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout')->middleware('auth');

/*--------------------------------------------------------------------------
| Dashboard (módulo activo en la Parte 1)
|--------------------------------------------------------------------------*/
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('auth');

/*--------------------------------------------------------------------------
| Raíz: redirige al dashboard si hay sesión, de lo contrario al login
|--------------------------------------------------------------------------*/
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

/*--------------------------------------------------------------------------
| Módulos temporales "Próximamente" (implementarse en la Parte 2)
|--------------------------------------------------------------------------*/
Route::get('/soon/{modulo}', function (string $modulo) {
    return view('soon', ['modulo' => $modulo]);
})->name('soon')->middleware('auth');

/*--------------------------------------------------------------------------
| Área preparada para administración (Parte 2)
| Aquí se montarán Proyectos, Tareas, Seguimiento, Actas y Mejoras.
| Ejemplo de protección por rol con spatie/laravel-permission:
|    Route::middleware('role:admin')->group(function () { ... });
|--------------------------------------------------------------------------*/
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    // Rutas de los módulos pendientes de implementar (Parte 2).
});
