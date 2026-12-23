<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

Route::middleware('guest')->group(function () {
    Route::get('/giris', [LoginController::class, 'show'])->name('login');
    Route::post('/giris', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::view('/panel', 'dashboard')->name('dashboard');
    Route::post('/cikis', [LoginController::class, 'logout'])->name('logout');

    Route::resource('musteriler', CustomerController::class)
        ->parameters(['musteriler' => 'customer'])
        ->names('customers');

    Route::post('/musteriler/{customer}/kisiler', [ContactController::class, 'store'])->name('contacts.store');
    Route::delete('/kisiler/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::patch('/firsatlar/{opportunity}/asama', [OpportunityController::class, 'move'])->name('opportunities.move');
    Route::resource('firsatlar', OpportunityController::class)
        ->except('show')
        ->parameters(['firsatlar' => 'opportunity'])
        ->names('opportunities');

    Route::get('/kullanicilar', [UserController::class, 'index'])
        ->middleware(RoleMiddleware::class.':yonetici')
        ->name('users.index');
});
