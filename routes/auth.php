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
use App\Http\Controllers\Admin\RoleAdminController;
use App\Http\Controllers\Admin\SupportAdminController;
use App\Http\Controllers\Admin\UserAdminController;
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

    // Cada ruta exige su permiso: las de lectura "<módulo>.view" y las de
    // escritura create, update o delete (config/permissions_catalog.php).
    Route::middleware(['auth', 'panel'])->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/contenido/{type}', [ContentAdminController::class, 'index'])->middleware('permission:content.view')->name('admin.content.index');
        Route::get('/contenido/{type}/crear', [ContentAdminController::class, 'create'])->middleware('permission:content.create')->name('admin.content.create');
        Route::post('/contenido/{type}', [ContentAdminController::class, 'store'])->middleware('permission:content.create')->name('admin.content.store');
        Route::get('/contenido/{type}/{id}/detalle', [ContentAdminController::class, 'show'])->whereNumber('id')->middleware('permission:content.view')->name('admin.content.show');
        Route::get('/contenido/{type}/{id}/editar', [ContentAdminController::class, 'edit'])->whereNumber('id')->middleware('permission:content.update')->name('admin.content.edit');
        Route::put('/contenido/{type}/{id}', [ContentAdminController::class, 'update'])->whereNumber('id')->middleware('permission:content.update')->name('admin.content.update');
        Route::delete('/contenido/{type}/{id}', [ContentAdminController::class, 'destroy'])->whereNumber('id')->middleware('permission:content.delete')->name('admin.content.destroy');
        Route::put('/contenido/{type}/{id}/restaurar', [ContentAdminController::class, 'restore'])->whereNumber('id')->middleware('permission:content.delete')->name('admin.content.restore');

        Route::get('/configuracion', [SiteSettingsController::class, 'edit'])->middleware('permission:settings.view')->name('admin.settings.edit');
        Route::put('/configuracion', [SiteSettingsController::class, 'update'])->middleware('permission:settings.update')->name('admin.settings.update');
        Route::get('/configuracion/apariencia', [SiteSettingsController::class, 'appearance'])->middleware('permission:settings.view')->name('admin.settings.appearance');
        Route::put('/configuracion/apariencia', [SiteSettingsController::class, 'updateAppearance'])->middleware('permission:settings.update')->name('admin.settings.appearance.update');
        Route::put('/configuracion/secciones', [SiteSettingsController::class, 'updateSections'])->middleware('permission:settings.update')->name('admin.settings.sections.update');

        Route::get('/multimedia', [MediaController::class, 'index'])->middleware('permission:media.view')->name('admin.media.index');
        Route::post('/multimedia', [MediaController::class, 'store'])->middleware('permission:media.create')->name('admin.media.store');
        Route::put('/multimedia/{media}', [MediaController::class, 'update'])->middleware('permission:media.update')->name('admin.media.update');
        Route::delete('/multimedia/{media}', [MediaController::class, 'destroy'])->middleware('permission:media.delete')->name('admin.media.destroy');

        Route::get('/redirecciones', [RedirectAdminController::class, 'index'])->middleware('permission:redirects.view')->name('admin.redirects.index');
        Route::post('/redirecciones', [RedirectAdminController::class, 'store'])->middleware('permission:redirects.create')->name('admin.redirects.store');
        Route::put('/redirecciones/{redirect}', [RedirectAdminController::class, 'update'])->middleware('permission:redirects.update')->name('admin.redirects.update');
        Route::delete('/redirecciones/{redirect}', [RedirectAdminController::class, 'destroy'])->middleware('permission:redirects.delete')->name('admin.redirects.destroy');
        Route::get('/soporte', [SupportAdminController::class, 'index'])->middleware('permission:support.view')->name('admin.support.index');
        Route::put('/soporte/{message}', [SupportAdminController::class, 'update'])->middleware('permission:support.update')->name('admin.support.update');
        Route::delete('/soporte/{message}', [SupportAdminController::class, 'destroy'])->middleware('permission:support.delete')->name('admin.support.destroy');

        Route::get('/usuarios', [UserAdminController::class, 'index'])->middleware('permission:users.view')->name('admin.users.index');
        Route::post('/usuarios', [UserAdminController::class, 'store'])->middleware('permission:users.create')->name('admin.users.store');
        Route::put('/usuarios/{user}', [UserAdminController::class, 'update'])->middleware('permission:users.update')->name('admin.users.update');
        Route::delete('/usuarios/{user}', [UserAdminController::class, 'destroy'])->middleware('permission:users.delete')->name('admin.users.destroy');

        Route::get('/roles', [RoleAdminController::class, 'index'])->middleware('permission:roles.view')->name('admin.roles.index');
        Route::post('/roles', [RoleAdminController::class, 'store'])->middleware('permission:roles.create')->name('admin.roles.store');
        Route::put('/roles/{role}', [RoleAdminController::class, 'update'])->middleware('permission:roles.update')->name('admin.roles.update');
        Route::post('/roles/{role}/permisos', [RoleAdminController::class, 'toggle'])->middleware('permission:roles.update')->name('admin.roles.toggle');
        Route::delete('/roles/{role}', [RoleAdminController::class, 'destroy'])->middleware('permission:roles.delete')->name('admin.roles.destroy');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');

        Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
        Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.send');
        Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
        Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);
    });
});
