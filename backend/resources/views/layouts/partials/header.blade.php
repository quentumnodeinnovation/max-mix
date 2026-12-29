@php
    $currentUser = auth()->user();

    // All Admin Action-Required Pending Notifications (auto-disappear once acted on)
    $bellPendingReadyPO = \App\Models\DistributorPurchase::with('distributor:id,name')
        ->whereRaw('LOWER(status) = ?', ['pending'])
        ->where(function ($q) { $q->whereNull('order_type')->orWhere('order_type', '!=', 'forward'); })
        ->latest()->take(3)->get();
    $bellPendingReadyPOCnt = \App\Models\DistributorPurchase::whereRaw('LOWER(status) = ?', ['pending'])
        ->where(function ($q) { $q->whereNull('order_type')->orWhere('order_type', '!=', 'forward'); })
        ->count();

    $bellPendingFwdPO = \App\Models\DistributorPurchase::with('distributor:id,name')
        ->whereRaw('LOWER(status) = ?', ['pending'])
        ->where('order_type', 'forward')
        ->latest()->take(3)->get();
    $bellPendingFwdPOCnt = \App\Models\DistributorPurchase::whereRaw('LOWER(status) = ?', ['pending'])
        ->where('order_type', 'forward')
        ->count();

    $bellPendingEditReqs = \App\Models\OrderEditRequest::with(['order:id,order_number', 'distributor:id,name'])
        ->where('status', 'pending')->latest()->take(3)->get();
    $bellPendingEditReqCnt = \App\Models\OrderEditRequest::where('status', 'pending')->count();

    $bellPendingCancelReqs = \App\Models\PartnerOrder::with(['distributor:id,name', 'agent:id,shop_name'])
        ->where('status', 'cancel_request')->latest('updated_at')->take(3)->get();
    $bellPendingCancelReqCnt = \App\Models\PartnerOrder::where('status', 'cancel_request')->count();

    $bellPendingExStock = \App\Models\StockExchange::with('owner:id,name')
        ->where('status', 'pending')->latest()->take(3)->get();
    $bellPendingExStockCnt = \App\Models\StockExchange::where('status', 'pending')->count();

    $bellPendingExDeals = \App\Models\StockExchangeOffer::with(['exchange:id,exchange_code', 'buyer:id,name', 'owner:id,name'])
        ->where('status', 'accepted')
        ->where(function ($q) {
            $q->whereNull('order_status')->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
        })->latest('updated_at')->take(3)->get();
    $bellPendingExDealCnt = \App\Models\StockExchangeOffer::where('status', 'accepted')
        ->where(function ($q) {
            $q->whereNull('order_status')->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
        })->count();

    $bellPendingVisits = \App\Models\Agent::where('status', 'pending')->latest()->take(3)->get();
    $bellPendingCount = \App\Models\Agent::where('status', 'pending')->count();

    $bellNewFeedbacks = \App\Models\PartnerFeedback::with('agent:id,shop_name')->where('status', 'New')->latest()->take(3)->get();
    $bellNewFeedbackCnt = \App\Models\PartnerFeedback::where('status', 'New')->count();

    $bellTotalAlerts = $bellPendingReadyPOCnt
        + $bellPendingFwdPOCnt
        + $bellPendingEditReqCnt
        + $bellPendingCancelReqCnt
        + $bellPendingExStockCnt
        + $bellPendingExDealCnt
        + $bellPendingCount
        + $bellNewFeedbackCnt;
@endphp

