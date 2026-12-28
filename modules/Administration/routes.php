<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Administration\Http\AgentController;
use Modules\Administration\Http\AuditLogController;
use Modules\Administration\Http\LicenseManagerController;
use Modules\Administration\Http\PlatformController;
use Modules\Administration\Http\SettingController;
use Modules\Administration\Http\TenantSwitchController;

// Le contrôleur vérifie lui-même que la personne administre cet hôpital.
Route::post('hospital/update', [PlatformController::class, 'updateHospital'])->name('hospital.update');
Route::delete('hospital/logo', [PlatformController::class, 'destroyLogo'])->name('hospital.logo.destroy');

Route::middleware('role:SuperAdmin|Admin')->group(function () {
    Route::prefix('settings')->name('settings.')->controller(SettingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('general', 'updateGeneral')->name('general.update');
        Route::post('financial', 'updateFinancial')->name('financial.update');
        Route::post('fiscal', 'updateFiscal')->name('fiscal.update');
        Route::post('legal', 'updateLegal')->name('legal.update');
        Route::post('bank', 'updateBank')->name('bank.update');
        Route::post('document', 'updateDocument')->name('document.update');
        Route::post('logo', 'uploadLogo')->name('logo.upload');
        Route::delete('logo', 'deleteLogo')->name('logo.delete');
    });

    Route::resource('agents', AgentController::class)->except('show');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // SuperAdmin : tous les hôpitaux. Admin : le sien.
    Route::get('platform/users', [PlatformController::class, 'users'])->name('platform.users.index');
    Route::put('platform/users/{user}/role', [PlatformController::class, 'updateUserRole'])->name('platform.users.role');
});

Route::prefix('platform')->name('platform.')->middleware('role:SuperAdmin')->group(function () {
    Route::get('hospitals', [PlatformController::class, 'index'])->name('hospitals.index');
    Route::post('hospitals', [PlatformController::class, 'storeHospital'])->name('hospitals.store');
    Route::post('hospitals/{hospital}/license', [PlatformController::class, 'generateLicense'])->name('hospitals.license');

    Route::get('licenses', [LicenseManagerController::class, 'index'])->name('licenses.index');
    Route::post('licenses', [LicenseManagerController::class, 'store'])->name('licenses.store');
    Route::put('licenses/{license}/revoke', [LicenseManagerController::class, 'revoke'])->name('licenses.revoke');
    Route::put('licenses/{license}/renew', [LicenseManagerController::class, 'renew'])->name('licenses.renew');

    // Hôpital sur lequel le SuperAdmin travaille.
    Route::post('tenant/switch', [TenantSwitchController::class, 'switch'])->name('tenant.switch');
});
