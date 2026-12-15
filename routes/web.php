<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryActs\PrintDeliveryActController;
use App\Livewire\DailyLogs\DailyLogsIndex;
use App\Livewire\DeliveryActs\DeliveryActsIndex;
use App\Livewire\Improvements\ImprovementSuggestionsIndex;
use App\Livewire\MeetingMinutes\MeetingMinutesIndex;
use App\Livewire\Projects\ProjectsIndex;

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
| Proyectos (acceso exclusivo para administradores)
|--------------------------------------------------------------------------*/
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/projects', ProjectsIndex::class)->name('projects.index');
    Route::get('/daily-logs', DailyLogsIndex::class)->name('daily-logs.index');
    Route::get('/meeting-minutes', MeetingMinutesIndex::class)->name('meeting-minutes.index');
    Route::get('/delivery-acts', DeliveryActsIndex::class)->name('delivery-acts.index');
    Route::get('/delivery-acts/{deliveryAct}/print', PrintDeliveryActController::class)->name('delivery-acts.print');
    Route::get('/improvements', ImprovementSuggestionsIndex::class)->name('improvements.index');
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