<header class="top-header">
    <div class="header-left">
        <button type="button" class="icon-btn mobile-menu-btn" id="mobileMenuToggle" aria-label="Open menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <line x1="3.5" y1="6" x2="20.5" y2="6"/>
                <line x1="3.5" y1="12" x2="20.5" y2="12"/>
                <line x1="3.5" y1="18" x2="20.5" y2="18"/>
            </svg>
        </button>

        <button type="button" class="icon-btn desktop-collapse-btn" id="desktopSidebarToggle" title="Toggle sidebar" aria-label="Toggle sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <line x1="3.5" y1="6" x2="20.5" y2="6"/>
                <line x1="3.5" y1="12" x2="20.5" y2="12"/>
                <line x1="3.5" y1="18" x2="20.5" y2="18"/>
            </svg>
        </button>

        <div class="header-title-wrap">
            <div class="header-page-title">@yield('page_title', 'Dashboard')</div>
        </div>
    </div>

    <div class="header-right">
        <form action="{{ route('users.index') }}" method="GET" class="header-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="search" name="search" placeholder="Search user, distributor code, email..." value="{{ request('search') }}">
        </form>

        <!-- Notification Bell Dropdown -->
        <div class="user-menu-wrap" style="position:relative;">
            <button type="button" class="icon-btn" id="bellNotifyTrigger" title="Notifications & Reports" aria-label="Notifications"
                    style="position:relative;width:38px;height:38px;border-radius:10px;border:1px solid var(--border);background:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;"
                    onclick="var d=document.getElementById('bellNotifyDropdown');d.style.display=(d.style.display==='block'?'none':'block');">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                @if ($bellTotalAlerts > 0)
                    <span id="bellBadgeCount" style="position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#DC2626;color:#fff;font-size:10px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;border:2px solid #fff;">
                        {{ $bellTotalAlerts > 99 ? '99+' : $bellTotalAlerts }}
                    </span>
                @endif
            </button>

            <div id="bellNotifyDropdown" style="display:none;position:absolute;right:0;top:46px;width:350px;max-width:92vw;background:#fff;border:1px solid #CBD5E1;border-radius:2px;box-shadow:0 14px 34px rgba(15,23,42,0.16);z-index:1200;overflow:hidden;">
                <div style="padding:10px 14px;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:8px;background:#F8FAFC;">
                    <span style="font-weight:800;font-size:13px;color:#0F172A;">Pending Actions</span>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span id="bellActivePill" style="font-size:10.5px;font-weight:800;color:{{ $bellTotalAlerts > 0 ? '#B91C1C' : '#15803D' }};background:{{ $bellTotalAlerts > 0 ? '#FEF2F2' : '#ECFDF5' }};border:1px solid {{ $bellTotalAlerts > 0 ? '#FCA5A5' : '#86EFAC' }};padding:2px 7px;border-radius:2px;">
                            {{ $bellTotalAlerts }} Pending
                        </span>
                        @if ($bellTotalAlerts > 0)
                            <button type="button"
                                    id="bellMarkAllReadBtn"
                                    onclick="markAllBellNotificationsRead({{ $bellTotalAlerts }})"
                                    style="border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:2px;cursor:pointer;">
                                Mark all read
                            </button>
                        @endif
                    </div>
                </div>
                <div id="bellNotifyListWrap" style="max-height:390px;overflow-y:auto;">
                    @if ($bellPendingEditReqCnt > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#1D4ED8;background:#EFF6FF;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #DBEAFE;">
                            Order Edit Requests ({{ $bellPendingEditReqCnt }})
                        </div>
                        @foreach ($bellPendingEditReqs as $er)
                            <a href="{{ route('orders.edit-requests') }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $er->order?->order_number ?? ('REQ #' . $er->id) }} — Edit Request</div>
                                <div style="font-size:11px;color:#64748B;">{{ $er->distributor?->name ?? 'Distributor' }} • {{ $er->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingCancelReqCnt > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#B91C1C;background:#FEF2F2;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #FECACA;">
                            Order Cancel Requests ({{ $bellPendingCancelReqCnt }})
                        </div>
                        @foreach ($bellPendingCancelReqs as $cr)
                            <a href="{{ route('orders.index', ['status' => 'cancel_request']) }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $cr->order_number }} — Cancel Request</div>
                                <div style="font-size:11px;color:#64748B;">{{ $cr->distributor?->name ?? 'Distributor' }} • {{ $cr->agent?->shop_name ?? '' }} • {{ $cr->updated_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingExStockCnt > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#B45309;background:#FFFBEB;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #FDE68A;">
                            Exchange Pending Stock ({{ $bellPendingExStockCnt }})
                        </div>
                        @foreach ($bellPendingExStock as $es)
                            <a href="{{ route('exchanges.index', ['tab' => 'pending']) }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $es->exchange_code }} — Stock Approval</div>
                                <div style="font-size:11px;color:#64748B;">{{ $es->owner?->name ?? 'Distributor' }} • {{ $es->quantity }} pcs • {{ $es->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingExDealCnt > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#0369A1;background:#F0F9FF;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #BAE6FD;">
                            Exchange Deal Pending ({{ $bellPendingExDealCnt }})
                        </div>
                        @foreach ($bellPendingExDeals as $ed)
                            <a href="{{ route('exchanges.offers', ['type' => 'deal_pending']) }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $ed->exchange?->exchange_code ?? ('Offer #' . $ed->id) }} — Deal Approval</div>
                                <div style="font-size:11px;color:#64748B;">{{ $ed->owner?->name ?? 'D1' }} → {{ $ed->buyer?->name ?? 'D2' }} • {{ $ed->updated_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingReadyPOCnt > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#6D28D9;background:#F5F3FF;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #DDD6FE;">
                            Pending My Orders ({{ $bellPendingReadyPOCnt }})
                        </div>
                        @foreach ($bellPendingReadyPO as $po)
                            <a href="{{ route('purchases.index', ['status' => 'pending', 'order_type' => 'ready']) }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $po->purchase_number }} — Ready PO</div>
                                <div style="font-size:11px;color:#64748B;">{{ $po->distributor?->name ?? 'Distributor' }} • {{ $po->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingFwdPOCnt > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#B45309;background:#FFFBEB;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #FDE68A;">
                            Pending Forward Orders ({{ $bellPendingFwdPOCnt }})
                        </div>
                        @foreach ($bellPendingFwdPO as $fpo)
                            <a href="{{ route('purchases.index', ['status' => 'pending', 'order_type' => 'forward']) }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $fpo->purchase_number }} — Forward PO</div>
                                <div style="font-size:11px;color:#64748B;">{{ $fpo->distributor?->name ?? 'Distributor' }} • {{ $fpo->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingCount > 0)
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#B45309;background:#FFFBEB;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #FDE68A;">
                            Pending Conflict Visits ({{ $bellPendingCount }})
                        </div>
                        @foreach ($bellPendingVisits as $pv)
                            <a href="{{ route('visits.index', ['tab' => 'pending']) }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $pv->shop_name }}</div>
                                <div style="font-size:11px;color:#64748B;">{{ $pv->owner_name }} • {{ $pv->city ?? 'Area' }} • {{ $pv->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellNewFeedbacks->isNotEmpty())
                        <div style="padding:6px 14px;font-size:10px;font-weight:800;color:#15803D;background:#F0FDF4;text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid #BBF7D0;">
                            New Partner Feedbacks ({{ $bellNewFeedbackCnt }})
                        </div>
                        @foreach ($bellNewFeedbacks as $fb)
                            <a href="{{ route('partners.index') }}" style="display:block;padding:9px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12px;font-weight:700;">{{ $fb->subject }}</div>
                                <div style="font-size:11px;color:#64748B;">{{ $fb->agent->shop_name ?? $fb->partner_code }} • {{ $fb->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellTotalAlerts === 0)
                        <div style="padding:28px 14px;text-align:center;color:#15803D;font-size:12.5px;font-weight:700;">
                            All caught up! Koi pending action nahi hai.
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <script>
            (function() {
                var key = 'redyon_bell_read_count';
                var currentTotal = {{ (int) $bellTotalAlerts }};
                var savedRead = parseInt(localStorage.getItem(key) || '-1', 10);
                if (savedRead >= 0 && currentTotal <= savedRead && currentTotal > 0) {
                    var badge = document.getElementById('bellBadgeCount');
                    if (badge) badge.style.display = 'none';
                }
                if (currentTotal === 0) {
                    localStorage.removeItem(key);
                }
            })();

            function markAllBellNotificationsRead(totalCount) {
                try { localStorage.setItem('redyon_bell_read_count', String(totalCount)); } catch (_) {}
                var badge = document.getElementById('bellBadgeCount');
                if (badge) badge.style.display = 'none';
                var pill = document.getElementById('bellActivePill');
                if (pill) {
                    pill.textContent = '0 Unread';
                    pill.style.color = '#15803D';
                    pill.style.background = '#ECFDF5';
                    pill.style.borderColor = '#86EFAC';
                }
                var listWrap = document.getElementById('bellNotifyListWrap');
                if (listWrap) {
                    listWrap.innerHTML = '<div style="padding:26px 14px;text-align:center;color:#15803D;font-size:12.5px;font-weight:700;">All notifications marked as read.</div>';
                }
                var btn = document.getElementById('bellMarkAllReadBtn');
                if (btn) btn.style.display = 'none';
            }

            document.addEventListener('click', function(e) {
                var btn = document.getElementById('bellNotifyTrigger');
                var menu = document.getElementById('bellNotifyDropdown');
                if (btn && menu && !btn.contains(e.target) && !menu.contains(e.target)) {
                    menu.style.display = 'none';
                }
            });
        </script>

        <div class="user-menu-wrap">
            <button type="button" class="user-menu-trigger" id="userMenuTrigger">
                @if ($currentUser->avatarUrl())
                    <img src="{{ $currentUser->avatarUrl() }}" alt="{{ $currentUser->name }}" class="avatar" style="object-fit:cover;width:34px;height:34px;border-radius:50%;">
                @else
                    <div class="avatar">{{ $currentUser->initials() }}</div>
                @endif
                <div class="user-trigger-info">
                    <div class="user-trigger-name">{{ $currentUser->name }}</div>
                    <div class="user-trigger-role">{{ $currentUser->role }}</div>
                </div>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--text-muted);">
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </button>

            <div class="user-dropdown" id="userDropdown">
                <div class="dropdown-header">
                    <div style="font-weight:700;font-size:13px;">{{ $currentUser->name }}</div>
                    <div class="dropdown-header-email">{{ $currentUser->email }}</div>
                </div>

                <a href="{{ route('profile.edit') }}" class="dropdown-item">
                    <span>My Profile</span>
                </a>
                <a href="{{ route('users.index') }}" class="dropdown-item">
                    <span>User List</span>
                </a>
                @if ($currentUser->isAdmin())
                    <a href="{{ route('users.create') }}" class="dropdown-item">
                        <span>+ New User / Distributor</span>
                    </a>
                @endif

                <hr style="border:0;border-top:1px solid var(--border);margin:6px 0;">

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item danger">
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
