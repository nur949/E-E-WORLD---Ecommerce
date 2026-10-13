<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EngageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix(config('app.admin_path'))->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy')->middleware('role.admin');

        Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('profile', [Admin\UserController::class, 'profile'])->name('profile');
        Route::put('profile', [Admin\UserController::class, 'updateProfile'])->name('profile.update');

        Route::middleware('role.admin')->group(function () {
            Route::resource('users', Admin\UserController::class)->except('show');
        });

        Route::delete('product-images/{id}', [Admin\ResourceController::class, 'deleteImage'])->name('product-images.destroy');

        Route::get('r/{resource}', [Admin\ResourceController::class, 'index'])->name('resource.index');
        Route::get('r/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resource.create');
        Route::post('r/{resource}', [Admin\ResourceController::class, 'store'])->name('resource.store');
        Route::get('r/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resource.edit');
        Route::put('r/{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resource.update');
        Route::delete('r/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resource.destroy');
        Route::post('r/{resource}/{id}/toggle', [Admin\ResourceController::class, 'toggle'])->name('resource.toggle');
    });
});

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('shop', [ShopController::class, 'shop'])->name('shop');
Route::get('collections/{slug}', [ShopController::class, 'shop'])->name('collection');
Route::get('product/{slug}', [ShopController::class, 'product'])->name('product');
Route::get('product/{slug}/quick', [ShopController::class, 'quick'])->name('product.quick');
Route::post('product/{slug}/review', [EngageController::class, 'review'])->name('product.review')->middleware('throttle:5,10');
Route::post('product/{slug}/notify', [EngageController::class, 'notify'])->name('product.notify')->middleware('throttle:10,1');
Route::get('products/tab/{key}', [ShopController::class, 'tab'])->name('products.tab')->middleware('throttle:120,1');
Route::get('products/by-ids', [ShopController::class, 'byIds'])->name('products.ids')->middleware('throttle:60,1');
Route::get('wishlist', [ShopController::class, 'wishlist'])->name('wishlist');
Route::get('search/suggest', [ShopController::class, 'suggest'])->name('search.suggest')->middleware('throttle:90,1');
Route::get('stores', [EngageController::class, 'stores'])->name('stores');
Route::get('return-request', [EngageController::class, 'returnForm'])->name('returns');
Route::post('return-request', [EngageController::class, 'submitReturn'])->name('returns.submit')->middleware('throttle:5,1');

Route::get('cart', [CartController::class, 'index'])->name('cart');
Route::get('cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('cart/add', [CartController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
Route::post('cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('cart/coupon', [CartController::class, 'coupon'])->name('cart.coupon')->middleware('throttle:15,1');

Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('checkout', [CheckoutController::class, 'place'])->name('checkout.place')->middleware('throttle:8,1');
Route::get('order/complete/{number}', [CheckoutController::class, 'complete'])->name('order.complete');
Route::get('track-order', [CheckoutController::class, 'track'])->name('track')->middleware('throttle:30,1');

Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('login', [AccountController::class, 'showLogin'])->name('login');
        Route::post('login', [AccountController::class, 'login'])->name('login.submit')->middleware('throttle:15,1');
        Route::get('register', [AccountController::class, 'showRegister'])->name('register');
        Route::post('register', [AccountController::class, 'register'])->name('register.submit')->middleware('throttle:6,1');
        Route::get('forgot-password', [AccountController::class, 'showForgot'])->name('forgot');
        Route::post('forgot-password', [AccountController::class, 'sendReset'])->name('forgot.submit')->middleware('throttle:5,1');
        Route::get('reset-password/{token}', [AccountController::class, 'showReset'])->name('reset');
        Route::post('reset-password', [AccountController::class, 'reset'])->name('reset.submit')->middleware('throttle:6,1');
    });
    Route::middleware('auth:customer')->group(function () {
        Route::post('logout', [AccountController::class, 'logout'])->name('logout');
        Route::get('orders/{number}', [AccountController::class, 'order'])->name('order');
        Route::put('profile', [AccountController::class, 'updateProfile'])->name('profile');
        Route::put('password', [AccountController::class, 'updatePassword'])->name('password');
    });
});
Route::get('account', [AccountController::class, 'dashboard'])->name('account')->middleware('auth:customer');

Route::get('contact', [PageController::class, 'contact'])->name('contact');
Route::post('contact', [PageController::class, 'submitContact'])->name('contact.submit')->middleware('throttle:6,1');
Route::post('newsletter', [PageController::class, 'subscribe'])->name('newsletter')->middleware('throttle:6,1');
Route::get('faq', [PageController::class, 'faq'])->name('faq');
Route::get('sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// CMS pages (our story, quality, policies). Keep last.
Route::get('{slug}', [PageController::class, 'page'])->where('slug', '[a-z0-9\-]+')->name('page');
