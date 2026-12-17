@php
    $currentUser = auth()->user();
    $bellPendingVisits = \App\Models\Agent::where('status', 'pending')->latest()->take(3)->get();
    $bellPendingCount = \App\Models\Agent::where('status', 'pending')->count();
    $bellRecentPartners = \App\Models\Agent::where('is_partner', true)->latest('partner_added_at')->take(3)->get();
    $bellNewFeedbacks = \App\Models\PartnerFeedback::with('agent:id,shop_name')->where('status', 'New')->latest()->take(3)->get();
    $bellTotalAlerts = $bellPendingCount + \App\Models\PartnerFeedback::where('status', 'New')->count();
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
                    <span style="position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#DC2626;color:#fff;font-size:10px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;border:2px solid #fff;">
                        {{ $bellTotalAlerts > 99 ? '99+' : $bellTotalAlerts }}
                    </span>
                @endif
            </button>

            <div id="bellNotifyDropdown" style="display:none;position:absolute;right:0;top:46px;width:330px;max-width:90vw;background:#fff;border:1px solid #E2E8F0;border-radius:14px;box-shadow:0 14px 34px rgba(15,23,42,0.14);z-index:1200;overflow:hidden;">
                <div style="padding:12px 14px;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;justify-content:space-between;background:#F8FAFC;">
                    <span style="font-weight:800;font-size:13px;color:#0F172A;">Notifications &amp; Reports</span>
                    <span style="font-size:11px;font-weight:700;color:#1D4ED8;background:#EFF6FF;padding:2px 8px;border-radius:999px;">{{ $bellTotalAlerts }} Active</span>
                </div>
                <div style="max-height:340px;overflow-y:auto;">
                    @if ($bellPendingCount > 0)
                        <div style="padding:8px 14px;font-size:10.5px;font-weight:800;color:#B45309;background:#FFFBEB;text-transform:uppercase;letter-spacing:0.5px;">
                            Pending Conflict Visits ({{ $bellPendingCount }})
                        </div>
                        @foreach ($bellPendingVisits as $pv)
                            <a href="{{ route('visits.index', ['tab' => 'pending']) }}" style="display:block;padding:10px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12.5px;font-weight:700;">🟡 {{ $pv->shop_name }}</div>
                                <div style="font-size:11px;color:#64748B;">{{ $pv->owner_name }} • {{ $pv->city ?? 'Area' }} • {{ $pv->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellNewFeedbacks->isNotEmpty())
                        <div style="padding:8px 14px;font-size:10.5px;font-weight:800;color:#15803D;background:#F0FDF4;text-transform:uppercase;letter-spacing:0.5px;">
                            New Partner Feedbacks
                        </div>
                        @foreach ($bellNewFeedbacks as $fb)
                            <a href="{{ route('partners.index') }}" style="display:block;padding:10px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12.5px;font-weight:700;">📝 {{ $fb->subject }}</div>
                                <div style="font-size:11px;color:#64748B;">{{ $fb->agent->shop_name ?? $fb->partner_code }} • {{ $fb->created_at?->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellRecentPartners->isNotEmpty())
                        <div style="padding:8px 14px;font-size:10.5px;font-weight:800;color:#1D4ED8;background:#EFF6FF;text-transform:uppercase;letter-spacing:0.5px;">
                            Recently Added Partners
                        </div>
                        @foreach ($bellRecentPartners as $rp)
                            <a href="{{ route('partners.show', $rp) }}" style="display:block;padding:10px 14px;border-bottom:1px solid #F1F5F9;text-decoration:none;color:#0F172A;">
                                <div style="font-size:12.5px;font-weight:700;">🤝 {{ $rp->shop_name }} ({{ $rp->partner_code ?? $rp->agent_code }})</div>
                                <div style="font-size:11px;color:#64748B;">{{ $rp->owner_name }} • {{ optional($rp->partner_added_at ?? $rp->created_at)->diffForHumans() }}</div>
                            </a>
                        @endforeach
                    @endif

                    @if ($bellPendingCount === 0 && $bellNewFeedbacks->isEmpty() && $bellRecentPartners->isEmpty())
                        <div style="padding:24px 14px;text-align:center;color:#64748B;font-size:12.5px;">
                            No new notifications or reports right now.
                        </div>
                    @endif
                </div>
                <div style="padding:10px 14px;border-top:1px solid #E2E8F0;background:#F8FAFC;display:flex;justify-content:space-between;gap:8px;">
                    <a href="{{ route('visits.index', ['tab' => 'pending']) }}" style="font-size:11.5px;font-weight:700;color:#1D4ED8;text-decoration:none;">Pending Visits &rarr;</a>
                    <a href="{{ route('partners.index') }}" style="font-size:11.5px;font-weight:700;color:#15803D;text-decoration:none;">All Partners &rarr;</a>
                </div>
            </div>
        </div>
        <script>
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
