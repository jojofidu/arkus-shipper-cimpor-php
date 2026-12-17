<?php

use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\Auth\DevLoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Livewire\ManageUsers;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/myaccount')->name('home');

Route::middleware('guest')->group(function () {
    Route::view('login', 'pages.auth.login')->name('login');

    Route::get('auth/{provider}/redirect', [SocialiteController::class, 'redirect'])->name('auth.redirect');
    Route::get('auth/{provider}/callback', [SocialiteController::class, 'callback'])->name('auth.callback');

    Route::post('dev/login', DevLoginController::class)->name('dev.login');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', LogoutController::class)->name('logout');

    Route::get('account/pending', [AccountStatusController::class, 'pending'])->name('account.pending');
    Route::get('account/blocked', [AccountStatusController::class, 'blocked'])->name('account.blocked');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('myaccount', 'pages.my-account')->name('my-account');

    Route::view('sofs', 'pages.coming-soon', ['title' => 'SOFs'])->name('sofs.index');

    Route::livewire('users', ManageUsers::class)->middleware('can:manage-users')->name('users.index');
});
