<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/products/{product}', [PublicController::class, 'showProduct'])->name('products.show');
Route::get('/category/{category}', [PublicController::class, 'category'])->name('products.category');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Home page with products
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Products management
    Route::post('/products', [HomeController::class, 'store'])->name('products.store');

    // WhatsApp integration
    Route::post('/whatsapp/update', [HomeController::class, 'updateWhatsAppNumber'])->name('whatsapp.update');
    Route::post('/whatsapp/scrape', [HomeController::class, 'scrapeWhatsApp'])->name('whatsapp.scrape');

    // Groups and participants management
    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::post('/groups/check-verification', [GroupController::class, 'checkVerification'])->name('groups.check-verification');
    Route::post('/groups/scrape', [GroupController::class, 'scrapeGroups'])->name('groups.scrape');
    Route::post('/groups/{group}/scrape-participants', [GroupController::class, 'scrapeParticipants'])->name('groups.scrape-participants');
    Route::get('/groups/{group}/export', [GroupController::class, 'exportParticipants'])->name('groups.export');

    // Catalog management
    Route::post('/participants/{participant}/fetch-catalog', [GroupController::class, 'fetchParticipantCatalog'])->name('participants.fetch-catalog');
    Route::post('/groups/{group}/fetch-all-catalogs', [GroupController::class, 'fetchAllCatalogs'])->name('groups.fetch-all-catalogs');
    Route::get('/participants/{participant}/products', [GroupController::class, 'showParticipantProducts'])->name('participants.products');
});

require __DIR__ . '/auth.php';
