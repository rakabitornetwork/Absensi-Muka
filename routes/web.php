<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\FaceEnrollmentController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\LicenseController;
use App\Http\Controllers\Admin\PrivateFileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\KioskController;
use Illuminate\Support\Facades\Route;

Route::get('/', [KioskController::class, 'index'])->name('kiosk');

Route::middleware('throttle:kiosk')->group(function () {
    Route::post('/presensi/tantangan', [KioskController::class, 'challenge'])->name('kiosk.challenge');
    Route::post('/presensi/kenali', [KioskController::class, 'identify'])->name('kiosk.identify');
    Route::post('/presensi', [KioskController::class, 'store'])->name('kiosk.store');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/files/{path}', PrivateFileController::class)
        ->where('path', '(employees|attendances|attachments)/[A-Za-z0-9_./-]+')
        ->name('files.show');

    Route::resource('employees', EmployeeController::class)->except('show');
    Route::get('/employees/{employee}/face', [FaceEnrollmentController::class, 'edit'])->name('employees.face.edit');
    Route::put('/employees/{employee}/face', [FaceEnrollmentController::class, 'update'])->name('employees.face.update');
    Route::delete('/employees/{employee}/face', [FaceEnrollmentController::class, 'destroy'])->name('employees.face.destroy');

    Route::resource('divisions', DivisionController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('schedules', WorkScheduleController::class)->except('show');
    Route::resource('holidays', HolidayController::class)->only(['index', 'store', 'destroy']);
    Route::resource('attendances', AttendanceController::class)->only(['index', 'store', 'destroy']);

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::resource('devices', DeviceController::class)->only(['store', 'destroy']);

    Route::get('/license', [LicenseController::class, 'show'])->name('license.show');
    Route::post('/license', [LicenseController::class, 'store'])->middleware('throttle:10,1')->name('license.store');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
