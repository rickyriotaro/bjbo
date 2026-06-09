<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BoostController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\VehiclePriceRecommendationController;
use App\Http\Controllers\WantToBuyController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [ListingController::class, 'index'])->name('home');

Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
Route::get('/listings/autocomplete', [ListingController::class, 'autocomplete'])->name('listings.autocomplete');
Route::get('/listings-map', [ListingController::class, 'map'])->name('listings.map');
Route::get('/listings/{listing:slug}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/sellers/{user}', [SellerProfileController::class, 'show'])->name('sellers.show');
Route::get('/wtb', [WantToBuyController::class, 'index'])->name('wtb.index');
Route::post('/midtrans/boost-webhook', [BoostController::class, 'webhook'])->name('midtrans.boost-webhook');
Route::get('/boost/payment-finish', [BoostController::class, 'finish'])->name('boosts.finish');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/listings/{listing:slug}/chat', [ConversationController::class, 'start'])->name('listings.chat');
    Route::post('/listings/{listing:slug}/reviews', [ReviewController::class, 'store'])->name('listings.reviews.store');
    Route::post('/listings/{listing:slug}/reports', [ReportController::class, 'listing'])->name('listings.reports.store');
    Route::post('/sellers/{user}/reports', [ReportController::class, 'user'])->name('sellers.reports.store');

    Route::post('/wtb', [WantToBuyController::class, 'store'])->name('wtb.store');
    Route::patch('/wtb/{wantToBuy}/status', [WantToBuyController::class, 'updateStatus'])->name('wtb.status');
    Route::post('/wtb/{wantToBuy}/chat', [WantToBuyController::class, 'chat'])->name('wtb.chat');

    Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->name('messages.store');
    Route::patch('/messages/{conversation}/read', [ConversationController::class, 'read'])->name('messages.read');

    Route::get('/seller/listings', [ListingController::class, 'dashboard'])->name('seller.listings.index');
    Route::get('/seller/listings/create', [ListingController::class, 'create'])->name('seller.listings.create');
    Route::post('/seller/listings', [ListingController::class, 'store'])->name('seller.listings.store');
    Route::get('/seller/listings/{listing}/edit', [ListingController::class, 'edit'])->name('seller.listings.edit');
    Route::put('/seller/listings/{listing}', [ListingController::class, 'update'])->name('seller.listings.update');
    Route::patch('/seller/listings/{listing}/status', [ListingController::class, 'updateStatus'])->name('seller.listings.status');
    Route::delete('/seller/listings/{listing}', [ListingController::class, 'destroy'])->name('seller.listings.destroy');
    Route::post('/seller/vehicle-price-recommendation', VehiclePriceRecommendationController::class)
        ->name('seller.vehicle-price-recommendation');
    Route::get('/seller/boosts', [BoostController::class, 'index'])->name('seller.boosts.index');
    Route::post('/seller/listings/{listing}/boosts', [BoostController::class, 'store'])->name('seller.listings.boosts.store');

    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::patch('/admin/reports/{report}/resolve', [AdminController::class, 'resolve'])->name('admin.reports.resolve');
    Route::patch('/admin/listings/{listing}/suspend', [AdminController::class, 'suspendListing'])->name('admin.listings.suspend');
    Route::patch('/admin/users/{user}/suspend', [AdminController::class, 'suspendUser'])->name('admin.users.suspend');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
