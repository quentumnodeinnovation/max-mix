<style>
.ord-track-v-wrap {
    position: relative;
    padding: 8px 4px;
    overflow: hidden;
}
.ord-track-v-rail {
    position: absolute;
    left: 116px;
    top: 24px;
    bottom: 24px;
    width: 2px;
    background: #E2E8F0;
    z-index: 1;
}
.ord-track-v-fill {
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    height: 0%;
    background: #14B8A6;
    transition: height 1.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.ord-track-v-car {
    position: absolute;
    left: 117px;
    top: 24px;
    transform: translate(-50%, -50%);
    transition: top 1.35s cubic-bezier(0.22, 1, 0.36, 1);
    color: #FFFFFF;
    background: #0D9488;
    border: 0;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: grid;
    place-items: center;
    box-shadow: 0 2px 6px rgba(13, 148, 136, 0.32);
    z-index: 6;
}
.ord-track-v-list {
    display: flex;
    flex-direction: column;
    gap: 24px;
    position: relative;
    z-index: 2;
}
.ord-track-v-step {
    display: grid;
    grid-template-columns: 92px 42px 1fr;
    align-items: center;
    gap: 0;
    min-height: 32px;
}
.ord-track-v-left {
    text-align: right;
    padding-right: 6px;
    line-height: 1.25;
}
.ord-track-v-d {
    font-size: 9.5px;
    color: #94A3B8;
    font-weight: 600;
}
.ord-track-v-t {
    font-size: 11px;
    color: #475569;
    font-weight: 700;
}
.ord-track-v-step.is-pending .ord-track-v-t {
    color: #CBD5E1;
}
.ord-track-v-dot-col {
    display: flex;
    align-items: center;
    justify-content: center;
}
.ord-track-v-dot {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 2px solid #CBD5E1;
    color: #94A3B8;
    display: grid;
    place-items: center;
    box-sizing: border-box;
    transition: all 0.35s ease;
}
.ord-track-v-step.is-done .ord-track-v-dot {
    border-color: #EF4444;
    color: #EF4444;
    background: #FFFFFF;
}
.ord-track-v-step.is-active .ord-track-v-dot {
    border-color: #14B8A6;
    color: #0D9488;
    background: #FFFFFF;
    box-shadow: 0 0 0 4px rgba(20, 184, 166, 0.16);
}
.ord-track-v-step.is-amber .ord-track-v-dot {
    border-color: #D97706;
    color: #D97706;
    background: #FFFFFF;
    box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.16);
}
.ord-track-v-step.is-danger .ord-track-v-dot {
    border-color: #DC2626;
    color: #DC2626;
    background: #FFFFFF;
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15);
}
.ord-track-v-step.is-pending {
    opacity: 0.5;
}
.ord-track-v-step.is-pending .ord-track-v-dot {
    border-color: #CBD5E1;
    color: #94A3B8;
    background: #F8FAFC;
}
.ord-track-v-body {
    padding-left: 8px;
    min-width: 0;
}
.ord-track-v-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0F172A;
}
.ord-track-v-step.is-pending .ord-track-v-title {
    color: #94A3B8;
    font-weight: 600;
}
.ord-track-v-meta {
    margin-top: 2px;
    font-size: 11px;
    font-weight: 700;
    color: #0284C7;
}
.ord-track-v-remark {
    margin-top: 2px;
    font-size: 11px;
    font-weight: 600;
    color: #B91C1C;
    word-break: break-word;
}
.ord-track-v-step.is-amber .ord-track-v-remark {
    color: #B45309;
}
</style>

