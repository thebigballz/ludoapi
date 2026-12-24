<?php

use App\Http\Controllers\Admin\AdminFraudFlagController;
use App\Http\Controllers\Admin\AdminGameController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminWithdrawalController;
use App\Http\Controllers\Admin\WebAdminController;
use App\Http\Controllers\Game\GameTableController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->group(function () {

    Route::get('/', function () {
        return redirect('/admin/dashboard');
    });

    Route::get('/login',  [WebAdminController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [WebAdminController::class, 'login']);

    Route::middleware(['auth', 'admin', 'banned'])->group(function () {
        Route::post('/logout', [WebAdminController::class, 'logout'])->name('admin.logout');

        Route::get('/dashboard', [WebAdminController::class, 'dashboard'])->name('admin.dashboard');

        // Admin Management Web Pages (Inertia SPA)
        Route::get('/tables', [WebAdminController::class, 'tables'])->name('admin.tables');
        Route::post('/tables/create', [GameTableController::class, 'create'])->name('admin.tables.create');
        Route::post('/tables/{game}/cancel', [GameTableController::class, 'cancel'])->name('admin.tables.cancel');

        Route::get('/withdrawals', [WebAdminController::class, 'withdrawals'])->name('admin.withdrawals');
        Route::post('/withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('admin.withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('admin.withdrawals.reject');

        Route::get('/users', [WebAdminController::class, 'users'])->name('admin.users');
        Route::post('/users/{user}/toggle-ban', [AdminUserController::class, 'toggleBan'])->name('admin.users.toggle-ban');

        Route::get('/fraud-flags', [WebAdminController::class, 'fraudFlags'])->name('admin.fraud');
        Route::post('/fraud-flags/{flag}/resolve', [AdminFraudFlagController::class, 'resolve'])->name('admin.fraud.resolve');
    });

});
