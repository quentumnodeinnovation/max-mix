<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\OrderEditRequest;
use App\Models\PartnerOrder;
use App\Models\PartnerOrderItem;
use App\Models\StockExchange;
use App\Models\StockExchangeOffer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $applyDateRange = function ($query, string $col = 'created_at') use ($fromDate, $toDate) {
            if ($fromDate !== '') {
                $query->whereDate($col, '>=', $fromDate);
            }
            if ($toDate !== '') {
                $query->whereDate($col, '<=', $toDate);
            }
            return $query;
        };

        // 1. Core KPIs
        $totalRevenue = (float) $applyDateRange(PartnerOrder::where('status', '!=', 'cancelled'))->sum('total_amount');
        $todayRevenue = (float) PartnerOrder::where('status', '!=', 'cancelled')
            ->whereDate('created_at', Carbon::today())
            ->sum('total_amount');
        $monthRevenue = (float) PartnerOrder::where('status', '!=', 'cancelled')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('total_amount');

        $totalOrders = $applyDateRange(PartnerOrder::query())->count();
        $confirmedOrders = $applyDateRange(PartnerOrder::whereIn('status', ['pending', 'confirmed', 'approved']))->count();
        $deliveredOrders = $applyDateRange(PartnerOrder::where('status', 'delivered'))->count();
        $delayedOrders = $applyDateRange(PartnerOrder::where('status', 'delayed'))->count();
        $cancelledOrders = $applyDateRange(PartnerOrder::where('status', 'cancelled'))->count();

        $totalPartners = $applyDateRange(Agent::where('is_partner', true))->count();
        $pendingVisits = Agent::where('status', 'pending')->count();
        $pendingEditRequests = OrderEditRequest::where('status', 'pending')->count();
        $pendingCancelRequests = PartnerOrder::where('status', 'cancel_request')->count();
        $pendingExStockCount = StockExchange::where('status', 'pending')->count();
        $pendingExDealCount = StockExchangeOffer::where('status', 'accepted')
            ->where(function ($q) {
                $q->whereNull('order_status')
                    ->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
            })->count();

        $activeProducts = ClothingItem::where('is_active', true)->count();
        $totalStockPcs = (int) DistributorStock::sum('quantity');
        $totalDistributors = User::where('role', 'distributor')->count();
        $activeDistributors = User::where('role', 'distributor')->where('is_active', true)->count();

        $stats = [
            'total_revenue' => $totalRevenue,
            'today_revenue' => $todayRevenue,
            'month_revenue' => $monthRevenue,
            'total_orders' => $totalOrders,
            'confirmed_orders' => $confirmedOrders,
            'delivered_orders' => $deliveredOrders,
            'delayed_orders' => $delayedOrders,
            'cancelled_orders' => $cancelledOrders,
            'total_partners' => $totalPartners,
            'pending_visits' => $pendingVisits,
            'pending_edit_requests' => $pendingEditRequests,
            'pending_cancel_requests' => $pendingCancelRequests,
            'pending_ex_stock' => $pendingExStockCount,
            'pending_ex_deals' => $pendingExDealCount,
            'active_products' => $activeProducts,
            'total_stock_pcs' => $totalStockPcs,
            'total_distributors' => $totalDistributors,
            'active_distributors' => $activeDistributors,
        ];

        // 2. Revenue & Order Count Trend (selected date range or last 14 days)
        $endDate = $toDate !== '' ? Carbon::parse($toDate)->startOfDay() : Carbon::today();
        $startDate = $fromDate !== '' ? Carbon::parse($fromDate)->startOfDay() : $endDate->copy()->subDays(13);
        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        $diffDays = min(90, $startDate->diffInDays($endDate));
        if ($startDate->diffInDays($endDate) > 90) {
            $startDate = $endDate->copy()->subDays(90);
        }

        $dailyRows = PartnerOrder::selectRaw('DATE(created_at) as order_date, COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as revenue')
            ->whereDate('created_at', '>=', $startDate->toDateString())
            ->whereDate('created_at', '<=', $endDate->toDateString())
            ->where('status', '!=', 'cancelled')
            ->groupBy('order_date')
            ->get()
            ->keyBy('order_date');

        $trendLabels = [];
        $trendRevenue = [];
        $trendOrders = [];
        for ($i = 0; $i <= $diffDays; $i++) {
            $d = $startDate->copy()->addDays($i);
            $key = $d->format('Y-m-d');
            $trendLabels[] = $d->format('d M');
            $trendRevenue[] = isset($dailyRows[$key]) ? round((float) $dailyRows[$key]->revenue, 2) : 0;
            $trendOrders[] = isset($dailyRows[$key]) ? (int) $dailyRows[$key]->order_count : 0;
        }

        // 3. Order Status Breakdown
        $statusBreakdown = [
            'Confirmed' => $applyDateRange(PartnerOrder::whereIn('status', ['confirmed', 'approved']))->count(),
            'Pending' => $applyDateRange(PartnerOrder::where('status', 'pending'))->count(),
            'Delivered' => $deliveredOrders,
            'Delayed' => $delayedOrders,
            'Cancelled' => $cancelledOrders,
        ];

        // 4. Top Selling Products (by quantity sold)
        $topProducts = PartnerOrderItem::select(
            'clothing_item_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(line_total) as total_sales')
        )
            ->when($fromDate !== '' || $toDate !== '', function ($q) use ($fromDate, $toDate) {
                $q->whereHas('order', function ($oq) use ($fromDate, $toDate) {
                    if ($fromDate !== '') $oq->whereDate('created_at', '>=', $fromDate);
                    if ($toDate !== '') $oq->whereDate('created_at', '<=', $toDate);
                    $oq->where('status', '!=', 'cancelled');
                });
            })
            ->with(['clothingItem:id,name,sku,category,image_path', 'clothingItem.distributorStocks'])
            ->groupBy('clothing_item_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // 5. Top Performing Distributors (by revenue)
        $topDistributors = $applyDateRange(PartnerOrder::select(
            'distributor_id',
            DB::raw('COUNT(*) as orders_count'),
            DB::raw('SUM(total_items) as total_pcs'),
            DB::raw('SUM(total_amount) as total_sales')
        )->where('status', '!=', 'cancelled'))
            ->with('distributor:id,name,distributor_code,territory_name')
            ->groupBy('distributor_id')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // 6. Recent Partner Orders
        $recentOrders = $applyDateRange(PartnerOrder::with([
            'distributor:id,name,distributor_code',
            'agent:id,shop_name,partner_code,agent_code,city',
            'items',
        ]))
            ->latest()
            ->limit(6)
            ->get();

        // 7. Recent Order Edit Requests
        $recentEditRequests = OrderEditRequest::with([
            'order:id,order_number,total_amount,status,agent_id',
            'order.agent:id,shop_name',
            'distributor:id,name,distributor_code',
        ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(6)
            ->get();

        // 7b. Latest 5 Pending Edit Requests & Latest 5 Pending Cancel Requests (for top Dashboard section)
        $pendingEditReqs = OrderEditRequest::with([
            'order:id,order_number,total_amount,status,agent_id',
            'order.agent:id,shop_name',
            'distributor:id,name,distributor_code',
        ])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        $pendingCancelReqs = PartnerOrder::with([
            'agent:id,shop_name,partner_code,agent_code',
            'distributor:id,name,distributor_code',
        ])
            ->where('status', 'cancel_request')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // 7c. Latest 5 Exchange Pending Stock & Latest 5 Exchange Deal Pending
        $pendingExStocks = StockExchange::with([
            'owner:id,name,distributor_code,city',
            'clothingItem:id,name,sku,wholesale_price',
        ])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        $pendingExDeals = StockExchangeOffer::with([
            'exchange:id,exchange_code',
            'clothingItem:id,name,sku',
            'owner:id,name,distributor_code',
            'buyer:id,name,distributor_code',
        ])
            ->where('status', 'accepted')
            ->where(function ($q) {
                $q->whereNull('order_status')
                    ->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
            })
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // 8. Distributor Map Data (Green dots + drawn coverage polygons + partners)
        $distributorMapData = User::where('role', 'distributor')
            ->with(['agents' => function ($q) {
                $q->where('is_partner', true)
                    ->select(['id', 'distributor_id', 'shop_name', 'owner_name', 'partner_code', 'agent_code', 'city', 'latitude', 'longitude']);
            }])
            ->select([
                'id',
                'name',
                'distributor_code',
                'territory_name',
                'city',
                'state',
                'latitude',
                'longitude',
                'radius_km',
                'coverage_polygon',
                'is_active',
            ])
            ->get()
            ->map(function (User $u) {
                $poly = $u->coverage_polygon;
                if (is_string($poly)) {
                    $poly = json_decode($poly, true);
                }

                $partners = $u->agents->map(function (Agent $a) {
                    return [
                        'id' => $a->id,
                        'shop_name' => $a->shop_name,
                        'owner_name' => $a->owner_name,
                        'partner_code' => $a->partner_code ?: $a->agent_code,
                        'city' => $a->city,
                        'latitude' => $a->latitude !== null ? (float) $a->latitude : null,
                        'longitude' => $a->longitude !== null ? (float) $a->longitude : null,
                        'show_url' => route('partners.show', $a),
                    ];
                })->values();

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'distributor_code' => $u->distributor_code,
                    'territory_name' => $u->territory_name,
                    'city' => $u->city,
                    'state' => $u->state,
                    'latitude' => $u->latitude !== null ? (float) $u->latitude : null,
                    'longitude' => $u->longitude !== null ? (float) $u->longitude : null,
                    'radius_km' => (float) $u->radius_km,
                    'coverage_polygon' => is_array($poly) ? $poly : [],
                    'is_active' => (bool) $u->is_active,
                    'edit_url' => route('users.edit', $u),
                    'partners' => $partners,
                ];
            })
            ->values();

        return view('dashboard.index', compact(
            'stats',
            'fromDate',
            'toDate',
            'trendLabels',
            'trendRevenue',
            'trendOrders',
            'statusBreakdown',
            'topProducts',
            'topDistributors',
            'recentOrders',
            'recentEditRequests',
            'pendingEditReqs',
            'pendingCancelReqs',
            'pendingExStocks',
            'pendingExDeals',
            'distributorMapData'
        ));
    }
}
