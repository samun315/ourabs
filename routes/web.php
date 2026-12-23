<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\AdminDistributorController;
use App\Http\Controllers\Dashboard\AdminSubDistributorController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\TeamSellerController;
use App\Http\Controllers\User\UserController;
use App\Models\Marchant\EndUserBalance;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

// Route::get('/', [LoginController::class, 'showLoginForm'])->name('showLoginForm');
// Route::get('login', [LoginController::class, 'showLoginForm'])->name('showLoginForm');
// Route::post('login', [LoginController::class, 'login'])->name('login');

// Route::get('/module-list', function () {
//     return view('moduleList.index');
// });

// //Private Routes
// Route::middleware(['preventBackHistory', 'user'])->group(function () {

//     //Logout
//     Route::get('logout', [LoginController::class, 'logout'])->name('user.logout');

//     //Dashboard Route
//     Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

// });

Route::middleware(['web'])->group(function () {
    Route::get('/', [LoginController::class, 'showLoginForm'])->name('showLoginForm');
    // Route::get('login', [LoginController::class, 'showLoginForm'])->name('showLoginForm');
    Route::post('login', [LoginController::class, 'login'])->name('login');

    Route::get('/module-list', function () {
        return view('moduleList.index');
    });

    Route::get('/send-pending-order-summary', function () {
        $pendingCount = EndUserBalance::where('status', 'Processing')->count();

        $body = "Dear Team,\n\n"
            . "Please find below the summary of pending orders for your review and necessary action.\n\n"
            . "Pending Orders: {$pendingCount}\n\n"
            . "Kindly review the pending orders and take the necessary steps to complete them as soon as possible.\n\n"
            . "Your prompt attention and cooperation would be appreciated.\n\n"
            . "Best Regards,\n"
            . "ABS Family";

        Mail::raw($body, function ($message) {
            $message->to([
                'samun.solutionspin@gmail.com',
                'muntashir.rahi@gmail.com',
            ])->subject('Pending Order Summary – Follow-up Required');
        });

        return 'Pending order summary email sent. Pending orders: ' . $pendingCount;
    })->name('send.pending.order.summary');

    Route::middleware(['preventBackHistory', 'user'])->group(function () {
        Route::get('logout', [LoginController::class, 'logout'])->name('user.logout');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard/team-sellers', [TeamSellerController::class, 'index'])->name('dashboard.team-sellers');
        Route::get('dashboard/team-sellers/{seller}/history', [TeamSellerController::class, 'history'])->whereNumber('seller')->name('dashboard.team-sellers.history');
        Route::put('dashboard/team-sellers/{seller}/status', [TeamSellerController::class, 'updateStatus'])->whereNumber('seller')->name('dashboard.team-sellers.status');
        Route::get('dashboard/team-sellers/{seller}/transfer', [TeamSellerController::class, 'transfer'])->whereNumber('seller')->name('dashboard.team-sellers.transfer');
        Route::post('dashboard/team-sellers/{seller}/transfer', [TeamSellerController::class, 'storeTransfer'])->whereNumber('seller')->name('dashboard.team-sellers.transfer.store');
        Route::get('dashboard/sub-distributors', [AdminSubDistributorController::class, 'index'])->name('dashboard.admin.sub-distributors');
        Route::get('dashboard/sub-distributors/{seller}/history', [AdminSubDistributorController::class, 'history'])->whereNumber('seller')->name('dashboard.admin.sub-distributors.history');
        Route::put('dashboard/sub-distributors/{seller}/status', [AdminSubDistributorController::class, 'updateStatus'])->whereNumber('seller')->name('dashboard.admin.sub-distributors.status');
        Route::get('dashboard/sub-distributors/{seller}/send', [AdminSubDistributorController::class, 'send'])->whereNumber('seller')->name('dashboard.admin.sub-distributors.send');
        Route::post('dashboard/sub-distributors/{seller}/send', [AdminSubDistributorController::class, 'storeSend'])->whereNumber('seller')->name('dashboard.admin.sub-distributors.send.store');
        Route::get('dashboard/distributors', [AdminDistributorController::class, 'index'])->name('dashboard.admin.distributors');
        Route::get('dashboard/distributors/{seller}/history', [AdminDistributorController::class, 'history'])->whereNumber('seller')->name('dashboard.admin.distributors.history');
        Route::put('dashboard/distributors/{seller}/status', [AdminDistributorController::class, 'updateStatus'])->whereNumber('seller')->name('dashboard.admin.distributors.status');
        Route::get('dashboard/distributors/{seller}/send', [AdminDistributorController::class, 'send'])->whereNumber('seller')->name('dashboard.admin.distributors.send');
        Route::post('dashboard/distributors/{seller}/send', [AdminDistributorController::class, 'storeSend'])->whereNumber('seller')->name('dashboard.admin.distributors.send.store');
    });
});
