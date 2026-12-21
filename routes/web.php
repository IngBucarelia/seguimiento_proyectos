<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\DocumentPdf\DocumentPdfController;
use App\Http\Controllers\Exports\DailyLogsExportController;
use App\Livewire\DailyLogs\DailyLogsIndex;
use App\Livewire\Dashboard\ExecutiveDashboard;
use App\Livewire\DeliveryActs\DeliveryActsIndex;
use App\Livewire\Improvements\ImprovementSuggestionsIndex;
use App\Livewire\MeetingMinutes\MeetingMinutesIndex;
use App\Livewire\Projects\ProjectsIndex;
use App\Livewire\Requirements\RequirementsSpecsIndex;
use App\Livewire\Settings\SystemSettingsIndex;
use App\Livewire\Tasks\TasksIndex;
use App\Livewire\Users\UsersAndRolesIndex;
use Illuminate\Support\Facades\Route;

/*--------------------------------------------------------------------------
| Autenticación interna (sin registro público libre)
|--------------------------------------------------------------------------*/
Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('guest');
Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout')->middleware('auth');

Route::match(['get', 'post'], '/deploy', [DeployController::class, 'handle'])
    ->name('deploy.handle');

/*--------------------------------------------------------------------------
| Dashboard (módulo activo)
|--------------------------------------------------------------------------*/
Route::get('/dashboard', ExecutiveDashboard::class)->name('dashboard')->middleware(['auth', 'active']);

/*--------------------------------------------------------------------------
| Raíz: redirige al dashboard si hay sesión, de lo contrario al login
|--------------------------------------------------------------------------*/
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

/*--------------------------------------------------------------------------
| Proyectos, Tareas y Seguimiento (administradores y colaboradores)
|--------------------------------------------------------------------------*/
Route::middleware(['auth', 'active', 'role:admin|colaborador'])->group(function () {
    Route::get('/projects', ProjectsIndex::class)->name('projects.index');
    Route::get('/tasks', TasksIndex::class)->name('tasks.index');
    Route::get('/daily-logs', DailyLogsIndex::class)->name('daily-logs.index');
    Route::get('/meeting-minutes', MeetingMinutesIndex::class)->name('meeting-minutes.index');
    Route::get('/delivery-acts', DeliveryActsIndex::class)->name('delivery-acts.index');
    Route::get('/requirements-specs', RequirementsSpecsIndex::class)->name('requirements-specs.index');
    Route::get('/improvements', ImprovementSuggestionsIndex::class)->name('improvement-suggestions.index');

    // Rutas de generación centralizada de PDF corporativo
    Route::get('/meeting-minutes/{minute}/generate', [DocumentPdfController::class, 'meetingMinute'])->name('meeting-minute.generate');
    Route::get('/delivery-acts/{deliveryAct}/generate', [DocumentPdfController::class, 'deliveryAct'])->name('delivery-act.generate');
    Route::get('/requirements-specs/{softwareRequirementSpec}/generate', [DocumentPdfController::class, 'requirementSpec'])->name('requirement-spec.generate');
    Route::get('/daily-logs/report/export', DailyLogsExportController::class)->name('daily-logs.export');
    Route::get('/daily-logs/report/generate', [DocumentPdfController::class, 'dailyLogsReport'])->name('daily-logs-report.generate');
    Route::get('/project-report/{project}/generate', [DocumentPdfController::class, 'projectReport'])->name('project-report.generate');
    Route::get('/improvements/report/generate', [DocumentPdfController::class, 'improvementsReport'])->name('improvements-report.generate');
});

/*--------------------------------------------------------------------------
| Módulos temporales "Próximamente" (implementarse en la Parte 2)
|--------------------------------------------------------------------------*/
Route::get('/soon/{modulo}', function (string $modulo) {
    return view('soon', ['modulo' => $modulo]);
})->name('soon')->middleware(['auth', 'active']);

/*--------------------------------------------------------------------------
| Administración: Usuarios y Roles (solo rol admin)
|--------------------------------------------------------------------------*/
Route::middleware(['auth', 'active', 'role:admin'])->group(function () {
    Route::get('/users', UsersAndRolesIndex::class)->name('users.index');
    Route::get('/users/report/generate', [DocumentPdfController::class, 'usersReport'])->name('users.report.generate');
    Route::get('/system-settings', SystemSettingsIndex::class)->name('system-settings.index');
});

/*--------------------------------------------------------------------------
| Área preparada para administración (Parte 2)
| Aquí se montarán Proyectos, Tareas, Seguimiento, Actas y Mejoras.
| Ejemplo de protección por rol con spatie/laravel-permission:
|    Route::middleware('role:admin')->group(function () { ... });
|--------------------------------------------------------------------------*/
Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
    // Rutas de los módulos pendientes de implementar (Parte 2).
});
