<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Administration\Http\AgentController;
use Modules\Administration\Http\AuditLogController;
use Modules\Administration\Http\LicenseManagerController;
use Modules\Administration\Http\ListeController;
use Modules\Administration\Http\PlatformController;
use Modules\Administration\Http\RoleController;
use Modules\Administration\Http\ServiceController;
use Modules\Administration\Http\SettingController;
use Modules\Administration\Http\TenantSwitchController;
use Modules\Administration\Imports\ListesImport;
use Modules\Administration\Imports\ServicesImport;
use Modules\Administration\Imports\AgentsImport;

// Appelé depuis le profil ; le contrôleur vérifie de quel hôpital il s'agit.
Route::middleware('can:PARAMETRES:UPDATE')->group(function () {
    Route::post('hospital/update', [PlatformController::class, 'updateHospital'])->name('hospital.update');
    Route::delete('hospital/logo', [PlatformController::class, 'destroyLogo'])->name('hospital.logo.destroy');
});

Route::prefix('settings')->name('settings.')->controller(SettingController::class)->group(function () {
    Route::get('/', 'index')->name('index')->middleware('can:PARAMETRES:READ');
    Route::middleware('can:PARAMETRES:UPDATE')->group(function () {
        Route::post('general', 'updateGeneral')->name('general.update');
        Route::post('financial', 'updateFinancial')->name('financial.update');
        Route::post('fiscal', 'updateFiscal')->name('fiscal.update');
        Route::post('legal', 'updateLegal')->name('legal.update');
        Route::post('bank', 'updateBank')->name('bank.update');
        Route::post('document', 'updateDocument')->name('document.update');
        Route::post('logo', 'uploadLogo')->name('logo.upload');
        Route::delete('logo', 'deleteLogo')->name('logo.delete');
    });
});

Acces::import('listes', ListesImport::class, 'LISTES');
Route::prefix('listes')->name('listes.')->controller(ListeController::class)->group(function () {
    Route::get('/', 'index')->name('index')->middleware('can:LISTES:READ');
    Route::get('export', 'export')->name('export')->middleware('can:LISTES:EXPORT');
    Route::post('{liste}', 'store')->name('store')->middleware('can:LISTES:CREATE');
    Route::put('{liste}', 'update')->name('update')->middleware('can:LISTES:UPDATE');
    Route::delete('{liste}', 'destroy')->name('destroy')->middleware('can:LISTES:DELETE');
});

Acces::import('agents', AgentsImport::class, 'AGENTS');
Acces::ressource('agents', AgentController::class, 'AGENTS', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Acces::import('services', ServicesImport::class, 'SERVICES');
Acces::ressource('services', ServiceController::class, 'SERVICES', ['index', 'store', 'update', 'destroy']);
Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('can:AUDIT:READ');

// SuperAdmin : tous les hôpitaux. Admin : le sien.
Route::get('platform/users', [PlatformController::class, 'users'])->name('platform.users.index')->middleware('can:UTILISATEURS:READ');
Route::put('platform/users/{user}/role', [PlatformController::class, 'updateUserRole'])->name('platform.users.role')->middleware('can:UTILISATEURS:UPDATE');
Route::get('platform/users/{user}/droits', [RoleController::class, 'personne'])->name('droits.personne')->middleware('can:UTILISATEURS:READ');
Route::put('platform/users/{user}/droits', [RoleController::class, 'reglerPersonne'])->name('droits.personne.update')->middleware('can:UTILISATEURS:UPDATE');

Acces::ressource('roles', RoleController::class, 'ROLES', ['index', 'store', 'show', 'update', 'destroy']);
Route::post('roles/{role}/depart', [RoleController::class, 'depart'])->name('roles.depart')->middleware('can:ROLES:UPDATE');

Route::prefix('platform')->name('platform.')->group(function () {
    Route::get('hospitals', [PlatformController::class, 'index'])->name('hospitals.index')->middleware('can:HOPITAUX:READ');
    Route::post('hospitals', [PlatformController::class, 'storeHospital'])->name('hospitals.store')->middleware('can:HOPITAUX:CREATE');
    Route::post('hospitals/{hospital}/license', [PlatformController::class, 'generateLicense'])->name('hospitals.license')->middleware('can:LICENCES:CREATE');

    Route::get('licenses', [LicenseManagerController::class, 'index'])->name('licenses.index')->middleware('can:LICENCES:READ');
    Route::post('licenses', [LicenseManagerController::class, 'store'])->name('licenses.store')->middleware('can:LICENCES:CREATE');
    Route::put('licenses/{license}/revoke', [LicenseManagerController::class, 'revoke'])->name('licenses.revoke')->middleware('can:LICENCES:UPDATE');
    Route::put('licenses/{license}/renew', [LicenseManagerController::class, 'renew'])->name('licenses.renew')->middleware('can:LICENCES:UPDATE');

    // Hôpital sur lequel le SuperAdmin travaille.
    Route::post('tenant/switch', [TenantSwitchController::class, 'switch'])->name('tenant.switch')->middleware('can:HOPITAUX:READ');
});
