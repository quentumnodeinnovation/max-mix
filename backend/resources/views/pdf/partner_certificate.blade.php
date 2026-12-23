<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Partner Certificate - {{ $partnerCode }}</title>
    <style>
        @page { margin: 18px; }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
            color: #0F172A;
            background: #FFFFFF;
        }
        .outer-border {
            border: 5px solid #1E3A8A;
            padding: 8px;
            page-break-inside: avoid;
        }
        .inner-border {
            border: 2px solid #D4AF37;
            padding: 24px 36px 20px 36px;
            text-align: center;
            background: #FFFFFF;
        }
        .brand {
            font-size: 26px;
            font-weight: bold;
            letter-spacing: 5px;
            color: #1E3A8A;
            text-transform: lowercase;
            margin-bottom: 3px;
        }
        .brand-sub {
            font-size: 10px;
            letter-spacing: 2.5px;
            color: #64748B;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .divider-gold {
            width: 90px;
            height: 2px;
            background: #D4AF37;
            margin: 0 auto 16px auto;
        }
        .title {
            font-size: 28px;
            font-weight: bold;
            color: #0F172A;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0 0 6px 0;
        }
        .subtitle {
            font-size: 12.5px;
            color: #475569;
            margin-bottom: 14px;
        }
        .shop-name {
            font-size: 24px;
            font-weight: bold;
            color: #1E3A8A;
            margin: 4px 0 4px 0;
        }
        .owner-name {
            font-size: 13.5px;
            color: #334155;
            margin-bottom: 14px;
        }
        .statement {
            font-size: 12px;
            line-height: 1.55;
            color: #334155;
            max-width: 660px;
            margin: 0 auto 18px auto;
        }
        .badge {
            display: inline-block;
            background: #EFF6FF;
            border: 1.5px solid #2563EB;
            color: #1E3A8A;
            font-size: 14px;
            font-weight: bold;
            padding: 8px 22px;
            border-radius: 8px;
            letter-spacing: 1px;
            margin-bottom: 18px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .meta-table td {
            width: 33.33%;
            text-align: center;
            padding: 10px 8px 6px 8px;
            border-top: 1px solid #E2E8F0;
            vertical-align: top;
        }
        .meta-label {
            font-size: 9.5px;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .meta-value {
            font-size: 12px;
            font-weight: bold;
            color: #0F172A;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 9.5px;
            color: #94A3B8;
        }
    </style>
</head>
<body>
    <div class="outer-border">
        <div class="inner-border">
            <div class="brand">redyon</div>
            <div class="brand-sub">Official Partner Network</div>
            <div class="divider-gold"></div>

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
