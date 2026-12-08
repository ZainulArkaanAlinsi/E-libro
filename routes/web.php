<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Book Route - Admin only (detail boleh semua user login)
Route::middleware(['auth', 'admin'])->name('book.')->prefix('/book')->group(function () {
    Route::get('/', [BookController::class, 'index'])->name('index');
    Route::get('/new', [BookController::class, 'create'])->name('create');
    Route::post('/new', [BookController::class, 'store'])->name('store');
    Route::get('/edit/{slug}', [BookController::class, 'edit'])->name('edit');
    Route::post('/edit/{slug}', [BookController::class, 'update'])->name('update');
    Route::delete('/delete/{slug}', [BookController::class, 'destroy'])->name('delete');
    Route::get('/{slug}', [BookController::class, 'show'])->name('show')->withoutMiddleware('admin');
});

// Dashboard Route
Route::middleware(['auth'])->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/borrow/{slug}', [DashboardController::class, 'borrow'])->name('borrow');
    Route::get('/borrow-list', [DashboardController::class, 'borrowList'])
        ->middleware('admin')
        ->name('borrow-list');
});

// Borrow Route
Route::middleware(['auth'])->name('borrow.')->prefix('/borrows')->group(function () {
    Route::post('/request/{id}', [BorrowController::class, 'request'])->name('request');

    Route::middleware(['admin'])->group(function () {
        Route::patch('/accept', [BorrowController::class, 'accept'])->name('accept');
        Route::patch('/decline', [BorrowController::class, 'decline'])->name('decline');
        Route::patch('/return', [BorrowController::class, 'markReturned'])->name('return');
        Route::patch('/lost', [BorrowController::class, 'markLost'])->name('lost');
    });
});

// Auth Route
Route::middleware(['guest'])->group(function () {
    Route::get('/sign-up', [UserController::class, 'signupForm'])->name('sign-up-form');
    Route::post('/sign-up', [UserController::class, 'register'])->name('register');

    Route::get('/sign-in', [UserController::class, 'signinFrom'])->name('sign-in-form');
    Route::post('/sign-in', [UserController::class, 'login'])->name('login');
});

Route::post('/sign-out', [UserController::class, 'logout'])->middleware('auth')->name('logout');
