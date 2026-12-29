<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order {{ $purchase->purchase_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5px;
            color: #0F172A;
            margin: 0;
            padding: 22px 26px;
            line-height: 1.45;
            background: #FFFFFF;
        }
        .header-wrap {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0F172A;
            margin-bottom: 14px;
        }
        .brand-mark {
            font-size: 20px;
            font-weight: 700;
            color: #0F172A;
            letter-spacing: 1px;
            margin: 0 0 2px 0;
        }
        .brand-sub {
            font-size: 9.5px;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .doc-title {
            font-size: 17px;
            font-weight: 700;
            color: #0F172A;
            text-align: right;
            margin: 0 0 4px 0;
            letter-spacing: 0.4px;
        }
        .doc-meta {
            text-align: right;
            font-size: 10px;
            color: #334155;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            border: 1px solid #CBD5E1;
            margin-top: 4px;
            letter-spacing: 0.4px;
        }
        .type-badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            background: #F1F5F9;
            color: #334155;
            border: 1px solid #CBD5E1;
            margin-top: 4px;
            margin-right: 4px;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .info-card {
            border: 1px solid #CBD5E1;
            vertical-align: top;
            padding: 0;
        }
        .info-card-head {
            background: #F8FAFC;
            border-bottom: 1px solid #CBD5E1;
            padding: 5px 10px;
            font-size: 9px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .kv-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kv-table td {
            padding: 4px 10px;
            font-size: 9.8px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: top;
        }
        .kv-table tr:last-child td {
            border-bottom: none;
        }
        .kv-label {
            width: 88px;
            color: #64748B;
            font-weight: 700;
        }
        .kv-value {
            color: #0F172A;
            font-weight: 400;
        }
        .remark-box {
            border: 1px solid #FCA5A5;
            background: #FEF2F2;
            color: #991B1B;
            padding: 7px 10px;
            font-size: 9.8px;
            margin-bottom: 12px;
        }
        .notes-box {
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #334155;
            padding: 7px 10px;
            font-size: 9.5px;
            margin-bottom: 12px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            background: #F1F5F9;
            color: #0F172A;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 8px;
            border: 1px solid #94A3B8;
            text-align: left;
        }
        .items-table td {
            padding: 7px 8px;
            border: 1px solid #CBD5E1;
            font-size: 9.8px;
            vertical-align: middle;
        }
        .items-table tbody tr:nth-child(even) td {
            background: #FCFDFF;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #64748B; font-size: 8.8px; }
        .bd-item {
            margin-top: 3px;
            padding: 2px 5px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            font-size: 8.5px;
            color: #334155;
        }
        .totals-wrap {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #94A3B8;
        }
        .totals-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #CBD5E1;
            font-size: 10px;
        }
        .totals-table tr:last-child td {
            border-bottom: none;
        }
        .grand-row td {
            background: #0F172A;
            color: #FFFFFF;
            font-size: 11.5px;
            font-weight: 700;
            padding: 8px 10px;
        }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #E2E8F0;
            font-size: 8.5px;
            color: #64748B;
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    @php
        $dist = $purchase->distributor;
        $st = strtolower((string) $purchase->status);
        $stBg = match ($st) {
            'delivered', 'approved' => '#ECFDF5',
            'packing' => '#EEF2FF',
            'dispatched' => '#F0F9FF',
            'cancelled', 'delayed' => '#FEF2F2',
            'hold' => '#FFFBEB',
            default => '#FEF3C7',
        };
        $stFg = match ($st) {
            'delivered', 'approved' => '#15803D',
            'packing' => '#4338CA',
            'dispatched' => '#0369A1',
            'cancelled', 'delayed' => '#B91C1C',
            'hold' => '#B45309',
            default => '#B45309',
        };
        $rawAddrParts = collect([
            $dist?->shop_address,
            $dist?->city,
            $dist?->district,
            $dist?->state,
            $dist?->pincode,
        ])->filter()->flatMap(fn ($part) => array_map('trim', explode(',', (string) $part)))->filter();
        $seenAddr = [];
        $distFullAddr = $rawAddrParts->filter(function ($part) use (&$seenAddr) {
            $key = strtolower(preg_replace('/\s+/', ' ', $part));
            if ($key === '' || isset($seenAddr[$key])) return false;
            $seenAddr[$key] = true;
            return true;
        })->implode(', ');
        $shipAddr = $purchase->shipping_address ?: $distFullAddr;

        $rawNotes = (string) ($purchase->notes ?? '');
        $cleanNotes = $rawNotes;
        $comboBreakdowns = [];
        if ($rawNotes !== '' && str_contains($rawNotes, '[Combo & Size Breakdown]')) {
            $parts = explode('[Combo & Size Breakdown]', $rawNotes, 2);
            $cleanNotes = trim($parts[0] ?? '');
            foreach (preg_split('/\r\n|\r|\n/', trim($parts[1] ?? '')) as $ln) {
                $t = trim($ln);
                if (str_starts_with($t, '•')) {
                    $comboBreakdowns[] = trim(ltrim($t, '•'));
                }
            }
        }
        $orderTypeLabel = strtolower((string) ($purchase->order_type ?? 'ready')) === 'forward' ? 'Forward Order' : 'Ready Stock';
    @endphp

    <!-- Minimal Header -->
    <table class="header-wrap">
        <tr>
            <td style="width: 55%; vertical-align: top; padding-bottom: 10px;">
                <div class="brand-mark">redyon</div>
                <div class="brand-sub">Factory Supply &amp; Distribution</div>
                <div style="margin-top: 4px;">
                    <span class="type-badge">{{ $orderTypeLabel }}</span>
                    <span class="status-badge" style="background:{{ $stBg }};color:{{ $stFg }};border-color:{{ $stFg }};">{{ strtoupper($st) }}</span>
                </div>
            </td>
            <td style="width: 45%; vertical-align: top; padding-bottom: 10px;">
                <div class="doc-title">PURCHASE ORDER</div>
                <div class="doc-meta">
                    <div><strong>PO No:</strong> {{ $purchase->purchase_number }}</div>
                    @if ($purchase->bill_number)
                        <div><strong>Bill No:</strong> {{ $purchase->bill_number }}</div>
                    @endif
                    <div><strong>Order Date:</strong> {{ $purchase->created_at?->format('d M Y, h:i A') }}</div>
                    <div><strong>Total Qty:</strong> {{ $purchase->total_items }} pcs ({{ $purchase->items->count() }} SKUs)</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Ordered By & Dispatch Details -->
    <table class="info-grid">
        <tr>
            <td class="info-card" style="width: 49%;">
                <div class="info-card-head">Ordered By (Distributor)</div>
                <table class="kv-table">
                    <tr>
                        <td class="kv-label">Name</td>
                        <td class="kv-value">{{ $dist?->name ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Code</td>
                        <td class="kv-value">{{ $dist?->distributor_code ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Phone</td>
                        <td class="kv-value">{{ $dist?->phone ?? '—' }}</td>
                    </tr>
                    @if ($dist?->email)
                        <tr>
                            <td class="kv-label">Email</td>
                            <td class="kv-value">{{ $dist->email }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="kv-label">Address</td>
                        <td class="kv-value">{{ $distFullAddr ?: '—' }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 2%;"></td>
            <td class="info-card" style="width: 49%;">
                <div class="info-card-head">Shipping &amp; Dispatch Details</div>
                <table class="kv-table">
                    <tr>
                        <td class="kv-label">Courier</td>
                        <td class="kv-value">{{ $purchase->courier_name ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">LR / Track No.</td>
                        <td class="kv-value">{{ $purchase->lr_number ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Expected Date</td>
                        <td class="kv-value">{{ $purchase->expected_delivery_date?->format('d M Y') ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Shipping Fee</td>
                        <td class="kv-value"><strong>Rs. {{ number_format((float) ($purchase->shipping_charge ?? 0), 2) }}</strong></td>
                    </tr>
                    <tr>
                        <td class="kv-label">Ship Address</td>
                        <td class="kv-value">{{ $shipAddr ?: '—' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($purchase->status_remark)
        <div class="remark-box">
            <strong>Status Remark:</strong> {{ $purchase->status_remark }}
        </div>
    @endif

    @if ($cleanNotes !== '')
        <div class="notes-box">
            <strong>Notes:</strong> {{ $cleanNotes }}
        </div>
    @endif

    <!-- Items Table with Photo, Product, Qty, Rate & Total -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 11%;" class="text-center">Pic</th>
                <th style="width: 48%;">Product / SKU</th>
                <th style="width: 10%;" class="text-center">Qty</th>
                <th style="width: 13%;" class="text-right">Rate (Rs.)</th>
                <th style="width: 13%;" class="text-right">Total (Rs.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $idx => $item)
                @php
                    $ci = $item->clothingItem;
                    $imgDataUri = null;
                    $rawImgPath = $ci?->image_path;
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
                    $itemNameLower = strtolower(trim((string) ($ci?->name ?? '')));
                    $matchedBd = array_filter($comboBreakdowns, function ($ln) use ($itemNameLower) {
                        return $itemNameLower !== '' && str_starts_with(strtolower($ln), $itemNameLower . ' |');
                    });

                    // Format color cleanly: show tiny swatches for hex codes, text names otherwise
                    $rawColors = array_values(array_filter(array_map('trim', explode(',', (string) ($ci?->color ?? '')))));
                    $hexColors = [];
                    $textColors = [];
                    foreach ($rawColors as $cVal) {
                        if (preg_match('/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', $cVal)) {
                            $hexColors[] = $cVal;
                        } else {
                            $textColors[] = $cVal;
                        }
                    }
                    $cleanSize = trim((string) ($ci?->size ?? ''));
                @endphp
                <tr>
                    <td class="text-center" style="color:#64748B;">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        @if ($imgDataUri)
                            <img src="{{ $imgDataUri }}" alt="Pic" style="width: 42px; height: 42px; object-fit: cover; border: 1px solid #CBD5E1; display: inline-block;">
                        @else
                            <div style="width: 42px; height: 42px; line-height: 42px; margin: 0 auto; background: #F1F5F9; border: 1px solid #E2E8F0; color: #94A3B8; font-size: 8px; text-align: center;">No Pic</div>
                        @endif
                    </td>
                    <td>
                        <strong style="color:#0F172A; font-size: 10.2px;">{{ $ci?->name ?? 'Apparel Item' }}</strong><br>
                        <span class="muted">SKU: {{ $ci?->sku ?? '—' }}@if($ci?->category) &bull; {{ $ci->category }}@endif @if($cleanSize !== '') &bull; Size: {{ $cleanSize }}@endif</span>
                        @if (!empty($textColors) || !empty($hexColors))
                            <div style="margin-top: 3px; font-size: 8.6px; color: #475569;">
                                @if (!empty($textColors))
                                    <span>{{ implode(', ', $textColors) }}</span>
                                @endif
                                @foreach ($hexColors as $hx)
                                    <span style="display:inline-block;width:9px;height:9px;background:{{ $hx }};border:1px solid #94A3B8;vertical-align:middle;margin-right:3px;"></span>
                                @endforeach
                            </div>
                        @endif
                        @foreach ($matchedBd as $bdLine)
                            @php
                                $segs = array_values(array_filter(array_map('trim', explode('|', $bdLine))));
                                $detailText = count($segs) > 1 ? implode(' • ', array_slice($segs, 1)) : $bdLine;
                            @endphp
                            <div class="bd-item">{{ $detailText }}</div>
                        @endforeach
                    </td>
                    <td class="text-center"><strong>{{ $item->quantity }}</strong></td>
                    <td class="text-right">Rs. {{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-right"><strong>Rs. {{ number_format((float) $item->line_total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Financial Summary -->
    <table class="totals-wrap">
        <tr>
            <td style="width: 56%; vertical-align: bottom; padding-right: 14px;">
                <div style="font-size: 8.8px; color: #64748B;">
                    This is a computer-generated purchase order document.<br>
                    Generated on {{ now()->format('d M Y, h:i A') }}.
                </div>
            </td>
            <td style="width: 44%; vertical-align: top;">
                <table class="totals-table">
                    <tr>
                        <td style="color:#475569;">Sub Total</td>
                        <td class="text-right"><strong>Rs. {{ number_format((float) $purchase->subtotal_amount, 2) }}</strong></td>
                    </tr>
                    @if (($purchase->discount_amount ?? 0) > 0)
                        <tr>
                            <td style="color:#15803D;">Discount</td>
                            <td class="text-right" style="color:#15803D;"><strong>- Rs. {{ number_format((float) $purchase->discount_amount, 2) }}</strong></td>
                        </tr>
                    @endif
                    <tr>
                        <td style="color:#475569;">Shipping Charges</td>
                        <td class="text-right"><strong>Rs. {{ number_format((float) ($purchase->shipping_charge ?? 0), 2) }}</strong></td>
                    </tr>
                    <tr class="grand-row">
                        <td>Grand Total</td>
                        <td class="text-right">Rs. {{ number_format((float) $purchase->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
