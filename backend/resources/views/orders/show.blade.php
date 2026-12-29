@extends('layouts.app')

@section('title', 'View Order ' . $order->order_number)
@section('breadcrumb', 'Management / Orders / View')
@section('page_title', 'View Order ' . $order->order_number)

@section('sub_header')
    <section class="profile-sub-toolbar" aria-label="View Order Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">{{ $order->order_number }} &bull; {{ $order->agent?->shop_name ?? 'Partner' }}</h1>
            </div>
            <div class="profile-toolbar-right" style="display:flex;gap:8px;flex-wrap:wrap;">
                @php
                    $waDigits = preg_replace('/\D+/', '', (string) ($order->agent?->phone ?? ''));
                    $waPhone10 = strlen($waDigits) >= 10 ? substr($waDigits, -10) : $waDigits;
                    $ordSt = strtolower((string) $order->status);
                    $waUrl = null;
                    if ($waPhone10 !== '' && $ordSt === 'pending' && $order->approval_url) {
                        $waMsg = "Hello " . ($order->agent?->shop_name ?? 'Partner') . ",\nYour REDYON order {$order->order_number} ({$order->total_items} pcs, ₹" . number_format((float) $order->total_amount, 0) . ") is pending your approval.\nPlease open this link & verify your registered mobile number ({$waPhone10}) to Approve or Reject:\n{$order->approval_url}";
                        $waUrl = 'https://wa.me/91' . $waPhone10 . '?text=' . urlencode($waMsg);
                    } elseif ($waPhone10 !== '' && in_array($ordSt, ['dispatched', 'dispatch'], true) && $order->delivery_confirm_url) {
                        $waMsg = "Hello " . ($order->agent?->shop_name ?? 'Partner') . ",\nYour REDYON order {$order->order_number} ({$order->total_items} pcs, ₹" . number_format((float) $order->total_amount, 0) . ") has been dispatched!\nPlease open this link & verify your registered mobile number ({$waPhone10}) to confirm delivery:\n{$order->delivery_confirm_url}";
                        $waUrl = 'https://wa.me/91' . $waPhone10 . '?text=' . urlencode($waMsg);
                    }
                @endphp
                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#fff;font-weight:700;">
                        {{ $ordSt === 'pending' ? 'Send Approval on WhatsApp' : 'Send Delivery Link on WhatsApp' }}
                    </a>
                @endif
                <a href="{{ route('orders.invoice-pdf', $order) }}" class="btn btn-sm" style="background:#16A34A;color:#fff;font-weight:700;">Download Invoice PDF</a>
                <a href="{{ route('orders.edit', $order) }}" class="btn btn-primary btn-sm">Edit Order</a>
                <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">&larr; Back to Orders</a>
            </div>
        </div>
    </section>
@endsection

