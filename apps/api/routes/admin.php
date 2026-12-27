<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\PasswordResetController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LeadAdminController;
use App\Http\Controllers\Admin\ResourceIndexController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VehicleAdminController;
use App\Http\Controllers\Admin\WhatsappClickAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('login.store');
    Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reinitialiser/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reinitialiser', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'active', 'admin.timeout'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/vehicules', [VehicleAdminController::class, 'index'])->name('vehicles.index');
    Route::get('/vehicules/creer', [VehicleAdminController::class, 'create'])->name('vehicles.create');
    Route::get('/vehicules/{vehicle}/modifier', [VehicleAdminController::class, 'edit'])->name('vehicles.edit');
    Route::get('/demandes', [LeadAdminController::class, 'index'])->name('leads.index');
    Route::get('/demandes/export', [LeadAdminController::class, 'export'])->name('leads.export');
    Route::get('/demandes/{lead}', [LeadAdminController::class, 'show'])->name('leads.show');
    Route::put('/demandes/{lead}', [LeadAdminController::class, 'update'])->name('leads.update');
    Route::get('/clics-whatsapp', [WhatsappClickAdminController::class, 'index'])->name('clicks.index');
    Route::get('/journal', [ResourceIndexController::class, 'activity'])->name('activity.index');

    Route::middleware('superadmin')->group(function (): void {
        Route::get('/utilisateurs', [UserController::class, 'index'])->name('users.index');
        Route::get('/utilisateurs/creer', [UserController::class, 'create'])->name('users.create');
        Route::post('/utilisateurs', [UserController::class, 'store'])->name('users.store');
        Route::get('/utilisateurs/{user}/modifier', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/utilisateurs/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/utilisateurs/{user}/desactiver', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/utilisateurs/{user}/reinitialiser', [UserController::class, 'sendReset'])->name('users.reset');
        Route::post('/utilisateurs/{user}/mot-de-passe-temporaire', [UserController::class, 'temporaryPassword'])->name('users.temporary-password');
        Route::get('/parametres', [ResourceIndexController::class, 'settings'])->name('settings.edit');
        Route::put('/parametres', [ResourceIndexController::class, 'updateSettings'])->name('settings.update');
    });
});
