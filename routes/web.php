<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware('guest')->prefix('auth/google')->name('auth.google.')->group(function (): void {
    Route::get('redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('plan', PlanController::class)->name('plan.show');
});

require __DIR__.'/settings.php';
require __DIR__.'/drive.php';
require __DIR__.'/admin.php';
