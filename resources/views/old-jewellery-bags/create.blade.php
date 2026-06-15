{{-- resources/views/old-jewellery-bags/create.blade.php --}}
@extends('layouts.app')
@section('title', 'Create Old Jewellery Bag')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Create Old Jewellery Bag</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('old-jewellery-bags.index') }}">OJ Bags</a></li>
            <li class="breadcrumb-item">New Bag</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('old-jewellery-bags.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="main-content">
    <form id="bagForm" novalidate>
        @csrf

        {{-- SECTION 1 — Bag Details --}}
        <div class="card stretch stretch-full mb-4">
            <div class="card-header py-3">
                <h6 class="fw-bold mb-0"><i class="feather-package me-2 text-warning"></i>Bag Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold fs-12">Metal Type <span class="text-danger">*</span></label>
                        <select id="metal_type" class="form-select">
                            <option value="gold">🟡 Gold</option>
                            <option value="silver">⚪ Silver</option>
                            <option value="platinum">🔘 Platinum</option>
                            <option value="mixed">🔀 Mixed</option>
                        </select>
                    </div>
                    <div class="col-lg-9 col-md-6">
                        <label class="form-label fw-semibold fs-12">Description / Notes</label>
                        <input type="text" id="bag_description" class="form-control" placeholder="e.g. Gold exchange lot — March 2026, Customer exchange batch...">
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 2 — Search & Add Items --}}
        <div class="card stretch stretch-full mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="fw-bold mb-0">
                    <i class="feather-search me-2 text-primary"></i>Search & Add Old Jewellery Items
                    <span class="badge bg-soft-primary text-primary ms-2" id="selectedBadge">0 selected</span>
                </h6>
                <div style="position:relative;width:100%;max-width:480px;">
                    <div class="input-group">
                        <div class="input-group-text bg-warning text-white border-0"><i class="feather-search"></i></div>
                        <input type="text" id="ojSearch" class="form-control border-warning"
                               placeholder="Search by invoice no, customer name, description..."
                               autocomplete="off" oninput="debounceOJSearch(this.value)">
                        <button type="button" class="btn btn-light border" onclick="clearOJSearch()"><i class="feather-x"></i></button>
                    </div>
                    <div id="ojSearchDropdown" class="oj-search-dropdown d-none"></div>
                </div>
            </div>

            {{-- Unbagged items grid —show all by default --}}
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <div class="fs-12 text-muted">
                        <i class="feather-info me-1 text-warning"></i>
                        Showing <strong id="availableCount">{{ $unbaggedItems->count() }}</strong> unbagged items available.
                        Click an item to add it to this bag.
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="selectAll()">Select All</button>
                        <button type="button" class="btn btn-sm btn-outline-danger"  onclick="deselectAll()">Clear</button>
                    </div>
                </div>

                @if($unbaggedItems->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="feather-package d-block mb-2" style="font-size:40px;opacity:.2"></i>
                    <div class="fs-14 fw-semibold mb-1">No unbagged old jewellery items</div>
                    <div class="fs-13">All received items have been assigned to bags.</div>
                </div>
                @else
                <div class="row g-3" id="ojItemsGrid">
                    @foreach($unbaggedItems as $item)
                    <div class="col-lg-4 col-md-6 oj-grid-item"
                         data-id="{{ $item->id }}"
                         data-metal="{{ $item->metal_type }}"
                         data-invoice="{{ strtolower($item->salesTransaction?->invoice_no ?? '') }}"
                         data-customer="{{ strtolower($item->salesTransaction?->customer?->name ?? 'walk-in') }}"
                         data-desc="{{ strtolower($item->description ?? '') }}">
                        <div class="oj-item-card" id="ojcard_{{ $item->id }}" onclick="toggleItem({{ $item->id }}, this)">
                            <div class="oj-item-check" id="ojcheck_{{ $item->id }}"><i class="feather-check"></i></div>
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <div class="oj-metal-badge">
                                    @php $icons=['gold'=>'🟡','silver'=>'⚪','platinum'=>'🔘']; @endphp
                                    {{ $icons[$item->metal_type] ?? '🔘' }}
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="fw-semibold fs-13 text-truncate">{{ $item->description ?: '(no description)' }}</div>
                                    <div class="fs-11 text-muted">{{ ucfirst($item->metal_type) }} · {{ $item->purity }}</div>
                                </div>
                                <span class="badge bg-soft-warning text-warning fs-10">{{ $item->item_no }}</span>
                            </div>
                            <div class="row g-1 fs-11">
                                <div class="col-4 text-center">
                                    <div class="text-muted">Gross</div>
                                    <div class="fw-bold">{{ number_format($item->gross_weight,3) }}g</div>
                                </div>
                                <div class="col-4 text-center" style="border-left:1px solid #e5e7eb;border-right:1px solid #e5e7eb">
                                    <div class="text-muted">Net</div>
                                    <div class="fw-bold text-success">{{ number_format($item->net_weight,3) }}g</div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="text-muted">Value</div>
                                    <div class="fw-bold text-primary">₹{{ number_format($item->exchange_value,0) }}</div>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                                <span class="fs-11 text-muted">
                                    <i class="feather-file-text me-1"></i>
                                    {{ $item->salesTransaction?->invoice_no ?? '—' }}
                                </span>
                                <span class="fs-11 text-muted text-truncate" style="max-width:100px">
                                    {{ $item->salesTransaction?->customer?->name ?? 'Walk-in' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- SECTION 3 — Selected Summary --}}
        <div class="card mb-4" style="background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);border:none;" id="summaryCard">
            <div class="card-header py-3" style="background:rgba(0,0,0,0.15);border-bottom:1px solid rgba(255,255,255,0.1);">
                <h6 class="fw-bold mb-0 text-white"><i class="feather-bar-chart-2 me-2 text-warning"></i>Bag Summary</h6>
            </div>
            <div class="card-body py-4 text-white">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-2 col-6 text-center">
                        <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Selected Items</div>
                        <div class="fw-bold" style="font-size:36px;line-height:1" id="sum_items">0</div>
                    </div>
                    <div class="col-lg-2 col-6 text-center">
                        <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Total Gross Wt</div>
                        <div class="fw-bold fs-20" id="sum_gross">0.000g</div>
                    </div>
                    <div class="col-lg-2 col-6 text-center">
                        <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Total Dust Wt</div>
                        <div class="fw-bold fs-20 text-warning" id="sum_dust">0.000g</div>
                    </div>
                    <div class="col-lg-2 col-6 text-center">
                        <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Total Net Wt</div>
                        <div class="fw-bold fs-20 text-success" id="sum_net">0.000g</div>
                    </div>
                    <div class="col-lg-2 col-6 text-center">
                        <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Total Value</div>
                        <div class="fw-bold fs-18 text-warning" id="sum_value">₹0.00</div>
                    </div>
                    <div class="col-lg-2 col-12">
                        <button type="submit" class="btn btn-success fw-bold w-100" id="submitBtn"
                                style="height:52px;font-size:16px;">
                            <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                            <i class="feather-package me-2" id="btnIcon"></i>
                            <span id="btnText">Create Bag</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(130%);transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.t-ok{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.t-err{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}

.oj-item-card{position:relative;border:2px solid #e5e7eb;border-radius:12px;padding:14px;cursor:pointer;transition:all .18s;background:#fff;user-select:none;}
.oj-item-card:hover{border-color:#f59e0b;background:#fffbeb;box-shadow:0 4px 16px rgba(245,158,11,.15);}
.oj-item-card.selected{border-color:#10b981;background:#f0fdf4;box-shadow:0 4px 16px rgba(16,185,129,.2);}
.oj-item-check{position:absolute;top:8px;right:8px;width:22px;height:22px;border-radius:50%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:11px;color:transparent;transition:all .15s;}
.oj-item-card.selected .oj-item-check{background:#10b981;color:#fff;}
.oj-metal-badge{font-size:22px;flex-shrink:0;}

.oj-search-dropdown{position:absolute;top:calc(100% + 5px);left:0;right:0;z-index:1060;background:#fff;border-radius:10px;box-shadow:0 16px 48px rgba(0,0,0,.18);max-height:340px;overflow-y:auto;border:1px solid #e2e8f0;}
.oj-drop-item{padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;transition:background .12s}
.oj-drop-item:hover{background:#fffbeb}
.oj-drop-item:last-child{border-bottom:none}
</style>
@endpush

@push('scripts')
<script>
// All available items data from server (for JS summary calc)
const OJ_ITEMS_DATA = @json($unbaggedItemsJson);

let selectedIds = new Set();
let searchTimer = null;

// ── Toggle item selection ─────────────────────────────────────────────────────
function toggleItem(id, cardEl) {
    if (selectedIds.has(id)) {
        selectedIds.delete(id);
        cardEl.classList.remove('selected');
    } else {
        selectedIds.add(id);
        cardEl.classList.add('selected');
    }
    updateSummary();
}

function selectAll() {
    document.querySelectorAll('.oj-grid-item').forEach(function(wrapper) {
        var id   = parseInt(wrapper.dataset.id);
        var card = document.getElementById('ojcard_' + id);
        if (card && wrapper.style.display !== 'none') {
            selectedIds.add(id);
            card.classList.add('selected');
        }
    });
    updateSummary();
}

function deselectAll() {
    selectedIds.clear();
    document.querySelectorAll('.oj-item-card').forEach(function(c) { c.classList.remove('selected'); });
    updateSummary();
}

// ── Summary recalc ────────────────────────────────────────────────────────────
function updateSummary() {
    var count = 0, gross = 0, dust = 0, net = 0, val = 0;
    selectedIds.forEach(function(id) {
        var d = OJ_ITEMS_DATA.find(function(x){ return x.id === id; });
        if (!d) return;
        count++;
        gross += d.gross_weight;
        dust  += d.dust_weight;
        net   += d.net_weight;
        val   += d.exchange_value;
    });
    document.getElementById('sum_items').textContent  = count;
    document.getElementById('sum_gross').textContent  = gross.toFixed(3) + 'g';
    document.getElementById('sum_dust').textContent   = dust.toFixed(3) + 'g';
    document.getElementById('sum_net').textContent    = net.toFixed(3) + 'g';
    document.getElementById('sum_value').textContent  = '₹' + val.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
    document.getElementById('selectedBadge').textContent = count + ' selected';
}

// ── Search / filter grid ──────────────────────────────────────────────────────
function debounceOJSearch(val) {
    clearTimeout(searchTimer);
    if (!val.trim()) {
        // Show all grid items
        document.querySelectorAll('.oj-grid-item').forEach(function(el){ el.style.display=''; });
        document.getElementById('ojSearchDropdown').classList.add('d-none');
        updateAvailableCount();
        return;
    }
    searchTimer = setTimeout(function() { filterGrid(val.toLowerCase()); }, 200);
}

function filterGrid(q) {
    var visible = 0;
    document.querySelectorAll('.oj-grid-item').forEach(function(el) {
        var match = el.dataset.invoice.includes(q)   ||
                    el.dataset.customer.includes(q)  ||
                    el.dataset.desc.includes(q)      ||
                    el.dataset.metal.includes(q);
        el.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    updateAvailableCount(visible);
}

function updateAvailableCount(count) {
    var total = count !== undefined ? count : document.querySelectorAll('.oj-grid-item:not([style*="none"])').length;
    document.getElementById('availableCount').textContent = total;
}

function clearOJSearch() {
    document.getElementById('ojSearch').value = '';
    document.querySelectorAll('.oj-grid-item').forEach(function(el){ el.style.display=''; });
    document.getElementById('ojSearchDropdown').classList.add('d-none');
    updateAvailableCount();
}

// ── Submit ────────────────────────────────────────────────────────────────────
document.getElementById('bagForm').addEventListener('submit', function(e) {
    e.preventDefault();
    if (selectedIds.size === 0) {
        showToast('Select at least one item to create a bag!', 'err');
        return;
    }
    var metal = document.getElementById('metal_type').value;
    if (!metal) { showToast('Please select metal type.', 'err'); return; }

    var btn = document.getElementById('submitBtn');
    var sp  = document.getElementById('btnSpinner');
    var bi  = document.getElementById('btnIcon');
    var bt  = document.getElementById('btnText');
    btn.disabled = true; sp.classList.remove('d-none'); bi.classList.add('d-none'); bt.textContent = 'Creating...';

    fetch('{{ route("old-jewellery-bags.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            metal_type:  metal,
            description: document.getElementById('bag_description').value.trim(),
            item_ids:    Array.from(selectedIds),
        })
    }).then(function(r){ return r.json(); }).then(function(data) {
        btn.disabled = false; sp.classList.add('d-none'); bi.classList.remove('d-none'); bt.textContent = 'Create Bag';
        if (data.status === 'success') {
            showToast(data.message, 'ok');
            setTimeout(function(){ window.location.href = data.redirect; }, 1500);
        } else {
            showToast(data.message || 'Something went wrong!', 'err');
        }
    }).catch(function() {
        btn.disabled = false; sp.classList.add('d-none'); bi.classList.remove('d-none'); bt.textContent = 'Create Bag';
        showToast('Network error. Try again.', 'err');
    });
});

// ── Toast ────────────────────────────────────────────────────────────────────
var toastT = null;
function showToast(msg, type) {
    var el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    document.getElementById('toastIcon').textContent    = type==='ok'?'✅':'❌';
    el.className = 'ajax-toast ' + (type==='ok'?'t-ok':'t-err'); el.classList.add('show');
    clearTimeout(toastT); toastT = setTimeout(function(){ el.classList.remove('show'); }, 4500);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }
</script>
@endpush