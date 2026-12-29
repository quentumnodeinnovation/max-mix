@php
    $currentUser = auth()->user();
@endphp

<aside class="sidebar" id="appSidebar" aria-label="Sidebar Navigation">
    <a href="{{ route('dashboard') }}" class="sidebar-brand" title="REDYON Enterprise Console" style="padding: 0 20px; height: 64px; display: flex; align-items: center;">
        <span class="brand-full" style="font-size: 22px; font-weight: 900; letter-spacing: 0.04em; color: #FFFFFF; line-height: 1; text-transform: lowercase;">redyon</span>
        <div class="brand-logo brand-mini" style="display: none;">R</div>
    </a>

    <nav class="sidebar-nav">
        <!-- 1. Dashboard -->
        <div class="nav-group">
            <div class="nav-group-label">Overview</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="9" rx="2"/>
                    <rect x="14" y="3" width="7" height="5" rx="2"/>
                    <rect x="14" y="12" width="7" height="9" rx="2"/>
                    <rect x="3" y="16" width="7" height="5" rx="2"/>
                </svg>
                <span class="nav-label">Dashboard</span>
            </a>
        </div>

        @if ($currentUser->isAdmin())
            <!-- Master Main Menu (right below Dashboard, above Distributor Management) -->
            <div class="nav-group">
                <div class="nav-group-label">Master</div>
                <div class="nav-item-dropdown {{ request()->routeIs('master.statuses.*') ? 'open' : '' }}" id="masterNavDropdown">
                    <button type="button" class="nav-dropdown-btn {{ request()->routeIs('master.statuses.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('masterNavDropdown')" aria-expanded="{{ request()->routeIs('master.statuses.*') ? 'true' : 'false' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <path d="M9 9h6"/>
                            <path d="M9 13h6"/>
                            <path d="M9 17h4"/>
                        </svg>
                        <span class="nav-label">Status Master</span>
                        <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                    <div class="nav-submenu-wrapper">
                        <div class="nav-submenu-content">
                            <div class="nav-submenu">
                                <a href="{{ route('master.statuses.index', ['module' => 'order']) }}" class="nav-sublink {{ request()->routeIs('master.statuses.*') && request('module', 'order') === 'order' ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#16A34A;"></span>
                                    <span class="nav-label">Order Statuses</span>
                                </a>
                                <a href="{{ route('master.statuses.index', ['module' => 'purchase']) }}" class="nav-sublink {{ request()->routeIs('master.statuses.*') && request('module') === 'purchase' ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#F59E0B;"></span>
                                    <span class="nav-label">Purchase Statuses</span>
                                </a>
                                <a href="{{ route('master.statuses.index', ['module' => 'exchange']) }}" class="nav-sublink {{ request()->routeIs('master.statuses.*') && request('module') === 'exchange' ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#7B1FA2;"></span>
                                    <span class="nav-label">Exchange Statuses</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product Master Main Menu -->
                <div class="nav-item-dropdown {{ request()->routeIs('master.categories.*') || request()->routeIs('master.styles.*') || request()->routeIs('master.fabrics.*') || request()->routeIs('master.fits.*') ? 'open' : '' }}" id="productMasterNavDropdown" style="margin-top:4px;">
                    <button type="button" class="nav-dropdown-btn {{ request()->routeIs('master.categories.*') || request()->routeIs('master.styles.*') || request()->routeIs('master.fabrics.*') || request()->routeIs('master.fits.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('productMasterNavDropdown')" aria-expanded="{{ request()->routeIs('master.categories.*') || request()->routeIs('master.styles.*') || request()->routeIs('master.fabrics.*') || request()->routeIs('master.fits.*') ? 'true' : 'false' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                            <line x1="12" y1="22.08" x2="12" y2="12"/>
                        </svg>
                        <span class="nav-label">Product Master</span>
                        <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                    <div class="nav-submenu-wrapper">
                        <div class="nav-submenu-content">
                            <div class="nav-submenu">
                                <a href="{{ route('master.categories.index') }}" class="nav-sublink {{ request()->routeIs('master.categories.*') ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#2563EB;"></span>
                                    <span class="nav-label">Category</span>
                                </a>
                                <a href="{{ route('master.styles.index') }}" class="nav-sublink {{ request()->routeIs('master.styles.*') ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#059669;"></span>
                                    <span class="nav-label">Style</span>
                                </a>
                                <a href="{{ route('master.fabrics.index') }}" class="nav-sublink {{ request()->routeIs('master.fabrics.*') ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#D97706;"></span>
                                    <span class="nav-label">Fabric</span>
                                </a>
                                <a href="{{ route('master.fits.index') }}" class="nav-sublink {{ request()->routeIs('master.fits.*') ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#7C3AED;"></span>
                                    <span class="nav-label">Fit</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 2. Distributor Management Main Menu (Dropdown) -->
        <div class="nav-group">
            <div class="nav-group-label">Distributor Management</div>
            <div class="nav-item-dropdown {{ request()->routeIs('users.*') ? 'open' : '' }}" id="userNavDropdown">
                <button type="button" class="nav-dropdown-btn {{ request()->routeIs('users.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('userNavDropdown')" aria-expanded="{{ request()->routeIs('users.*') ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span class="nav-label">Distributor Management</span>
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('users.index') }}" class="nav-sublink {{ request()->routeIs('users.index') || request()->routeIs('users.edit') ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">User List</span>
                            </a>
                            @if ($currentUser->isAdmin())
                                <a href="{{ route('users.create') }}" class="nav-sublink {{ request()->routeIs('users.create') ? 'active' : '' }}">
                                    <span class="sublink-dot"></span>
                                    <span class="nav-label">New User / Distributor</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Distributor Visits Menu (right below User Management) -->
            <div class="nav-item-dropdown {{ request()->routeIs('visits.*') ? 'open' : '' }}" id="visitNavDropdown" style="margin-top:6px;">
                <button type="button" class="nav-dropdown-btn {{ request()->routeIs('visits.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('visitNavDropdown')" aria-expanded="{{ request()->routeIs('visits.*') ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span class="nav-label">Distributor Visits</span>
                    @php
                        $pendingVisitsCount = \App\Models\Agent::where('status', 'pending')->count();
                    @endphp
                    @if ($pendingVisitsCount > 0)
                        <span class="nav-blink-dot" title="{{ $pendingVisitsCount }} pending visit(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('visits.index', ['tab' => 'pending']) }}" class="nav-sublink {{ request()->routeIs('visits.index') && request('tab', 'pending') === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending Visits</span>
                                @if ($pendingVisitsCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#D97706;margin-left:auto;">{{ $pendingVisitsCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('visits.index', ['tab' => 'approved']) }}" class="nav-sublink {{ request()->routeIs('visits.index') && request('tab') === 'approved' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Approved Visits</span>
                            </a>
                            <a href="{{ route('visits.index', ['tab' => 'all']) }}" class="nav-sublink {{ request()->routeIs('visits.index') && request('tab') === 'all' ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">All Visits</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- All Partners Main Menu -->
            <div class="nav-item-dropdown {{ request()->routeIs('partners.*') ? 'open' : '' }}" id="partnerNavDropdown" style="margin-top:6px;">
                <button type="button" class="nav-dropdown-btn {{ request()->routeIs('partners.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('partnerNavDropdown')" aria-expanded="{{ request()->routeIs('partners.*') ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span class="nav-label">Partner</span>
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('partners.index', ['tab' => 'all']) }}" class="nav-sublink {{ request()->routeIs('partners.index') && request('tab', 'all') === 'all' ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">All Partners</span>
                            </a>
                            <a href="{{ route('partners.index', ['tab' => 'active']) }}" class="nav-sublink {{ request()->routeIs('partners.index') && request('tab') === 'active' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Active Partners</span>
                            </a>
                            <a href="{{ route('partners.index', ['tab' => 'disabled']) }}" class="nav-sublink {{ request()->routeIs('partners.index') && request('tab') === 'disabled' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#DC2626;"></span>
                                <span class="nav-label">Disabled Partners</span>
                            </a>
                            <a href="{{ route('partners.reviews') }}" class="nav-sublink {{ request()->routeIs('partners.reviews') ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#7C3AED;"></span>
                                <span class="nav-label">Partner Reviews</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Orders Section (Purchase Status Submenus) -->
        @php
            $purCounts = \App\Models\DistributorPurchase::selectRaw('LOWER(status) as st, COUNT(*) as cnt')
                ->where(function ($q) {
                    $q->whereNull('order_type')->orWhere('order_type', '!=', 'forward');
                })
                ->groupBy('st')
                ->pluck('cnt', 'st');
            $purPendingCount = (int) ($purCounts['pending'] ?? 0);
            $purApprovedCount = (int) ($purCounts['approved'] ?? 0);
            $purDispatchedCount = (int) (($purCounts['dispatched'] ?? 0) + ($purCounts['dispatch'] ?? 0));
            $purDeliveredCount = (int) (($purCounts['delivered'] ?? 0) + ($purCounts['completed'] ?? 0));
            $purHoldCount = (int) ($purCounts['hold'] ?? 0);
            $purDelayedCount = (int) ($purCounts['delayed'] ?? 0);
            $purCancelledCount = (int) ($purCounts['cancelled'] ?? 0);
            $purTotalCount = (int) $purCounts->sum();

            $fwdCounts = \App\Models\DistributorPurchase::selectRaw('LOWER(status) as st, COUNT(*) as cnt')
                ->where('order_type', 'forward')
                ->groupBy('st')
                ->pluck('cnt', 'st');
            $fwdPendingCount = (int) ($fwdCounts['pending'] ?? 0);
            $fwdApprovedCount = (int) ($fwdCounts['approved'] ?? 0);
            $fwdDispatchedCount = (int) (($fwdCounts['dispatched'] ?? 0) + ($fwdCounts['dispatch'] ?? 0));
            $fwdDeliveredCount = (int) (($fwdCounts['delivered'] ?? 0) + ($fwdCounts['completed'] ?? 0));
            $fwdHoldCount = (int) ($fwdCounts['hold'] ?? 0);
            $fwdDelayedCount = (int) ($fwdCounts['delayed'] ?? 0);
            $fwdCancelledCount = (int) ($fwdCounts['cancelled'] ?? 0);
            $fwdTotalCount = (int) $fwdCounts->sum();

            $activePurStatus = strtolower((string) request('status', 'all'));
            $activePurType = strtolower((string) request('order_type', 'all'));
            $isPurRoute = request()->routeIs('purchases.*');
            $isFwdMenuActive = $isPurRoute && $activePurType === 'forward';
            $isMyOrdMenuActive = $isPurRoute && ! $isFwdMenuActive;
        @endphp
        <div class="nav-group">
            <div class="nav-group-label">Orders</div>
            <div class="nav-item-dropdown {{ $isMyOrdMenuActive ? 'open' : '' }}" id="myOrderNavDropdown">
                <button type="button" class="nav-dropdown-btn {{ $isMyOrdMenuActive ? 'active-parent' : '' }}" onclick="toggleNavDropdown('myOrderNavDropdown')" aria-expanded="{{ $isMyOrdMenuActive ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                    <span class="nav-label">My Orders</span>
                    @if ($purPendingCount > 0)
                        <span class="nav-blink-dot" title="{{ $purPendingCount }} pending order(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('purchases.index', ['status' => 'all', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'all' ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">All Orders</span>
                                @if ($purTotalCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#94A3B8;margin-left:auto;">{{ $purTotalCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'pending', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending</span>
                                @if ($purPendingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F59E0B;margin-left:auto;">{{ $purPendingCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'approved', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'approved' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#3B82F6;"></span>
                                <span class="nav-label">Approved</span>
                                @if ($purApprovedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#60A5FA;margin-left:auto;">{{ $purApprovedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'dispatched', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'dispatched' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#0EA5E9;"></span>
                                <span class="nav-label">Dispatched</span>
                                @if ($purDispatchedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#38BDF8;margin-left:auto;">{{ $purDispatchedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'delivered', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'delivered' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Delivered</span>
                                @if ($purDeliveredCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#4ADE80;margin-left:auto;">{{ $purDeliveredCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'hold', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'hold' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#D97706;"></span>
                                <span class="nav-label">Hold</span>
                                @if ($purHoldCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#FBBF24;margin-left:auto;">{{ $purHoldCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'delayed', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'delayed' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#EF4444;"></span>
                                <span class="nav-label">Delayed</span>
                                @if ($purDelayedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $purDelayedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'cancelled', 'order_type' => 'ready']) }}" class="nav-sublink {{ $isMyOrdMenuActive && $activePurStatus === 'cancelled' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#DC2626;"></span>
                                <span class="nav-label">Cancelled</span>
                                @if ($purCancelledCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $purCancelledCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Separate Main Menu: Forward Orders (Same Status Submenus) -->
            <div class="nav-item-dropdown {{ $isFwdMenuActive ? 'open' : '' }}" id="forwardOrderNavDropdown" style="margin-top:4px;">
                <button type="button" class="nav-dropdown-btn {{ $isFwdMenuActive ? 'active-parent' : '' }}" onclick="toggleNavDropdown('forwardOrderNavDropdown')" aria-expanded="{{ $isFwdMenuActive ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 15"/>
                    </svg>
                    <span class="nav-label">Forward Orders</span>
                    @if ($fwdPendingCount > 0)
                        <span class="nav-blink-dot" title="{{ $fwdPendingCount }} pending forward order(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('purchases.index', ['status' => 'all', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'all' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#D97706;"></span>
                                <span class="nav-label">All Orders</span>
                                @if ($fwdTotalCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#94A3B8;margin-left:auto;">{{ $fwdTotalCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'pending', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending</span>
                                @if ($fwdPendingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F59E0B;margin-left:auto;">{{ $fwdPendingCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'approved', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'approved' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#3B82F6;"></span>
                                <span class="nav-label">Approved</span>
                                @if ($fwdApprovedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#60A5FA;margin-left:auto;">{{ $fwdApprovedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'dispatched', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'dispatched' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#0EA5E9;"></span>
                                <span class="nav-label">Dispatched</span>
                                @if ($fwdDispatchedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#38BDF8;margin-left:auto;">{{ $fwdDispatchedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'delivered', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'delivered' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Delivered</span>
                                @if ($fwdDeliveredCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#4ADE80;margin-left:auto;">{{ $fwdDeliveredCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'hold', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'hold' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#D97706;"></span>
                                <span class="nav-label">Hold</span>
                                @if ($fwdHoldCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#FBBF24;margin-left:auto;">{{ $fwdHoldCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'delayed', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'delayed' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#EF4444;"></span>
                                <span class="nav-label">Delayed</span>
                                @if ($fwdDelayedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $fwdDelayedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'cancelled', 'order_type' => 'forward']) }}" class="nav-sublink {{ $isFwdMenuActive && $activePurStatus === 'cancelled' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#DC2626;"></span>
                                <span class="nav-label">Cancelled</span>
                                @if ($fwdCancelledCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $fwdCancelledCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Stock Management Group -->
        <div class="nav-group">
            <div class="nav-group-label">Stock Management</div>

            <!-- Product Dropdown Menu (New & List Submenus) -->
            <div class="nav-item-dropdown {{ request()->routeIs('inventory.*') ? 'open' : '' }}" id="productNavDropdown">
                <button type="button" class="nav-dropdown-btn {{ request()->routeIs('inventory.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('productNavDropdown')" aria-expanded="{{ request()->routeIs('inventory.*') ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                        <line x1="12" y1="22.08" x2="12" y2="12"/>
                    </svg>
                    <span class="nav-label">Product</span>
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('inventory.create') }}" class="nav-sublink {{ request()->routeIs('inventory.create') ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#2563EB;"></span>
                                <span class="nav-label">New Product</span>
                            </a>
                            <a href="{{ route('inventory.index') }}" class="nav-sublink {{ request()->routeIs('inventory.index') ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">Product List</span>
                            </a>
                            <a href="{{ route('inventory.distributor-stock') }}" class="nav-sublink {{ request()->routeIs('inventory.distributor-stock') ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">Distributor Stock</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Dropdown Menu -->
            @php
                $isOrderGroupRoute = request()->routeIs('orders.*');
                $activeOrdStatus = strtolower((string) request()->query('status', 'all'));
                $ordNotApprovedCount = \App\Models\PartnerOrder::whereIn('status', ['pending', 'hold', 'cancel_request'])->count();
                $ordCancelReqCount = \App\Models\PartnerOrder::where('status', 'cancel_request')->count();
            @endphp
            <div class="nav-item-dropdown {{ $isOrderGroupRoute ? 'open' : '' }}" id="orderNavDropdown" style="margin-top:6px;">
                <button type="button" class="nav-dropdown-btn {{ $isOrderGroupRoute ? 'active-parent' : '' }}" onclick="toggleNavDropdown('orderNavDropdown')" aria-expanded="{{ $isOrderGroupRoute ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                        <rect x="9" y="3" width="6" height="4" rx="1"/>
                        <path d="M9 12h6"/>
                        <path d="M9 16h4"/>
                    </svg>
                    <span class="nav-label">Distributor Sale</span>
                    @if ($ordNotApprovedCount > 0)
                        <span class="nav-blink-dot" title="{{ $ordNotApprovedCount }} pending / not approved order(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        @php
                            $ordStCounts = \App\Models\PartnerOrder::selectRaw('LOWER(status) as st, COUNT(*) as cnt')
                                ->groupBy('st')
                                ->pluck('cnt', 'st');
                            $ordPendCnt = (int) ($ordStCounts['pending'] ?? 0);
                            $ordApprCnt = (int) (($ordStCounts['approved'] ?? 0) + ($ordStCounts['confirmed'] ?? 0));
                            $ordHoldCnt = (int) ($ordStCounts['hold'] ?? 0);
                            $ordDispCnt = (int) (($ordStCounts['dispatched'] ?? 0) + ($ordStCounts['dispatch'] ?? 0));
                            $ordDelvCnt = (int) ($ordStCounts['delivered'] ?? 0);
                            $ordCancCnt = (int) ($ordStCounts['cancelled'] ?? 0);
                        @endphp
                        <div class="nav-submenu">
                            <a href="{{ route('orders.index', ['status' => 'all']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'all' ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">All Partner Orders</span>
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending</span>
                                @if ($ordPendCnt > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F59E0B;margin-left:auto;">{{ $ordPendCnt }}</span>
                                @endif
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'approved']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'approved' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#3B82F6;"></span>
                                <span class="nav-label">Approved</span>
                                @if ($ordApprCnt > 0)
                                    <span style="font-size:11px;font-weight:700;color:#60A5FA;margin-left:auto;">{{ $ordApprCnt }}</span>
                                @endif
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'hold']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'hold' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#D97706;"></span>
                                <span class="nav-label">Hold</span>
                                @if ($ordHoldCnt > 0)
                                    <span style="font-size:11px;font-weight:700;color:#FBBF24;margin-left:auto;">{{ $ordHoldCnt }}</span>
                                @endif
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'dispatched']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'dispatched' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#0EA5E9;"></span>
                                <span class="nav-label">Dispatched</span>
                                @if ($ordDispCnt > 0)
                                    <span style="font-size:11px;font-weight:700;color:#38BDF8;margin-left:auto;">{{ $ordDispCnt }}</span>
                                @endif
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'delivered']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'delivered' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Delivered</span>
                                @if ($ordDelvCnt > 0)
                                    <span style="font-size:11px;font-weight:700;color:#4ADE80;margin-left:auto;">{{ $ordDelvCnt }}</span>
                                @endif
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'cancelled']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'cancelled' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#DC2626;"></span>
                                <span class="nav-label">Cancelled</span>
                                @if ($ordCancCnt > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $ordCancCnt }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Separate Main Menu: Distributor Requests (Edit & Cancel Requests) -->
            @php
                $distEditReqPending = (int) \App\Models\OrderEditRequest::where('status', 'pending')->count();
                $distTotalReqPending = $distEditReqPending + $ordCancelReqCount;
                $isDistReqRoute = request()->routeIs('orders.edit-requests') || (request()->routeIs('orders.index') && $activeOrdStatus === 'cancel_request');
            @endphp
            <div class="nav-item-dropdown {{ $isDistReqRoute ? 'open' : '' }}" id="distReqNavDropdown" style="margin-top:4px;">
                <button type="button" class="nav-dropdown-btn {{ $isDistReqRoute ? 'active-parent' : '' }}" onclick="toggleNavDropdown('distReqNavDropdown')" aria-expanded="{{ $isDistReqRoute ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <line x1="9" y1="15" x2="15" y2="15"/>
                    </svg>
                    <span class="nav-label">Distributor Requests</span>
                    @if ($distTotalReqPending > 0)
                        <span class="nav-blink-dot" title="{{ $distTotalReqPending }} pending request(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('orders.edit-requests') }}" class="nav-sublink {{ request()->routeIs('orders.edit-requests') ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#2563EB;"></span>
                                <span class="nav-label">Edit Requests</span>
                                @if ($distEditReqPending > 0)
                                    <span style="font-size:11px;font-weight:700;color:#60A5FA;margin-left:auto;">{{ $distEditReqPending }}</span>
                                @endif
                            </a>
                            <a href="{{ route('orders.index', ['status' => 'cancel_request']) }}" class="nav-sublink {{ request()->routeIs('orders.index') && $activeOrdStatus === 'cancel_request' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#DC2626;"></span>
                                <span class="nav-label">Cancel Requests</span>
                                @if ($ordCancelReqCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $ordCancelReqCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Separate Main Menu: Distributor Stock -->
            <a href="{{ route('distributor-stock.index') }}" class="nav-link {{ request()->routeIs('distributor-stock.*') ? 'active' : '' }}" style="margin-top:4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                </svg>
                <span class="nav-label">Distributor Stock</span>
            </a>
        </div>

        <!-- 5. Stock Exchange Main Menu (Separate Section with Status Submenus) -->
        @php
            $exCounts = \App\Models\StockExchange::selectRaw('LOWER(status) as st, COUNT(*) as cnt')
                ->groupBy('st')
                ->pluck('cnt', 'st');
            $exPendingCount = (int) ($exCounts['pending'] ?? 0);
            $exOfferPricingCount = (int) \App\Models\StockExchangeOffer::where('status', 'pending')->count();
            $exDealPendingCount = (int) \App\Models\StockExchangeOffer::where('status', 'accepted')
                ->where(function ($q) {
                    $q->whereNull('order_status')
                        ->orWhereIn('order_status', ['pending', 'deal_done', 'awaiting_admin']);
                })->count();
            $exAvailableCount = (int) (($exCounts['approved'] ?? 0) + ($exCounts['available'] ?? 0));
            $exSalesCount = (int) (($exCounts['deal_done'] ?? 0) + ($exCounts['final'] ?? 0) + ($exCounts['dispatched'] ?? 0) + ($exCounts['requested'] ?? 0) + ($exCounts['delivered'] ?? 0) + ($exCounts['completed'] ?? 0) + ($exCounts['sold'] ?? 0));
            $activeExTab = strtolower((string) request('tab', 'all'));
            $activeOfferType = strtolower((string) request('type', 'pricing'));
            $isExRoute = request()->routeIs('exchanges.*');
            $isExOffersRoute = request()->routeIs('exchanges.offers');
            $isExReqMenuActive = (request()->routeIs('exchanges.index') && $activeExTab === 'pending')
                || ($isExOffersRoute && $activeOfferType === 'deal_pending');
            $isExMainMenuActive = $isExRoute && ! $isExReqMenuActive;
            $exTotalReqPending = $exPendingCount + $exDealPendingCount;
        @endphp
        <div class="nav-group">
            <div class="nav-group-label">Stock Exchange</div>
            <div class="nav-item-dropdown {{ $isExMainMenuActive ? 'open' : '' }}" id="exchangeNavDropdown">
                <button type="button" class="nav-dropdown-btn {{ $isExMainMenuActive ? 'active-parent' : '' }}" onclick="toggleNavDropdown('exchangeNavDropdown')" aria-expanded="{{ $isExMainMenuActive ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="17 1 21 5 17 9"/>
                        <path d="M3 11V9a4 4 0 0 1 4-4h14"/>
                        <polyline points="7 23 3 19 7 15"/>
                        <path d="M21 13v2a4 4 0 0 1-4 4H3"/>
                    </svg>
                    <span class="nav-label">Stock Exchange</span>
                    @if ($exOfferPricingCount > 0)
                        <span class="nav-blink-dot" title="{{ $exOfferPricingCount }} active offer(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('exchanges.offers', ['type' => 'pricing']) }}" class="nav-sublink {{ $isExOffersRoute && $activeOfferType === 'pricing' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#8B5CF6;"></span>
                                <span class="nav-label">Offer Pricing</span>
                                @if ($exOfferPricingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#A78BFA;margin-left:auto;">{{ $exOfferPricingCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('exchanges.index', ['tab' => 'available']) }}" class="nav-sublink {{ request()->routeIs('exchanges.index') && $activeExTab === 'available' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Exchange Available</span>
                                @if ($exAvailableCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#4ADE80;margin-left:auto;">{{ $exAvailableCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('exchanges.index', ['tab' => 'sales']) }}" class="nav-sublink {{ request()->routeIs('exchanges.index') && $activeExTab === 'sales' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#3B82F6;"></span>
                                <span class="nav-label">Exchange Sales</span>
                                @if ($exSalesCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#60A5FA;margin-left:auto;">{{ $exSalesCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Separate Main Menu: Exchange Requests (Pending Stock & Deal Pending) -->
            <div class="nav-item-dropdown {{ $isExReqMenuActive ? 'open' : '' }}" id="exchangeReqNavDropdown" style="margin-top:4px;">
                <button type="button" class="nav-dropdown-btn {{ $isExReqMenuActive ? 'active-parent' : '' }}" onclick="toggleNavDropdown('exchangeReqNavDropdown')" aria-expanded="{{ $isExReqMenuActive ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <polyline points="9 12 11 14 15 10"/>
                    </svg>
                    <span class="nav-label">Exchange Requests</span>
                    @if ($exTotalReqPending > 0)
                        <span class="nav-blink-dot" title="{{ $exTotalReqPending }} pending approval(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('exchanges.index', ['tab' => 'pending']) }}" class="nav-sublink {{ request()->routeIs('exchanges.index') && $activeExTab === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending Stock</span>
                                @if ($exPendingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F59E0B;margin-left:auto;">{{ $exPendingCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('exchanges.offers', ['type' => 'deal_pending']) }}" class="nav-sublink {{ $isExOffersRoute && $activeOfferType === 'deal_pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#0EA5E9;"></span>
                                <span class="nav-label">Deal Pending</span>
                                @if ($exDealPendingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#38BDF8;margin-left:auto;">{{ $exDealPendingCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($currentUser->isAdmin())
            <!-- 4. System & Plugins (with Banner submenu) -->
            <div class="nav-group">
                <div class="nav-group-label">System & Plugins</div>
                <div class="nav-item-dropdown {{ request()->routeIs('settings.*') ? 'open' : '' }}" id="settingsNavDropdown">
                    <button type="button" class="nav-dropdown-btn {{ request()->routeIs('settings.*') ? 'active-parent' : '' }}" onclick="toggleNavDropdown('settingsNavDropdown')" aria-expanded="{{ request()->routeIs('settings.*') ? 'true' : 'false' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                        <span class="nav-label">Settings</span>
                        <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                    <div class="nav-submenu-wrapper">
                        <div class="nav-submenu-content">
                            <div class="nav-submenu">
                                @php $activeSetSec = strtolower((string) request('section', 'google')); @endphp
                                <a href="{{ route('settings.index', ['section' => 'google']) }}" class="nav-sublink {{ request()->routeIs('settings.index') && $activeSetSec === 'google' ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#2563EB;"></span>
                                    <span class="nav-label">Google API</span>
                                </a>
                                <a href="{{ route('settings.index', ['section' => 'rules']) }}" class="nav-sublink {{ request()->routeIs('settings.index') && $activeSetSec === 'rules' ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#D97706;"></span>
                                    <span class="nav-label">Radius &amp; Rules</span>
                                </a>
                                <a href="{{ route('settings.banners.index') }}" class="nav-sublink {{ request()->routeIs('settings.banners.*') ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#16A34A;"></span>
                                    <span class="nav-label">Banner</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user-card">
            @if ($currentUser->avatarUrl())
                <img src="{{ $currentUser->avatarUrl() }}" alt="{{ $currentUser->name }}" class="avatar" style="object-fit:cover;width:34px;height:34px;border-radius:50%;">
            @else
                <div class="avatar">{{ $currentUser->initials() }}</div>
            @endif
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name">{{ $currentUser->name }}</div>
                <div class="sidebar-user-role">
                    {{ $currentUser->distributor_code ? $currentUser->distributor_code : $currentUser->role }}
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sidebar-logout-btn" title="Sign Out">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
