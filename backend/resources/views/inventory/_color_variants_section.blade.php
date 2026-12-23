@php
    $colorRows = $existingColorVariants ?? [];
    $groupedCombos = [];
    foreach ($colorRows as $cv) {
        $g = trim((string) ($cv['group'] ?? ''));
        $key = $g !== '' ? $g : 'Combo 1';
        $groupedCombos[$key][] = $cv;
    }
@endphp
<style>
.cv-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.cv-combo-box {
    background: #FFFFFF;
    border: 1.5px solid #CBD5E1;
    border-radius: 12px;
    padding: 10px;
    margin-bottom: 10px;
}
.cv-combo-head {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 8px;
    padding-bottom: 8px;
    border-bottom: 1px solid #E2E8F0;
}
.cv-combo-name {
    flex: 1;
    height: 32px;
    font-size: 12.5px;
    font-weight: 700;
}
.cv-combo-min-badge {
    padding: 3px 8px;
    border-radius: 999px;
    background: #EFF6FF;
    color: #1D4ED8;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.color-variant-row {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    padding: 8px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.cv-top-row {
    display: flex;
    align-items: center;
    gap: 8px;
}
.cv-bottom-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 6px;
}
.cv-thumb {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 8px;
    border: 1.5px dashed #CBD5E1;
    background: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-size: 10px;
    font-weight: 600;
    color: #94A3B8;
    cursor: pointer;
}
.cv-thumb.has-img {
    border-style: solid;
    border-color: #CBD5E1;
}
.cv-code-wrap {
    display: flex;
    align-items: center;
    gap: 5px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    padding: 2px 6px;
    height: 34px;
}
.cv-color-picker {
    width: 22px;
    height: 22px;
    border: none;
    background: transparent;
    padding: 0;
    cursor: pointer;
    border-radius: 5px;
    flex-shrink: 0;
}
.cv-code-text {
    border: none;
    outline: none;
    width: 100%;
    font-size: 11.5px;
    font-weight: 600;
    color: #0F172A;
    background: transparent;
}
.cv-upload-label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: 34px;
    flex: 1;
    padding: 0 8px;
    border-radius: 8px;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    color: #1D4ED8;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}
.cv-upload-label:hover {
    background: #EFF6FF;
    border-color: #93C5FD;
}
.cv-sr-file {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
}
</style>

