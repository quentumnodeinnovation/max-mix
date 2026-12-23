@forelse ($users as $user)
    <tr class="user-table-row" data-user-id="{{ $user->id }}">
        <td>
            <div class="user-cell-profile">
                @if ($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="avatar avatar-md" style="object-fit:cover;">
                @else
                    <div class="avatar avatar-md">{{ $user->initials() }}</div>
                @endif
                <div class="user-cell-meta">
                    <div class="user-cell-name">
                        <span>{{ $user->name }}</span>
                        @if (auth()->id() === $user->id)
                            <span class="badge badge-purple" style="font-size:10px;padding:1px 6px;">You</span>
                        @endif
                    </div>
                    <div class="user-cell-sub">{{ $user->email }}</div>
                    @if ($user->phone)
                        <div class="user-cell-phone">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <span>{{ $user->phone }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </td>
        <td>
            @if ($user->distributor_code)
                <div class="dist-code-badge font-mono">{{ $user->distributor_code }}</div>
                <div class="user-cell-sub" style="margin-top:3px;">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:2px;color:#94a3b8;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    {{ $user->territory_name ?: 'General Region' }}
                </div>
            @else
                <span class="text-muted">{{ $user->territory_name ?: '—' }}</span>
            @endif
        </td>
        <td>
            @php
                $roleBadge = match($user->role) {
                    'admin' => 'badge-purple',
                    'distributor' => 'badge-orange',
                    'staff' => 'badge-blue',
                    default => 'badge-slate',
                };
            @endphp
            <span class="badge {{ $roleBadge }} role-pill">
                <span class="role-pill-dot"></span>
                {{ strtoupper($user->role) }}
            </span>
        </td>
        <td>
            <div class="stats-cell">
                <div class="stats-cell-primary" style="display:flex;align-items:center;gap:6px;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <strong>{{ $user->agents_count }}</strong> shops
                    @if ($user->isDistributor() || $user->agents_count > 0)
                        <button
                            type="button"
                            class="map-chip-btn"
                            onclick="openUserVisitsMapModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->distributor_code ?? '') }}')"
                            title="Open Territory & Market Visits Live Map"
                        >
                            🗺️ Map
                        </button>
                    @endif
                </div>
                <div class="stats-cell-secondary">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/></svg>
                    <span>{{ number_format((float) ($user->total_km ?? 0), 1) }} km</span>
                </div>
            </div>
        </td>
        <td>
            <div class="stock-cell-wrap">
                <span class="stock-cell-num">{{ (int) ($user->stock_units ?? 0) }}</span>
                <span class="stock-cell-unit">pcs</span>
            </div>
        </td>
        <td>
            @if (! $user->is_active)
                <span class="badge badge-red status-badge">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                    Blocked
                </span>
            @elseif (! $user->is_verified)
                <span class="badge badge-amber status-badge">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Pending Verify
                </span>
            @else
                <span class="badge badge-green status-badge">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Verified &amp; Allowed
                </span>
            @endif
        </td>
        <td style="text-align:right;">
            @if (auth()->user()->isAdmin())
                <div class="table-actions-group">
                    <!-- Map Action (Territory & Market Visits Live Map with Colored Dots) -->
                    @if ($user->isDistributor() || $user->agents_count > 0)
                        <button
                            type="button"
                            class="table-action-btn action-map"
                            onclick="openUserVisitsMapModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->distributor_code ?? '') }}')"
                            title="View Territory & Market Visits Map (Green: Approved, Yellow: Pending, Red: Cancel/Reject)"
                            aria-label="View Territory & Market Visits Map"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/>
                                <line x1="8" y1="2" x2="8" y2="18"/>
                                <line x1="16" y1="6" x2="16" y2="22"/>
                            </svg>
                        </button>
                    @endif

                    <!-- Edit Action (Icon Only) -->
                    <a href="{{ route('users.edit', $user) }}" class="table-action-btn action-edit" title="Edit account details" aria-label="Edit account details">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </a>

                    @if (auth()->id() !== $user->id)
                        @if ($user->isDistributor())
                            <!-- Generate Credentials Action (Icon Only with Modal) -->
                            <form id="regenForm_{{ $user->id }}" method="POST" action="{{ route('users.regenerate', $user) }}" style="display:inline;">
                                @csrf
                                <button
                                    type="button"
                                    class="table-action-btn action-key"
                                    data-open-confirm-modal
                                    data-action="regenerate"
                                    data-form-id="regenForm_{{ $user->id }}"
                                    data-user-name="{{ $user->name }}"
                                    data-user-code="{{ $user->distributor_code ?: 'Distributor' }}"
                                    title="Generate New Login ID &amp; Password"
                                    aria-label="Generate New Login ID &amp; Password"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="m21 2-2 2m-1.5 1.5L16 7l-2-2m-4 4 3 3-7 7H2v-4l7-7Z"/>
                                    </svg>
                                </button>
                            </form>
                        @endif

                        <!-- Toggle Verification Action (Icon Only with Modal) -->
                        <form id="verifyForm_{{ $user->id }}" method="POST" action="{{ route('users.verify', $user) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <button
                                type="button"
                                class="table-action-btn {{ $user->is_verified ? 'action-unverify' : 'action-verify' }}"
                                data-open-confirm-modal
                                data-action="{{ $user->is_verified ? 'unverify' : 'verify' }}"
                                data-form-id="verifyForm_{{ $user->id }}"
                                data-user-name="{{ $user->name }}"
                                data-user-code="{{ $user->distributor_code ?: 'Account' }}"
                                title="{{ $user->is_verified ? 'Revoke verification' : 'Verify & Allow distributor login' }}"
                                aria-label="{{ $user->is_verified ? 'Revoke verification' : 'Verify & Allow distributor login' }}"
                            >
                                @if ($user->is_verified)
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                        <line x1="9.5" y1="9" x2="14.5" y2="14"/>
                                        <line x1="14.5" y1="9" x2="9.5" y2="14"/>
                                    </svg>
                                @else
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                        <polyline points="9 12 11 14 15 10"/>
                                    </svg>
                                @endif
                            </button>
                        </form>

                        <!-- Toggle Active/Blocked Action (Icon Only with Modal) -->
                        <form id="toggleForm_{{ $user->id }}" method="POST" action="{{ route('users.toggle', $user) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <button
                                type="button"
                                class="table-action-btn {{ $user->is_active ? 'action-block' : 'action-allow' }}"
                                data-open-confirm-modal
                                data-action="{{ $user->is_active ? 'block' : 'allow' }}"
                                data-form-id="toggleForm_{{ $user->id }}"
                                data-user-name="{{ $user->name }}"
                                data-user-code="{{ $user->distributor_code ?: 'Account' }}"
                                title="{{ $user->is_active ? 'Block account access' : 'Allow account access' }}"
                                aria-label="{{ $user->is_active ? 'Block account access' : 'Allow account access' }}"
                            >
                                @if ($user->is_active)
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <circle cx="12" cy="12" r="10"/>
                                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                                    </svg>
                                @else
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                @endif
                            </button>
                        </form>

                        @if ($user->role === 'distributor')
                            <!-- Set Sales Target Action -->
                            <button
                                type="button"
                                class="table-action-btn"
                                style="color:#0284c7; border-color:#bae6fd; background:#f0f9ff;"
                                data-open-target-modal
                                data-action-url="{{ route('users.target', $user) }}"
                                data-user-name="{{ $user->name }}"
                                data-user-code="{{ $user->distributor_code ?: 'Distributor' }}"
                                data-current-target="{{ (float) ($user->sales_target ?? 0) }}"
                                title="Set Sales Target (Current: ₹{{ number_format((float) ($user->sales_target ?? 0), 0) }})"
                                aria-label="Set Sales Target"
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <circle cx="12" cy="12" r="9"/>
                                    <circle cx="12" cy="12" r="5"/>
                                    <circle cx="12" cy="12" r="1.5" fill="currentColor"/>
                                </svg>
                            </button>
                        @endif

                        <!-- Delete Action (Icon Only with Modal) -->
                        <form id="deleteForm_{{ $user->id }}" method="POST" action="{{ route('users.destroy', $user) }}" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button
                                type="button"
                                class="table-action-btn action-delete"
                                data-open-confirm-modal
                                data-action="delete"
                                data-form-id="deleteForm_{{ $user->id }}"
                                data-user-name="{{ $user->name }}"
                                data-user-code="{{ $user->distributor_code ?: 'User' }}"
                                title="Permanently delete user"
                                aria-label="Permanently delete user"
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <polyline points="3 6 5 6 21 6"/>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    <line x1="10" y1="11" x2="10" y2="17"/>
                                    <line x1="14" y1="11" x2="14" y2="17"/>
                                </svg>
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <span class="text-muted" style="font-size:12px;">—</span>
            @endif
        </td>
    </tr>
@empty
    <tr class="table-empty-row">
        <td colspan="7">
            <div class="empty-table-state">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <div class="empty-table-title">No accounts found</div>
                <div class="empty-table-desc">No users matched your current search and filter criteria.</div>
            </div>
        </td>
    </tr>
@endforelse
