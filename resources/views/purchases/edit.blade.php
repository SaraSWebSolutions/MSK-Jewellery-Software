{{-- resources/views/purchases/edit.blade.php --}}
@extends('layouts.app')
@section('title', 'Edit Purchase — {{ $purchase->purchase_no }}')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Purchase — {{ $purchase->purchase_no }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Purchases</a></li>
            <li class="breadcrumb-item"><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->purchase_no }}</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-12">
            <form id="editPurchaseForm" novalidate>
                @csrf
                @method('PUT')

                {{-- ── Section 1: Supplier & Invoice ── --}}
                <div class="card stretch stretch-full mb-4">
                    <div class="card-header py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="feather-user me-2 text-primary"></i>Supplier & Invoice Details
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Supplier <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-user"></i></div>
                                    <select id="contact_id" class="form-control">
                                        <option value="">-- Select Supplier --</option>
                                        @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}" {{ $purchase->contact_id == $s->id ? 'selected' : '' }}>
                                            {{ $s->name }} @if($s->code)({{ $s->code }})@endif
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field-error" id="contact_idError"></div>
                            </div>
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Supplier Bill Date <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-calendar"></i></div>
                                    <input type="date" id="purchase_date" class="form-control"
                                           value="{{ $purchase->purchase_date->format('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Invoice No</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-file-text"></i></div>
                                    <input type="text" id="invoice_no" class="form-control"
                                           value="{{ $purchase->invoice_no }}">
                                </div>
                            </div>
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Reference No</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-hash"></i></div>
                                    <input type="text" id="reference_no" class="form-control"
                                           value="{{ $purchase->reference_no }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Section 2: Metal Lines Table ── --}}
                <div class="card stretch stretch-full mb-4">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold mb-0">
                            <i class="feather-layers me-2 text-warning"></i>
                            Metal / Product Lines
                            <span class="badge bg-soft-warning text-warning ms-2" id="itemCountBadge">
                                {{ $purchase->items->count() }} item{{ $purchase->items->count() !== 1 ? 's' : '' }}
                            </span>
                        </h6>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addMetalRow()">
                            <i class="feather-plus me-1"></i> Add Metal Line
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="overflow-x: auto;">
                            <table class="table table-bordered mb-0 metal-table" id="metalTable" style="min-width: 1650px;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center col-sno">#</th>
                                        <th class="col-metal">Metal Type</th>
                                        <th class="col-purity">Purity</th>
                                        <th class="col-hsn">HSN Code</th>
                                        <th class="col-pcs">Pcs</th>
                                        <th class="col-weight">Gross Wt (g)</th>
                                        <th class="col-rate">Rate/g (₹)</th>
                                        <th class="col-taxable">Taxable Amt</th>
                                        <th class="col-gst">CGST %</th>
                                        <th class="col-gst">SGST %</th>
                                        <th class="col-huid">HUID Charges (₹)</th>
                                        <th class="col-huidgst">HUID CGST %</th>
                                        <th class="col-huidgst">HUID SGST %</th>
                                        <th class="col-total">Line Total</th>
                                        <th class="col-split">Split Wt</th>
                                        <th class="col-action"></th>
                                    </tr>
                                </thead>
                                <tbody id="metalRows">
                                    {{-- Existing items loaded by JS --}}
                                </tbody>
                                <tfoot>
                                    <tr class="table-light fw-bold">
                                        <td colspan="4" class="text-end text-muted" style="font-size:12px;">TOTALS →</td>
                                        <td id="foot_pcs" class="fw-bold text-secondary">0</td>
                                        <td id="foot_weight" class="fw-bold text-primary">0.000 g</td>
                                        <td>—</td>
                                        <td id="foot_taxable" class="fw-bold">₹0.00</td>
                                        <td colspan="2">—</td>
                                        <td id="foot_huid" class="fw-bold">₹0.00</td>
                                        <td colspan="2">—</td>
                                        <td id="foot_total" class="fw-bold text-success">₹0.00</td>
                                        <td>—</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ── Section 3: Adjustments (Discount / TDS / TCS) ── --}}
                <div class="card stretch stretch-full mb-4">
                    <div class="card-header py-3">
                        <h6 class="fw-bold mb-0">
                            <i class="feather-sliders me-2 text-info"></i>Adjustments & Deductions
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">

                            {{-- Discount --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Discount
                                    <span class="text-muted fw-normal fs-12 ms-1">(deducted from total)</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-tag"></i></div>
                                    <input type="number" id="discount_type_toggle" class="form-control"
                                           style="max-width:80px;border-right:0;"
                                           value="{{ $purchase->discount_value ?? 0 }}"
                                           step="0.01" min="0" oninput="calcSummary()" title="Discount value">
                                    <select id="discount_type" class="form-select"
                                            style="max-width:80px;border-radius:0;" onchange="calcSummary()">
                                        <option value="amount" {{ ($purchase->discount_type ?? 'amount') === 'amount' ? 'selected' : '' }}>₹</option>
                                        <option value="percent" {{ ($purchase->discount_type ?? 'amount') === 'percent' ? 'selected' : '' }}>%</option>
                                    </select>
                                    <span class="input-group-text bg-light fw-bold text-danger"
                                          id="discount_display" style="min-width:90px;">
                                        ₹{{ number_format($purchase->discount_amount ?? 0, 2) }}
                                    </span>
                                </div>
                                <div class="form-text text-muted fs-12">Enter flat amount (₹) or percentage (%) discount on grand total</div>
                            </div>

                            {{-- TDS --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    TDS — Tax Deducted at Source
                                    <span class="text-muted fw-normal fs-12 ms-1">(deducted)</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-arrow-down-circle text-danger"></i></div>
                                    <input type="number" id="tds_percent" class="form-control"
                                           style="max-width:80px;border-right:0;"
                                           value="{{ $purchase->tds_percent ?? 0 }}"
                                           step="0.01" min="0" max="100" oninput="calcSummary()" title="TDS %">
                                    <span class="input-group-text" style="border-radius:0;">%</span>
                                    <span class="input-group-text bg-light fw-bold text-danger"
                                          id="tds_display" style="min-width:90px;">
                                        ₹{{ number_format($purchase->tds_amount ?? 0, 2) }}
                                    </span>
                                </div>
                                <div class="form-text text-muted fs-12">TDS % on taxable amount — deducted before payment to supplier</div>
                            </div>

                            {{-- TCS --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    TCS — Tax Collected at Source
                                    <span class="text-muted fw-normal fs-12 ms-1">(added)</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-arrow-up-circle text-success"></i></div>
                                    <input type="number" id="tcs_percent" class="form-control"
                                           style="max-width:80px;border-right:0;"
                                           value="{{ $purchase->tcs_percent ?? 0 }}"
                                           step="0.01" min="0" max="100" oninput="calcSummary()" title="TCS %">
                                    <span class="input-group-text" style="border-radius:0;">%</span>
                                    <span class="input-group-text bg-light fw-bold text-success"
                                          id="tcs_display" style="min-width:90px;">
                                        ₹{{ number_format($purchase->tcs_amount ?? 0, 2) }}
                                    </span>
                                </div>
                                <div class="form-text text-muted fs-12">TCS % on taxable amount — collected from supplier & remitted to govt</div>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- ── Grand Total Summary Card ── --}}
                <div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f,#2d5986);border:none;">
                    <div class="card-body py-4">
                        <div class="row text-white g-2">
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Total Pcs</div>
                                <div class="fw-bold fs-18" id="sum_pcs">0</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Total Weight</div>
                                <div class="fw-bold fs-18" id="sum_weight">{{ number_format($purchase->items->sum('gross_weight'), 3) }} g</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Taxable Amt</div>
                                <div class="fw-bold fs-18" id="sum_taxable">₹{{ number_format($purchase->grand_taxable, 2) }}</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Total Tax</div>
                                <div class="fw-bold fs-18 text-warning" id="sum_tax">₹{{ number_format($purchase->grand_tax, 2) }}</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">
                                    <span class="text-warning">- Disc</span> /
                                    <span class="text-danger">- TDS</span> /
                                    <span class="text-success">+ TCS</span>
                                </div>
                                <div class="fw-bold fs-14" id="sum_adjustments">
                                    −₹{{ number_format($purchase->discount_amount ?? 0, 2) }}
                                    / −₹{{ number_format($purchase->tds_amount ?? 0, 2) }}
                                    / +₹{{ number_format($purchase->tcs_amount ?? 0, 2) }}
                                </div>
                            </div>
                            <div class="col-6 col-md-2 text-center">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Net Payable</div>
                                <div class="fw-bold fs-24 text-success" id="sum_total">₹{{ number_format($purchase->net_payable ?? $purchase->grand_total, 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Notes --}}
                <div class="card stretch stretch-full mb-4">
                    <div class="card-body">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea id="notes" class="form-control" rows="2">{{ $purchase->notes }}</textarea>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="d-flex gap-2 justify-content-end mb-4">
                    <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-light-brand">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                        <i class="feather-save me-2" id="btnIcon"></i>
                        <span id="btnText">Update Purchase</span>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
/* ── Toast ── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,0.15);transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none}
.field-error.show{display:block}

/* ── Metal Table ── */
.metal-table { border-collapse: separate; border-spacing: 0; }
.metal-table thead th {
    background: #f1f5f9;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #475569;
    padding: 10px 10px;
    white-space: nowrap;
    border-bottom: 2px solid #e2e8f0;
}
.metal-table tbody td { padding: 8px 8px; vertical-align: middle; border-color: #e9ecef; }
.metal-table tfoot td { padding: 10px 8px; font-size: 13px; }

/* Column widths */
.col-sno    { width: 48px;  min-width: 48px; }
.col-metal  { width: 130px; min-width: 130px; }
.col-purity { width: 130px; min-width: 130px; }
.col-hsn    { width: 110px; min-width: 110px; }
.col-pcs    { width: 80px;  min-width: 80px; }
.col-weight { width: 130px; min-width: 130px; }
.col-rate   { width: 130px; min-width: 130px; }
.col-taxable{ width: 140px; min-width: 140px; }
.col-gst    { width: 100px; min-width: 100px; }
.col-huid   { width: 150px; min-width: 150px; }
.col-huidgst{ width: 100px; min-width: 100px; }
.col-total  { width: 140px; min-width: 140px; }
.col-split  { width: 110px; min-width: 110px; }
.col-action { width: 44px;  min-width: 44px; }

/* Input styles in table */
.metal-table .form-control,
.metal-table .form-select {
    font-size: 13px; padding: 6px 10px; height: 36px;
    width: 100%; min-width: 100%; border-radius: 6px;
}
.metal-table .input-group .form-control { min-width: 0; }
.metal-table .input-group-text {
    padding: 4px 8px; font-size: 12px; height: 36px;
    background: #f8fafc; color: #64748b;
}

/* Calculated / read-only fields */
.calc-field { background:#f0f9ff!important; font-weight:700; color:#1e3a5f; border-color:#bae6fd!important; cursor:default; }
.line-total { background:#f0fdf4!important; font-weight:800; color:#059669; border-color:#bbf7d0!important; cursor:default; }

/* Split info */
.split-badge { display:inline-flex; align-items:center; gap:4px; background:#eff6ff; color:#1d4ed8; font-size:11px; font-weight:600; padding:4px 8px; border-radius:6px; border:1px solid #bfdbfe; white-space:nowrap; }
.no-split-badge { display:inline-flex; align-items:center; color:#94a3b8; font-size:11px; padding:4px 6px; }

/* Row with splits */
.has-splits td { background:#fffbeb!important; }
.has-splits:hover td { background:#fef3c7!important; }

/* Row number badge */
.row-num { width:28px; height:28px; background:#e0e7ff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700; color:#4f46e5; margin:auto; flex-shrink:0; }

/* Remove button */
.btn-remove-row { width:30px; height:30px; background:#fee2e2; border:none; border-radius:50%; color:#b91c1c; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:13px; transition:background 0.15s; flex-shrink:0; margin:auto; }
.btn-remove-row:hover:not(:disabled) { background:#fecaca; }
.btn-remove-row:disabled { background:#f3f4f6; color:#d1d5db; cursor:not-allowed; }

/* Stripe rows */
.metal-table tbody tr:nth-child(even) td { background:#fafbfc; }
.metal-table tbody tr:hover:not(.has-splits) td { background:#f0f7ff!important; }

/* Min weight hint */
.min-wt-hint { font-size:10px; color:#d97706; margin-top:2px; display:block; }
</style>
@endpush

@push('scripts')
<script>
let rowCount = 0;
let toastTimer = null;

function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (t === 'success' ? 'toast-success' : 'toast-error');
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function fmt(n) {
    return '₹' + parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Build row HTML ───────────────────────────────────────────────────────
function buildRow(idx, data = {}) {
    const hasSplits   = (data.split_weight ?? 0) > 0;
    const splitWeight = parseFloat(data.split_weight ?? 0).toFixed(3);
    const existingId  = data.id ? `data-item-id="${data.id}"` : '';

    const metalOptions = ['gold', 'silver', 'platinum', 'diamond', 'other']
        .map(v => `<option value="${v}" ${(data.metal_type || 'gold') === v ? 'selected' : ''}>${v.charAt(0).toUpperCase() + v.slice(1)}</option>`)
        .join('');

    const purities = {
        '24KT':'24KT (99.9%)','22KT':'22KT (91.6%)','18KT':'18KT (75%)','14KT':'14KT (58.5%)',
        '999':'999 Fine','925':'925 Sterling','80':'80','950':'Platinum 950','Other':'Other'
    };
    const purityOptions = '<option value="">— Select —</option>' +
        Object.entries(purities).map(([v, l]) =>
            `<option value="${v}" ${(data.purity || '22KT') === v ? 'selected' : ''}>${l}</option>`
        ).join('');

    // ✅ Pcs value — pre-fill from existing item or default 1
    const pcsVal = data.pieces ?? 1;

    return `
    <tr id="row_${idx}" data-idx="${idx}" ${existingId} class="${hasSplits ? 'has-splits' : ''}">

        <td class="text-center">
            <div class="row-num">${idx}</div>
        </td>

        <td>
            <select class="form-select" name="metal_type_${idx}" onchange="calcRow(${idx})">${metalOptions}</select>
        </td>

        <td>
            <select class="form-select" name="purity_${idx}">${purityOptions}</select>
        </td>

        <td>
            <input type="text" class="form-control" name="hsn_code_${idx}"
                   value="${data.hsn_code || '71131910'}" placeholder="71131910">
        </td>

        {{-- ✅ NEW: Pcs column --}}
        <td>
            <input type="number" class="form-control text-center" name="pieces_${idx}"
                   value="${pcsVal}" min="1" step="1" placeholder="1"
                   oninput="calcRow(${idx})">
        </td>

        <td>
            <input type="number" class="form-control" name="gross_weight_${idx}"
                   value="${data.gross_weight || ''}" placeholder="0.000"
                   step="0.001" min="${hasSplits ? splitWeight : '0.001'}"
                   oninput="calcRow(${idx})">
            ${hasSplits ? `<span class="min-wt-hint">⚠ Min: ${splitWeight}g (split)</span>` : ''}
        </td>

        <td>
            <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number" class="form-control" name="rate_per_gram_${idx}"
                       value="${data.rate_per_gram || ''}" placeholder="0.00" step="0.01"
                       oninput="calcRow(${idx})">
            </div>
        </td>

        <td>
            <input type="text" class="form-control calc-field" id="taxable_${idx}"
                   value="${data.taxable_amount ? fmt(data.taxable_amount) : ''}"
                   readonly placeholder="Auto">
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="cgst_rate_${idx}"
                       value="${data.cgst_rate ?? 1.5}" step="0.01" oninput="calcRow(${idx})">
                <span class="input-group-text">%</span>
            </div>
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="sgst_rate_${idx}"
                       value="${data.sgst_rate ?? 1.5}" step="0.01" oninput="calcRow(${idx})">
                <span class="input-group-text">%</span>
            </div>
        </td>

        <td>
            <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number" class="form-control" name="huid_charges_${idx}"
                       value="${data.huid_charges ?? 0}" step="0.01" oninput="calcRow(${idx})">
            </div>
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="huid_cgst_rate_${idx}"
                       value="${data.huid_cgst_rate ?? 9}" step="0.01" oninput="calcRow(${idx})" title="CGST% on HUID">
                <span class="input-group-text">%</span>
            </div>
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="huid_sgst_rate_${idx}"
                       value="${data.huid_sgst_rate ?? 9}" step="0.01" oninput="calcRow(${idx})" title="SGST% on HUID">
                <span class="input-group-text">%</span>
            </div>
        </td>

        <td>
            <input type="text" class="form-control line-total" id="line_total_${idx}"
                   value="${data.total_amount ? fmt(data.total_amount) : ''}"
                   readonly placeholder="—">
        </td>

        <td class="text-center">
            ${hasSplits
                ? `<div class="split-badge"><i class="feather-scissors" style="font-size:10px"></i> ${splitWeight}g</div>`
                : `<div class="no-split-badge">—</div>`
            }
        </td>

        <td class="text-center">
            <button type="button" class="btn-remove-row"
                    onclick="removeRow(${idx})"
                    title="${hasSplits ? 'Cannot remove — has splits' : 'Remove row'}"
                    ${hasSplits ? 'disabled' : ''}>✕</button>
        </td>
    </tr>`;
}

// ── Add / Remove rows ────────────────────────────────────────────────────
function addMetalRow() {
    rowCount++;
    document.getElementById('metalRows').insertAdjacentHTML('beforeend', buildRow(rowCount));
    renumberRows();
    updateBadge();
}

function removeRow(idx) {
    const tr = document.getElementById('row_' + idx);
    if (!tr) return;
    if (tr.querySelector('.btn-remove-row')?.disabled) {
        showToast('Cannot remove — this line has splits!', 'error');
        return;
    }
    const rows = document.querySelectorAll('#metalRows tr');
    if (rows.length <= 1) { showToast('At least one metal line required!', 'error'); return; }
    tr.remove();
    renumberRows();
    calcFooter();
    updateBadge();
}

function renumberRows() {
    document.querySelectorAll('#metalRows tr').forEach((tr, i) => {
        const num = tr.querySelector('.row-num');
        if (num) num.textContent = i + 1;
    });
}

// ── Calc single row ──────────────────────────────────────────────────────
function calcRow(idx) {
    const gw   = parseFloat(document.querySelector(`[name=gross_weight_${idx}]`)?.value)   || 0;
    const rate = parseFloat(document.querySelector(`[name=rate_per_gram_${idx}]`)?.value)  || 0;
    const cr   = parseFloat(document.querySelector(`[name=cgst_rate_${idx}]`)?.value)       || 0;
    const sr   = parseFloat(document.querySelector(`[name=sgst_rate_${idx}]`)?.value)       || 0;
    const huid = parseFloat(document.querySelector(`[name=huid_charges_${idx}]`)?.value)   || 0;
    const hcr  = parseFloat(document.querySelector(`[name=huid_cgst_rate_${idx}]`)?.value) || 0;
    const hsr  = parseFloat(document.querySelector(`[name=huid_sgst_rate_${idx}]`)?.value) || 0;

    const taxable  = gw * rate;
    const cgst     = (taxable * cr)  / 100;
    const sgst     = (taxable * sr)  / 100;
    const huidCgst = (huid * hcr)   / 100;
    const huidSgst = (huid * hsr)   / 100;
    const total    = taxable + huid + cgst + sgst + huidCgst + huidSgst;

    const taxEl   = document.getElementById('taxable_' + idx);
    const totalEl = document.getElementById('line_total_' + idx);
    if (taxEl)   taxEl.value   = taxable > 0 ? fmt(taxable) : '';
    if (totalEl) totalEl.value = total   > 0 ? fmt(total)   : '';

    calcFooter();
}

// ── Calc footer + adjustments ────────────────────────────────────────────
function calcFooter() {
    let totalPcs = 0, totalWeight = 0, totalTaxable = 0, totalHuid = 0, grandTotal = 0, totalTax = 0;

    document.querySelectorAll('#metalRows tr').forEach(tr => {
        const idx = tr.dataset.idx;
        if (!idx) return;
        const pcs  = parseInt(document.querySelector(`[name=pieces_${idx}]`)?.value)        || 0;
        const gw   = parseFloat(document.querySelector(`[name=gross_weight_${idx}]`)?.value)   || 0;
        const rate = parseFloat(document.querySelector(`[name=rate_per_gram_${idx}]`)?.value)  || 0;
        const cr   = parseFloat(document.querySelector(`[name=cgst_rate_${idx}]`)?.value)       || 0;
        const sr   = parseFloat(document.querySelector(`[name=sgst_rate_${idx}]`)?.value)       || 0;
        const huid = parseFloat(document.querySelector(`[name=huid_charges_${idx}]`)?.value)   || 0;
        const hcr  = parseFloat(document.querySelector(`[name=huid_cgst_rate_${idx}]`)?.value) || 0;
        const hsr  = parseFloat(document.querySelector(`[name=huid_sgst_rate_${idx}]`)?.value) || 0;

        const taxable  = gw * rate;
        const cgst     = (taxable * cr)  / 100;
        const sgst     = (taxable * sr)  / 100;
        const huidCgst = (huid * hcr)   / 100;
        const huidSgst = (huid * hsr)   / 100;
        const tax      = cgst + sgst + huidCgst + huidSgst;

        totalPcs     += pcs;
        totalWeight  += gw;
        totalTaxable += taxable;
        totalHuid    += huid;
        totalTax     += tax;
        grandTotal   += taxable + huid + tax;
    });

    document.getElementById('foot_pcs').textContent     = totalPcs;
    document.getElementById('foot_weight').textContent  = totalWeight.toFixed(3) + ' g';
    document.getElementById('foot_taxable').textContent = fmt(totalTaxable);
    document.getElementById('foot_huid').textContent    = fmt(totalHuid);
    document.getElementById('foot_total').textContent   = fmt(grandTotal);

    calcSummary(grandTotal, totalTaxable, totalPcs, totalWeight, totalTax);
}

// ── Calc summary with discount / TDS / TCS ───────────────────────────────
function calcSummary(grandTotal, totalTaxable, totalPcs, totalWeight, totalTax) {
    if (grandTotal === undefined) { calcFooter(); return; }

    const discVal  = parseFloat(document.getElementById('discount_type_toggle').value) || 0;
    const discType = document.getElementById('discount_type').value;
    const discAmt  = discType === 'percent' ? (grandTotal * discVal / 100) : discVal;

    const tdsPercent = parseFloat(document.getElementById('tds_percent').value) || 0;
    const tdsAmt     = totalTaxable * tdsPercent / 100;

    const tcsPercent = parseFloat(document.getElementById('tcs_percent').value) || 0;
    const tcsAmt     = totalTaxable * tcsPercent / 100;

    const netPayable = grandTotal - discAmt - tdsAmt + tcsAmt;

    // Update adjustment display badges
    document.getElementById('discount_display').textContent = fmt(discAmt);
    document.getElementById('tds_display').textContent      = fmt(tdsAmt);
    document.getElementById('tcs_display').textContent      = fmt(tcsAmt);

    // Update summary card
    document.getElementById('sum_pcs').textContent     = totalPcs;
    document.getElementById('sum_weight').textContent  = totalWeight.toFixed(3) + ' g';
    document.getElementById('sum_taxable').textContent = fmt(totalTaxable);
    document.getElementById('sum_tax').textContent     = fmt(totalTax);
    document.getElementById('sum_adjustments').textContent =
        '−' + fmt(discAmt) + ' / −' + fmt(tdsAmt) + ' / +' + fmt(tcsAmt);
    document.getElementById('sum_total').textContent   = fmt(netPayable);
}

function updateBadge() {
    const count = document.querySelectorAll('#metalRows tr').length;
    document.getElementById('itemCountBadge').textContent = count + ' item' + (count !== 1 ? 's' : '');
}

// ── Gather all rows for submit ───────────────────────────────────────────
function gatherMetalItems() {
    const items = [];
    document.querySelectorAll('#metalRows tr').forEach(tr => {
        const idx    = tr.dataset.idx;
        const itemId = tr.dataset.itemId;
        if (!idx) return;
        items.push({
            id:             itemId || null,
            metal_type:     document.querySelector(`[name=metal_type_${idx}]`)?.value,
            purity:         document.querySelector(`[name=purity_${idx}]`)?.value,
            hsn_code:       document.querySelector(`[name=hsn_code_${idx}]`)?.value,
            pieces:         document.querySelector(`[name=pieces_${idx}]`)?.value,       // ✅ NEW
            gross_weight:   document.querySelector(`[name=gross_weight_${idx}]`)?.value,
            rate_per_gram:  document.querySelector(`[name=rate_per_gram_${idx}]`)?.value,
            cgst_rate:      document.querySelector(`[name=cgst_rate_${idx}]`)?.value,
            sgst_rate:      document.querySelector(`[name=sgst_rate_${idx}]`)?.value,
            huid_charges:   document.querySelector(`[name=huid_charges_${idx}]`)?.value,
            huid_hsn:       '998346',
            huid_cgst_rate: document.querySelector(`[name=huid_cgst_rate_${idx}]`)?.value,
            huid_sgst_rate: document.querySelector(`[name=huid_sgst_rate_${idx}]`)?.value,
        });
    });
    return items;
}

// ── Submit ───────────────────────────────────────────────────────────────
document.getElementById('editPurchaseForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const btn     = document.getElementById('submitBtn'),
          spinner = document.getElementById('btnSpinner'),
          btnText = document.getElementById('btnText'),
          btnIcon = document.getElementById('btnIcon');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Saving...';

    const metalItems = gatherMetalItems();
    if (!metalItems.length) {
        showToast('At least one metal line required!', 'error');
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Purchase';
        return;
    }

    // ✅ NEW — Discount / TDS / TCS values
    const discVal    = parseFloat(document.getElementById('discount_type_toggle').value) || 0;
    const discType   = document.getElementById('discount_type').value;
    const tdsPercent = parseFloat(document.getElementById('tds_percent').value) || 0;
    const tcsPercent = parseFloat(document.getElementById('tcs_percent').value) || 0;

    const payload = {
        contact_id:     document.getElementById('contact_id').value,
        purchase_date:  document.getElementById('purchase_date').value,
        invoice_no:     document.getElementById('invoice_no').value.trim(),
        reference_no:   document.getElementById('reference_no').value.trim(),
        notes:          document.getElementById('notes').value.trim(),
        discount_type:  discType,       // ✅ NEW
        discount_value: discVal,        // ✅ NEW
        tds_percent:    tdsPercent,     // ✅ NEW
        tcs_percent:    tcsPercent,     // ✅ NEW
        metal_items:    metalItems,
        _method:        'PUT',
        _token:         document.querySelector('[name="_token"]').value,
    };

    fetch("{{ route('purchases.update', $purchase) }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': payload._token,
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Purchase';

        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = data.redirect, 1500);
        } else if (data.errors) {
            const first = Object.values(data.errors)[0][0];
            showToast(first, 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Purchase';
        showToast('Network error. Try again.', 'error');
    });
});

// ── Load existing items on page load ────────────────────────────────────
const existingItems = @json($purchase->items);

document.addEventListener('DOMContentLoaded', () => {
    if (existingItems && existingItems.length > 0) {
        existingItems.forEach(item => {
            rowCount++;
            const splitWeight = parseFloat(item.gross_weight) - parseFloat(item.remaining_weight);
            document.getElementById('metalRows').insertAdjacentHTML('beforeend',
                buildRow(rowCount, { ...item, split_weight: splitWeight })
            );
            calcRow(rowCount);
        });
    } else {
        addMetalRow();
    }
    updateBadge();
    calcFooter(); // will also trigger calcSummary with saved adjustment values
});
</script>
@endpush