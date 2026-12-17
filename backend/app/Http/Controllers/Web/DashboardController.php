<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\ClothingItem;
use App\Models\DistributorStock;
use App\Models\OrderEditRequest;
use App\Models\PartnerOrder;
use App\Models\PartnerOrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Core KPIs
        $totalRevenue = (float) PartnerOrder::where('status', '!=', 'cancelled')->sum('total_amount');
        $todayRevenue = (float) PartnerOrder::where('status', '!=', 'cancelled')
            ->whereDate('created_at', Carbon::today())
            ->sum('total_amount');
        $monthRevenue = (float) PartnerOrder::where('status', '!=', 'cancelled')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('total_amount');

        $totalOrders = PartnerOrder::count();
        $confirmedOrders = PartnerOrder::whereIn('status', ['pending', 'confirmed'])->count();
        $deliveredOrders = PartnerOrder::where('status', 'delivered')->count();
        $delayedOrders = PartnerOrder::where('status', 'delayed')->count();
        $cancelledOrders = PartnerOrder::where('status', 'cancelled')->count();

        $totalPartners = Agent::where('is_partner', true)->count();
        $pendingVisits = Agent::where('status', 'pending')->count();
        $pendingEditRequests = OrderEditRequest::where('status', 'pending')->count();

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
            'active_products' => $activeProducts,
            'total_stock_pcs' => $totalStockPcs,
            'total_distributors' => $totalDistributors,
            'active_distributors' => $activeDistributors,
        ];

        // 2. Last 14 Days Revenue & Order Count Trend
        $startDate = Carbon::today()->subDays(13);
        $dailyRows = PartnerOrder::selectRaw('DATE(created_at) as order_date, COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as revenue')
            ->where('created_at', '>=', $startDate)
            ->where('status', '!=', 'cancelled')
            ->groupBy('order_date')
            ->get()
            ->keyBy('order_date');

        $trendLabels = [];
        $trendRevenue = [];
        $trendOrders = [];
        for ($i = 0; $i < 14; $i++) {
            $d = $startDate->copy()->addDays($i);
            $key = $d->format('Y-m-d');
            $trendLabels[] = $d->format('d M');
            $trendRevenue[] = isset($dailyRows[$key]) ? round((float) $dailyRows[$key]->revenue, 2) : 0;
            $trendOrders[] = isset($dailyRows[$key]) ? (int) $dailyRows[$key]->order_count : 0;
        }

        // 3. Order Status Breakdown
        $statusBreakdown = [
            'Confirmed' => PartnerOrder::where('status', 'confirmed')->count(),
            'Pending' => PartnerOrder::where('status', 'pending')->count(),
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
            ->with(['clothingItem:id,name,sku,category,image_path', 'clothingItem.distributorStocks'])
            ->groupBy('clothing_item_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // 5. Top Performing Distributors (by revenue)
        $topDistributors = PartnerOrder::select(
            'distributor_id',
            DB::raw('COUNT(*) as orders_count'),
            DB::raw('SUM(total_items) as total_pcs'),
            DB::raw('SUM(total_amount) as total_sales')
        )
            ->where('status', '!=', 'cancelled')
            ->with('distributor:id,name,distributor_code,territory_name')
            ->groupBy('distributor_id')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // 6. Recent Partner Orders
        $recentOrders = PartnerOrder::with([
            'distributor:id,name,distributor_code',
            'agent:id,shop_name,partner_code,agent_code,city',
            'items',
        ])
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

        return view('dashboard.index', compact(
            'stats',
            'trendLabels',
            'trendRevenue',
            'trendOrders',
            'statusBreakdown',
            'topProducts',
            'topDistributors',
            'recentOrders',
            'recentEditRequests'
        ));
    }
}
