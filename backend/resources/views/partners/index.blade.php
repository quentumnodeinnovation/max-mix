@extends('layouts.app')

@section('title', 'All Partners')
@section('breadcrumb', 'Management / Partner')
@section('page_title', 'All Partners')

@section('sub_header')
    @php
        $hasFilters = request()->hasAny(['search', 'distributor_id', 'from_date', 'to_date']) &&
            ($search !== '' || $distributorId || $fromDate || $toDate);
    @endphp
    <section class="profile-sub-toolbar" aria-label="Partner Directory Toolbar">
        <div class="profile-toolbar-container">
            <div class="profile-toolbar-left">
                <h1 class="profile-toolbar-title">
                    @if ($tab === 'active')
                        Active Partners
                    @elseif ($tab === 'disabled')
                        Disabled Partners
                    @else
                        All Partners
                    @endif
                </h1>
            </div>

            <div class="profile-toolbar-right">
                <button
                    type="button"
                    class="btn btn-outline btn-sm filter-toggle-btn {{ $hasFilters ? 'is-active' : '' }}"
                    id="partnerFilterToggleBtn"
                    aria-expanded="{{ $hasFilters ? 'true' : 'false' }}"
                    aria-controls="partnerFilterDrawer"
                    title="Toggle Filter Options"
                    onclick="var d=document.getElementById('partnerFilterDrawer');var open=d.classList.toggle('is-open');this.classList.toggle('is-active',open);this.setAttribute('aria-expanded',open?'true':'false');"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters</span>
                    @if ($hasFilters)
                        <span class="filter-badge-dot"></span>
                    @endif
                    <svg class="filter-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Expandable Filter Drawer (matching Distributor Filter UI) -->
        <div class="filter-drawer {{ $hasFilters ? 'is-open' : '' }}" id="partnerFilterDrawer">
            <form method="GET" action="{{ route('partners.index') }}" class="filter-drawer-form">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="filter-fields-row" style="flex-wrap:wrap;gap:10px;">
                    <div class="filter-input-wrap" style="min-width:220px;flex:1;">
                        <svg class="filter-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input
                            type="search"
                            name="search"
                            list="partnerNameSuggestions"
                            class="form-control"
                            placeholder="Search partner name, ID, owner..."
                            value="{{ $search }}"
                            autocomplete="off"
                        >
                        <datalist id="partnerNameSuggestions">
                            @foreach ($partnerSuggestions as $ps)
                                <option value="{{ $ps->shop_name }}">{{ $ps->partner_code ?? '' }} • {{ $ps->owner_name }}</option>
                                @if ($ps->partner_code)
                                    <option value="{{ $ps->partner_code }}">{{ $ps->shop_name }}</option>
                                @endif
                            @endforeach
                        </datalist>
                    </div>

                    <select name="distributor_id" class="filter-select" style="min-width:170px;">
                        <option value="">All Distributors</option>
                        @foreach ($distributors as $dist)
                            <option value="{{ $dist->id }}" {{ (string) $distributorId === (string) $dist->id ? 'selected' : '' }}>
                                {{ $dist->name }} ({{ $dist->distributor_code }})
                            </option>
                        @endforeach
                    </select>

                    <div style="display:flex;align-items:center;gap:6px;">
                        <span style="font-size:11.5px;font-weight:700;color:#64748B;">From:</span>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control" style="height:36px;padding:4px 10px;border:1px solid #CBD5E1;border-radius:8px;font-size:12.5px;">
                    </div>

                    <div style="display:flex;align-items:center;gap:6px;">
                        <span style="font-size:11.5px;font-weight:700;color:#64748B;">To:</span>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control" style="height:36px;padding:4px 10px;border:1px solid #CBD5E1;border-radius:8px;font-size:12.5px;">
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Apply Filters</span>
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('partners.index', ['tab' => $tab]) }}" class="btn btn-outline btn-sm">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('content')
<div class="page-content">
    @if (session('success'))
        <div style="background:#DCFCE7;border:1px solid #86EFAC;color:#166534;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-weight:600;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Bordered Table View -->
    <div class="enterprise-table-card">
        <div class="table-wrap-bordered">
            <table class="enterprise-table">
                <thead>
                    <tr>
                        <th style="min-width:120px;">Partner ID</th>
                        <th style="min-width:210px;">Partner / Shop</th>
                        <th style="min-width:180px;">Distributor</th>
                        <th style="min-width:190px;">Contact &amp; Location</th>
                        <th style="min-width:110px;">Type</th>
                        <th style="text-align:center;min-width:80px;">Status</th>
                        <th style="text-align:right;min-width:210px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($partners as $partner)
                        @php
                            $isDisabled = in_array($partner->status, ['disabled', 'blocked'], true);
                        @endphp
                        <tr>
                            <td>
                                <span style="font-weight:800;color:#1D4ED8;">{{ $partner->partner_code ?? $partner->agent_code }}</span>
                                <div style="font-size:11px;color:#64748B;">Visit: {{ $partner->agent_code }}</div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0F172A;">{{ $partner->shop_name }}</div>
                                <div style="font-size:12px;color:#475569;">Owner: {{ $partner->owner_name }}</div>
                            </td>
                            <td>
                                @if ($partner->distributor)
                                    <div style="font-weight:700;color:#0F172A;">{{ $partner->distributor->name }}</div>
                                    <div style="font-size:11px;color:#64748B;">{{ $partner->distributor->distributor_code }}</div>
                                @else
                                    <span style="color:#94A3B8;">—</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:12.5px;color:#0F172A;">📞 {{ $partner->phone }}</div>
                                <div style="font-size:11.5px;color:#64748B;">{{ $partner->city }}{{ $partner->state ? ', ' . $partner->state : '' }}</div>
                            </td>
                            <td>
                                <span style="background:#EFF6FF;color:#1D4ED8;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700;">
                                    {{ $partner->partner_type ?? 'Partner' }}
                                </span>
                            </td>
                            <td style="text-align:center;">
                                @if ($isDisabled)
                                    <span title="Disabled / Blocked" style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;background:#FEE2E2;color:#DC2626;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"/>
                                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                        </svg>
                                    </span>
                                @else
                                    <span title="Active" style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;background:#DCFCE7;color:#16A34A;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                    </span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex;gap:6px;align-items:center;">
                                    <a href="{{ route('partners.show', $partner) }}" class="table-action-btn" title="View Details" aria-label="View Details"
                                       style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #BFDBFE;border-radius:8px;background:#EFF6FF;color:#1D4ED8;text-decoration:none;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('partners.edit', $partner) }}" class="table-action-btn" title="Edit Partner" aria-label="Edit Partner"
                                       style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #BBF7D0;border-radius:8px;background:#F0FDF4;color:#15803D;text-decoration:none;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('partners.toggle-block', $partner) }}" style="display:inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="{{ $isDisabled ? 'Activate Partner' : 'Block / Disable Partner' }}"
                                                aria-label="{{ $isDisabled ? 'Activate Partner' : 'Block / Disable Partner' }}"
                                                style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid {{ $isDisabled ? '#BBF7D0' : '#FECACA' }};border-radius:8px;background:{{ $isDisabled ? '#F0FDF4' : '#FEF2F2' }};color:{{ $isDisabled ? '#15803D' : '#DC2626' }};cursor:pointer;">
                                            @if ($isDisabled)
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                            @else
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="12" cy="12" r="10"/>
                                                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                                </svg>
                                            @endif
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:36px;color:#64748B;">
                                No partners found in this filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer-bar" style="padding:12px 16px;">
            <div class="table-footer-status">
                Showing <strong>{{ $partners->count() }}</strong> of <strong>{{ $partners->total() }}</strong> partners
            </div>
            <div>
                {{ $partners->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
