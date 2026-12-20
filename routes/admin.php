<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('accounts/{user}/payments', [PaymentController::class, 'store'])->name('accounts.payments.store');
    Route::put('accounts/{user}/validity', [AccountController::class, 'updateValidity'])->name('accounts.validity.update');
    Route::post('accounts/{user}/suspend', [AccountController::class, 'suspend'])->name('accounts.suspend');
});
