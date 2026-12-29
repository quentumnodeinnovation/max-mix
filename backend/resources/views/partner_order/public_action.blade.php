<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REDYON — {{ $mode === 'approve' ? 'Order Approval' : 'Delivery Confirmation' }}</title>
    <style>
        * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { margin: 0; background: #F1F5F9; color: #0F172A; padding: 16px; }
        .wrap { max-width: 520px; margin: 16px auto; }
        .card { background: #fff; border-radius: 18px; border: 1px solid #E2E8F0; box-shadow: 0 8px 24px rgba(15,23,42,.06); overflow: hidden; }
        .head { background: linear-gradient(135deg, #0F172A, #1E3A8A); color: #fff; padding: 18px 20px; }
        .head small { display: block; opacity: .8; font-size: 11px; letter-spacing: .8px; text-transform: uppercase; }
        .head h1 { margin: 4px 0 0; font-size: 19px; font-weight: 800; }
        .body { padding: 18px 20px; }
        .alert { padding: 12px 14px; border-radius: 12px; font-size: 13px; font-weight: 600; margin-bottom: 14px; }
        .alert-err { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
        .alert-ok { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }
        .label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; }
        .input { width: 100%; padding: 12px 14px; border: 1px solid #CBD5E1; border-radius: 12px; font-size: 15px; outline: none; }
        .input:focus { border-color: #1D4ED8; }
        .btn { width: 100%; padding: 13px 16px; border: none; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; }
        .btn-blue { background: #1D4ED8; color: #fff; }
        .btn-green { background: #16A34A; color: #fff; }
        .btn-red { background: #DC2626; color: #fff; }
        .row { display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid #F1F5F9; font-size: 13.5px; }
        .row:last-child { border-bottom: none; }
        .items { margin-top: 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 10px 12px; }
        .pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; background: #EFF6FF; color: #1D4ED8; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="head">
            <small>REDYON PARTNER PORTAL</small>
            <h1>{{ $mode === 'approve' ? 'Order Approval Request' : 'Delivery Confirmation' }}</h1>
        </div>
        <div class="body">
            @if(session('verify_error'))
                <div class="alert alert-err">{{ session('verify_error') }}</div>
            @endif
            @if(session('action_error'))
                <div class="alert alert-err">{{ session('action_error') }}</div>
            @endif
            @if(session('action_success'))
                <div class="alert alert-ok">{{ session('action_success') }}</div>
            @endif

            @if(!$verified)
                <p style="font-size:13.5px;color:#475569;margin-top:0;">
                    Security Check: Order <strong>{{ $order->order_number }}</strong> open karne ke liye apna <strong>Registered Partner Mobile Number</strong> enter karein. Dusre number par yeh link open nahi hoga.
                </p>
                <form method="POST" action="{{ $mode === 'approve' ? route('partner-order.approve.verify', $token) : route('partner-order.delivery.verify', $token) }}">
                    @csrf
                    <label class="label" for="phone">Registered Mobile Number (10 Digits)</label>
                    <input class="input" id="phone" name="phone" type="tel" maxlength="15" placeholder="e.g. 9876543210" required style="margin-bottom:12px;">
                    <button class="btn btn-blue" type="submit">Verify & Open Order</button>
                </form>
            @else
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <div>
                        <div style="font-size:16px;font-weight:800;">{{ $order->order_number }}</div>
                        <div style="font-size:12px;color:#64748B;">Shop: {{ $order->agent?->shop_name ?? 'Partner' }}</div>
                    </div>
                    <span class="pill">{{ strtoupper($order->status) }}</span>
                </div>

                <div class="row"><span>Distributor</span><strong>{{ $order->distributor?->name ?? 'Distributor' }}</strong></div>
                <div class="row"><span>Total Pieces</span><strong>{{ $order->total_items }} pcs</strong></div>
                <div class="row"><span>Grand Total</span><strong style="color:#1D4ED8;">₹{{ number_format((float) $order->total_amount, 2) }}</strong></div>

                <div class="items">
                    <div style="font-size:11.5px;font-weight:800;color:#64748B;margin-bottom:6px;">ORDER ITEMS</div>
                    @foreach($order->items as $li)
                        <div class="row">
                            <span>{{ $li->clothingItem?->name ?? 'Item' }} ({{ $li->quantity }} pcs)</span>
                            <strong>₹{{ number_format((float) $li->line_total, 0) }}</strong>
                        </div>
                    @endforeach
                </div>

                @if($mode === 'approve')
                    @if(strtolower((string) $order->status) === 'pending')
                        <div style="margin-top:16px;display:flex;flex-direction:column;gap:12px;">
                            <form method="POST" action="{{ route('partner-order.approve.action', $token) }}">
                                @csrf
                                <input type="hidden" name="action" value="approve">
                                <button class="btn btn-green" type="submit">Approve Order</button>
                            </form>

                            <form method="POST" action="{{ route('partner-order.approve.action', $token) }}" style="border-top:1px solid #E2E8F0;padding-top:12px;">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <label class="label" for="reject_reason">Reject Reason (Required to Reject)</label>
                                <textarea class="input" id="reject_reason" name="reason" rows="2" placeholder="Enter reason for rejecting this order..." required style="margin-bottom:8px;"></textarea>
                                <button class="btn btn-red" type="submit">Reject Order</button>
                            </form>
                        </div>
                    @else
                        <div class="alert alert-ok" style="margin-top:14px;">
                            Order status is currently <strong>{{ strtoupper($order->status) }}</strong>.
                            @if($order->partner_rejection_reason)
                                <br>Reason: {{ $order->partner_rejection_reason }}
                            @endif
                        </div>
                    @endif
                @else
                    @if(in_array(strtolower((string) $order->status), ['dispatched', 'dispatch'], true))
                        <div style="margin-top:16px;display:flex;flex-direction:column;gap:12px;">
                            <form method="POST" action="{{ route('partner-order.delivery.action', $token) }}">
                                @csrf
                                <input type="hidden" name="action" value="accept">
                                <button class="btn btn-green" type="submit">Accept / Goods Received</button>
                            </form>

                            <form method="POST" action="{{ route('partner-order.delivery.action', $token) }}" style="border-top:1px solid #E2E8F0;padding-top:12px;">
                                @csrf
                                <input type="hidden" name="action" value="not_received">
                                <label class="label" for="not_received_reason">Not Received / Issue Reason (Required)</label>
                                <textarea class="input" id="not_received_reason" name="reason" rows="2" placeholder="Enter issue or reason if goods not received..." required style="margin-bottom:8px;"></textarea>
                                <button class="btn btn-red" type="submit">Not Received</button>
                            </form>
                        </div>
                    @else
                        <div class="alert alert-ok" style="margin-top:14px;">
                            Delivery status: <strong>{{ strtoupper($order->status) }}</strong>.
                            @if($order->partner_delivery_remark)
                                <br>Note: {{ $order->partner_delivery_remark }}
                            @endif
                        </div>
                    @endif
                @endif
            @endif
        </div>
    </div>
</div>
</body>
</html>
