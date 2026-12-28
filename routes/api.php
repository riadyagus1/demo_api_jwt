<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ItemController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['success' => true, 'message' => 'pong', 'data' => null]));

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.v1.auth.login');

    // Di luar jwt.auth agar token kedaluwarsa masih dapat diperbarui dalam refresh_ttl.
    Route::post('refresh', [AuthController::class, 'refresh'])->name('api.v1.auth.refresh');

    Route::middleware('jwt.auth')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->middleware('role')->name('api.v1.auth.me');
        Route::post('logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
    });
});

// Dashboard — all authenticated
Route::middleware(['jwt.auth', 'role'])->group(function () {
    Route::get('dashboard/summary', [DashboardController::class, 'summary'])->name('api.v1.dashboard.summary');
});

// Master Data — Read: semua user terautentikasi, Write: admin saja
Route::middleware(['jwt.auth', 'role'])->group(function () {
    Route::get('categories', [CategoryController::class, 'index'])->name('api.v1.categories.index');
    Route::get('categories/{category}', [CategoryController::class, 'show'])->name('api.v1.categories.show');

    Route::get('suppliers', [SupplierController::class, 'index'])->name('api.v1.suppliers.index');
    Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->name('api.v1.suppliers.show');

    Route::get('items', [ItemController::class, 'index'])->name('api.v1.items.index');
    Route::get('items/{item}', [ItemController::class, 'show'])->name('api.v1.items.show');

    Route::middleware('role:admin')->group(function () {
        Route::post('categories', [CategoryController::class, 'store'])->name('api.v1.categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('api.v1.categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('api.v1.categories.destroy');

        Route::post('suppliers', [SupplierController::class, 'store'])->name('api.v1.suppliers.store');
        Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('api.v1.suppliers.update');
        Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('api.v1.suppliers.destroy');

        Route::post('items', [ItemController::class, 'store'])->name('api.v1.items.store');
        Route::put('items/{item}', [ItemController::class, 'update'])->name('api.v1.items.update');
        Route::delete('items/{item}', [ItemController::class, 'destroy'])->name('api.v1.items.destroy');
    });

    // Transaksi Stok — read & create untuk semua role; approve/reject/delete admin-only.
    Route::get('transactions', [TransactionController::class, 'index'])->name('api.v1.transactions.index');
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('api.v1.transactions.show');
    Route::post('transactions/in', [TransactionController::class, 'storeIn'])->name('api.v1.transactions.store-in');
    Route::post('transactions/out', [TransactionController::class, 'storeOut'])->name('api.v1.transactions.store-out');

    Route::middleware('role:admin')->group(function () {
        Route::patch('transactions/{transaction}/approve', [TransactionController::class, 'approve'])->name('api.v1.transactions.approve');
        Route::patch('transactions/{transaction}/reject', [TransactionController::class, 'reject'])->name('api.v1.transactions.reject');
        Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('api.v1.transactions.destroy');

        // Manajemen User — admin only
        Route::get('users', [UserController::class, 'index'])->name('api.v1.users.index');
        Route::post('users', [UserController::class, 'store'])->name('api.v1.users.store');
        Route::get('users/{user}', [UserController::class, 'show'])->name('api.v1.users.show');
        Route::put('users/{user}', [UserController::class, 'update'])->name('api.v1.users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('api.v1.users.destroy');
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('api.v1.users.toggle-active');
        Route::patch('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('api.v1.users.reset-password');
    });
});
