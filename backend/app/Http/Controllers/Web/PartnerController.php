<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentDiscussion;
use App\Models\PartnerFeedback;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('distributor_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = User::where('role', 'distributor')
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('name', 'like', "%{$qTerm}%")
                            ->orWhere('distributor_code', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('name')
                ->limit(10)
                ->get(['id', 'name', 'distributor_code', 'city']);

            return response()->json(['items' => $items]);
        }

        if ($request->boolean('autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = Agent::where('is_partner', true)
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('shop_name', 'like', "%{$qTerm}%")
                            ->orWhere('owner_name', 'like', "%{$qTerm}%")
                            ->orWhere('partner_code', 'like', "%{$qTerm}%")
                            ->orWhere('agent_code', 'like', "%{$qTerm}%")
                            ->orWhere('phone', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%");
                    });
                })
                ->latest('partner_added_at')
                ->limit(10)
                ->get(['id', 'shop_name', 'owner_name', 'partner_code', 'phone', 'city']);

            return response()->json(['items' => $items]);
        }

        $tab = $request->get('tab', 'all'); // all | active | disabled
        $search = trim($request->get('search', ''));
        $distributorId = $request->get('distributor_id');
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');

        $baseQuery = Agent::with(['distributor', 'nearestConflictAgent'])
            ->where('is_partner', true);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('partner_code', 'like', "%{$search}%")
                    ->orWhere('agent_code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('distributor', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('distributor_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($distributorId) {
            $baseQuery->where('distributor_id', $distributorId);
        }

        if ($fromDate) {
            $baseQuery->whereRaw('DATE(COALESCE(partner_added_at, created_at)) >= ?', [$fromDate]);
        }

        if ($toDate) {
            $baseQuery->whereRaw('DATE(COALESCE(partner_added_at, created_at)) <= ?', [$toDate]);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->whereNotIn('status', ['disabled', 'blocked'])->count(),
            'disabled' => (clone $baseQuery)->whereIn('status', ['disabled', 'blocked'])->count(),
        ];

        $query = clone $baseQuery;
        if ($tab === 'active') {
            $query->whereNotIn('status', ['disabled', 'blocked']);
        } elseif ($tab === 'disabled') {
            $query->whereIn('status', ['disabled', 'blocked']);
        }

        $partners = $query->latest('partner_added_at')->latest()->paginate(20)->withQueryString();

        if ($request->boolean('load_more') || $request->ajax() || $request->wantsJson()) {
            $html = view('partners._rows', compact('partners'))->render();
            return response()->json([
                'html' => $html,
                'has_more' => $partners->hasMorePages(),
                'next_page' => $partners->currentPage() + 1,
                'total' => $partners->total(),
                'count' => $partners->count(),
            ]);
        }

        $distributors = User::where('role', 'distributor')->orderBy('name')->get(['id', 'name', 'distributor_code']);
        $partnerSuggestions = Agent::where('is_partner', true)
            ->orderBy('shop_name')
            ->get(['shop_name', 'owner_name', 'partner_code']);

        return view('partners.index', compact(
            'partners',
            'tab',
            'search',
            'distributorId',
            'fromDate',
            'toDate',
            'counts',
            'distributors',
            'partnerSuggestions'
        ));
    }

    public function show(Agent $partner): View
    {
        $partner->load(['distributor', 'nearestConflictAgent', 'discussions.user', 'stocks.clothingItem']);
        return view('partners.show', compact('partner'));
    }

    public function edit(Agent $partner): View
    {
        $partner->load(['distributor']);
        return view('partners.edit', compact('partner'));
    }

    public function update(Request $request, Agent $partner): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'address_line_2' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'gst_number' => ['nullable', 'string', 'max:50'],
            'pan_number' => ['nullable', 'string', 'max:50'],
            'partner_type' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'status' => ['required', 'in:approved,disabled'],
        ]);

        $partner->update($validated);

        return redirect()
            ->route('partners.index')
            ->with('success', "Partner {$partner->shop_name} updated successfully.");
    }

    public function toggleBlock(Agent $partner): RedirectResponse
    {
        $isCurrentlyDisabled = in_array($partner->status, ['disabled', 'blocked'], true);
        $newStatus = $isCurrentlyDisabled ? 'approved' : 'disabled';

        $partner->update(['status' => $newStatus]);

        AgentDiscussion::create([
            'agent_id' => $partner->id,
            'user_id' => auth()->id(),
            'is_system' => true,
            'message' => $newStatus === 'disabled'
                ? '⛔ Partner disabled / blocked by ' . (auth()->user()->name ?? 'Admin') . '.'
                : '✅ Partner re-activated by ' . (auth()->user()->name ?? 'Admin') . '.',
        ]);

        return redirect()
            ->back()
            ->with('success', $newStatus === 'disabled'
                ? "Partner {$partner->shop_name} disabled / blocked."
                : "Partner {$partner->shop_name} activated.");
    }

    public function destroy(Agent $partner): RedirectResponse
    {
        $name = $partner->shop_name;
        $partner->delete();

        return redirect()
            ->route('partners.index')
            ->with('success', "Partner {$name} deleted.");
    }

    public function reviews(Request $request): View|JsonResponse
    {
        if ($request->boolean('distributor_autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = User::where('role', 'distributor')
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('name', 'like', "%{$qTerm}%")
                            ->orWhere('distributor_code', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('name')
                ->limit(10)
                ->get(['id', 'name', 'distributor_code', 'city']);

            return response()->json(['items' => $items]);
        }

        if ($request->boolean('autocomplete')) {
            $qTerm = trim((string) $request->query('q', ''));
            $items = Agent::where('is_partner', true)
                ->when($qTerm !== '', function ($q) use ($qTerm) {
                    $q->where(function ($sub) use ($qTerm) {
                        $sub->where('shop_name', 'like', "%{$qTerm}%")
                            ->orWhere('owner_name', 'like', "%{$qTerm}%")
                            ->orWhere('partner_code', 'like', "%{$qTerm}%")
                            ->orWhere('phone', 'like', "%{$qTerm}%")
                            ->orWhere('city', 'like', "%{$qTerm}%");
                    });
                })
                ->orderBy('shop_name')
                ->limit(10)
                ->get(['id', 'shop_name', 'owner_name', 'partner_code', 'city']);

            return response()->json(['items' => $items]);
        }

        $search = trim((string) $request->get('search', ''));
        $status = trim((string) $request->get('status', 'all'));
        $distributorId = $request->get('distributor_id');
        $partnerId = $request->get('partner_id');
        $fromDate = trim((string) $request->get('from_date', ''));
        $toDate = trim((string) $request->get('to_date', ''));

        $query = PartnerFeedback::with([
            'agent:id,shop_name,owner_name,partner_code,agent_code,city,phone',
            'distributor:id,name,distributor_code,city',
        ])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('review', 'like', "%{$search}%")
                    ->orWhere('partner_code', 'like', "%{$search}%")
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('shop_name', 'like', "%{$search}%")
                            ->orWhere('owner_name', 'like', "%{$search}%")
                            ->orWhere('partner_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('distributor', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%")
                            ->orWhere('distributor_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($partnerId) {
            $query->where('agent_id', $partnerId);
        }

        if ($distributorId) {
            $query->where('distributor_id', $distributorId);
        }

        if ($fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $reviews = $query->paginate(20)->withQueryString();
        $totalCount = PartnerFeedback::count();
        $newCount = PartnerFeedback::where('status', 'New')->count();

        $selectedPartner = $partnerId ? Agent::find($partnerId, ['id', 'shop_name', 'partner_code']) : null;
        $selectedDistributor = $distributorId ? User::find($distributorId, ['id', 'name', 'distributor_code']) : null;

        return view('partners.reviews', compact(
            'reviews',
            'search',
            'status',
            'distributorId',
            'partnerId',
            'fromDate',
            'toDate',
            'selectedPartner',
            'selectedDistributor',
            'totalCount',
            'newCount'
        ));
    }

    public function replyReview(Request $request, PartnerFeedback $feedback): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:New,Reviewed,Resolved'],
            'admin_reply' => ['nullable', 'string', 'max:1000'],
        ]);

        $replyText = trim((string) ($validated['admin_reply'] ?? ''));

        $feedback->update([
            'status' => $validated['status'],
            'admin_reply' => $replyText !== '' ? $replyText : $feedback->admin_reply,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Reply saved & synced with mobile app.',
                'status' => $feedback->status,
                'admin_reply' => $feedback->admin_reply,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Partner review updated.');
    }
}
