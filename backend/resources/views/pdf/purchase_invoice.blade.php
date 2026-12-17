<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order {{ $purchase->purchase_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11.5px;
            color: #0F172A;
            margin: 0;
            padding: 24px 28px;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #EA580C;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand-badge {
            display: inline-block;
            background: #FFF7ED;
            color: #EA580C;
            border: 1px solid #FED7AA;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .brand-name {
            font-size: 20px;
            font-weight: 700;
            color: #0F172A;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }
        .muted { color: #475569; font-size: 10.5px; }
        .inv-title {
            font-size: 20px;
            font-weight: 700;
            color: #EA580C;
            text-align: right;
            margin: 0 0 6px 0;
        }
        .inv-meta { text-align: right; font-size: 10.5px; color: #334155; }
        .status-pill {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: 700;
            background: #ECFDF5;
            color: #15803D;
            border: 1px solid #A7F3D0;
            margin-top: 4px;
        }
        .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .info-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 12px 14px;
            vertical-align: top;
        }
        .info-heading {
            font-size: 9.5px;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items-table th {
            background: #0F172A;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 8px 10px;
            text-align: left;
            border: 1px solid #0F172A;
        }
        .items-table td {
            padding: 8px 10px;
            border: 1px solid #E2E8F0;
            font-size: 11px;
            vertical-align: middle;
        }
        .items-table tr:nth-child(even) td { background: #F8FAFC; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totals-table { width: 100%; border-collapse: collapse; border: 1px solid #E2E8F0; }
        .totals-table td { padding: 7px 10px; border-bottom: 1px solid #E2E8F0; font-size: 11px; }
        .grand-row td {
            background: #FFF7ED;
            color: #C2410C;
            font-size: 13px;
            font-weight: 700;
            border-top: 2px solid #EA580C;
        }
    </style>
</head>
<body>
    @php $dist = $purchase->distributor; @endphp

    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: top; padding-bottom: 12px;">
                <div class="brand-badge">REDYON Factory Supply</div>
                <div class="brand-name">REDYON ENTERPRISE</div>
                <div class="muted">
                    Factory Purchase &amp; Stock Dispatch Division<br>
                    <strong>Document Type:</strong> Approved Distributor Purchase Order
                </div>
            </td>
            <td style="width: 42%; vertical-align: top; padding-bottom: 12px;">
                <div class="inv-title">PURCHASE ORDER</div>
                <div class="inv-meta">
                    <div><strong>PO No:</strong> {{ $purchase->purchase_number }}</div>
                    @if ($purchase->bill_number)
                        <div><strong>Bill No:</strong> {{ $purchase->bill_number }}</div>
                    @endif
                    <div><strong>Date:</strong> {{ $purchase->created_at?->format('d M Y, h:i A') }}</div>
                    <div><span class="status-pill">{{ strtoupper($purchase->status) }}</span></div>
                </div>
            </td>
        </tr>
    </table>

    <table class="info-grid">
        <tr>
            <td class="info-box" style="width: 56%;">
                <div class="info-heading">Distributor Details</div>
                <div style="font-size: 13px; font-weight: 700; color: #0F172A; margin-bottom: 3px;">
                    {{ $dist?->name ?? 'Distributor' }}
                </div>
                <div class="muted">
                    @if ($dist?->distributor_code)
                        <strong>Distributor ID:</strong> {{ $dist->distributor_code }}<br>
                    @endif
                    @if ($dist?->territory_name || $dist?->city || $dist?->state)
                        <strong>Territory:</strong> {{ collect([$dist?->territory_name, $dist?->city, $dist?->state])->filter()->implode(', ') }}<br>
                    @endif
                    @if ($dist?->phone)
                        <strong>Phone:</strong> {{ $dist->phone }}
                    @endif
                </div>
            </td>
            <td style="width: 4%;"></td>
            <td class="info-box" style="width: 40%;">
                <div class="info-heading">Purchase Summary</div>
                <div class="muted">
                    <div><strong>Total SKUs:</strong> {{ $purchase->items->count() }} Item(s)</div>
                    <div><strong>Total Pieces:</strong> {{ $purchase->total_items }} Pcs</div>
                    @if ($purchase->status_remark)
                        <div style="margin-top: 4px; color: #DC2626;"><strong>Remark:</strong> {{ $purchase->status_remark }}</div>
                    @endif
                    @if ($purchase->notes)
                        <div style="margin-top: 4px;"><strong>Notes:</strong> {{ $purchase->notes }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 11%;" class="text-center">Photo</th>
                <th style="width: 34%;">Product Description &amp; SKU</th>
                <th style="width: 18%;">Category / Size</th>
                <th style="width: 8%;" class="text-center">Qty</th>
                <th style="width: 12%;" class="text-right">Rate (₹)</th>
                <th style="width: 12%;" class="text-right">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $idx => $item)
                @php
                    $imgDataUri = null;
                    $rawImgPath = $item->clothingItem?->image_path;
                    if (is_string($rawImgPath) && $rawImgPath !== '') {
                        $cleanPath = ltrim($rawImgPath, '/');
                        $candidates = [
                            storage_path('app/public/' . $cleanPath),
                            public_path('storage/' . $cleanPath),
                            public_path($cleanPath),
                        ];
                        foreach ($candidates as $filePath) {
                            if (is_file($filePath) && is_readable($filePath)) {
                                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION) ?: 'jpeg');
                                if ($ext === 'jpg') $ext = 'jpeg';
                                $bytes = @file_get_contents($filePath);
                                if ($bytes !== false) {
                                    $imgDataUri = 'data:image/' . $ext . ';base64,' . base64_encode($bytes);
                                    break;
                                }
                            }
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        @if ($imgDataUri)
                            <img src="{{ $imgDataUri }}" alt="Item" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid #CBD5E1;">
                        @else
                            <div style="width: 42px; height: 42px; line-height: 42px; margin: 0 auto; background: #F1F5F9; border-radius: 6px; color: #94A3B8; font-size: 9px; text-align: center;">N/A</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $item->clothingItem?->name ?? 'Apparel Item' }}</strong><br>
                        <span class="muted">SKU: {{ $item->clothingItem?->sku ?? '—' }}</span>
                    </td>
                    <td>
                        {{ $item->clothingItem?->category ?? '—' }}<br>
                        <span class="muted">Size: {{ $item->clothingItem?->size ?? 'Free' }}</span>
                    </td>
                    <td class="text-center"><strong>{{ $item->quantity }}</strong></td>
                    <td class="text-right">₹{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right"><strong>₹{{ number_format($item->line_total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 54%;"></td>
            <td style="width: 46%;">
                <table class="totals-table">
                    <tr>
                        <td>Sub Total</td>
                        <td class="text-right"><strong>₹{{ number_format($purchase->subtotal_amount, 2) }}</strong></td>
                    </tr>
                    @if (($purchase->discount_amount ?? 0) > 0)
                        <tr>
                            <td style="color: #16A34A;">Discount</td>
                            <td class="text-right" style="color: #16A34A;"><strong>- ₹{{ number_format($purchase->discount_amount, 2) }}</strong></td>
                        </tr>
                    @endif
                    <tr>
                        <td>Shipping Charges</td>
                        <td class="text-right">
                            {{ ($purchase->shipping_charge ?? 0) > 0 ? '₹' . number_format($purchase->shipping_charge, 2) : 'FREE' }}
                        </td>
                    </tr>
                    <tr class="grand-row">
                        <td>Grand Total</td>
                        <td class="text-right">₹{{ number_format($purchase->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
