<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DistributorStock;
use App\Models\PartnerOrder;
use App\Services\StockTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartnerOrderPublicController extends Controller
{
    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) >= 10) {
            return substr($digits, -10);
        }
        return $digits;
    }

    public function showApproval(Request $request, string $token): View
    {
        $order = PartnerOrder::with(['agent', 'distributor', 'items.clothingItem'])
            ->where('approval_token', $token)
            ->firstOrFail();

        $verified = $request->session()->get("partner_verified_approve_{$token}") === true;

        return view('partner_order.public_action', [
            'mode' => 'approve',
            'token' => $token,
            'order' => $order,
            'verified' => $verified,
        ]);
    }

    public function verifyApprovalPhone(Request $request, string $token): RedirectResponse
    {
        $order = PartnerOrder::with('agent')->where('approval_token', $token)->firstOrFail();
        $entered = $this->normalizePhone($request->input('phone'));
        $registered = $this->normalizePhone($order->agent?->phone);

        if ($entered === '' || strlen($entered) < 10 || $registered === '' || $entered !== $registered) {
            return back()->with('verify_error', 'Access Denied: Yeh link sirf registered partner mobile number par hi open hoga. Dusre number se open nahi hoga.');
        }

        $request->session()->put("partner_verified_approve_{$token}", true);

        return redirect()->route('partner-order.approve.show', $token);
    }

    public function submitApprovalAction(Request $request, string $token): RedirectResponse
    {
        if ($request->session()->get("partner_verified_approve_{$token}") !== true) {
            return redirect()->route('partner-order.approve.show', $token)
                ->with('verify_error', 'Please verify your registered partner mobile number first.');
        }

        $order = PartnerOrder::with(['items.clothingItem', 'distributor'])->where('approval_token', $token)->firstOrFail();

        if (strtolower((string) $order->status) !== 'pending') {
            return back()->with('action_error', 'This order has already been processed.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'reject') {
            $reason = trim((string) ($validated['reason'] ?? ''));
            if ($reason === '') {
                return back()->with('action_error', 'Reject karne ke liye reason dalna zaroori hai.');
            }

            $order->update([
                'status' => 'cancelled',
                'status_remark' => "Rejected by Partner: {$reason}",
                'partner_approval_status' => 'rejected',
                'partner_rejection_reason' => $reason,
            ]);

            return back()->with('action_success', 'Order has been rejected.');
        }

        try {
            DB::transaction(function () use ($order) {
                app(StockTransferService::class)->syncPartnerOrderStock(
                    $order,
                    (string) $order->status,
                    'approved',
                    $order->distributor
                );
                $order->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                    'partner_approval_status' => 'approved',
                    'partner_approved_at' => now(),
                ]);
            });
        } catch (\InvalidArgumentException $e) {
            return back()->with('action_error', $e->getMessage());
        }

        return back()->with('action_success', 'Order approved successfully! Distributor can now proceed with billing & dispatch.');
    }

    public function showDelivery(Request $request, string $token): View
    {
        $order = PartnerOrder::with(['agent', 'distributor', 'items.clothingItem'])
            ->where('delivery_token', $token)
            ->firstOrFail();

        $verified = $request->session()->get("partner_verified_delivery_{$token}") === true;

        return view('partner_order.public_action', [
            'mode' => 'delivery',
            'token' => $token,
            'order' => $order,
            'verified' => $verified,
        ]);
    }

    public function verifyDeliveryPhone(Request $request, string $token): RedirectResponse
    {
        $order = PartnerOrder::with('agent')->where('delivery_token', $token)->firstOrFail();
        $entered = $this->normalizePhone($request->input('phone'));
        $registered = $this->normalizePhone($order->agent?->phone);

        if ($entered === '' || strlen($entered) < 10 || $registered === '' || $entered !== $registered) {
            return back()->with('verify_error', 'Access Denied: Yeh delivery link sirf registered partner mobile number par hi open hoga. Dusre number se open nahi hoga.');
        }

        $request->session()->put("partner_verified_delivery_{$token}", true);

        return redirect()->route('partner-order.delivery.show', $token);
    }

    public function submitDeliveryAction(Request $request, string $token): RedirectResponse
    {
        if ($request->session()->get("partner_verified_delivery_{$token}") !== true) {
            return redirect()->route('partner-order.delivery.show', $token)
                ->with('verify_error', 'Please verify your registered partner mobile number first.');
        }

        $order = PartnerOrder::where('delivery_token', $token)->firstOrFail();
        $status = strtolower((string) $order->status);

        if (! in_array($status, ['dispatched', 'dispatch'], true)) {
            return back()->with('action_error', 'Delivery confirmation is only available for dispatched orders.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:accept,not_received'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'not_received') {
            $reason = trim((string) ($validated['reason'] ?? ''));
            if ($reason === '') {
                return back()->with('action_error', 'Not Received mark karne ke liye reason dalna zaroori hai.');
            }

            $order->update([
                'partner_delivery_status' => 'not_received',
                'partner_delivery_remark' => $reason,
                'status_remark' => "Partner Not Received: {$reason}",
            ]);

            return back()->with('action_success', 'Issue recorded. Distributor and Admin have been notified.');
        }

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'partner_delivery_status' => 'accepted',
            'partner_delivered_at' => now(),
        ]);

        return back()->with('action_success', 'Delivery confirmed! Order is now marked as Delivered.');
    }
}
