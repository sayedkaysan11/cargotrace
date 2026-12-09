<?php

use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : response()->view('landing');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [WebAuthController::class, 'showRegistration'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/map-data', [DashboardController::class, 'mapData'])->name('dashboard.map-data');
    Route::get('/dashboard/currency-rates', [DashboardController::class, 'currencyRates'])->name('dashboard.currency-rates');
    Route::get('/dashboard/country-news', [DashboardController::class, 'countryNews'])->middleware('throttle:30,1')->name('dashboard.country-news');

    Route::get('/shipments', [PortalController::class, 'shipments'])->name('shipments.index');
    Route::get('/shipments/create', [PortalController::class, 'createShipment'])
        ->middleware('role:admin,operator')
        ->name('shipments.create');
    Route::post('/shipments', [PortalController::class, 'storeShipment'])
        ->middleware('role:admin,operator')
        ->name('shipments.store');
    Route::get('/shipments/{shipment}', [PortalController::class, 'showShipment'])->name('shipments.show');
    Route::get('/shipments/{shipment}/delay-prediction', [PortalController::class, 'delayPrediction'])->name('shipments.delay-prediction');
    Route::post('/shipments/{shipment}/invoices', [InvoiceController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('invoices.store');
    Route::put('/shipments/{shipment}', [PortalController::class, 'updateShipment'])
        ->middleware('role:admin,operator')
        ->name('shipments.update');
    Route::post('/shipments/{shipment}/tracking-events', [PortalController::class, 'storeTrackingEvent'])
        ->middleware('role:admin,operator')
        ->name('shipments.tracking-events.store');
    Route::get('/tracking/{shipment}', [PortalController::class, 'showShipment'])->name('tracking.show');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/simulate-payment', [InvoiceController::class, 'simulatePayment'])
        ->middleware('throttle:10,1')
        ->name('invoices.simulate-payment');

    Route::get('/map', [PortalController::class, 'map'])->name('map');
    Route::get('/exceptions', [PortalController::class, 'exceptions'])->name('exceptions.index');
    Route::get('/reports', [PortalController::class, 'reports'])->name('reports.index');
    Route::get('/analytics', [PortalController::class, 'reports'])->name('analytics.index');
    Route::get('/news', [PortalController::class, 'news'])->name('news.index');
    Route::get('/news/articles', [PortalController::class, 'newsArticles'])->name('news.articles');
    Route::get('/news/latest', [PortalController::class, 'latestNewsArticles'])->name('news.latest');
    Route::get('/news/{event}', [PortalController::class, 'showNews'])->name('news.show');
    Route::get('/users', [PortalController::class, 'users'])
        ->middleware('role:admin')
        ->name('users.index');
    Route::get('/settings', [PortalController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [PortalController::class, 'updateSettings'])->name('settings.update');
});
