<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DistributorFieldController;
use App\Http\Controllers\Api\DistributorPurchaseController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StockExchangeController;
use App\Http\Controllers\Api\UserController;
use App\Models\AppSetting;
use App\Models\Banner;
use App\Models\StatusMaster;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'online',
        'service' => 'REDYON Clothing Distributor API',
        'version' => '2.0.0',
        'min_agent_distance_m' => AppSetting::getInt('agent_min_distance_m', 500),
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Dynamic Dashboard Banners
Route::get('/banners', function () {
    $banners = Banner::where('is_active', true)
        ->orderBy('sort_order')
        ->orderByDesc('id')
        ->get()
        ->map(fn (Banner $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'subtitle' => $b->subtitle,
            'cta_text' => $b->cta_text,
            'image_url' => $b->imageUrl(),
            'bg_color' => $b->bg_color ?? '#0F4C81',
            'sort_order' => $b->sort_order,
        ]);

    return response()->json([
        'banners' => $banners,
    ]);
});

// Status Master API (Order, Purchase, Exchange)
Route::get('/statuses', function () {
    $all = StatusMaster::where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get(['id', 'module', 'code', 'label', 'color', 'bg_color', 'icon', 'requires_remark', 'sort_order']);

    return response()->json([
        'success' => true,
        'grouped' => [
            'order' => $all->where('module', 'order')->values(),
            'purchase' => $all->where('module', 'purchase')->values(),
            'exchange' => $all->where('module', 'exchange')->values(),
        ],
        'data' => $all->values(),
    ]);
});

// Location & Pincode Lookup APIs
Route::get('/pincode/{pincode}', [\App\Http\Controllers\Web\UserController::class, 'lookupPincode']);
Route::get('/geocode', [\App\Http\Controllers\Web\UserController::class, 'geocodeLocation']);
Route::get('/places/search', [\App\Http\Controllers\Web\UserController::class, 'searchPlaces']);

// Authentication (Sanctum)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Distributor Field Dashboard
    Route::get('/distributor/summary', [DistributorFieldController::class, 'summary']);

    // Live Route Tracking
    Route::get('/tracking/sessions', [DistributorFieldController::class, 'trackingSessions']);
    Route::post('/tracking/start', [DistributorFieldController::class, 'startTracking']);
    Route::post('/tracking/{session}/point', [DistributorFieldController::class, 'addTrackingPoint']);
    Route::post('/tracking/{session}/stop', [DistributorFieldController::class, 'stopTracking']);

    // Shop / Agent Onboarding & Radius Conflict Discussion
    Route::get('/agents', [DistributorFieldController::class, 'agents']);
    Route::get('/become-family/visits', [DistributorFieldController::class, 'becomeFamilyVisits']);
    Route::get('/see-your-family/partners', [DistributorFieldController::class, 'seeYourFamilyPartners']);
    Route::get('/distributor/visits', [DistributorFieldController::class, 'visits']);
    Route::post('/distributor/visits', [DistributorFieldController::class, 'storeAgent']);
    Route::get('/agents/check-distance', [DistributorFieldController::class, 'checkDistance']);
    Route::get('/distributor/reverse-geocode', [DistributorFieldController::class, 'reverseGeocode']);
    Route::get('/distributor/places/search', [\App\Http\Controllers\Web\UserController::class, 'searchPlaces']);
    Route::get('/agents/reverse-geocode', [DistributorFieldController::class, 'reverseGeocode']);
    Route::post('/agents', [DistributorFieldController::class, 'storeAgent']);
    Route::get('/agents/{agent}', [DistributorFieldController::class, 'showAgent']);
    Route::put('/agents/{agent}', [DistributorFieldController::class, 'updateAgent']);
    Route::post('/agents/{agent}/toggle-block', [DistributorFieldController::class, 'toggleAgentBlock']);
    Route::post('/agents/{agent}/discussions', [DistributorFieldController::class, 'addDiscussion']);
    Route::post('/agents/{agent}/convert-partner', [DistributorFieldController::class, 'convertPartner']);
    Route::get('/partner-feedbacks', [DistributorFieldController::class, 'listPartnerFeedbacks']);
    Route::post('/partner-feedbacks', [DistributorFieldController::class, 'storePartnerFeedback']);

    // Clothing Catalog & Inventory ("Kiske Pass Kitna Mal Hai")
    Route::get('/clothing', [StockController::class, 'clothing']);
    Route::get('/stock/overview', [StockController::class, 'overview']);
    Route::post('/stock/transfer', [StockController::class, 'transferToAgent']);
    Route::post('/stock/agent-sale', [StockController::class, 'recordAgentSale']);
    Route::get('/distributor/orders', [StockController::class, 'listOrders']);
    Route::post('/distributor/orders', [StockController::class, 'createOrder']);
    Route::patch('/distributor/orders/{order}', [StockController::class, 'updateOrder']);
    Route::post('/distributor/orders/{order}/edit-request', [StockController::class, 'requestOrderEdit']);

    // Distributor Factory Purchases (To Admin)
    Route::get('/distributor/purchases', [DistributorPurchaseController::class, 'index']);
    Route::post('/distributor/purchases', [DistributorPurchaseController::class, 'store']);
    Route::put('/distributor/purchases/{purchase}', [DistributorPurchaseController::class, 'update']);
    Route::post('/distributor/purchases/{purchase}/edit-request', [DistributorPurchaseController::class, 'requestEdit']);

    // D2D Stock Exchanges
    Route::get('/distributor/exchanges', [StockExchangeController::class, 'index']);
    Route::post('/distributor/exchanges', [StockExchangeController::class, 'store']);
    Route::match(['put', 'patch'], '/distributor/exchanges/{exchange}', [StockExchangeController::class, 'update']);
    Route::post('/distributor/exchanges/{exchange}/request', [StockExchangeController::class, 'requestExchange']);
    Route::post('/distributor/exchanges/{exchange}/respond', [StockExchangeController::class, 'respond']);
    Route::post('/distributor/exchanges/{exchange}/status', [StockExchangeController::class, 'updateSaleStatus']);
    Route::delete('/distributor/exchanges/{exchange}', [StockExchangeController::class, 'cancel']);
    Route::post('/distributor/exchanges/{exchange}/offers', [StockExchangeController::class, 'submitOffer']);
    Route::post('/distributor/exchange-offers/{offer}/reply', [StockExchangeController::class, 'replyOffer']);
    Route::post('/distributor/exchange-offers/{offer}/address', [StockExchangeController::class, 'updateOfferOrderAddress']);
    Route::post('/distributor/exchange-offers/{offer}/order-status', [StockExchangeController::class, 'updateOfferOrderStatus']);

    // User & Distributor Management
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/distributors', [UserController::class, 'store']);
    Route::post('/users', [UserController::class, 'store']);
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus']);
});

// Direct PDF download link (supports Bearer token or ?token= for mobile browser)
Route::get('/distributor/orders/{order}/invoice-pdf', [StockController::class, 'downloadInvoicePdf']);
Route::get('/distributor/purchases/{purchase}/pdf', [DistributorPurchaseController::class, 'downloadPdf']);
Route::get('/distributor/partners/{agent}/certificate-pdf', [DistributorFieldController::class, 'downloadPartnerCertificatePdf']);