@section('content')
<div style="display:flex;flex-direction:column;gap:20px;">

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:18px;">
        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Order &amp; Partner Info</h2>
            <div style="font-size:13px;color:#334155;display:flex;flex-direction:column;gap:7px;">
                <div><strong>PO Number:</strong> {{ $order->order_number }}</div>
                <div><strong>Status:</strong> {{ strtoupper($order->status === 'confirmed' ? 'approved' : $order->status) }}</div>
                @if ($order->status_remark)
                    <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:6px 10px;border-radius:8px;font-size:12.5px;">
                        <strong>Status Remark:</strong> {{ $order->status_remark }}
                    </div>
                @endif
                <div><strong>Date:</strong> {{ $order->created_at?->format('d M Y, h:i A') }}</div>
                <div><strong>Partner Shop:</strong> {{ $order->agent?->shop_name ?? '—' }} ({{ $order->agent?->partner_code ?? $order->agent?->agent_code ?? '' }})</div>
                <div><strong>City / Phone:</strong> {{ $order->agent?->city ?? '—' }} &bull; {{ $order->agent?->phone ?? '—' }}</div>
                <div><strong>Distributor:</strong> {{ $order->distributor?->name ?? '—' }} ({{ $order->distributor?->distributor_code ?? '' }})</div>
                @if ($order->notes)
                    <div><strong>Notes:</strong> {{ $order->notes }}</div>
                @endif
            </div>
        </div>

        <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
            <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Amount Breakdown</h2>
            <div style="font-size:13.5px;color:#334155;display:flex;flex-direction:column;gap:7px;">
                <div><strong>Total Pieces:</strong> {{ $order->total_items }} pcs</div>
                <div><strong>Subtotal:</strong> ₹{{ number_format($order->subtotal_amount, 2) }}</div>
                <div><strong>Discount:</strong> - ₹{{ number_format($order->discount_amount, 2) }}</div>
                <div><strong>Shipping Charge:</strong> + ₹{{ number_format($order->shipping_charge, 2) }}</div>
                <div style="font-size:17px;font-weight:800;color:#1D4ED8;margin-top:6px;">Grand Total: ₹{{ number_format($order->total_amount, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Order Thumbnail & Gallery Photos -->
    <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0;">Order Thumbnail &amp; Photos</h2>
            <a href="{{ route('orders.edit', $order) }}" class="btn btn-outline btn-sm">Upload / Manage Photos</a>
        </div>
        @if (! $order->thumbnail_url && empty($order->gallery_urls))
            <div style="padding:18px;text-align:center;background:#F8FAFC;border-radius:10px;color:#64748B;font-size:13px;">
                No thumbnail or additional photos uploaded for this order yet.
            </div>
        @else
            <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-start;">
                @if ($order->thumbnail_url)
                    <div>
                        <div style="font-size:11px;font-weight:700;color:#475569;margin-bottom:4px;">Thumbnail</div>
                        <a href="{{ $order->thumbnail_url }}" target="_blank">
                            <img src="{{ $order->thumbnail_url }}" alt="Order Thumbnail" style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid #CBD5E1;">
                        </a>
                    </div>
                @endif
                @foreach ($order->gallery_urls as $idx => $url)
                    <div>
                        <div style="font-size:11px;font-weight:700;color:#475569;margin-bottom:4px;">Photo {{ $idx + 1 }}</div>
                        <a href="{{ $url }}" target="_blank">
                            <img src="{{ $url }}" alt="Order Photo {{ $idx + 1 }}" style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid #CBD5E1;">
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Order Items -->
    <div class="card" style="background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:18px;">
        <h2 style="font-size:15px;font-weight:700;color:#0F172A;margin:0 0 12px 0;">Order Items ({{ $order->items->count() }} SKUs)</h2>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:#F8FAFC;border-bottom:1px solid #E2E8F0;text-align:left;color:#475569;">
                        <th style="padding:10px;">Photo</th>
                        <th style="padding:10px;">SKU</th>
                        <th style="padding:10px;">Product</th>
                        <th style="padding:10px;">Unit Price</th>
                        <th style="padding:10px;">Quantity</th>
                        <th style="padding:10px;text-align:right;">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr style="border-bottom:1px solid #F1F5F9;">
                            <td style="padding:10px;">
                                @if ($item->clothingItem?->image_url)
                                    <img src="{{ $item->clothingItem->image_url }}" alt="Thumb" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #E2E8F0;">
                                @else
                                    <div style="width:44px;height:44px;border-radius:8px;background:#F1F5F9;display:flex;align-items:center;justify-content:center;font-size:10px;color:#94A3B8;">N/A</div>
                                @endif
                            </td>
                            <td style="padding:10px;font-weight:600;">{{ $item->clothingItem?->sku ?? '—' }}</td>
                            <td style="padding:10px;">
                                {{ $item->clothingItem?->name ?? 'Product' }}
                                <div style="font-size:11px;color:#64748B;">
                                    {{ $item->clothingItem?->size ?? '' }} {{ $item->clothingItem?->color ? '• ' . $item->clothingItem->color : '' }}
                                </div>
                            </td>
                            <td style="padding:10px;">₹{{ number_format($item->unit_price, 2) }}</td>
                            <td style="padding:10px;">{{ $item->quantity }} pcs</td>
                            <td style="padding:10px;text-align:right;font-weight:700;">₹{{ number_format($item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
