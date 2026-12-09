<?php

use App\Http\Controllers\Admin\BookCopyController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\FineController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CoverController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinePaymentController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------------
// Situs publik: tanpa login, boleh diindeks mesin pencari.
// ---------------------------------------------------------------------------
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
Route::get('/catalog/categories/{slug}', [CatalogController::class, 'category'])->name('catalog.category');
Route::get('/book/{slug}', [BookController::class, 'show'])->name('book.show');
Route::get('/read/{slug}', [ReaderController::class, 'show'])->name('read');
Route::get('/covers/{filename}', [CoverController::class, 'show'])
    ->where('filename', '[A-Za-z0-9._-]+')->name('cover.show');
Route::get('/cron/daily', [CronController::class, 'daily'])->middleware('throttle:10,1')->name('cron.daily');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicController::class, 'robots'])->name('robots');
Route::get('/{page}', [PublicController::class, 'page'])
    ->whereIn('page', ['about', 'services', 'contact', 'privacy', 'terms', 'policies'])
    ->name('page');

// URL lama tetap hidup.
Route::redirect('/book', '/catalog', 301);
Route::get('/borrow/{slug}', fn (string $slug) => redirect()->route('book.show', $slug, 301))->name('dashboard.borrow');

// ---------------------------------------------------------------------------
// Anggota (login).
// ---------------------------------------------------------------------------
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/my/borrows', [MemberController::class, 'borrows'])->name('member.borrows');
    Route::get('/my/favorites', [MemberController::class, 'favorites'])->name('member.favorites');
    Route::post('/favorites/{book}', [MemberController::class, 'toggleFavorite'])->name('favorite.toggle');
    Route::post('/reservations/{book}', [ReservationController::class, 'store'])->name('reservation.store');
    Route::delete('/reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservation.destroy');
    Route::post('/book/{book}/reviews', [ReviewController::class, 'store'])->middleware('throttle:20,1')->name('review.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('review.destroy');
    Route::get('/my/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/my/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/my/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/my/fines/pay', [FinePaymentController::class, 'store'])->middleware('throttle:20,1')->name('fine-payment.store');
    Route::get('/my/payments/{payment}', [FinePaymentController::class, 'show'])->name('fine-payment.show');
    Route::post('/my/payments/{payment}/pay', [FinePaymentController::class, 'pay'])->middleware('throttle:20,1')->name('fine-payment.pay');
    Route::post('/my/payments/{payment}/cancel', [FinePaymentController::class, 'cancel'])->name('fine-payment.cancel');

    Route::name('borrow.')->prefix('/borrows')->group(function () {
        Route::post('/request/{id}', [BorrowController::class, 'request'])->name('request');
        Route::post('/{borrow}/renew', [BorrowController::class, 'renew'])->name('renew');

        Route::middleware(['admin'])->group(function () {
            Route::patch('/accept', [BorrowController::class, 'accept'])->name('accept');
            Route::patch('/decline', [BorrowController::class, 'decline'])->name('decline');
            Route::patch('/return', [BorrowController::class, 'markReturned'])->name('return');
            Route::patch('/lost', [BorrowController::class, 'markLost'])->name('lost');
        });
    });
});

// ---------------------------------------------------------------------------
// Admin / pustakawan.
// ---------------------------------------------------------------------------
Route::middleware(['auth', 'admin'])->prefix('/admin')->group(function () {
    Route::name('book.')->prefix('/books')->group(function () {
        Route::get('/', [BookController::class, 'index'])->name('index');
        Route::get('/new', [BookController::class, 'create'])->name('create');
        Route::post('/new', [BookController::class, 'store'])->name('store');
        Route::get('/{slug}/edit', [BookController::class, 'edit'])->name('edit');
        Route::post('/{slug}/edit', [BookController::class, 'update'])->name('update');
        Route::delete('/{slug}', [BookController::class, 'destroy'])->name('delete');
    });

    Route::get('/borrows', [DashboardController::class, 'borrowList'])->name('dashboard.borrow-list');
    Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories');
    Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');
    Route::get('/members', [AdminMemberController::class, 'index'])->name('admin.members');
    Route::get('/reservations', [AdminReservationController::class, 'index'])->name('admin.reservations');
    Route::get('/fines', [FineController::class, 'index'])->name('admin.fines');
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('admin.reviews');
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');
    Route::post('/books/{book}/copies', [BookCopyController::class, 'store'])->name('admin.copies.store');
    Route::patch('/copies/{copy}', [BookCopyController::class, 'update'])->name('admin.copies.update');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
    Route::patch('/reviews/{review}/toggle', [AdminReviewController::class, 'toggle'])->name('admin.reviews.toggle');
    Route::patch('/fines/{borrow}', [FineController::class, 'settle'])->name('admin.fines.settle');
});
Route::redirect('/borrow-list', '/admin/borrows', 301);

// ---------------------------------------------------------------------------
// Autentikasi.
// ---------------------------------------------------------------------------
Route::middleware(['guest'])->group(function () {
    Route::get('/sign-up', [UserController::class, 'signupForm'])->name('sign-up-form');
    Route::post('/sign-up', [UserController::class, 'register'])->middleware('throttle:10,1')->name('register');

    Route::get('/sign-in', [UserController::class, 'signinFrom'])->name('sign-in-form');
    Route::post('/sign-in', [UserController::class, 'login'])->middleware('throttle:10,1')->name('login');
});

Route::post('/sign-out', [UserController::class, 'logout'])->middleware('auth')->name('logout');
