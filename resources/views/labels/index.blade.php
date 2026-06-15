{{-- resources/views/labels/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Print Labels')

@section('content')

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Print Labels</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Print Labels</li>
        </ul>
    </div>
</div>

<div class="main-content">
    <div class="row">

        {{-- ── LEFT: Add Products ─────────────────── --}}
        <div class="col-lg-8 mb-4">

            {{-- Search Box --}}
            <div class="card stretch stretch-full mb-4">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-search me-2 text-primary"></i>
                        Add products to generate Labels
                    </h6>
                </div>
                <div class="card-body">

                    <div class="position-relative mb-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white">
                                <i class="feather-search text-muted"></i>
                            </span>
                            <input type="text" id="productSearch" class="form-control"
                                   placeholder="Enter tag no, product name or HUID to search..."
                                   autocomplete="off">
                        </div>
                        <div id="searchDropdown" class="search-dropdown d-none"></div>
                    </div>

                    {{-- Products Table --}}
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Products</th>
                                    <th style="width:140px">No. of Labels</th>
                                    <th style="width:160px">Metal / Purity</th>
                                    <th style="width:110px">Weight (g)</th>
                                    <th style="width:120px">HUID</th>
                                    <th style="width:40px"></th>
                                </tr>
                            </thead>
                            <tbody id="selectedRows">
                                <tr id="emptyRow">
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="feather-tag d-block fs-28 mb-2"></i>
                                        Search and add products above to generate labels
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>

        </div>

        {{-- ── RIGHT: Settings + Preview ─────────── --}}
        <div class="col-lg-4 mb-4">

            {{-- Information to show --}}
            <div class="card stretch stretch-full mb-4">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-sliders me-2 text-info"></i>
                        Information to show in Labels
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        @foreach([
                            ['show_shop',    'Shop Name'],
                            ['show_product', 'Product Type'],
                            ['show_tag',     'Tag No'],
                            ['show_weight',  'Weight'],
                            ['show_huid',    'HUID Number'],
                            ['show_pcs',     'Pieces'],
                            ['show_price',   'Sale Price'],
                            ['show_qr',      'QR Code'],
                        ] as [$id, $label])
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox"
                                       id="{{ $id }}" checked>
                                <label class="form-check-label fw-semibold fs-13" for="{{ $id }}">
                                    {{ $label }}
                                </label>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <hr class="my-3">

                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-13">Label Size</label>
                        <select id="label_size" class="form-select form-select-sm">
                            <option value="small">Small  (38 × 25 mm)</option>
                            <option value="medium" selected>Medium (50 × 30 mm)</option>
                            <option value="large">Large  (70 × 40 mm)</option>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold fs-13">Labels per Row</label>
                        <select id="labels_per_row" class="form-select form-select-sm">
                            <option value="1">1 per row</option>
                            <option value="2" selected>2 per row</option>
                            <option value="3">3 per row</option>
                            <option value="4">4 per row</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Label count + Preview button --}}
            <div class="card">
                <div class="card-body text-center py-4">
                    <div class="mb-3">
                        <div class="fw-bold fs-28 text-primary" id="totalLabelCount">0</div>
                        <div class="text-muted fs-12">Total Labels to Print</div>
                    </div>
                    <button class="btn btn-primary btn-lg px-5" id="previewBtn"
                            onclick="openPreview()" disabled>
                        <i class="feather-printer me-2"></i> Preview & Print
                    </button>
                    <div class="text-muted fs-12 mt-2">Opens print-ready page in new tab</div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- Hidden POST form → preview page --}}
<form id="previewForm" action="{{ route('labels.preview') }}"
      method="POST" target="_blank">
    @csrf
    <input type="hidden" name="items"    id="formItems">
    <input type="hidden" name="settings" id="formSettings">
</form>

@endsection

