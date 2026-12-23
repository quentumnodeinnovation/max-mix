@php
    $currentUser = auth()->user();
@endphp

<aside class="sidebar" id="appSidebar" aria-label="Sidebar Navigation">
    <a href="{{ route('dashboard') }}" class="sidebar-brand" title="REDYON Enterprise Console" style="padding: 0 20px; height: 64px;">
        <img src="{{ asset('images/redyon_logo_clean_white.png') }}" alt="REDYON" class="sidebar-brand-img brand-full" style="height: 32px; max-width: 190px; object-fit: contain; filter: drop-shadow(0 2px 8px rgba(0,0,0,0.4));">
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
                        <span class="nav-label">Master</span>
                        <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                    <div class="nav-submenu-wrapper">
                        <div class="nav-submenu-content">
                            <div class="nav-submenu">
                                <a href="{{ route('master.statuses.index', ['module' => 'all']) }}" class="nav-sublink {{ request()->routeIs('master.statuses.*') && request('module', 'all') === 'all' ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#0284C7;"></span>
                                    <span class="nav-label">All Statuses</span>
                                </a>
                                <a href="{{ route('master.statuses.index', ['module' => 'order']) }}" class="nav-sublink {{ request()->routeIs('master.statuses.*') && request('module') === 'order' ? 'active' : '' }}">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Orders Section (Purchase Status Submenus) -->
        @php
            $purCounts = \App\Models\DistributorPurchase::selectRaw('LOWER(status) as st, COUNT(*) as cnt')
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
            $activePurStatus = strtolower((string) request('status', 'all'));
            $isPurRoute = request()->routeIs('purchases.*');
        @endphp
        <div class="nav-group">
            <div class="nav-group-label">Orders</div>
            <div class="nav-item-dropdown {{ $isPurRoute ? 'open' : '' }}" id="myOrderNavDropdown">
                <button type="button" class="nav-dropdown-btn {{ $isPurRoute ? 'active-parent' : '' }}" onclick="toggleNavDropdown('myOrderNavDropdown')" aria-expanded="{{ $isPurRoute ? 'true' : 'false' }}">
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
                            <a href="{{ route('purchases.index', ['status' => 'all']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'all' ? 'active' : '' }}">
                                <span class="sublink-dot"></span>
                                <span class="nav-label">All Orders</span>
                                @if ($purTotalCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#94A3B8;margin-left:auto;">{{ $purTotalCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'pending']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending</span>
                                @if ($purPendingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F59E0B;margin-left:auto;">{{ $purPendingCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'approved']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'approved' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#3B82F6;"></span>
                                <span class="nav-label">Approved</span>
                                @if ($purApprovedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#60A5FA;margin-left:auto;">{{ $purApprovedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'dispatched']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'dispatched' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#0EA5E9;"></span>
                                <span class="nav-label">Dispatched</span>
                                @if ($purDispatchedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#38BDF8;margin-left:auto;">{{ $purDispatchedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'delivered']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'delivered' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Delivered</span>
                                @if ($purDeliveredCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#4ADE80;margin-left:auto;">{{ $purDeliveredCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'hold']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'hold' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#D97706;"></span>
                                <span class="nav-label">Hold</span>
                                @if ($purHoldCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#FBBF24;margin-left:auto;">{{ $purHoldCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'delayed']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'delayed' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#EF4444;"></span>
                                <span class="nav-label">Delayed</span>
                                @if ($purDelayedCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F87171;margin-left:auto;">{{ $purDelayedCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('purchases.index', ['status' => 'cancelled']) }}" class="nav-sublink {{ request()->routeIs('purchases.index') && $activePurStatus === 'cancelled' ? 'active' : '' }}">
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
            @endphp
            <div class="nav-item-dropdown {{ $isOrderGroupRoute ? 'open' : '' }}" id="orderNavDropdown" style="margin-top:6px;">
                <button type="button" class="nav-dropdown-btn {{ $isOrderGroupRoute ? 'active-parent' : '' }}" onclick="toggleNavDropdown('orderNavDropdown')" aria-expanded="{{ $isOrderGroupRoute ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                        <rect x="9" y="3" width="6" height="4" rx="1"/>
                        <path d="M9 12h6"/>
                        <path d="M9 16h4"/>
                    </svg>
                    <span class="nav-label">Order</span>
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('orders.sales-list') }}" class="nav-sublink {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Distributor Sales List</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Stock Exchange Main Menu (Separate Section with Status Submenus) -->
        @php
            $exCounts = \App\Models\StockExchange::selectRaw('LOWER(status) as st, COUNT(*) as cnt')
                ->groupBy('st')
                ->pluck('cnt', 'st');
            $exPendingCount = (int) ($exCounts['pending'] ?? 0);
            $exAvailableCount = (int) ($exCounts['approved'] ?? 0);
            $exSalesCount = (int) (($exCounts['requested'] ?? 0) + ($exCounts['delivered'] ?? 0) + ($exCounts['completed'] ?? 0) + ($exCounts['sold'] ?? 0));
            $activeExTab = strtolower((string) request('tab', 'all'));
            $isExRoute = request()->routeIs('exchanges.*');
        @endphp
        <div class="nav-group">
            <div class="nav-group-label">Stock Exchange</div>
            <div class="nav-item-dropdown {{ $isExRoute ? 'open' : '' }}" id="exchangeNavDropdown">
                <button type="button" class="nav-dropdown-btn {{ $isExRoute ? 'active-parent' : '' }}" onclick="toggleNavDropdown('exchangeNavDropdown')" aria-expanded="{{ $isExRoute ? 'true' : 'false' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="17 1 21 5 17 9"/>
                        <path d="M3 11V9a4 4 0 0 1 4-4h14"/>
                        <polyline points="7 23 3 19 7 15"/>
                        <path d="M21 13v2a4 4 0 0 1-4 4H3"/>
                    </svg>
                    <span class="nav-label">Stock Exchange</span>
                    @if ($exPendingCount > 0)
                        <span class="nav-blink-dot" title="{{ $exPendingCount }} pending exchange(s)"></span>
                    @endif
                    <svg class="dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="nav-submenu-wrapper">
                    <div class="nav-submenu-content">
                        <div class="nav-submenu">
                            <a href="{{ route('exchanges.index', ['tab' => 'pending']) }}" class="nav-sublink {{ $isExRoute && $activeExTab === 'pending' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#F59E0B;"></span>
                                <span class="nav-label">Pending for Exchange</span>
                                @if ($exPendingCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#F59E0B;margin-left:auto;">{{ $exPendingCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('exchanges.index', ['tab' => 'available']) }}" class="nav-sublink {{ $isExRoute && $activeExTab === 'available' ? 'active' : '' }}">
                                <span class="sublink-dot" style="background:#16A34A;"></span>
                                <span class="nav-label">Exchange Available</span>
                                @if ($exAvailableCount > 0)
                                    <span style="font-size:11px;font-weight:700;color:#4ADE80;margin-left:auto;">{{ $exAvailableCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('exchanges.index', ['tab' => 'sales']) }}" class="nav-sublink {{ $isExRoute && $activeExTab === 'sales' ? 'active' : '' }}">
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
                                <a href="{{ route('settings.index') }}" class="nav-sublink {{ request()->routeIs('settings.index') ? 'active' : '' }}">
                                    <span class="sublink-dot"></span>
                                    <span class="nav-label">General Settings</span>
                                </a>
                                <a href="{{ route('settings.banners.index') }}" class="nav-sublink {{ request()->routeIs('settings.banners.*') ? 'active' : '' }}">
                                    <span class="sublink-dot" style="background:#2563EB;"></span>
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
