<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookReviewController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Public Catalog Routes
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{id}', [BookController::class, 'show'])->whereNumber('id');
Route::get('/books/{id}/reviews', [BookReviewController::class, 'index'])->whereNumber('id');

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show'])->whereNumber('id');
Route::get('/categories/{id}/books', [CategoryController::class, 'books'])->whereNumber('id');

Route::get('/shops', [ShopController::class, 'index']);
Route::get('/shops/{id}', [ShopController::class, 'show'])->whereNumber('id');
Route::get('/shops/{id}/books', [ShopController::class, 'books'])->whereNumber('id');

// Protected Routes (Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Auth & Profile
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/change-password', [AuthController::class, 'changePassword']);
    });

    // User Books Management
    Route::get('/my-books', [BookController::class, 'myBooks']);
    Route::post('/books', [BookController::class, 'store']);
    Route::put('/books/{id}', [BookController::class, 'update'])->whereNumber('id');
    Route::delete('/books/{id}', [BookController::class, 'destroy'])->whereNumber('id');
    Route::post('/books/{id}/images', [BookController::class, 'uploadImages'])->whereNumber('id');
    Route::delete('/books/{id}/images/{imageId}', [BookController::class, 'destroyImage'])->whereNumber(['id', 'imageId']);
    Route::post('/books/{id}/reviews', [BookReviewController::class, 'store'])->whereNumber('id');

    // Wishlist
    Route::get('/wishlists', [WishlistController::class, 'index']);
    Route::post('/wishlists', [WishlistController::class, 'store']);
    Route::delete('/wishlists/{id}', [WishlistController::class, 'destroy'])->whereNumber('id');
    Route::get('/wishlists/check/{bookId}', [WishlistController::class, 'check'])->whereNumber('bookId');

    // Orders
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id');
    Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus'])->whereNumber('id');
    Route::post('/vouchers/validate', [OrderController::class, 'validateVoucher']);

    // Exchanges
    Route::get('/exchanges', [ExchangeController::class, 'index']);
    Route::post('/exchanges', [ExchangeController::class, 'store']);
    Route::get('/exchanges/{id}', [ExchangeController::class, 'show'])->whereNumber('id');
    Route::post('/exchanges/{id}/accept', [ExchangeController::class, 'accept'])->whereNumber('id');
    Route::post('/exchanges/{id}/reject', [ExchangeController::class, 'reject'])->whereNumber('id');
    Route::post('/exchanges/{id}/cancel', [ExchangeController::class, 'cancel'])->whereNumber('id');
    Route::post('/exchanges/{id}/complete', [ExchangeController::class, 'complete'])->whereNumber('id');

    // User Shop Registration
    Route::get('/my-shop', [ShopController::class, 'myShop']);
    Route::post('/shops', [ShopController::class, 'store']);
});
