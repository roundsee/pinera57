<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SiteConfigController as AdminSiteConfigController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UploadController as AdminUploadController;
use App\Http\Controllers\ProductPageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pinera57-landing-v2');
})->name('home');

Route::get('/shop', function () {
    return redirect()->route('products.index');
})->name('shop.index');

Route::get('/produk', [ProductPageController::class, 'index'])->name('products.index');

Route::get('/cart', function () {
    return view('pinera57-landing-v2');
})->name('cart.index');

Route::get('/checkout', function () {
    return view('pinera57-landing-v2');
})->name('checkout.index');

Route::get('/storage/{path}', function (string $path) {
    $cleanPath = str_replace('..', '', $path);
    $fullPath = storage_path('app/public/' . $cleanPath);

    if (! File::exists($fullPath) || ! File::isFile($fullPath)) {
        abort(404);
    }

    return response()->file($fullPath);
})->where('path', '.*');

Route::get('/uploads/{path}', function (string $path) {
    $cleanPath = str_replace('..', '', $path);
    $fullPath = storage_path('app/public/' . $cleanPath);

    if (! File::exists($fullPath) || ! File::isFile($fullPath)) {
        abort(404);
    }

    return response()->file($fullPath);
})->where('path', '.*');

Route::get('/admin', function () {
    return view('pinera57-admin');
})->middleware('auth')->name('admin.index');

Route::get('/dashboard', function () {
    return redirect()->route('admin.index');
})->middleware('auth')->name('dashboard');

Route::prefix('account')->middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('api')->middleware('auth')->group(function () {
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::put('/products/{product}', [AdminProductController::class, 'update']);
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);

    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);

    Route::get('/testimonials', [AdminTestimonialController::class, 'index']);
    Route::post('/testimonials', [AdminTestimonialController::class, 'store']);
    Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update']);
    Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy']);

    Route::get('/site-config', [AdminSiteConfigController::class, 'show']);
    Route::put('/site-config', [AdminSiteConfigController::class, 'update']);
    Route::post('/uploads', [AdminUploadController::class, 'store']);
});

require __DIR__.'/auth.php';
