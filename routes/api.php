<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductScrapeController;
use App\Http\Middleware\VerifyScraperApiToken;
Route::prefix('v1')
    ->middleware([VerifyScraperApiToken::class, 'throttle:60,1'])
    ->group(function () {
        Route::post('/scrape', [ProductScrapeController::class, 'scrape']);
        Route::get('/products', [ProductScrapeController::class, 'index']);
        Route::get('/products/{id}', [ProductScrapeController::class, 'show']);
    });