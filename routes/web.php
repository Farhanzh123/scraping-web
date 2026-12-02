<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopeeController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Auth;    
use App\Http\Controllers\ApiTokenController;

// Rute untuk Tamu (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'view'])->name('login'); 
    Route::post('login', [LoginController::class, 'login'])->name('login.process');
});

// Rute untuk yang Sudah Login (Diproteksi middleware 'auth')
Route::middleware('auth')->group(function () {
    
    // Rute Group Shopee Controller
    Route::controller(ShopeeController::class)->prefix('shopee')->name('shopee.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/login', 'launchChrome')->name('login');
        Route::post('/scrape', 'triggerScrape')->name('scrape');
        Route::post('/check-session', 'checkSession')->name('check-session');
        Route::post('/save-session', 'saveSession')->name('save-session');
        Route::post('/update-settings', 'updateSettings')->name('update-settings');
        Route::post('/affiliate-id', 'updateAffiliateId')->name('affiliate.update');
    });

    // Rute Logout
    Route::post('/logout', function (\Illuminate\Http\Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    })->name('logout');
});



Route::prefix('api-tokens')->name('api-tokens.')->group(function () {
    Route::get('/', [ApiTokenController::class, 'index'])->name('index');
    Route::post('/', [ApiTokenController::class, 'store'])->name('store');
    Route::patch('/{apiToken}/toggle', [ApiTokenController::class, 'toggle'])->name('toggle');
    Route::delete('/{apiToken}', [ApiTokenController::class, 'destroy'])->name('destroy');
});