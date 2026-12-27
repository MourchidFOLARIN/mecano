<?php

declare(strict_types=1);

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VehicleShowController;
use App\Http\Controllers\WhatsAppRedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/vehicules', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/vehicules/{slug}/whatsapp', WhatsAppRedirectController::class)
    ->middleware('throttle:20,1')
    ->name('vehicles.whatsapp');
Route::get('/vehicules/{slug}', VehicleShowController::class)->name('vehicles.show');
Route::get('/a-propos', [PageController::class, 'about'])->name('pages.about');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/cgu', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/confidentialite', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/sitemap.xml', SitemapController::class)->name('seo.sitemap');
Route::get('/robots.txt', RobotsController::class)->name('seo.robots');