@push('styles')
<style>
/* Search dropdown */
.search-dropdown{position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:1050;max-height:320px;overflow-y:auto}
.sdi{padding:10px 16px;cursor:pointer;border-bottom:1px solid #f1f5f9;transition:background .15s}
.sdi:last-child{border-bottom:none}
.sdi:hover{background:#f8fafc}
.sdi.added{background:#f0fdf4;cursor:not-allowed}
.sdi .tag{font-weight:700;color:#1e3a5f;font-size:13px}
.sdi .meta{font-size:11px;color:#94a3b8;margin-top:2px}
/* Table copy input */
.copy-input{width:90px;text-align:center;font-weight:700}
/* Soft danger btn */
.btn-soft-danger{background:#fee2e2;color:#b91c1c;border:none}
.btn-soft-danger:hover{background:#fecaca;color:#b91c1c}
</style>
@endpush

@push('scripts')
<script>
const selectedItems = {};   // { id: { ...data, copies } }
let searchTimer = null;

// ── Search ─────────────────────────────────────
document.getElementById('productSearch').addEventListener('input', function () {
    clearTimeout(searchTimer);
    const q = this.value.trim();
    if (!q) { closeDropdown(); return; }
    searchTimer = setTimeout(() => doSearch(q), 280);
});

document.addEventListener('click', e => {
    if (!e.target.closest('#productSearch') && !e.target.closest('#searchDropdown')) {
        closeDropdown();
    }
});

function doSearch(q) {
    fetch(`{{ route('labels.search') }}?q=${encodeURIComponent(q)}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(items => renderDropdown(items))
    .catch(() => closeDropdown());
}

const METAL_COLOR = {
    gold:'#f59e0b', silver:'#6b7280', platinum:'#8b5cf6',
    diamond:'#06b6d4', other:'#10b981'
};

function renderDropdown(items) {
    const dd = document.getElementById('searchDropdown');
    if (!items.length) {
        dd.innerHTML = `<div class="sdi text-muted fs-13"><i class="feather-alert-circle me-2"></i>No products found</div>`;
        dd.classList.remove('d-none'); return;
    }
    dd.innerHTML = items.map(item => {
        const added = !!selectedItems[item.id];
        const mc    = METAL_COLOR[item.metal_type?.toLowerCase()] || '#10b981';
        const safeItem = encodeURIComponent(JSON.stringify(item));
        return `
        <div class="sdi ${added ? 'added' : ''}"
             onclick="${added ? '' : `addProduct('${safeItem}')`}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="tag">${item.tag_no}</span>
                    <span class="ms-2" style="font-size:10px;background:${mc}22;color:${mc};padding:1px 7px;border-radius:4px;font-weight:700">
                        ${item.metal_type} ${item.purity}
                    </span>
                    ${added ? '<span class="ms-2 badge bg-success" style="font-size:10px">Added ✓</span>' : ''}
                </div>
                <span class="fw-bold text-success fs-12">
                    ₹${parseFloat(item.sale_price || 0).toLocaleString('en-IN')}
                </span>
            </div>
            <div class="meta">
                ${item.product_type} &nbsp;|&nbsp; ${item.product_name}
                &nbsp;|&nbsp; Wt: ${item.gross_weight}g
                ${item.huid_number ? '&nbsp;|&nbsp; HUID: <strong>' + item.huid_number + '</strong>' : ''}
            </div>
        </div>`;
    }).join('');
    dd.classList.remove('d-none');
}

function closeDropdown() {
    document.getElementById('searchDropdown').classList.add('d-none');
}

// ── Add product ────────────────────────────────
function addProduct(encoded) {
    const item = JSON.parse(decodeURIComponent(encoded));
    if (selectedItems[item.id]) return;
    selectedItems[item.id] = { ...item, copies: 1 };
    closeDropdown();
    document.getElementById('productSearch').value = '';
    renderTable();
    updateCount();
}

// ── Remove product ─────────────────────────────
function removeProduct(id) {
    delete selectedItems[id];
    renderTable();
    updateCount();
}

// ── Update copies ──────────────────────────────
function updateCopies(id, val) {
    const n = Math.max(1, Math.min(100, parseInt(val) || 1));
    if (selectedItems[id]) selectedItems[id].copies = n;
    updateCount();
}

// ── Render table rows ──────────────────────────
function renderTable() {
    const tbody = document.getElementById('selectedRows');
    const ids   = Object.keys(selectedItems);

    if (!ids.length) {
        tbody.innerHTML = `
        <tr id="emptyRow">
            <td colspan="6" class="text-center py-5 text-muted">
                <i class="feather-tag d-block fs-28 mb-2"></i>
                Search and add products above to generate labels
            </td>
        </tr>`;
        return;
    }

    tbody.innerHTML = ids.map(id => {
        const item = selectedItems[id];
        const mc   = METAL_COLOR[item.metal_type?.toLowerCase()] || '#10b981';
        return `
        <tr>
            <td>
                <div class="fw-bold text-primary fs-13">${item.tag_no}</div>
                <div class="fs-12 text-muted">${item.product_type}
                    ${item.product_name ? ' · ' + item.product_name : ''}
                </div>
            </td>
            <td>
                <input type="number" class="form-control form-control-sm copy-input"
                       value="${item.copies}" min="1" max="100"
                       onchange="updateCopies(${id},this.value)"
                       oninput="updateCopies(${id},this.value)">
            </td>
            <td>
                <span style="font-size:11px;background:${mc}22;color:${mc};padding:2px 8px;border-radius:4px;font-weight:700">
                    ${item.metal_type}
                </span>
                <span class="text-muted fs-12 ms-1">${item.purity}</span>
            </td>
            <td class="fw-semibold">${item.gross_weight} g</td>
            <td>
                ${item.huid_number
                    ? `<span style="font-family:monospace;font-weight:700;letter-spacing:1px">${item.huid_number}</span>`
                    : '<span class="text-muted fs-12">—</span>'}
            </td>
            <td class="text-center">
                <button class="btn btn-sm btn-soft-danger px-2"
                        onclick="removeProduct(${id})" title="Remove">
                    <i class="feather-trash-2"></i>
                </button>
            </td>
        </tr>`;
    }).join('');
}

// ── Update total count + enable button ─────────
function updateCount() {
    let total = 0;
    Object.values(selectedItems).forEach(i => total += (i.copies || 1));
    document.getElementById('totalLabelCount').textContent = total;
    document.getElementById('previewBtn').disabled = total === 0;
}

// ── Open preview in new tab ────────────────────
function openPreview() {
    const ids = Object.keys(selectedItems);
    if (!ids.length) return;

    const items = ids.map(id => ({
        id:     parseInt(id),
        copies: selectedItems[id].copies || 1,
    }));

    const settings = {
        show_shop:    document.getElementById('show_shop').checked,
        show_product: document.getElementById('show_product').checked,
        show_tag:     document.getElementById('show_tag').checked,
        show_weight:  document.getElementById('show_weight').checked,
        show_huid:    document.getElementById('show_huid').checked,
        show_pcs:     document.getElementById('show_pcs').checked,
        show_price:   document.getElementById('show_price').checked,
        show_qr:      document.getElementById('show_qr').checked,
        label_size:   document.getElementById('label_size').value,
        per_row:      parseInt(document.getElementById('labels_per_row').value),
    };

    document.getElementById('formItems').value    = JSON.stringify(items);
    document.getElementById('formSettings').value = JSON.stringify(settings);
    document.getElementById('previewForm').submit();
}
</script>
@endpush