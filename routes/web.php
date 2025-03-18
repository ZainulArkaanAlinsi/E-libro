<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;





// Book Route - Admin only
Route::middleware(['auth', 'admin'])->name('book.')->prefix('/book')->group(

function () {

    Route::get('/', [BookController::class, 'index'])->name('index');
    Route::get('/new', [BookController::class, 'create'])->name('create');
    Route::post('/new', [BookController::class, 'store'])->name('store');
    Route::get('/{slug}', [BookController::class, 'show'])->name('show')->withoutMiddleware('admin');

    Route::get('/edit/{slug}', [BookController::class, 'edit'])->name('edit');
    Route::post('/edit/{slug}', [BookController::class, 'update'])->name('update');
    Route::delete('/delete/{slug}', [BookController::class, 'destroy'])->name('delete');
});

// Dashboard Route

Route::middleware(['auth'])->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index'); {
    Route::get('/borrow/{slug}', [DashboardController::class, 'borrow'])->name('borrow');
    Route::middleware(['admin'])->get('/borrow-list', [DashboardController::class, 'borrowList'])->name('borrow-list');

};

});


Route::middleware(['auth'])->name('borrow.')->group(function () {
    Route::get('/borrow/{id}', [DashboardController::class, 'request'])->name('request');
    Route::get('/borrow/accept', [DashboardController::class, 'accept'])->name('accept');
    Route::get('/borrow/decline', [DashboardController::class, 'decline'])->name('decline');

});
// Auth Route

Route::get('/sign-up', [UserController::class, 'signupForm'])->name('sign-up-form');
Route::post('/sign-up', [UserController::class, 'register'])->name('register');

Route::get('/sign-in', [UserController::class, 'signinFrom'])->name('sign-in-form');
Route::post('/sign-in', [UserController::class, 'login'])->name('login');


Route::post('/sign-out', [UserController::class, 'logout'])->name('logout');
