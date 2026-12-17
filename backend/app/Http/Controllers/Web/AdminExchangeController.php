<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\StockExchange;
use App\Services\StockExchangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class AdminExchangeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $tab = strtolower(trim((string) $request->query('tab', 'all')));
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $search = trim((string) $request->query('search', ''));
        $distributorId = (int) $request->query('distributor_id', 0);
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $query = StockExchange::with([
            'owner:id,name,distributor_code,city,phone',
            'requester:id,name,distributor_code,city,phone',
            'clothingItem',
            'offeredClothingItem',
        ])->latest();

        $activeFilter = ($status !== 'all' && $status !== '') ? $status : $tab;
        if ($activeFilter === 'pending') {
            $query->where('status', 'pending');
        } elseif ($activeFilter === 'available' || $activeFilter === 'approved') {
            $query->where('status', 'approved');
        } elseif ($activeFilter === 'sales') {
            $query->whereIn('status', ['deal_done', 'final', 'dispatched', 'delivered', 'requested', 'completed', 'sold']);
        } elseif ($activeFilter !== 'all' && $activeFilter !== '') {
            $query->where('status', $activeFilter);
        }

        if ($distributorId > 0) {
            $query->where(function ($sub) use ($distributorId) {
                $sub->where('owner_distributor_id', $distributorId)
                    ->orWhere('requester_distributor_id', $distributorId);
            });
        }

        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('exchange_code', 'like', "%{$search}%")
                    ->orWhere('wanted_item_note', 'like', "%{$search}%")
                    ->orWhere('admin_remark', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%")->orWhere('distributor_code', 'like', "%{$search}%"))
                    ->orWhereHas('requester', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
            });
        }

        $exchanges = $query->paginate(20)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('exchanges._rows', ['exchanges' => $exchanges])->render(),
                'current_page' => $exchanges->currentPage(),
                'last_page' => $exchanges->lastPage(),
                'has_more' => $exchanges->hasMorePages(),
                'total' => $exchanges->total(),
            ]);
        }

        $stats = [
            'total' => StockExchange::count(),
            'pending' => StockExchange::where('status', 'pending')->count(),
            'available' => StockExchange::where('status', 'approved')->count(),
            'deal_done' => StockExchange::whereIn('status', ['deal_done', 'requested'])->count(),
            'final' => StockExchange::where('status', 'final')->count(),
            'dispatched' => StockExchange::where('status', 'dispatched')->count(),
            'delivered' => StockExchange::whereIn('status', ['delivered', 'completed', 'sold'])->count(),
        ];

        $selectedDistributor = $distributorId > 0
            ? \App\Models\User::select(['id', 'name', 'distributor_code'])->find($distributorId)
            : null;

        return view('exchanges.index', compact(
            'exchanges',
            'stats',
            'status',
            'tab',
            'search',
            'distributorId',
            'selectedDistributor',
            'fromDate',
            'toDate'
        ));
    }

    public function review(Request $request, StockExchange $exchange): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,deal_done,final,dispatched,delivered,hold,delayed,cancelled,rejected,requested,completed'],
            'admin_remark' => ['nullable', 'string', 'max:500', 'required_if:status,hold,delayed,cancelled,rejected'],
            'payment_details' => ['nullable', 'string', 'max:500'],
            'transport_details' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];

        try {
            if (in_array($newStatus, ['delivered', 'completed'], true)) {
                app(StockExchangeService::class)->transferInventoryOnDelivery($exchange, Auth::user());
                if (trim((string) ($validated['admin_remark'] ?? '')) !== '') {
                    $exchange->update(['admin_remark' => trim((string) $validated['admin_remark'])]);
                }
            } else {
                $update = [
                    'status' => $newStatus,
                    'admin_remark' => trim((string) ($validated['admin_remark'] ?? '')) ?: $exchange->admin_remark,
                ];
                if (! empty($validated['payment_details'])) {
                    $update['payment_details'] = trim((string) $validated['payment_details']);
                }
                if (! empty($validated['transport_details'])) {
                    $update['transport_details'] = trim((string) $validated['transport_details']);
                }
                if ($newStatus === 'dispatched' && ! $exchange->dispatched_at) {
                    $update['dispatched_at'] = now();
                }
                $exchange->update($update);
            }
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['exchange' => $e->getMessage()]);
        }

        return back()->with('success', "Exchange {$exchange->exchange_code} updated to " . strtoupper(str_replace('_', ' ', $newStatus)) . '.');
    }
}
