<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\SampleController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

Route::middleware('guest')->group(function () {
    Route::get('/giris', [LoginController::class, 'show'])->name('login');
    Route::post('/giris', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/panel', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/cikis', [LoginController::class, 'logout'])->name('logout');

    Route::resource('musteriler', CustomerController::class)
        ->parameters(['musteriler' => 'customer'])
        ->names('customers');

    Route::post('/musteriler/{customer}/kisiler', [ContactController::class, 'store'])->name('contacts.store');
    Route::delete('/kisiler/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::post('/musteriler/{customer}/aktiviteler', [ActivityController::class, 'store'])->name('activities.store');
    Route::patch('/aktiviteler/{activity}/tamamla', [ActivityController::class, 'complete'])->name('activities.complete');
    Route::delete('/aktiviteler/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');

    Route::patch('/firsatlar/{opportunity}/asama', [OpportunityController::class, 'move'])->name('opportunities.move');
    Route::resource('firsatlar', OpportunityController::class)
        ->parameters(['firsatlar' => 'opportunity'])
        ->names('opportunities');

    Route::post('/firsatlar/{opportunity}/numuneler', [SampleController::class, 'store'])->name('samples.store');
    Route::patch('/numuneler/{sample}', [SampleController::class, 'update'])->name('samples.update');
    Route::delete('/numuneler/{sample}', [SampleController::class, 'destroy'])->name('samples.destroy');

    Route::get('/firsatlar/{opportunity}/teklifler/yeni', [QuoteController::class, 'create'])->name('quotes.create');
    Route::post('/firsatlar/{opportunity}/teklifler', [QuoteController::class, 'store'])->name('quotes.store');
    Route::get('/teklifler/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
    Route::get('/teklifler/{quote}/duzenle', [QuoteController::class, 'edit'])->name('quotes.edit');
    Route::put('/teklifler/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
    Route::patch('/teklifler/{quote}/durum', [QuoteController::class, 'status'])->name('quotes.status');
    Route::post('/teklifler/{quote}/erp', [QuoteController::class, 'sendToErp'])->name('quotes.erp');
    Route::delete('/teklifler/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');

    Route::get('/kullanicilar', [UserController::class, 'index'])
        ->middleware(RoleMiddleware::class.':yonetici')
        ->name('users.index');
});
