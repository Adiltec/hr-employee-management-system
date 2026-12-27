<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\SelfServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::controller(SelfServiceController::class)->group(function () {
        Route::get('/', 'home');
        Route::post('/clock', 'clock');
        Route::get('/my-leave', 'leaves');
        Route::post('/my-leave', 'requestLeave');
        Route::delete('/my-leave/{leave}', 'cancelLeave');
        Route::get('/my-payslips', 'payslips');
        Route::get('/payslips/{payslip}', 'payslip');
    });

    Route::middleware('role:admin,hr')->group(function () {
        Route::resource('employees', EmployeeController::class)->only(['index', 'show', 'store', 'update']);
        Route::get('/employees-export/{format}', [EmployeeController::class, 'export'])->whereIn('format', ['csv', 'xlsx', 'pdf']);
        Route::get('/departments', [EmployeeController::class, 'departments']);
        Route::post('/departments', [EmployeeController::class, 'saveDepartment']);
        Route::put('/departments/{department}', [EmployeeController::class, 'saveDepartment']);

        Route::controller(HrController::class)->group(function () {
            Route::get('/overview', 'overview');
            Route::post('/leaves/{leave}', 'decide');
            Route::get('/attendance', 'attendance');
            Route::post('/attendance', 'saveAttendance');
            Route::get('/payroll', 'payroll');
            Route::post('/payroll', 'runPayroll');
            Route::get('/export/{report}/{format}', 'export')->whereIn('report', ['attendance', 'payroll'])->whereIn('format', ['csv', 'xlsx', 'pdf']);
        });
    });
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
    });
});
