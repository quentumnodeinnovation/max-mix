@forelse ($partners as $partner)
    @php
        $isDisabled = in_array($partner->status, ['disabled', 'blocked'], true);
        $rowNum = ($partners->currentPage() - 1) * $partners->perPage() + $loop->iteration;
    @endphp
    <tr>
        <td style="text-align:center;font-weight:800;color:#64748B;font-size:12px;background:#F8FAFC;">
            {{ $rowNum }}
        </td>
        <td>
            <span style="font-weight:800;color:#1D4ED8;">{{ $partner->partner_code ?? $partner->agent_code }}</span>
            <div style="font-size:11px;color:#64748B;">Visit: {{ $partner->agent_code }}</div>
        </td>
        <td>
            <div style="font-weight:700;color:#0F172A;">{{ $partner->shop_name }}</div>
            <div style="font-size:12px;color:#475569;">Owner: {{ $partner->owner_name }}</div>
            <div style="font-size:11px;color:#94A3B8;margin-top:2px;">{{ ($partner->partner_added_at ?? $partner->created_at)?->format('d M Y') }}</div>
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
            <div style="font-size:12.5px;color:#0F172A;">{{ $partner->phone }}</div>
            <div style="font-size:11.5px;color:#64748B;">{{ $partner->city }}{{ $partner->state ? ', ' . $partner->state : '' }}</div>
        </td>
        <td style="text-align:center;">
            @if ($isDisabled)
                <span title="Disabled / Blocked" style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:2px;background:#FEE2E2;color:#DC2626;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                    </svg>
                </span>
            @else
                <span title="Active" style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:2px;background:#DCFCE7;color:#16A34A;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </span>
            @endif
        </td>
        <td style="text-align:right;">
            <div style="display:inline-flex;gap:6px;align-items:center;">
                <a href="{{ route('partners.show', $partner) }}" class="table-action-btn" title="View Details" aria-label="View Details"
                   style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #BFDBFE;border-radius:2px;background:#EFF6FF;color:#1D4ED8;text-decoration:none;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </a>
                <a href="{{ route('partners.edit', $partner) }}" class="table-action-btn" title="Edit Partner" aria-label="Edit Partner"
                   style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #BBF7D0;border-radius:2px;background:#F0FDF4;color:#15803D;text-decoration:none;">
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
                            style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;border:1px solid {{ $isDisabled ? '#BBF7D0' : '#FECACA' }};border-radius:2px;background:{{ $isDisabled ? '#F0FDF4' : '#FEF2F2' }};color:{{ $isDisabled ? '#15803D' : '#DC2626' }};cursor:pointer;">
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
    @if ($partners->currentPage() === 1)
        <tr>
            <td colspan="7" style="text-align:center;padding:36px;color:#64748B;">
                No partners found in this filter.
            </td>
        </tr>
    @endif
@endforelse
