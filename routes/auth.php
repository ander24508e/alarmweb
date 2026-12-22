<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ContentAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RedirectAdminController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');

        Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
        Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.store');
    });

    Route::middleware(['auth', 'administrator'])->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/contenido/{type}', [ContentAdminController::class, 'index'])->name('admin.content.index');
        Route::get('/contenido/{type}/crear', [ContentAdminController::class, 'create'])->name('admin.content.create');
        Route::post('/contenido/{type}', [ContentAdminController::class, 'store'])->name('admin.content.store');
        Route::get('/contenido/{type}/{id}/detalle', [ContentAdminController::class, 'show'])->whereNumber('id')->name('admin.content.show');
        Route::get('/contenido/{type}/{id}/editar', [ContentAdminController::class, 'edit'])->whereNumber('id')->name('admin.content.edit');
        Route::put('/contenido/{type}/{id}', [ContentAdminController::class, 'update'])->whereNumber('id')->name('admin.content.update');
        Route::delete('/contenido/{type}/{id}', [ContentAdminController::class, 'destroy'])->whereNumber('id')->name('admin.content.destroy');
        Route::put('/contenido/{type}/{id}/restaurar', [ContentAdminController::class, 'restore'])->whereNumber('id')->name('admin.content.restore');

        Route::get('/configuracion', [SiteSettingsController::class, 'edit'])->name('admin.settings.edit');
        Route::put('/configuracion', [SiteSettingsController::class, 'update'])->name('admin.settings.update');
        Route::get('/configuracion/apariencia', [SiteSettingsController::class, 'appearance'])->name('admin.settings.appearance');
        Route::put('/configuracion/apariencia', [SiteSettingsController::class, 'updateAppearance'])->name('admin.settings.appearance.update');
        Route::put('/configuracion/secciones', [SiteSettingsController::class, 'updateSections'])->name('admin.settings.sections.update');

        Route::get('/multimedia', [MediaController::class, 'index'])->name('admin.media.index');
        Route::post('/multimedia', [MediaController::class, 'store'])->name('admin.media.store');
        Route::put('/multimedia/{media}', [MediaController::class, 'update'])->name('admin.media.update');
        Route::delete('/multimedia/{media}', [MediaController::class, 'destroy'])->name('admin.media.destroy');

        Route::get('/redirecciones', [RedirectAdminController::class, 'index'])->name('admin.redirects.index');
        Route::post('/redirecciones', [RedirectAdminController::class, 'store'])->name('admin.redirects.store');
        Route::put('/redirecciones/{redirect}', [RedirectAdminController::class, 'update'])->name('admin.redirects.update');
        Route::delete('/redirecciones/{redirect}', [RedirectAdminController::class, 'destroy'])->name('admin.redirects.destroy');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');

        Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
        Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.send');
        Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
        Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);
    });
});
