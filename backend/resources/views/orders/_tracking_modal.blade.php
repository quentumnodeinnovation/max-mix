<!-- Animated Order Shipping / Tracking Modal -->
<div id="orderTrackBackdrop" class="action-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeOrderTrackModal();">
    <div class="action-modal-card" style="max-width:520px;max-height:90vh;display:flex;flex-direction:column;" role="dialog" aria-modal="true" aria-labelledby="orderTrackTitle">
        <button type="button" class="action-modal-close" onclick="closeOrderTrackModal()" aria-label="Close tracking modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>

        <div style="padding:20px 24px 14px;border-bottom:1px solid #F1F5F9;display:flex;align-items:center;gap:12px;flex-shrink:0;">
            <div id="orderTrackIconWrap" style="width:44px;height:44px;border-radius:12px;background:#E0F2FE;color:#0284C7;display:grid;place-items:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 id="orderTrackTitle" style="margin:0;font-size:16.5px;font-weight:800;color:#0F172A;">Order Tracking</h2>
                    <span id="orderTrackStatusPill" style="padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;">PENDING</span>
                </div>
                <div id="orderTrackSubtitle" style="font-size:12px;color:#64748B;margin-top:2px;">Shop • Distributor</div>
            </div>
        </div>

        <div style="padding:18px 24px;overflow-y:auto;display:flex;flex-direction:column;gap:14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:11px 14px;font-size:12.5px;">
                <div>
                    <div style="color:#64748B;font-size:11px;font-weight:600;">Items / Qty</div>
                    <strong id="orderTrackItems" style="color:#0F172A;">—</strong>
                </div>
                <div style="text-align:right;">
                    <div style="color:#64748B;font-size:11px;font-weight:600;">Total Amount</div>
                    <strong id="orderTrackAmount" style="color:#1D4ED8;font-size:15px;">₹0</strong>
                </div>
            </div>

            <div id="orderTrackRemarkWrap" style="display:none;padding:10px 12px;border-radius:10px;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;font-size:12px;font-weight:600;"></div>

            <div style="font-size:13px;font-weight:800;color:#0F172A;margin-top:2px;">Order Stage Timeline</div>
            <div id="orderTrackTimeline" style="display:flex;flex-direction:column;"></div>
        </div>

        <div style="padding:12px 24px 18px;background:#F8FAFC;border-top:1px solid #F1F5F9;display:flex;justify-content:flex-end;gap:8px;flex-shrink:0;">
            <a id="orderTrackViewLink" href="#" class="btn btn-outline btn-sm">View Order</a>
            <a id="orderTrackEditLink" href="#" class="btn btn-primary btn-sm">Edit Order</a>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeOrderTrackModal()">Close</button>
        </div>
    </div>
</div>