<div>
    <div class="cv-section-head">
        <div>
            <label class="orn-label" style="margin:0;">Color Combos &amp; Photos</label>
            <div style="font-size:11px;color:#64748B;">Har combo me jitne colors dalenge (e.g. 6 ya 5), uski Min Qty utni hi set hogi.</div>
        </div>
        <button type="button" onclick="addColorComboBox()" class="btn btn-primary btn-sm" style="height:30px;font-size:11.5px;font-weight:700;padding:0 10px;white-space:nowrap;">+ Add Combo</button>
    </div>

    <div id="colorCombosContainer">
        @foreach ($groupedCombos as $comboName => $members)
            <div class="cv-combo-box">
                <div class="cv-combo-head">
                    <input type="text" value="{{ $comboName }}" placeholder="Combo Name (e.g. Combo 1)" class="form-control cv-combo-name" oninput="syncComboGroupNames(this.closest('.cv-combo-box'))">
                    <span class="cv-combo-min-badge">Min Qty: {{ count($members) }}</span>
                    <button type="button" onclick="addColorToCombo(this.closest('.cv-combo-box'))" class="btn btn-outline btn-sm" style="height:30px;font-size:11px;font-weight:700;padding:0 8px;color:#1D4ED8;border-color:#93C5FD;">+ Color</button>
                    <button type="button" onclick="this.closest('.cv-combo-box').remove()" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;height:30px;min-width:28px;padding:0;">&times;</button>
                </div>
                <div class="cv-combo-rows" style="display:flex;flex-direction:column;gap:6px;">
                    @foreach ($members as $cv)
                        @php
                            $cvName = $cv['name'] ?? '';
                            $cvCode = trim((string) ($cv['code'] ?? ''));
                            $cvPickerHex = preg_match('/^#[0-9A-Fa-f]{6}$/', $cvCode) ? $cvCode : '#1D4ED8';
                            $cvPath = $cv['image_path'] ?? '';
                            $cvUrl = $cvPath !== ''
                                ? ((str_starts_with($cvPath, 'http://') || str_starts_with($cvPath, 'https://')) ? $cvPath : asset('storage/' . ltrim($cvPath, '/')))
                                : '';
                        @endphp
                        <div class="color-variant-row">
                            <input type="hidden" name="color_variant_groups[]" value="{{ $comboName }}" class="cv-group-hidden">
                            <div class="cv-top-row">
                                <div class="cv-thumb {{ $cvUrl !== '' ? 'has-img' : '' }}" onclick="this.closest('.color-variant-row').querySelector('.cv-sr-file').click()" title="Click to upload photo">
                                    @if ($cvUrl !== '')
                                        <img src="{{ $cvUrl }}" alt="{{ $cvName }}" style="width:100%;height:100%;object-fit:cover;">
                                    @else
                                        + Pic
                                    @endif
                                </div>
                                <input type="hidden" name="color_variant_existing_paths[]" value="{{ $cvPath }}">
                                <input type="file" name="color_variant_photos[]" accept="image/*" class="cv-sr-file" onchange="previewColorVariantPhoto(this)">
                                <label class="cv-upload-label" onclick="this.previousElementSibling.click()">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    <span>{{ $cvUrl !== '' ? 'Change Photo' : 'Upload Photo' }}</span>
                                </label>
                                <button type="button" onclick="removeColorRowFromCombo(this)" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;height:34px;min-width:30px;padding:0;">&times;</button>
                            </div>
                            <div class="cv-bottom-row">
                                <input type="text" name="color_variant_names[]" value="{{ $cvName }}" placeholder="Color Name" class="form-control cv-name-input" style="height:34px;font-size:12px;" oninput="syncAvailableColorsFromCombos()">
                                <div class="cv-code-wrap">
                                    <input type="color" value="{{ $cvPickerHex }}" class="cv-color-picker" oninput="syncCvCodeFromPicker(this)">
                                    <input type="text" name="color_variant_codes[]" value="{{ $cvCode }}" placeholder="#1D4ED8" class="cv-code-text" oninput="syncCvPickerFromText(this)">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
function syncAvailableColorsFromCombos() {
    const availInput = document.getElementById('availableColorsInput');
    if (!availInput) return;
    const rows = Array.from(document.querySelectorAll('#colorCombosContainer .color-variant-row'));
    const names = [];
    rows.forEach(row => {
        const nm = (row.querySelector('.cv-name-input')?.value || '').trim();
        const cd = (row.querySelector('.cv-code-text')?.value || '').trim();
        const val = nm || cd;
        if (val && !names.includes(val)) names.push(val);
    });
    if (names.length > 0) {
        availInput.value = names.join(', ');
    }
}

function syncCvCodeFromPicker(picker) {
    const textInput = picker.closest('.cv-code-wrap')?.querySelector('.cv-code-text');
    if (textInput) textInput.value = picker.value.toUpperCase();
    syncAvailableColorsFromCombos();
}

function syncCvPickerFromText(textInput) {
    const val = (textInput.value || '').trim();
    const picker = textInput.closest('.cv-code-wrap')?.querySelector('.cv-color-picker');
    if (picker && /^#[0-9A-Fa-f]{6}$/.test(val)) {
        picker.value = val;
    }
    syncAvailableColorsFromCombos();
}

function syncComboGroupNames(comboBox) {
    if (comboBox) {
        const comboName = (comboBox.querySelector('.cv-combo-name')?.value || 'Combo 1').trim() || 'Combo 1';
        comboBox.querySelectorAll('.cv-group-hidden').forEach(inp => {
            inp.value = comboName;
        });
        const count = comboBox.querySelectorAll('.color-variant-row').length;
        const badge = comboBox.querySelector('.cv-combo-min-badge');
        if (badge) badge.textContent = 'Min Qty: ' + count;
    }

    const comboCounts = Array.from(document.querySelectorAll('#colorCombosContainer .cv-combo-box'))
        .map(box => box.querySelectorAll('.color-variant-row').length)
        .filter(c => c > 0);
    if (comboCounts.length > 0) {
        const autoMin = Math.min(...comboCounts);
        document.querySelectorAll('#sizeRatiosContainer .row-minqty-input').forEach(inp => {
            inp.value = String(autoMin);
        });
        if (typeof recalcSetMinQty === 'function') {
            recalcSetMinQty();
        }
    }
    syncAvailableColorsFromCombos();
}

