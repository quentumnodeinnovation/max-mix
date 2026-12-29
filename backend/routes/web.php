<?php

use App\Http\Controllers\Web\AdminExchangeController;
use App\Http\Controllers\Web\AdminDistributorStockController;
use App\Http\Controllers\Web\AdminOrderController;
use App\Http\Controllers\Web\AdminPurchaseController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\InventoryController;
use App\Http\Controllers\Web\PartnerController;
use App\Http\Controllers\Web\PartnerOrderPublicController;
use App\Http\Controllers\Web\ProductCategoryController;
use App\Http\Controllers\Web\ProductFabricController;
use App\Http\Controllers\Web\ProductFitController;
use App\Http\Controllers\Web\ProductStyleController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\StatusMasterController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VisitController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::prefix('partner-order')->name('partner-order.')->group(function () {
    Route::get('/approve/{token}', [PartnerOrderPublicController::class, 'showApproval'])->name('approve.show');
    Route::post('/approve/{token}/verify', [PartnerOrderPublicController::class, 'verifyApprovalPhone'])->name('approve.verify');
    Route::post('/approve/{token}/action', [PartnerOrderPublicController::class, 'submitApprovalAction'])->name('approve.action');

    Route::get('/delivery/{token}', [PartnerOrderPublicController::class, 'showDelivery'])->name('delivery.show');
    Route::post('/delivery/{token}/verify', [PartnerOrderPublicController::class, 'verifyDeliveryPhone'])->name('delivery.verify');
    Route::post('/delivery/{token}/action', [PartnerOrderPublicController::class, 'submitDeliveryAction'])->name('delivery.action');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 1. Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. User & Distributor Management (Main Menu)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::get('/users/{user}/visits-map', [UserController::class, 'visitsMap'])->name('users.visits-map');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    Route::patch('/users/{user}/verify', [UserController::class, 'toggleVerification'])->name('users.verify');
    Route::patch('/users/{user}/target', [UserController::class, 'updateTarget'])->name('users.target');
    Route::post('/users/{user}/regenerate-credentials', [UserController::class, 'regenerateCredentials'])->name('users.regenerate');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // 3. Distributor Visits (Market Visits & Agent Onboarding)
    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/{visit}/edit', [VisitController::class, 'edit'])->name('visits.edit');
    Route::put('/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');
    Route::patch('/visits/{visit}/status', [VisitController::class, 'updateStatus'])->name('visits.status');
    Route::delete('/visits/{visit}', [VisitController::class, 'destroy'])->name('visits.destroy');

    // Partners Management (All Partners)
    Route::get('/partners', [PartnerController::class, 'index'])->name('partners.index');
    Route::get('/partners/reviews', [PartnerController::class, 'reviews'])->name('partners.reviews');
    Route::patch('/partners/reviews/{feedback}/reply', [PartnerController::class, 'replyReview'])->name('partners.reviews.reply');
    Route::get('/partners/{partner}', [PartnerController::class, 'show'])->name('partners.show');
    Route::get('/partners/{partner}/edit', [PartnerController::class, 'edit'])->name('partners.edit');
    Route::put('/partners/{partner}', [PartnerController::class, 'update'])->name('partners.update');
    Route::patch('/partners/{partner}/toggle-block', [PartnerController::class, 'toggleBlock'])->name('partners.toggle-block');
    Route::delete('/partners/{partner}', [PartnerController::class, 'destroy'])->name('partners.destroy');

    // Inventory, Product Upload & Partner Orders
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
    Route::get('/inventory/distributor-stock', [InventoryController::class, 'distributorStock'])->name('inventory.distributor-stock');
    Route::get('/inventory/distributors-search', [InventoryController::class, 'searchDistributors'])->name('inventory.distributors-search');
    Route::get('/inventory/stock-history', [InventoryController::class, 'stockHistory'])->name('inventory.stock-history');
    Route::post('/inventory/products', [InventoryController::class, 'storeProduct'])->name('inventory.products.store');
    Route::get('/inventory/products/{item}/history', [InventoryController::class, 'productHistory'])->name('inventory.products.history');
    Route::get('/inventory/products/{item}', [InventoryController::class, 'showProduct'])->name('inventory.products.show');
    Route::get('/inventory/products/{item}/edit', [InventoryController::class, 'editProduct'])->name('inventory.products.edit');
    Route::put('/inventory/products/{item}', [InventoryController::class, 'updateProduct'])->name('inventory.products.update');
    Route::patch('/inventory/products/{item}/toggle-status', [InventoryController::class, 'toggleProductStatus'])->name('inventory.products.toggle-status');
    Route::post('/inventory/stock/assign', [InventoryController::class, 'assignStock'])->name('inventory.stock.assign');
    Route::delete('/inventory/products/{item}', [InventoryController::class, 'destroyProduct'])->name('inventory.products.destroy');

    // Admin Orders & Edit Requests
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/sales-list', [AdminOrderController::class, 'salesList'])->name('orders.sales-list');
    Route::get('/orders/po-search', [AdminOrderController::class, 'searchPoNumbers'])->name('orders.po-search');
    Route::get('/orders/edit-requests', [AdminOrderController::class, 'editRequests'])->name('orders.edit-requests');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/invoice-pdf', [AdminOrderController::class, 'downloadInvoicePdf'])->name('orders.invoice-pdf');
    Route::get('/orders/{order}/edit', [AdminOrderController::class, 'edit'])->name('orders.edit');
    Route::post('/orders/{order}/items', [AdminOrderController::class, 'addItem'])->name('orders.items.add');
    Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::patch('/orders/edit-requests/{editRequest}/review', [AdminOrderController::class, 'reviewEditRequest'])->name('orders.edit-requests.review');
    Route::patch('/orders/{order}/cancel-request/review', [AdminOrderController::class, 'reviewCancelRequest'])->name('orders.cancel-requests.review');

    // Admin Distributor Stock
    Route::get('/distributor-stock', [AdminDistributorStockController::class, 'index'])->name('distributor-stock.index');
    Route::get('/distributor-stock/history', [AdminDistributorStockController::class, 'history'])->name('distributor-stock.history');
    Route::get('/distributor-stock/view', [AdminDistributorStockController::class, 'show'])->name('distributor-stock.show');

    // Admin Distributor Purchases
    Route::get('/purchases', [AdminPurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/catalog-search', [AdminPurchaseController::class, 'searchCatalog'])->name('purchases.catalog-search');
    Route::get('/purchases/{purchase}/details', [AdminPurchaseController::class, 'details'])->name('purchases.details');
    Route::get('/purchases/{purchase}/edit', [AdminPurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('/purchases/{purchase}', [AdminPurchaseController::class, 'update'])->name('purchases.update');
    Route::post('/purchases/{purchase}/items', [AdminPurchaseController::class, 'addItem'])->name('purchases.items.add');
    Route::patch('/purchases/{purchase}/ship', [AdminPurchaseController::class, 'ship'])->name('purchases.ship');
    Route::post('/purchases/{purchase}/clone', [AdminPurchaseController::class, 'clone'])->name('purchases.clone');
    Route::get('/purchases/{purchase}/pdf', [AdminPurchaseController::class, 'downloadPdf'])->name('purchases.pdf');
    Route::patch('/purchases/edit-requests/{editRequest}/review', [AdminPurchaseController::class, 'reviewEditRequest'])->name('purchases.edit-requests.review');

    // Admin Stock Exchanges
    Route::get('/exchanges', [AdminExchangeController::class, 'index'])->name('exchanges.index');
    Route::get('/exchanges/offers', [AdminExchangeController::class, 'offers'])->name('exchanges.offers');
    Route::patch('/exchanges/offers/{offer}/review', [AdminExchangeController::class, 'reviewOffer'])->name('exchanges.offers.review');
    Route::get('/exchanges/{exchange}/edit', [AdminExchangeController::class, 'edit'])->name('exchanges.edit');
    Route::put('/exchanges/{exchange}', [AdminExchangeController::class, 'update'])->name('exchanges.update');
    Route::patch('/exchanges/{exchange}/review', [AdminExchangeController::class, 'review'])->name('exchanges.review');

    // Pincode Lookup (Postal API), Geocode Proxy & Places/Shops Search
    Route::get('/api/pincode/{pincode}', [UserController::class, 'lookupPincode'])->name('pincode.lookup');
    Route::get('/api/geocode', [UserController::class, 'geocodeLocation'])->name('geocode.location');
    Route::get('/api/places/search', [UserController::class, 'searchPlaces'])->name('places.search');

    // Profile
    Route::get('/profile', [UserController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');

    // 4. System Settings & Plugins (Admin Only)
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test-google-key', [SettingController::class, 'testGoogleKey'])->name('settings.test-google-key');

    // Settings -> Banner Submenu
    Route::get('/settings/banners', [SettingController::class, 'banners'])->name('settings.banners.index');
    Route::post('/settings/banners', [SettingController::class, 'storeBanner'])->name('settings.banners.store');
    Route::patch('/settings/banners/{banner}/toggle', [SettingController::class, 'toggleBanner'])->name('settings.banners.toggle');
    Route::delete('/settings/banners/{banner}', [SettingController::class, 'destroyBanner'])->name('settings.banners.destroy');

    // Master -> Status Master (Order, Purchase, Exchange)
    Route::get('/master/statuses', [StatusMasterController::class, 'index'])->name('master.statuses.index');
    Route::post('/master/statuses', [StatusMasterController::class, 'store'])->name('master.statuses.store');
    Route::put('/master/statuses/{statusMaster}', [StatusMasterController::class, 'update'])->name('master.statuses.update');
    Route::patch('/master/statuses/{statusMaster}/toggle', [StatusMasterController::class, 'toggle'])->name('master.statuses.toggle');
    Route::delete('/master/statuses/{statusMaster}', [StatusMasterController::class, 'destroy'])->name('master.statuses.destroy');

    // Product Master -> Category & Style
    Route::get('/master/product-categories', [ProductCategoryController::class, 'index'])->name('master.categories.index');
    Route::post('/master/product-categories', [ProductCategoryController::class, 'store'])->name('master.categories.store');
    Route::put('/master/product-categories/{category}', [ProductCategoryController::class, 'update'])->name('master.categories.update');
    Route::patch('/master/product-categories/{category}/toggle', [ProductCategoryController::class, 'toggle'])->name('master.categories.toggle');
    Route::delete('/master/product-categories/{category}', [ProductCategoryController::class, 'destroy'])->name('master.categories.destroy');

    Route::get('/master/product-styles', [ProductStyleController::class, 'index'])->name('master.styles.index');
    Route::post('/master/product-styles', [ProductStyleController::class, 'store'])->name('master.styles.store');
    Route::put('/master/product-styles/{style}', [ProductStyleController::class, 'update'])->name('master.styles.update');
    Route::patch('/master/product-styles/{style}/toggle', [ProductStyleController::class, 'toggle'])->name('master.styles.toggle');
    Route::delete('/master/product-styles/{style}', [ProductStyleController::class, 'destroy'])->name('master.styles.destroy');

    Route::get('/master/product-fabrics', [ProductFabricController::class, 'index'])->name('master.fabrics.index');
    Route::post('/master/product-fabrics', [ProductFabricController::class, 'store'])->name('master.fabrics.store');
    Route::put('/master/product-fabrics/{fabric}', [ProductFabricController::class, 'update'])->name('master.fabrics.update');
    Route::patch('/master/product-fabrics/{fabric}/toggle', [ProductFabricController::class, 'toggle'])->name('master.fabrics.toggle');
    Route::delete('/master/product-fabrics/{fabric}', [ProductFabricController::class, 'destroy'])->name('master.fabrics.destroy');

    Route::get('/master/product-fits', [ProductFitController::class, 'index'])->name('master.fits.index');
    Route::post('/master/product-fits', [ProductFitController::class, 'store'])->name('master.fits.store');
    Route::put('/master/product-fits/{fit}', [ProductFitController::class, 'update'])->name('master.fits.update');
    Route::patch('/master/product-fits/{fit}/toggle', [ProductFitController::class, 'toggle'])->name('master.fits.toggle');
    Route::delete('/master/product-fits/{fit}', [ProductFitController::class, 'destroy'])->name('master.fits.destroy');
});