<!-- Order Tracking Timeline Modal (Vertical + Animated Car on Line) -->
<div id="orderTrackBackdrop" class="action-modal-backdrop" style="display:none;z-index:10055;" onclick="if(event.target===this) closeOrderTrackModal();">
    <div class="action-modal-card" style="max-width:440px;width:calc(100% - 24px);border-radius:2px;overflow:hidden;" role="dialog" aria-modal="true" aria-labelledby="orderTrackTitle">
        <div style="padding:14px 18px;background:#F8FAFC;border-bottom:1px solid #CBD5E1;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div style="min-width:0;">
                <h3 id="orderTrackTitle" style="margin:0;font-size:15px;font-weight:800;color:#0F172A;">Order Tracking</h3>
                <div id="orderTrackSubtitle" style="font-size:11.5px;color:#64748B;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Shop • Distributor</div>
            </div>
            <button type="button" onclick="closeOrderTrackModal()" aria-label="Close" style="border:1px solid #CBD5E1;background:#FFFFFF;color:#475569;width:28px;height:28px;border-radius:2px;cursor:pointer;font-size:16px;line-height:1;flex-shrink:0;">&times;</button>
        </div>

        <div style="padding:18px 20px;">
            <div class="ord-track-v-wrap">
                <div class="ord-track-v-rail">
                    <div id="orderTrackFill" class="ord-track-v-fill"></div>
                </div>
                <div id="orderTrackCar" class="ord-track-v-car" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <div class="ord-track-v-list" id="orderTrackTimeline"></div>
            </div>
        </div>

        <div style="padding:10px 18px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;justify-content:flex-end;gap:8px;">
            <a id="orderTrackViewLink" href="#" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">View</a>
            <a id="orderTrackEditLink" href="#" class="btn btn-primary btn-sm" style="border-radius:2px;font-weight:700;">Edit</a>
            <button type="button" onclick="closeOrderTrackModal()" class="btn btn-outline btn-sm" style="border-radius:2px;font-weight:700;">Close</button>
        </div>
    </div>
</div>

