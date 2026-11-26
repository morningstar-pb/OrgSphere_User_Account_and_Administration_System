<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ErrorLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Welcome / Home
Route::get('/', function () {
    return view('welcome');
});

// Authentication Routes (Protected with 'guest' and 'prevent-back-history')
Route::middleware(['guest', 'prevent-back-history'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Logout Route (Protected to clear browser cache immediately on sign out)
Route::post('/logout', [AuthController::class, 'logout'])->middleware('prevent-back-history')->name('logout');

Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        if (config('mail.default') !== 'smtp') {
            return back()->withErrors([
                'email' => 'Email verification is unavailable. Please contact an administrator.',
            ]);
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A fresh verification link has been sent to your email address.');
    })->middleware('throttle:6,1')->name('verification.send');
});

// Two-Factor Authentication & Dashboard Routes (Protected)
Route::middleware(['auth', 'verified', 'prevent-back-history'])->group(function () {
    Route::get('/2fa/enable', [TwoFactorController::class, 'showEnable'])->name('2fa.enable');
    Route::post('/2fa/enable', [TwoFactorController::class, 'enable2fa'])->name('2fa.enable.submit');
    Route::post('/2fa/disable', [TwoFactorController::class, 'disable2fa'])->name('2fa.disable');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password.update');

    // Profile Picture Update Route
    Route::put('/profile/picture', [AuthController::class, 'updateProfile'])->name('profile.picture.update');
});

// 2FA Verification Challenge Routes
Route::middleware(['prevent-back-history'])->group(function () {
    Route::get('/2fa/verify', [TwoFactorController::class, 'showVerify'])->name('2fa.verify');
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify2fa'])->name('2fa.verify.submit');
    Route::post('/2fa/send-email', [TwoFactorController::class, 'sendEmailOtp'])->name('2fa.email.send');
});

// Admin and manager read access; sensitive administration remains admin-only.
Route::middleware(['auth', 'verified', 'prevent-back-history'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::patch('/users/{user}/toggle', [AdminController::class, 'toggleStatus'])->name('users.toggle');
        Route::get('/audit-trail', [AdminController::class, 'auditTrail'])->name('audit');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/logs/errors', [ErrorLogController::class, 'index'])->name('logs.errors');
        Route::get('/settings', [SystemSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SystemSettingsController::class, 'update'])->name('settings.update');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/users/csv', [ReportController::class, 'exportUsers'])->name('reports.users.csv');
        Route::get('/reports/audit/csv', [ReportController::class, 'exportAudit'])->name('reports.audit.csv');
        Route::get('/reports/users/print', [ReportController::class, 'printUsers'])->name('reports.users.print');
        Route::get('/reports/audit/print', [ReportController::class, 'printAudit'])->name('reports.audit.print');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/data', [UserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/role', [AdminController::class, 'updateRole'])->name('users.role');
        Route::delete('/users/{user}', [AdminController::class, 'destroy'])->name('users.destroy');
        Route::delete('/users/{user}/delete', [AdminController::class, 'destroy'])->name('users.delete');
        Route::get('/backups', [AdminController::class, 'backups'])->name('backups');
        Route::post('/backups/create', [AdminController::class, 'createBackup'])->name('backups.create');
        Route::get('/backups/download/{filename}', [AdminController::class, 'downloadBackup'])->name('backups.download');
        Route::delete('/backups/{filename}', [AdminController::class, 'deleteBackup'])->name('backups.delete');
    });
});
