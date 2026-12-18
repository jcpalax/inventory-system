<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PreventiveMaintenanceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
    Route::post('/signup', [AuthController::class, 'signup']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [EquipmentController::class, 'dashboard'])->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/read-selected', [NotificationController::class, 'markSelectedAsRead'])
        ->name('notifications.read-selected');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])
        ->name('notifications.destroy');
    Route::get('/personnel/{personnel}/equipment', [EquipmentController::class, 'personnelEquipment'])
        ->name('personnel.equipment');
    Route::get('/equipment', [EquipmentController::class, 'inventory'])->name('equipment.index');
    Route::get('/maintenance', [EquipmentController::class, 'maintenance'])->name('maintenance');
    Route::prefix('preventive-maintenance')->name('preventive-maintenance.')->group(function () {
        Route::get('/{type}', [PreventiveMaintenanceController::class, 'index'])
            ->name('index')
            ->whereIn('type', array_keys(config('preventive_maintenance')));
        Route::get('/{type}/create', [PreventiveMaintenanceController::class, 'create'])
            ->name('create')
            ->whereIn('type', array_keys(config('preventive_maintenance')));
        Route::post('/{type}', [PreventiveMaintenanceController::class, 'store'])
            ->name('store')
            ->whereIn('type', array_keys(config('preventive_maintenance')));
        Route::get('/{type}/{record}/edit', [PreventiveMaintenanceController::class, 'edit'])
            ->name('edit')
            ->whereIn('type', array_keys(config('preventive_maintenance')))
            ->whereNumber('record');
        Route::put('/{type}/{record}', [PreventiveMaintenanceController::class, 'update'])
            ->name('update')
            ->whereIn('type', array_keys(config('preventive_maintenance')))
            ->whereNumber('record');
        Route::delete('/{type}/{record}', [PreventiveMaintenanceController::class, 'destroy'])
            ->name('destroy')
            ->whereIn('type', array_keys(config('preventive_maintenance')))
            ->whereNumber('record');
        Route::get('/{type}/{record}', [PreventiveMaintenanceController::class, 'show'])
            ->name('show')
            ->whereIn('type', array_keys(config('preventive_maintenance')))
            ->whereNumber('record');
    });
    Route::post('/equipment/undo-latest-update', [EquipmentController::class, 'undoLatestUpdate'])
        ->name('equipment.undo-latest-update');
    Route::get('/equipment/export/excel', [EquipmentController::class, 'exportExcel'])->name('equipment.export.excel');
    Route::get('/equipment/export/word', [EquipmentController::class, 'exportWord'])->name('equipment.export.word');
    Route::get('/equipment/export/pdf', [EquipmentController::class, 'exportPdf'])->name('equipment.export.pdf');
    Route::get('/equipment/create', [EquipmentController::class, 'create'])->name('equipment.create');
    Route::post('/equipment', [EquipmentController::class, 'store'])->name('equipment.store');
    Route::get('/equipment/{equipment}/edit', [EquipmentController::class, 'edit'])->name('equipment.edit');
    Route::put('/equipment/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
    Route::delete('/equipment/{equipment}', [EquipmentController::class, 'destroy'])->name('equipment.destroy');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/import', [ImportController::class, 'show'])->name('import');
    Route::post('/import', [ImportController::class, 'store'])->name('import.store');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