<script>
const ordTrackStepDefs = [
    { key: 'pending', label: 'Pending', icon: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>' },
    { key: 'approved', label: 'Approved', icon: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>' },
    { key: 'dispatched', label: 'Dispatched', icon: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>' },
    { key: 'delivered', label: 'Delivered', icon: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>' },
];

function escOrdTrackHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function openOrderTrackModal(btn) {
    let data = {};
    try { data = JSON.parse(btn.getAttribute('data-track') || '{}'); } catch (_) {}

    const rawSt = String(data.status || 'pending').toLowerCase();
    const normSt = (rawSt === 'confirmed' || rawSt === 'invoiced')
        ? 'approved'
        : (rawSt === 'dispatch' ? 'dispatched' : (rawSt === 'completed' ? 'delivered' : rawSt));
    const isAmberException = ['hold', 'delayed', 'over_delayed'].includes(normSt);
    const isDangerException = ['cancelled', 'cancel_request'].includes(normSt);
    const isException = isAmberException || isDangerException;

    document.getElementById('orderTrackTitle').textContent = 'Tracking — ' + (data.order_number || 'Order');
    document.getElementById('orderTrackSubtitle').textContent = [data.shop, data.distributor].filter(Boolean).join(' • ') || 'Partner Order';

    const viewLink = document.getElementById('orderTrackViewLink');
    const editLink = document.getElementById('orderTrackEditLink');
    if (viewLink) {
        viewLink.href = data.view_url || '#';
        viewLink.style.display = data.view_url ? 'inline-flex' : 'none';
    }
    if (editLink) {
        editLink.href = data.edit_url || '#';
        editLink.style.display = data.edit_url ? 'inline-flex' : 'none';
    }

    const listEl = document.getElementById('orderTrackTimeline');
    if (!listEl) return;

    const exceptionLabels = {
        hold: 'Hold',
        delayed: 'Delayed',
        over_delayed: 'Over Delayed',
        cancelled: 'Cancelled',
        cancel_request: 'Cancel Request',
    };

    let stepsToShow;
    if (isException) {
        stepsToShow = [
            ordTrackStepDefs[0],
            {
                key: normSt,
                label: exceptionLabels[normSt] || (normSt.charAt(0).toUpperCase() + normSt.slice(1).replace(/_/g, ' ')),
                stateClass: isAmberException ? 'is-amber' : 'is-danger',
                isExceptionNode: true,
                icon: isAmberException
                    ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><line x1="10" y1="9" x2="10" y2="15"/><line x1="14" y1="9" x2="14" y2="15"/></svg>'
                    : '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
            },
        ];
    } else {
        stepsToShow = ordTrackStepDefs.slice();
    }

    const activeIdx = isException
        ? stepsToShow.length - 1
        : Math.max(0, stepsToShow.findIndex((s) => s.key === normSt));

    listEl.innerHTML = stepsToShow.map((s, idx) => {
        const cls = s.stateClass
            ? s.stateClass
            : (idx < activeIdx ? 'is-done' : (idx === activeIdx ? 'is-active' : 'is-pending'));
        let rawDate = '';
        if (idx === 0) {
            rawDate = data.created_at || '';
        } else if (s.key === 'approved' && idx <= activeIdx) {
            rawDate = data.approved_at || (idx === activeIdx ? (data.updated_at || '') : '');
        } else if (idx === activeIdx) {
            rawDate = data.updated_at || data.created_at || '';
        }

        let dateLine = '';
        let timeLine = '';
        if (rawDate && rawDate.includes(',')) {
            const parts = rawDate.split(',');
            dateLine = (parts[0] || '').trim();
            timeLine = (parts[1] || '').trim();
        } else {
            dateLine = rawDate;
        }

        const showLr = s.key === 'dispatched' && (data.courier_name || data.lr_number);
        const lrText = showLr
            ? [data.courier_name, data.lr_number ? ('LR: ' + data.lr_number) : ''].filter(Boolean).join(' • ')
            : '';
        const showRemark = s.isExceptionNode && data.status_remark;

        return '<div class="ord-track-v-step ' + cls + '">' +
            '<div class="ord-track-v-left">' +
                (dateLine ? '<div class="ord-track-v-d">' + escOrdTrackHtml(dateLine) + '</div>' : '') +
                (timeLine ? '<div class="ord-track-v-t">' + escOrdTrackHtml(timeLine) + '</div>' : '') +
            '</div>' +
            '<div class="ord-track-v-dot-col"><div class="ord-track-v-dot">' + s.icon + '</div></div>' +
            '<div class="ord-track-v-body">' +
                '<div class="ord-track-v-title">' + escOrdTrackHtml(s.label) + '</div>' +
                (lrText ? '<div class="ord-track-v-meta">' + escOrdTrackHtml(lrText) + '</div>' : '') +
                (showRemark ? '<div class="ord-track-v-remark">Remark: ' + escOrdTrackHtml(data.status_remark) + '</div>' : '') +
            '</div>' +
        '</div>';
    }).join('');

    const pct = stepsToShow.length <= 1 ? 0 : (activeIdx / (stepsToShow.length - 1)) * 100;
    const fill = document.getElementById('orderTrackFill');
    const car = document.getElementById('orderTrackCar');
    const accentRail = isException ? (isDangerException ? '#DC2626' : '#D97706') : '#14B8A6';
    const accentCar = isException ? (isDangerException ? '#DC2626' : '#D97706') : '#0D9488';

    if (fill) {
        fill.style.transition = 'none';
        fill.style.height = '0%';
        fill.style.background = accentRail;
    }
    if (car) {
        car.style.transition = 'none';
        car.style.top = '24px';
        car.style.color = '#FFFFFF';
        car.style.background = accentCar;
    }

    const bd = document.getElementById('orderTrackBackdrop');
    if (!bd) return;
    bd.classList.remove('is-closing');
    bd.style.display = 'flex';
    requestAnimationFrame(() => {
        bd.classList.add('is-active');
        setTimeout(() => {
            if (fill) {
                fill.style.transition = 'height 1.35s cubic-bezier(0.22, 1, 0.36, 1)';
                fill.style.height = pct + '%';
            }
            if (car) {
                const wrapEl = car.parentElement;
                const getCenterY = (el) => {
                    let y = el.offsetHeight / 2;
                    let cur = el;
                    while (cur && cur !== wrapEl) {
                        y += cur.offsetTop;
                        cur = cur.offsetParent;
                    }
                    return y;
                };
                const dots = listEl.querySelectorAll('.ord-track-v-dot');
                const firstDot = dots[0];
                const lastDot = dots[dots.length - 1];
                const targetDot = dots[activeIdx];

                const startY = firstDot ? getCenterY(firstDot) : 24;
                const endY = lastDot ? getCenterY(lastDot) : startY;
                const targetTop = targetDot ? getCenterY(targetDot) : startY;

                const railEl = fill ? fill.parentElement : null;
                if (railEl) {
                    railEl.style.bottom = 'auto';
                    railEl.style.top = startY + 'px';
                    railEl.style.height = Math.max(0, endY - startY) + 'px';
                }
                car.style.transition = 'none';
                car.style.top = startY + 'px';
                void car.offsetWidth;
                car.style.transition = 'top 1.35s cubic-bezier(0.22, 1, 0.36, 1)';
                car.style.top = targetTop + 'px';
            }
        }, 90);
    });
}

function closeOrderTrackModal() {
    const bd = document.getElementById('orderTrackBackdrop');
    if (!bd) return;
    bd.classList.remove('is-active');
    bd.classList.add('is-closing');
    setTimeout(() => {
        bd.style.display = 'none';
        bd.classList.remove('is-closing');
    }, 200);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const bd = document.getElementById('orderTrackBackdrop');
        if (bd && bd.style.display === 'flex') closeOrderTrackModal();
    }
});
</script>
