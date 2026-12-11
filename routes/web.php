<?php

use App\Http\Controllers\AdminBuyerController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminPasswordController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\RegionLookupController;
use App\Http\Controllers\StorefrontController;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\PreventAdminIndexing;
use App\Models\Banner;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Models\PromoCode;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/tentang', [StorefrontController::class, 'about'])->name('store.about');
Route::get('/menu', [StorefrontController::class, 'catalog'])->name('store.catalog');
Route::get('/promo', [StorefrontController::class, 'promo'])->name('store.promo');
Route::get('/menu/kategori/{slug}', [StorefrontController::class, 'catalog'])->name('store.category');
Route::get('/menu/{slug}', [StorefrontController::class, 'item'])->name('store.item');
Route::get('/kebijakan-privasi', [StorefrontController::class, 'legal'])->name('store.privacy');
Route::get('/syarat-ketentuan', [StorefrontController::class, 'legal'])->name('store.terms');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('store.sitemap');

Route::get('/keranjang', [CheckoutController::class, 'cart'])->name('store.cart');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('store.checkout');
Route::post('/checkout/tinjau', [CheckoutController::class, 'review'])->middleware('throttle:60,1')->name('store.checkout.review');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:20,1')->name('store.checkout.store');
Route::get('/terkirim/{order:code}', [CheckoutController::class, 'sent'])->middleware('signed')->name('store.sent');
Route::get('/api/menu/{menuItem}', [CheckoutController::class, 'menuOptions'])->whereNumber('menuItem')->middleware('throttle:120,1')->name('store.menu.options');

Route::prefix('api/wilayah')->name('regions.')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/provinsi', [RegionLookupController::class, 'provinces'])->name('provinces');
    Route::get('/provinsi/{provinceCode}/kabupaten', [RegionLookupController::class, 'regencies'])
        ->where('provinceCode', '[0-9]{2}')->name('regencies');
    Route::get('/kabupaten/{regencyCode}/kecamatan', [RegionLookupController::class, 'districts'])
        ->where('regencyCode', '[0-9]{4}')->name('districts');
    Route::get('/kecamatan/{districtCode}/kelurahan', [RegionLookupController::class, 'villages'])
        ->where('districtCode', '[0-9]{6}')->name('villages');
});

Route::prefix('admin')->name('admin.')->middleware(PreventAdminIndexing::class)->group(function (): void {
    Route::get('/masuk', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/masuk', [AdminSessionController::class, 'store'])->middleware('throttle:30,1')->name('login.store');

    Route::middleware(EnsureAdminAccess::class)->group(function (): void {
        Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');
        Route::post('/keluar', [AdminSessionController::class, 'destroy'])->name('logout');
        Route::view('/kata-sandi', 'admin.password')->name('password');
        Route::put('/kata-sandi', [AdminPasswordController::class, 'update'])->name('password.update');

        Route::get('/pesanan/{order:code}', [AdminOrderController::class, 'show'])->can('manage-orders')->name('pesanan.show');
        Route::put('/pesanan/{order:code}', [AdminOrderController::class, 'update'])->can('manage-orders')->name('pesanan.update');
        Route::get('/pelanggan/{phone}', [AdminBuyerController::class, 'show'])->where('phone', '628[0-9]{7,12}')->can('manage-orders')->name('pelanggan.show');
        Route::view('/promo/diskon/tambah', 'admin.discounts.form', ['showForm' => true])->can('admin-owner')->name('discounts.create');
        Route::view('/banner/tambah', 'admin.banners.form')->name('banners.create');
        Route::get('/banner/{banner}/ubah', fn (Banner $banner) => view('admin.banners.form', ['bannerId' => $banner->id]))->name('banners.edit');
        Route::view('/promo/kode', 'admin.promo-codes.index')->can('admin-owner')->name('promo-codes.index');
        Route::view('/promo/kode/tambah', 'admin.promo-codes.form')->can('admin-owner')->name('promo-codes.create');
        Route::get('/promo/kode/{promoCode}/ubah', fn (PromoCode $promoCode) => view('admin.promo-codes.form', ['promoId' => $promoCode->id]))->can('admin-owner')->name('promo-codes.edit');
        Route::get('/promo/diskon/{discount}/ubah', fn (Discount $discount) => view('admin.discounts.form', [
            'showForm' => true, 'discountId' => $discount->id,
        ]))->can('admin-owner')->name('discounts.edit');

        Route::prefix('menu')->name('menu.')->group(function (): void {
            Route::view('/kategori', 'admin.menu.categories', ['title' => 'Kategori menu'])->name('categories');
            Route::view('/tambah', 'admin.menu.form', ['title' => 'Tambah menu'])->name('create');
            Route::get('/{menuItem}', fn (MenuItem $menuItem) => view('admin.menu.show', [
                'title' => $menuItem->name, 'menuItem' => $menuItem,
            ]))->whereNumber('menuItem')->name('show');
            Route::get('/{menuItem}/ubah', fn (MenuItem $menuItem) => view('admin.menu.form', [
                'title' => 'Ubah menu', 'menuItem' => $menuItem,
            ]))->whereNumber('menuItem')->name('edit');
        });

        foreach (config('admin.sections') as $section => $page) {
            $route = Route::view('/'.$section, $page['view'], ['title' => $page['label'], 'section' => $section])->name($section);

            if ($page['owner']) {
                $route->can('admin-owner');
            }
        }
    });
});
