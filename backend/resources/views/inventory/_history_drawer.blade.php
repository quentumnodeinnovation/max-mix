<!-- Slide-Out Stock History Side Drawer -->
<div id="stockHistoryBackdrop"
     style="display:none;position:fixed;inset:0;z-index:9998;background:rgba(15,23,42,0.48);backdrop-filter:blur(3px);opacity:0;transition:opacity 0.22s ease;"
     onclick="if(event.target===this) closeStockHistoryDrawer();">
    <aside id="stockHistoryPanel"
           role="dialog"
           aria-modal="true"
           aria-labelledby="stockHistoryTitle"
           style="position:absolute;top:0;right:0;bottom:0;width:min(460px, 100vw);background:#fff;box-shadow:-12px 0 40px rgba(15,23,42,0.2);display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.28s cubic-bezier(0.16, 1, 0.3, 1);">
        <div style="padding:18px 20px;border-bottom:1px solid #E2E8F0;display:flex;align-items:center;gap:12px;background:#F8FAFC;flex-shrink:0;">
            <div style="width:40px;height:40px;border-radius:11px;background:#E0F2FE;color:#0284C7;display:grid;place-items:center;flex-shrink:0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div style="flex:1;min-width:0;">
                <h2 id="stockHistoryTitle" style="margin:0;font-size:16px;font-weight:800;color:#0F172A;">Stock History</h2>
                <div id="stockHistorySubtitle" style="font-size:12px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">All movements</div>
            </div>
            <button type="button"
                    onclick="closeStockHistoryDrawer()"
                    aria-label="Close history drawer"
                    style="width:32px;height:32px;border-radius:8px;border:0;background:#E2E8F0;color:#475569;cursor:pointer;display:grid;place-items:center;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div id="stockHistoryBody" style="flex:1;overflow-y:auto;padding:16px 20px;display:flex;flex-direction:column;gap:10px;">
            <div style="text-align:center;color:#64748B;padding:30px 10px;font-size:13px;">Loading history...</div>
        </div>
    </aside>
</div>

<script>
const STOCK_HISTORY_URL = @json(route('inventory.stock-history'));

function escHistHtml(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
}

async function openStockHistoryDrawer({ clothingItemId = '', distributorId = '', subtitle = 'All stock movements' } = {}) {
    const backdrop = document.getElementById('stockHistoryBackdrop');
    const panel = document.getElementById('stockHistoryPanel');
    const body = document.getElementById('stockHistoryBody');
    const sub = document.getElementById('stockHistorySubtitle');
    if (!backdrop || !panel || !body) return;

    if (sub) sub.textContent = subtitle;
    body.innerHTML = '<div style="text-align:center;color:#64748B;padding:36px 10px;font-size:13px;font-weight:600;">Loading history...</div>';

    backdrop.style.display = 'block';
    requestAnimationFrame(() => {
        backdrop.style.opacity = '1';
        panel.style.transform = 'translateX(0)';
    });

    try {
        const url = new URL(STOCK_HISTORY_URL, window.location.origin);
        if (clothingItemId) url.searchParams.set('clothing_item_id', String(clothingItemId));
        if (distributorId) url.searchParams.set('distributor_id', String(distributorId));

        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('Failed');
        const data = await res.json();
        const items = Array.isArray(data.items) ? data.items : [];

        if (!items.length) {
            body.innerHTML = `
                <div style="text-align:center;padding:48px 16px;color:#94A3B8;">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" style="margin-bottom:8px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <div style="font-size:13.5px;font-weight:700;color:#64748B;">No stock history found</div>
                    <div style="font-size:12px;margin-top:4px;">When stock is added, transferred, or delivered, it will appear here.</div>
                </div>
            `;
            return;
        }

        body.innerHTML = items.map((m) => `
            <div style="border:1px solid #E2E8F0;border-radius:12px;padding:12px 14px;background:#fff;display:flex;flex-direction:column;gap:7px;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                    <div style="min-width:0;">
                        <div style="font-size:13px;font-weight:800;color:#0F172A;">${escHistHtml(m.product_name)}</div>
                        ${m.sku ? `<div style="font-size:11px;color:#64748B;">${escHistHtml(m.sku)}</div>` : ''}
                    </div>
                    <span style="padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:800;background:${m.is_outgoing ? '#FEF2F2' : '#ECFDF5'};color:${m.is_outgoing ? '#DC2626' : '#16A34A'};border:1px solid ${m.is_outgoing ? '#FECACA' : '#A7F3D0'};white-space:nowrap;">
                        ${m.is_outgoing ? '-' : '+'}${m.quantity} pcs
                    </span>
                </div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:12px;font-weight:600;color:#334155;">
                    <span style="background:#F1F5F9;padding:2px 8px;border-radius:6px;">${escHistHtml(m.from_label)}</span>
                    <span style="color:#0284C7;font-weight:800;">&rarr;</span>
                    <span style="background:#E0F2FE;color:#0369A1;padding:2px 8px;border-radius:6px;">${escHistHtml(m.to_label)}</span>
                </div>
                <div style="font-size:12px;color:#475569;">${escHistHtml(m.notes)}</div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:11px;color:#64748B;border-top:1px solid #F1F5F9;padding-top:6px;">
                    <span>By: <strong style="color:#334155;">${escHistHtml(m.performed_by)}</strong></span>
                    <span>${escHistHtml(m.date)}</span>
                </div>
            </div>
        `).join('');
    } catch (_) {
        body.innerHTML = '<div style="text-align:center;color:#DC2626;padding:32px 12px;font-size:13px;font-weight:600;">Failed to load stock history. Please try again.</div>';
    }
}

function closeStockHistoryDrawer() {
    const backdrop = document.getElementById('stockHistoryBackdrop');
    const panel = document.getElementById('stockHistoryPanel');
    if (!backdrop || !panel) return;
    panel.style.transform = 'translateX(100%)';
    backdrop.style.opacity = '0';
    setTimeout(() => {
        backdrop.style.display = 'none';
    }, 250);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const backdrop = document.getElementById('stockHistoryBackdrop');
        if (backdrop && backdrop.style.display === 'block') closeStockHistoryDrawer();
    }
});
</script>
