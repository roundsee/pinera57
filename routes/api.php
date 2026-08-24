<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ProductCatalogController;
use App\Http\Controllers\Api\ProxyApiController;
use App\Http\Controllers\Api\XenditWebhookController;
use App\Http\Controllers\CekOngkirController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/products', [ProductCatalogController::class, 'index']);
Route::post('/shipping/pos/quote', [CekOngkirController::class, 'quotePos']);
Route::post('/proxy-to-api', [ProxyApiController::class, 'forward']);
Route::post('/checkout', [CheckoutController::class, 'store']);
Route::post('/xendit/webhook/invoice', [XenditWebhookController::class, 'invoice']);