function addColorComboBox() {
    const container = document.getElementById('colorCombosContainer');
    if (!container) return;
    const nextNum = container.querySelectorAll('.cv-combo-box').length + 1;
    const box = document.createElement('div');
    box.className = 'cv-combo-box';
    box.innerHTML =
        '<div class="cv-combo-head">' +
            '<input type="text" value="Combo ' + nextNum + '" placeholder="Combo Name (e.g. Combo 1)" class="form-control cv-combo-name" oninput="syncComboGroupNames(this.closest(\'.cv-combo-box\'))">' +
            '<span class="cv-combo-min-badge">Min Qty: 0</span>' +
            '<button type="button" onclick="addColorToCombo(this.closest(\'.cv-combo-box\'))" class="btn btn-outline btn-sm" style="height:30px;font-size:11px;font-weight:700;padding:0 8px;color:#1D4ED8;border-color:#93C5FD;">+ Color</button>' +
            '<button type="button" onclick="this.closest(\'.cv-combo-box\').remove()" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;height:30px;min-width:28px;padding:0;">&times;</button>' +
        '</div>' +
        '<div class="cv-combo-rows" style="display:flex;flex-direction:column;gap:6px;"></div>';
    container.appendChild(box);
    addColorToCombo(box);
}

function addColorToCombo(comboBox) {
    if (!comboBox) return;
    const rowsWrap = comboBox.querySelector('.cv-combo-rows');
    const comboName = (comboBox.querySelector('.cv-combo-name')?.value || 'Combo 1').trim() || 'Combo 1';
    const row = document.createElement('div');
    row.className = 'color-variant-row';
    row.innerHTML =
        '<input type="hidden" name="color_variant_groups[]" value="' + comboName.replace(/"/g, '&quot;') + '" class="cv-group-hidden">' +
        '<div class="cv-top-row">' +
            '<div class="cv-thumb" onclick="this.closest(\'.color-variant-row\').querySelector(\'.cv-sr-file\').click()" title="Click to upload photo">+ Pic</div>' +
            '<input type="hidden" name="color_variant_existing_paths[]" value="">' +
            '<input type="file" name="color_variant_photos[]" accept="image/*" class="cv-sr-file" onchange="previewColorVariantPhoto(this)">' +
            '<label class="cv-upload-label" onclick="this.previousElementSibling.click()">' +
                '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>' +
                '<span>Upload Photo</span>' +
            '</label>' +
            '<button type="button" onclick="removeColorRowFromCombo(this)" class="btn btn-outline btn-sm" style="color:#DC2626;border-color:#FECACA;height:34px;min-width:30px;padding:0;">&times;</button>' +
        '</div>' +
        '<div class="cv-bottom-row">' +
            '<input type="text" name="color_variant_names[]" placeholder="Color Name" class="form-control cv-name-input" style="height:34px;font-size:12px;" oninput="syncAvailableColorsFromCombos()">' +
            '<div class="cv-code-wrap">' +
                '<input type="color" value="#1D4ED8" class="cv-color-picker" oninput="syncCvCodeFromPicker(this)">' +
                '<input type="text" name="color_variant_codes[]" value="#1D4ED8" placeholder="#1D4ED8" class="cv-code-text" oninput="syncCvPickerFromText(this)">' +
            '</div>' +
        '</div>';
    rowsWrap.appendChild(row);
    syncComboGroupNames(comboBox);
}

function removeColorRowFromCombo(btn) {
    const comboBox = btn.closest('.cv-combo-box');
    btn.closest('.color-variant-row')?.remove();
    if (comboBox) syncComboGroupNames(comboBox);
}

function previewColorVariantPhoto(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    const row = input.closest('.color-variant-row');
    const thumb = row ? row.querySelector('.cv-thumb') : null;
    const labelSpan = row ? row.querySelector('.cv-upload-label span') : null;
    if (!thumb) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        thumb.classList.add('has-img');
        thumb.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">';
        if (labelSpan) labelSpan.textContent = 'Change Photo';
    };
    reader.readAsDataURL(file);
}
</script>
