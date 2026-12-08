<?php

use App\Http\Controllers\Web\VendorProductLabController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'vendor.web.auth'])->prefix('seller/product-lab')->group(function () {
    Route::get('/', [VendorProductLabController::class, 'index'])->name('vendor.lab');
    Route::get('/source/{id}', [VendorProductLabController::class, 'source'])->whereNumber('id')->name('vendor.lab.source');
    Route::post('/run', [VendorProductLabController::class, 'run'])
        ->middleware('throttle:vendor-product-write')->name('vendor.lab.run');
});

Route::middleware(['web', 'vendor.web.auth'])->get('/seller/products/{id}/preview',
    [\App\Http\Controllers\WebController::class, 'vendorPreview'])
    ->whereNumber('id')->name('vendor.products.preview');

Route::middleware(['web', 'auth', 'admin.auth'])->get('/admin/products/{id}/preview',
    [\App\Http\Controllers\WebController::class, 'adminPreview'])
    ->whereNumber('id')->name('admin.products.preview');
