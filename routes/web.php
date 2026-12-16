<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Admin\SpeciesController as AdminSpeciesController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\SpeciesController;
use App\Http\Controllers\WizardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/catalog')->name('home');

Route::get('/catalog', [SpeciesController::class, 'index'])->name('species.index');

Route::get('/wizard', [WizardController::class, 'index'])->name('wizard.index');

Route::view('/rules', 'rules.index')->name('rules.index');
Route::post('/wizard/results', [WizardController::class, 'calculate'])->name('wizard.calculate');

Route::get('/species/{species:slug}', [SpeciesController::class, 'show'])->name('species.show');

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.login', ['registering' => true])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');

    Route::post('/favorites/{species}/toggle', [FavoriteController::class, 'toggle'])
        ->name('favorites.toggle');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::redirect('/', '/admin/species')->name('home');

    Route::resource('species', AdminSpeciesController::class)->except(['show']);
});
