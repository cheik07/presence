<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Page de diagnostic — uniquement en local (jamais en production)
if (app()->environment('local')) {
    Route::view('/diag', 'diag')->name('diag');
}

// Routes publiques d'inscription (participants, sans compte)
// Limite : 60 requêtes / minute / IP (généreux car partage de connexion fréquent)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/e/{code}', [RegistrationController::class, 'show'])->name('registration.show');
    Route::post('/e/{code}', [RegistrationController::class, 'store'])->name('registration.store');
    Route::get('/e/{code}/manifest/{uuid}', [RegistrationController::class, 'manifest'])->name('registration.manifest');
    Route::get('/e/{code}/succes/{uuid}', [RegistrationController::class, 'success'])->name('registration.success');
});

Route::middleware('auth')->group(function () {
    // Le tableau de bord = la liste des événements
    Route::get('/dashboard', [EventController::class, 'index'])->name('dashboard');
    Route::get('/events/archived', [EventController::class, 'archived'])->name('events.archived');

    // Événements
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::patch('/events/{event}/toggle-registration', [EventController::class, 'toggleRegistration'])->name('events.toggle-registration');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    // Scan QR — interface de pointage (organisateur authentifié)
    Route::get('/events/{event}/scan', [ScanController::class, 'index'])->name('scan.index');
    Route::post('/events/{event}/scan', [ScanController::class, 'store'])->middleware('throttle:60,1')->name('scan.store');

    // Présences — tableau de bord + exports (CSV, Excel, PDF)
    Route::get('/events/{event}/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/events/{event}/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
    Route::get('/events/{event}/attendance/excel', [AttendanceController::class, 'excel'])->name('attendance.excel');
    Route::get('/events/{event}/attendance/pdf', [AttendanceController::class, 'pdf'])->name('attendance.pdf');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
