@forelse ($visits as $visit)
    @php
        $rowNum = ($visits->currentPage() - 1) * $visits->perPage() + $loop->iteration;
    @endphp
    <tr>
        <!-- Row Number / S.No -->
        <td style="text-align:center;font-weight:800;color:#64748B;font-size:12px;background:#F8FAFC;">
            {{ $rowNum }}
        </td>

        <!-- Shop Details -->
        <td>
            <div>
                <div style="font-weight:800;color:#0F172A;font-size:14px;">{{ $visit->shop_name }}</div>
                <div style="font-size:12px;color:#64748B;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ $visit->address }}{{ $visit->city ? ', ' . $visit->city : '' }}
                </div>
                <div style="font-size:11px;color:#94A3B8;margin-top:2px;">
                    Code: <span style="font-family:monospace;font-weight:700;color:#334155;">{{ $visit->agent_code }}</span>
                </div>
            </div>
        </td>

        <!-- Agent Personal Details -->
        <td>
            <div style="font-weight:700;color:#0F172A;font-size:13px;">{{ $visit->owner_name }}</div>
            <div style="font-size:12px;color:#475569;display:flex;align-items:center;gap:4px;margin-top:2px;">
                <span>{{ $visit->phone }}</span>
            </div>
            @if ($visit->email)
                <div style="font-size:11px;color:#64748B;margin-top:1px;">
                    {{ $visit->email }}
                </div>
            @endif
        </td>

        <!-- Distributor -->
        <td>
            @if ($visit->distributor)
                <div style="font-weight:700;color:#0F172A;font-size:13px;">{{ $visit->distributor->name }}</div>
                <div style="font-size:11px;font-weight:800;color:#1D4ED8;background:#DBEAFE;border:1px solid #BFDBFE;display:inline-block;padding:1px 6px;border-radius:2px;margin-top:2px;">
                    {{ $visit->distributor->distributor_code ?? 'RD-AREA' }}
                </div>
            @else
                <span style="color:#94A3B8;">-</span>
            @endif
            <div style="font-size:11px;color:#94A3B8;margin-top:3px;">
                {{ $visit->created_at->format('d M Y, h:i A') }}
            </div>
        </td>

        <!-- Photos: Shop & Selfie -->
        <td>
            <div style="display:flex;gap:8px;align-items:center;">
                @if ($visit->shop_photo_url)
                    <div style="text-align:center;">
                        <img
                            src="{{ $visit->shop_photo_url }}"
                            alt="Shop Photo"
                            onclick="openImageModal('{{ $visit->shop_photo_url }}', 'Shop Photo - {{ addslashes($visit->shop_name) }}')"
                            style="width:42px;height:42px;object-fit:cover;border-radius:2px;border:1.5px solid #CBD5E1;cursor:pointer;"
                            title="Click to zoom shop photo"
                        />
                        <div style="font-size:10px;color:#64748B;margin-top:1px;font-weight:600;">Shop</div>
                    </div>
                @else
                    <div style="width:42px;height:42px;border-radius:2px;background:#F1F5F9;border:1px dashed #CBD5E1;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:10px;text-align:center;">
                        No Pic
                    </div>
                @endif

                @if ($visit->selfie_photo_url)
                    <div style="text-align:center;">
                        <img
                            src="{{ $visit->selfie_photo_url }}"
                            alt="Selfie Photo"
                            onclick="openImageModal('{{ $visit->selfie_photo_url }}', 'Selfie Photo - {{ addslashes($visit->owner_name) }}')"
                            style="width:42px;height:42px;object-fit:cover;border-radius:2px;border:1.5px solid #CBD5E1;cursor:pointer;"
                            title="Click to zoom selfie photo"
                        />
                        <div style="font-size:10px;color:#64748B;margin-top:1px;font-weight:600;">Selfie</div>
                    </div>
                @else
                    <div style="width:42px;height:42px;border-radius:2px;background:#F1F5F9;border:1px dashed #CBD5E1;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:10px;text-align:center;">
                        No Selfie
                    </div>
                @endif
            </div>
        </td>

        <!-- Real-time Status Dropdown & Truncated Remark -->
        <td>
            <div class="status-select-wrap">
                <select
                    class="status-select status-select-{{ $visit->status }}"
                    id="statusSelect-{{ $visit->id }}"
                    data-visit-id="{{ $visit->id }}"
                    data-shop-name="{{ addslashes($visit->shop_name) }}"
                    data-current-status="{{ $visit->status }}"
                    onchange="handleStatusDropdownChange(this)"
                    {{ in_array($visit->status, ['rejected', 'cancelled'], true) ? 'disabled' : '' }}
                    title="{{ $visit->status === 'approved' ? 'Approved visits can only be cancelled' : (in_array($visit->status, ['rejected', 'cancelled'], true) ? 'Status locked' : 'Click to change status in real time') }}"
                >
                    @if ($visit->status === 'pending')
                        <option value="pending" selected>Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="cancelled">Cancelled</option>
                    @elseif ($visit->status === 'approved')
                        <option value="approved" selected>Approved</option>
                        <option value="cancelled">Cancelled</option>
                    @elseif ($visit->status === 'rejected')
                        <option value="rejected" selected>Rejected</option>
                    @else
                        <option value="cancelled" selected>Cancelled</option>
                    @endif
                </select>
            </div>

            @if ($visit->admin_remark)
                @php
                    $fullRemark = $visit->admin_remark;
                    $isTruncated = mb_strlen($fullRemark) > 20;
                    $truncatedText = $isTruncated ? mb_substr($fullRemark, 0, 20) . '...' : $fullRemark;
                @endphp
                <div
                    class="truncated-remark-badge"
                    id="remarkWrap-{{ $visit->id }}"
                    onclick="openFullRemarkModal('{{ $visit->id }}', '{{ addslashes($visit->shop_name) }}', '{{ addslashes($fullRemark) }}', '{{ $visit->status }}')"
                    title="{{ $isTruncated ? 'Click to view full remark' : 'Admin Remark' }}"
                >
                    <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;">
                        <strong>Remark:</strong> {{ $truncatedText }}
                    </div>
                    @if ($isTruncated)
                        <span style="color:#D97706;font-weight:800;font-size:10.5px;flex-shrink:0;">[more]</span>
                    @endif
                </div>
            @else
                <div id="remarkWrap-{{ $visit->id }}" style="display:none;"></div>
            @endif
        </td>

        <!-- Action Icon Buttons with Borders & Tooltips -->
        <td style="text-align:center;">
            <div class="action-btn-group">
                <!-- Geofence Live Map Icon Button -->
                <button
                    type="button"
                    class="btn-action-icon btn-action-map"
                    onclick="openVisitMapModal({{ $visit->id }})"
                    title="View Territory Map"
                    aria-label="View Map"
                >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/>
                        <line x1="8" y1="2" x2="8" y2="18"/>
                        <line x1="16" y1="6" x2="16" y2="22"/>
                    </svg>
                </button>

                <!-- Quick Status Action Icons -->
                @if ($visit->status === 'pending')
                    <form method="POST" action="{{ route('visits.status', $visit) }}" style="display:inline;" onsubmit="return handleQuickApprove(event, {{ $visit->id }})">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="approved">
                        <button
                            type="submit"
                            class="btn-action-icon btn-action-approve"
                            title="Quick Approve Visit"
                            aria-label="Approve Visit"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </button>
                    </form>

                    <!-- Reject triggers Modal with Mandatory Remark -->
                    <button
                        type="button"
                        class="btn-action-icon btn-action-reject"
                        onclick="openStatusModal('{{ $visit->id }}', '{{ addslashes($visit->shop_name) }}', 'rejected')"
                        title="Reject with Mandatory Remark"
                        aria-label="Reject Visit"
                    >
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                @endif

                @if (in_array($visit->status, ['pending', 'approved'], true))
                    <!-- Cancel triggers Modal with Mandatory Remark -->
                    <button
                        type="button"
                        class="btn-action-icon btn-action-cancel"
                        onclick="openStatusModal('{{ $visit->id }}', '{{ addslashes($visit->shop_name) }}', 'cancelled')"
                        title="Cancel with Mandatory Remark"
                        aria-label="Cancel Visit"
                    >
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                        </svg>
                    </button>
                @endif
            </div>
        </td>
    </tr>
@empty
    @if ($visits->currentPage() === 1)
        <tr>
            <td colspan="7" style="text-align:center;padding:48px 20px;color:#64748B;">
                <div style="font-size:16px;font-weight:700;color:#0F172A;">No market visits found</div>
                <p style="font-size:13px;margin-top:4px;">
                    No visits matching the selected tab "{{ ucfirst($tab) }}" or filters.
                </p>
            </td>
        </tr>
    @endif
@endforelse
