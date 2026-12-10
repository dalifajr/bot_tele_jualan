<?php

use App\Http\Controllers\Api\PanelLicenseGatewayController;
use App\Http\Controllers\Api\ResellerApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PanelXray License & Encrypted Release Key Server API v1 (Opsi P2)
|--------------------------------------------------------------------------
*/
Route::prefix('v1/panel-license')
    ->name('api.v1.panel-license.')
    ->group(function () {
        Route::get('/public-key', [PanelLicenseGatewayController::class, 'publicKey'])
            ->middleware('throttle:60,1')
            ->name('public-key');
        Route::post('/activate', [PanelLicenseGatewayController::class, 'activate'])
            ->middleware('throttle:20,1')
            ->name('activate');
        Route::post('/heartbeat', [PanelLicenseGatewayController::class, 'heartbeat'])
            ->middleware('throttle:30,1')
            ->name('heartbeat');
        Route::post('/release-key', [PanelLicenseGatewayController::class, 'releaseKey'])
            ->middleware('throttle:20,1')
            ->name('release-key');
        Route::post('/admin/releases', [PanelLicenseGatewayController::class, 'storeRelease'])
            ->middleware('throttle:10,1')
            ->name('admin.releases.store');
    });

/*
|--------------------------------------------------------------------------
| Reseller H2H REST API v1
|--------------------------------------------------------------------------
| Authenticated via Authorization: Bearer rsk_live_... or X-API-Key header.
*/
Route::prefix('v1')
    ->middleware(['reseller.api'])
    ->name('api.v1.')
    ->group(function () {
        Route::get('/ping', [ResellerApiController::class, 'ping'])->name('ping');
        Route::get('/balance', [ResellerApiController::class, 'balance'])->name('balance');
        Route::get('/products', [ResellerApiController::class, 'products'])->name('products.index');
        Route::get('/products/{id}', [ResellerApiController::class, 'showProduct'])->whereNumber('id')->name('products.show');
        Route::get('/orders', [ResellerApiController::class, 'orders'])->name('orders.index');
        Route::post('/orders', [ResellerApiController::class, 'storeOrder'])->name('orders.store');
        Route::get('/orders/{orderRef}', [ResellerApiController::class, 'showOrder'])->name('orders.show');
    });
