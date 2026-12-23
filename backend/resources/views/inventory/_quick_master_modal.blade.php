<!-- Quick Add Master Modal (Category / Style / Fabric / Fit) -->
<div id="quickMasterModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.45); z-index:9999; align-items:center; justify-content:center; padding:16;">
    <div style="background:#fff; width:100%; max-width:410px; border-radius:14px; border:1px solid #E2E8F0; box-shadow:0 20px 45px rgba(15,23,42,0.18); overflow:hidden;">
        <div style="padding:14px 18px; border-bottom:1px solid #E2E8F0; display:flex; align-items:center; justify-content:space-between;">
            <h4 id="quickMasterModalTitle" style="margin:0; font-size:15px; font-weight:700; color:#0F172A;">Add New Item</h4>
            <button type="button" onclick="closeQuickMasterModal()" style="border:none; background:transparent; font-size:20px; line-height:1; color:#64748B; cursor:pointer;">&times;</button>
        </div>
        <form id="quickMasterForm" style="padding:18px;">
            <div style="margin-bottom:14px;">
                <label id="quickMasterInputLabel" style="display:block; font-size:12px; font-weight:600; color:#475569; margin-bottom:6px;">Name *</label>
                <input type="text" id="quickMasterNameInput" required maxlength="100" class="form-control" style="width:100%;" placeholder="Enter name">
                <div id="quickMasterError" style="display:none; margin-top:6px; font-size:12px; color:#DC2626; font-weight:600;"></div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeQuickMasterModal()">Cancel</button>
                <button type="submit" id="quickMasterSaveBtn" class="btn btn-primary btn-sm">Save &amp; Select</button>
            </div>
        </form>
    </div>
</div>

<!-- Real-time Toast Notification -->
<div id="quickMasterToast" style="display:none; position:fixed; top:20px; right:20px; z-index:10000; background:#15803D; color:#fff; padding:11px 16px; border-radius:10px; font-size:13px; font-weight:600; box-shadow:0 10px 25px rgba(21,128,61,0.28); align-items:center; gap:8px;">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <polyline points="20 6 9 17 4 12"/>
    </svg>
    <span id="quickMasterToastText">Saved successfully!</span>
</div>

<script>
(function () {
    const masterConfig = {
        category: {
            title: 'Add New Category',
            label: 'Category Name *',
            placeholder: 'e.g. Shirts, Jeans, Kurta',
            url: @json(route('master.categories.store')),
            selectId: 'productCategorySelect',
        },
        style: {
            title: 'Add New Style',
            label: 'Style Name *',
            placeholder: 'e.g. Full Sleeve, Polo',
            url: @json(route('master.styles.store')),
            selectId: 'productStyleSelect',
        },
        fabric: {
            title: 'Add New Fabric',
            label: 'Fabric Name *',
            placeholder: 'e.g. Oxford Cotton, Linen',
            url: @json(route('master.fabrics.store')),
            selectId: 'productFabricSelect',
        },
        fit: {
            title: 'Add New Fit',
            label: 'Fit Name *',
            placeholder: 'e.g. Slim Fit, Regular Fit',
            url: @json(route('master.fits.store')),
            selectId: 'productFitSelect',
        },
    };

    let activeType = null;
    let toastTimer = null;

    const modal = document.getElementById('quickMasterModal');
    const form = document.getElementById('quickMasterForm');
    const titleEl = document.getElementById('quickMasterModalTitle');
    const labelEl = document.getElementById('quickMasterInputLabel');
    const inputEl = document.getElementById('quickMasterNameInput');
    const errEl = document.getElementById('quickMasterError');
    const saveBtn = document.getElementById('quickMasterSaveBtn');
    const toastEl = document.getElementById('quickMasterToast');
    const toastTextEl = document.getElementById('quickMasterToastText');

    window.openQuickMasterModal = function (type) {
        const cfg = masterConfig[type];
        if (!cfg) return;
        activeType = type;
        titleEl.textContent = cfg.title;
        labelEl.textContent = cfg.label;
        inputEl.placeholder = cfg.placeholder;
        inputEl.value = '';
        errEl.style.display = 'none';
        errEl.textContent = '';
        modal.style.display = 'flex';
        setTimeout(() => inputEl.focus(), 60);
    };

    window.closeQuickMasterModal = function () {
        modal.style.display = 'none';
        activeType = null;
    };

    function showToast(msg) {
        toastTextEl.textContent = msg;
        toastEl.style.display = 'flex';
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.style.display = 'none';
        }, 3000);
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) window.closeQuickMasterModal();
        });
    }

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!activeType) return;
            const cfg = masterConfig[activeType];
            const name = (inputEl.value || '').trim();
            if (!name) return;

            errEl.style.display = 'none';
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving...';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
                const res = await fetch(cfg.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ name: name, is_active: 1 }),
                });
                const payload = await res.json();
                if (!res.ok) {
                    const msg = (payload.errors && payload.errors.name && payload.errors.name[0]) || payload.message || 'Unable to save.';
                    errEl.textContent = msg;
                    errEl.style.display = 'block';
                    return;
                }

                const savedName = payload.data?.name || name;
                const selectEl = document.getElementById(cfg.selectId);
                if (selectEl) {
                    let exists = Array.from(selectEl.options).find(opt => opt.value === savedName);
                    if (!exists) {
                        exists = new Option(savedName, savedName, true, true);
                        selectEl.add(exists);
                    }
                    selectEl.value = savedName;
                }

                window.closeQuickMasterModal();
                showToast(payload.message || (savedName + ' added successfully!'));
            } catch (err) {
                errEl.textContent = 'Network error. Please try again.';
                errEl.style.display = 'block';
            } finally {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save & Select';
            }
        });
    }

    // Live Distributor Margin (%) -> Wholesale Price + Margin% calculation
    const wpEl = document.getElementById('wholesalePriceInput');
    const marginEl = document.getElementById('distributorMarginInput');
    const mrpHiddenEl = document.getElementById('calculatedMrpInput');
    const mrpDisplayEl = document.getElementById('calculatedMrpDisplay');

    function recalcMarginMrp() {
        if (!wpEl || !marginEl || !mrpHiddenEl || !mrpDisplayEl) return;
        const wp = Math.max(0, parseFloat(wpEl.value || '0') || 0);
        const margin = Math.max(0, parseFloat(marginEl.value || '0') || 0);
        const finalPrice = wp + (wp * margin / 100);
        mrpHiddenEl.value = finalPrice.toFixed(2);
        mrpDisplayEl.textContent = finalPrice.toFixed(2);
    }

    if (wpEl && marginEl) {
        wpEl.addEventListener('input', recalcMarginMrp);
        marginEl.addEventListener('input', recalcMarginMrp);
        recalcMarginMrp();
    }
})();
</script>