<script>
function openOrderTrackModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-track') || '{}');
    const backdrop = document.getElementById('orderTrackBackdrop');
    if (!backdrop) return;

    const st = String(data.status || 'pending').toLowerCase();
    document.getElementById('orderTrackTitle').textContent = data.order_number || 'Order Tracking';
    document.getElementById('orderTrackSubtitle').textContent = [data.shop, data.distributor].filter(Boolean).join(' • ') || 'Order Details';
    document.getElementById('orderTrackItems').textContent = (data.total_items || 0) + ' pcs (' + (data.sku_count || 0) + ' SKUs)';
    document.getElementById('orderTrackAmount').textContent = '₹' + Math.round(data.total_amount || 0);

    const pill = document.getElementById('orderTrackStatusPill');
    pill.textContent = (data.status_label || st).toUpperCase();
    pill.style.background = data.status_bg || '#FEF3C7';
    pill.style.color = data.status_color || '#B45309';

    const iconWrap = document.getElementById('orderTrackIconWrap');
    iconWrap.style.background = data.status_bg || '#E0F2FE';
    iconWrap.style.color = data.status_color || '#0284C7';

    const remarkWrap = document.getElementById('orderTrackRemarkWrap');
    if (data.status_remark) {
        remarkWrap.textContent = 'Remark (' + (data.status_label || st) + '): ' + data.status_remark;
        remarkWrap.style.display = 'block';
    } else {
        remarkWrap.style.display = 'none';
    }

    const isApprovedOrLater = ['approved', 'confirmed', 'dispatched', 'dispatch', 'delivered', 'completed'].includes(st);
    const isDispatchedOrLater = ['dispatched', 'dispatch', 'delivered', 'completed'].includes(st);
    const isDelivered = ['delivered', 'completed'].includes(st);
    const isCancelled = st === 'cancelled';

    const steps = [
        {
            title: 'Order Placed',
            desc: 'Order created by distributor.',
            date: data.created_at || '—',
            done: true,
            color: '#B45309',
            bg: '#FEF3C7',
        },
        {
            title: 'Approved',
            desc: isApprovedOrLater ? 'Order approved and confirmed.' : (isCancelled ? 'Order cancelled before approval.' : 'Waiting for approval.'),
            date: isApprovedOrLater ? (data.approved_at || data.updated_at || '—') : '—',
            done: isApprovedOrLater,
            color: '#1D4ED8',
            bg: '#EFF6FF',
        },
        {
            title: 'Dispatched',
            desc: isDispatchedOrLater ? 'Order dispatched for delivery.' : 'Not dispatched yet.',
            date: isDispatchedOrLater ? (data.updated_at || '—') : '—',
            done: isDispatchedOrLater,
            color: '#0284C7',
            bg: '#F0F9FF',
        },
        {
            title: 'Delivered',
            desc: isDelivered ? 'Order delivered successfully.' : 'Pending delivery.',
            date: isDelivered ? (data.updated_at || '—') : '—',
            done: isDelivered,
            color: '#16A34A',
            bg: '#ECFDF5',
        },
    ];

    const timeline = document.getElementById('orderTrackTimeline');
    timeline.innerHTML = '';
    steps.forEach((step, idx) => {
        const isLast = idx === steps.length - 1;
        const nextDone = !isLast && steps[idx + 1].done;

        const row = document.createElement('div');
        row.style.cssText = 'display:flex;gap:12px;align-items:stretch;';

        const left = document.createElement('div');
        left.style.cssText = 'display:flex;flex-direction:column;align-items:center;width:28px;flex-shrink:0;';

        const dot = document.createElement('div');
        dot.style.cssText = 'width:26px;height:26px;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:800;border:2px solid ' + (step.done ? step.color : '#E2E8F0') + ';background:' + (step.done ? step.bg : '#F8FAFC') + ';color:' + (step.done ? step.color : '#94A3B8') + ';';
        dot.textContent = step.done ? '✓' : String(idx + 1);
        left.appendChild(dot);

        if (!isLast) {
            const line = document.createElement('div');
            line.style.cssText = 'width:2px;flex:1;min-height:22px;margin:3px 0;background:' + (nextDone ? step.color : '#E2E8F0') + ';';
            left.appendChild(line);
        }

        const right = document.createElement('div');
        right.style.cssText = 'flex:1;padding-bottom:' + (isLast ? '2px' : '16px') + ';';

        const topRow = document.createElement('div');
        topRow.style.cssText = 'display:flex;justify-content:space-between;align-items:baseline;gap:8px;';

        const titleEl = document.createElement('div');
        titleEl.style.cssText = 'font-size:13.5px;font-weight:800;color:' + (step.done ? step.color : '#64748B') + ';';
        titleEl.textContent = (idx + 1) + '. ' + step.title;

        const dateEl = document.createElement('div');
        dateEl.style.cssText = 'font-size:11px;font-weight:600;color:' + (step.done ? '#475569' : '#94A3B8') + ';white-space:nowrap;';
        dateEl.textContent = step.date;

        topRow.appendChild(titleEl);
        topRow.appendChild(dateEl);

        const descEl = document.createElement('div');
        descEl.style.cssText = 'font-size:12px;color:' + (step.done ? '#475569' : '#94A3B8') + ';margin-top:2px;';
        descEl.textContent = step.desc;

        right.appendChild(topRow);
        right.appendChild(descEl);

        row.appendChild(left);
        row.appendChild(right);
        timeline.appendChild(row);
    });

    document.getElementById('orderTrackViewLink').href = data.view_url || '#';
    document.getElementById('orderTrackEditLink').href = data.edit_url || '#';

    backdrop.classList.remove('is-closing');
    backdrop.style.display = 'flex';
    requestAnimationFrame(() => backdrop.classList.add('is-active'));
}

function closeOrderTrackModal() {
    const backdrop = document.getElementById('orderTrackBackdrop');
    if (!backdrop) return;
    backdrop.classList.remove('is-active');
    backdrop.classList.add('is-closing');
    setTimeout(() => {
        backdrop.style.display = 'none';
        backdrop.classList.remove('is-closing');
    }, 220);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const backdrop = document.getElementById('orderTrackBackdrop');
        if (backdrop && backdrop.style.display === 'flex') closeOrderTrackModal();
    }
});
</script>
