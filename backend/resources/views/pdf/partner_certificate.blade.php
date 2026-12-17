<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Partner Certificate - {{ $partnerCode }}</title>
    <style>
        @page { margin: 22px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
            color: #0F172A;
            background: #FFFFFF;
        }
        .outer-border {
            border: 6px solid #1E3A8A;
            padding: 10px;
            height: 685px;
            box-sizing: border-box;
        }
        .inner-border {
            border: 2px solid #93C5FD;
            padding: 28px 40px;
            height: 100%;
            box-sizing: border-box;
            text-align: center;
        }
        .brand {
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 5px;
            color: #1E3A8A;
            text-transform: lowercase;
            margin-bottom: 4px;
        }
        .brand-sub {
            font-size: 11px;
            letter-spacing: 2.5px;
            color: #64748B;
            text-transform: uppercase;
            margin-bottom: 24px;
        }
        .title {
            font-size: 32px;
            font-weight: bold;
            color: #0F172A;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0 0 8px 0;
        }
        .subtitle {
            font-size: 13px;
            color: #475569;
            margin-bottom: 24px;
        }
        .shop-name {
            font-size: 26px;
            font-weight: bold;
            color: #1E3A8A;
            margin: 8px 0 4px 0;
        }
        .owner-name {
            font-size: 15px;
            color: #334155;
            margin-bottom: 18px;
        }
        .statement {
            font-size: 13px;
            line-height: 1.6;
            color: #334155;
            max-width: 680px;
            margin: 0 auto 24px auto;
        }
        .badge {
            display: inline-block;
            background: #EFF6FF;
            border: 1.5px solid #2563EB;
            color: #1E3A8A;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 26px;
            border-radius: 8px;
            letter-spacing: 1px;
            margin-bottom: 26px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .meta-table td {
            width: 33.33%;
            text-align: center;
            padding: 10px 8px;
            border-top: 1px solid #E2E8F0;
            vertical-align: top;
        }
        .meta-label {
            font-size: 10px;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .meta-value {
            font-size: 12.5px;
            font-weight: bold;
            color: #0F172A;
        }
        .footer-note {
            margin-top: 22px;
            font-size: 10px;
            color: #94A3B8;
        }
    </style>
</head>
<body>
    <div class="outer-border">
        <div class="inner-border">
            <div class="brand">redyon</div>
            <div class="brand-sub">Official Partner Network</div>

            <h1 class="title">Certificate of Partnership</h1>
            <div class="subtitle">This certificate is proudly presented to</div>

            <div class="shop-name">{{ $agent->shop_name }}</div>
            <div class="owner-name">Proprietor / Contact: {{ $agent->owner_name }}</div>

            <div class="statement">
                In recognition of being onboarded as an authorized <strong>Redyon {{ $agent->partner_type ?? 'Partner' }}</strong>
                @if($agent->city || $agent->state)
                    in <strong>{{ trim(implode(', ', array_filter([$agent->city, $agent->state]))) }}</strong>
                @endif
                and meeting Redyon's verification standards.
            </div>

            <div class="badge">PARTNER ID: {{ $partnerCode }}</div>

            <table class="meta-table">
                <tr>
                    <td>
                        <div class="meta-label">Added On</div>
                        <div class="meta-value">{{ ($agent->partner_added_at ?? $agent->created_at)?->format('d M Y') ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="meta-label">Visit Code</div>
                        <div class="meta-value">{{ $agent->agent_code }}</div>
                    </td>
                    <td>
                        <div class="meta-label">Authorized By</div>
                        <div class="meta-value">{{ $agent->distributor?->name ?? 'Redyon Admin' }}</div>
                    </td>
                </tr>
            </table>

            <div class="footer-note">
                System-generated official certificate • Contact: {{ $agent->phone }}
                @if($agent->gst_number) • GSTIN: {{ $agent->gst_number }} @endif
            </div>
        </div>
    </div>
</body>
</html>
