{{-- resources/views/purchases/create.blade.php --}}
@extends('layouts.app')
@section('title', 'New Bulk Purchase')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">New Bulk Purchase</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Purchases</a></li>
            <li class="breadcrumb-item">New Purchase</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('purchases.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-12">
            <form id="createPurchaseForm" novalidate>
                @csrf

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
    <div class="d-flex align-items-center gap-2">
        <select name="contact_id" id="contact_id" class="form-control" style="width:100%">
            <option value="">-- Select Supplier --</option>
            @foreach($suppliers as $s)
            <option value="{{ $s->id }}">{{ $s->name }}@if($s->code) ({{ $s->code }})@endif</option>
            @endforeach
        </select>
        {{-- ✨ NEW: Add Supplier button --}}
        <button type="button" class="btn btn-primary btn-sm flex-shrink-0"
                id="openAddSupplierBtn" title="Add New Supplier"
                style="width:38px;height:38px;padding:0;border-radius:8px;">
            <i class="feather-plus"></i>
        </button>
    </div>
    <div class="field-error" id="contact_idError"></div>
</div>
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Supplier Bill Date <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-calendar"></i></div>
                                    <input type="date" id="purchase_date" class="form-control" value="{{ date('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Invoice No</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-file-text"></i></div>
                                    <input type="text" id="invoice_no" class="form-control" placeholder="e.g. AMN/25-26/3417">
                                </div>
                            </div>
                            <div class="col-lg-3 mb-3">
                                <label class="form-label fw-semibold">Reference No</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-hash"></i></div>
                                    <input type="text" id="reference_no" class="form-control" placeholder="Reference number">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Section 2: Metal Items (Dynamic Rows) ── --}}
                <div class="card stretch stretch-full mb-4">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold mb-0">
                            <i class="feather-layers me-2 text-warning"></i>
                            Metal / Product Lines
                            <span class="badge bg-soft-warning text-warning ms-2" id="itemCountBadge">1 item</span>
                        </h6>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addMetalRow()">
                            <i class="feather-plus me-1"></i> Add Metal Line
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="overflow-x: auto;">
                            <table class="table table-bordered mb-0 metal-table" id="metalTable" style="min-width: 1600px;">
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
                                        <th class="col-action"></th>
                                    </tr>
                                </thead>
                                <tbody id="metalRows">
                                    {{-- rows injected by JS --}}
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
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ── Section 3: Adjustments ── --}}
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
                                    <input type="number" id="discount_type_toggle" class="form-control" style="max-width:80px;border-right:0;"
                                           value="0" step="0.01" min="0" placeholder="0" oninput="calcSummary()" title="Discount value">
                                    <select id="discount_type" class="form-select" style="max-width:80px;border-radius:0;" onchange="calcSummary()">
                                        <option value="amount">₹</option>
                                        <option value="percent">%</option>
                                    </select>
                                    <span class="input-group-text bg-light fw-bold text-danger" id="discount_display" style="min-width:90px;">₹0.00</span>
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
                                    <input type="number" id="tds_percent" class="form-control" style="max-width:80px;border-right:0;"
                                           value="0" step="0.01" min="0" max="100" placeholder="0.00" oninput="calcSummary()" title="TDS %">
                                    <span class="input-group-text" style="border-radius:0;">%</span>
                                    <span class="input-group-text bg-light fw-bold text-danger" id="tds_display" style="min-width:90px;">₹0.00</span>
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
                                    <input type="number" id="tcs_percent" class="form-control" style="max-width:80px;border-right:0;"
                                           value="0" step="0.01" min="0" max="100" placeholder="0.00" oninput="calcSummary()" title="TCS %">
                                    <span class="input-group-text" style="border-radius:0;">%</span>
                                    <span class="input-group-text bg-light fw-bold text-success" id="tcs_display" style="min-width:90px;">₹0.00</span>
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
                                <div class="fw-bold fs-18" id="sum_weight">0.000 g</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Taxable Amt</div>
                                <div class="fw-bold fs-18" id="sum_taxable">₹0.00</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Total Tax</div>
                                <div class="fw-bold fs-18 text-warning" id="sum_tax">₹0.00</div>
                            </div>
                            <div class="col-6 col-md-2 text-center border-end border-white border-opacity-25">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">
                                    <span class="text-warning">- Disc</span> /
                                    <span class="text-danger">- TDS</span> /
                                    <span class="text-success">+ TCS</span>
                                </div>
                                <div class="fw-bold fs-14" id="sum_adjustments">₹0.00</div>
                            </div>
                            <div class="col-6 col-md-2 text-center">
                                <div class="fs-11 opacity-75 text-uppercase mb-1">Net Payable</div>
                                <div class="fw-bold fs-24 text-success" id="sum_total">₹0.00</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Notes --}}
                <div class="card stretch stretch-full mb-4">
                    <div class="card-body">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea id="notes" class="form-control" rows="2" placeholder="Any additional notes..."></textarea>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="d-flex gap-2 justify-content-end mb-4">
                    <a href="{{ route('purchases.index') }}" class="btn btn-light-brand">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                        <i class="feather-shopping-bag me-2" id="btnIcon"></i>
                        <span id="btnText">Save Purchase</span>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

{{-- ── Add New Supplier Offcanvas ── --}}
<div id="addSupplierOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1050;"></div>

<div id="addSupplierCanvas" style="
    position:fixed;top:0;right:0;bottom:0;width:400px;max-width:95vw;
    background:#fff;z-index:1051;display:flex;flex-direction:column;
    box-shadow:-8px 0 32px rgba(0,0,0,.15);
    transform:translateX(100%);transition:transform .35s cubic-bezier(.4,0,.2,1);
">
    {{-- Header --}}
    <div style="background:linear-gradient(135deg,#1e3a5f,#2d5986);padding:18px 20px;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
        <div style="color:#fff;font-size:15px;font-weight:700;display:flex;align-items:center;gap:10px;">
            <span style="width:30px;height:30px;background:rgba(255,255,255,.2);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                <i class="feather-briefcase" style="font-size:14px;"></i>
            </span>
            Add New Supplier
        </div>
        <button type="button" onclick="closeAddSupplier()"
            style="width:30px;height:30px;background:rgba(255,255,255,.15);border:none;border-radius:6px;color:#fff;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;">
            &times;
        </button>
    </div>

    {{-- Body --}}
    <div style="flex:1;overflow-y:auto;padding:20px;" id="supplierCanvasBody">

        <div class="mb-3">
            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
            <input type="text" id="sup_name" class="form-control" placeholder="Supplier / company full name">
            <div class="field-error" id="sup_nameError"></div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-phone"></i></div>
                <input type="text" id="sup_phone" class="form-control" placeholder="10-digit mobile" maxlength="10" oninput="this.value=this.value.replace(/\D/g,'')">
            </div>
            <div class="field-error" id="sup_phoneError"></div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">WhatsApp Number</label>
            <div class="input-group">
                <div class="input-group-text" style="background:#25d366;border-color:#25d366;">
                    <i class="feather-message-circle" style="color:#fff;"></i>
                </div>
                <input type="text" id="sup_whatsapp" class="form-control" placeholder="WhatsApp number" maxlength="10" oninput="this.value=this.value.replace(/\D/g,'')">
                <button type="button" class="btn btn-outline-success btn-sm" onclick="copySupplierMobile()" style="font-size:12px;font-weight:600;">COPY</button>
            </div>
            <small class="text-muted" style="font-size:11px;">Same as mobile? Click COPY</small>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-mail"></i></div>
                <input type="email" id="sup_email" class="form-control" placeholder="email@example.com">
            </div>
            <div class="field-error" id="sup_emailError"></div>
        </div>

        <hr class="my-3" style="border-color:#e9ecef;">
        <p class="text-muted fw-semibold" style="font-size:11px;text-transform:uppercase;letter-spacing:.6px;margin-bottom:14px;">
            <i class="feather-briefcase me-1"></i> Business Details
        </p>

        <div class="mb-3">
            <label class="form-label fw-semibold">GSTIN</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-shield"></i></div>
                <input type="text" id="sup_gstin" class="form-control" placeholder="22AAAAA0000A1Z5" maxlength="15" style="text-transform:uppercase" oninput="this.value=this.value.toUpperCase()">
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label fw-semibold">City</label>
                <input type="text" id="sup_city" class="form-control" placeholder="City">
            </div>
            <div class="col-6">
                <label class="form-label fw-semibold">State</label>
                <input type="text" id="sup_state" class="form-control" placeholder="State">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Notes</label>
            <textarea id="sup_notes" class="form-control" rows="2" placeholder="Any notes about this supplier..."></textarea>
        </div>

    </div>

    {{-- Footer --}}
    <div style="padding:14px 20px;border-top:1px solid #e9ecef;display:flex;gap:10px;flex-shrink:0;">
        <button type="button" class="btn btn-light flex-shrink-0" onclick="closeAddSupplier()">Cancel</button>
        <button type="button" class="btn btn-primary flex-fill fw-bold" id="saveSupplierBtn" onclick="saveNewSupplier()">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="supplierSpinner"></span>
            <i class="feather-check-circle me-1" id="supplierBtnIcon"></i>
            <span id="supplierBtnText">Save Supplier</span>
        </button>
    </div>
</div>
@endsection

@push('styles')
{{-- Select2 CSS --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

<style>
/* ── Toast ── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,0.15);transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none}
.field-error.show{display:block}
.form-control.input-error{border-color:#ef4444!important}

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
.metal-table tbody td {
    padding: 8px 8px;
    vertical-align: middle;
    border-color: #e9ecef;
}
.metal-table tfoot td {
    padding: 10px 8px;
    font-size: 13px;
}

/* Column widths */
.col-sno    { width: 48px;  min-width: 48px; }
.col-metal  { width: 130px; min-width: 130px; }
.col-purity { width: 130px; min-width: 130px; }
.col-hsn    { width: 110px; min-width: 110px; }
.col-pcs    { width: 80px;  min-width: 80px; }
.col-weight { width: 120px; min-width: 120px; }
.col-rate   { width: 130px; min-width: 130px; }
.col-taxable{ width: 140px; min-width: 140px; }
.col-gst    { width: 100px; min-width: 100px; }
.col-huid   { width: 150px; min-width: 150px; }
.col-huidgst{ width: 100px; min-width: 100px; }
.col-total  { width: 140px; min-width: 140px; }
.col-action { width: 44px;  min-width: 44px; }

/* Input styles in table */
.metal-table .form-control,
.metal-table .form-select {
    font-size: 13px;
    padding: 6px 10px;
    height: 36px;
    min-width: 100%;
    width: 100%;
    border-radius: 6px;
}
.metal-table .input-group .form-control { min-width: 0; }
.metal-table .input-group-text {
    padding: 4px 8px;
    font-size: 12px;
    height: 36px;
    background: #f8fafc;
    color: #64748b;
}

/* Calculated / read-only fields */
.calc-field {
    background: #f0f9ff !important;
    font-weight: 700;
    color: #1e3a5f;
    border-color: #bae6fd !important;
    cursor: default;
}
.line-total {
    background: #f0fdf4 !important;
    font-weight: 800;
    color: #059669;
    border-color: #bbf7d0 !important;
    cursor: default;
}

/* Row number badge */
.row-num {
    width: 28px; height: 28px;
    background: #e0e7ff;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 700; color: #4f46e5;
    margin: auto; flex-shrink: 0;
}

/* Remove button */
.btn-remove-row {
    width: 30px; height: 30px;
    background: #fee2e2; border: none; border-radius: 50%;
    color: #b91c1c; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; transition: background 0.15s;
    flex-shrink: 0; margin: auto;
}
.btn-remove-row:hover { background: #fecaca; }

/* Stripe rows */
.metal-table tbody tr:nth-child(even) td { background: #fafbfc; }
.metal-table tbody tr:hover td { background: #f0f7ff !important; }

/* ── Select2 theme — matches sales create ── */
.select2-container--default .select2-selection--single{height:38px;border:1px solid #dee2e6;border-radius:0.375rem;display:flex;align-items:center;padding:0 8px}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:normal;padding:0;color:#212529;font-size:14px}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;top:0}
.select2-container--default .select2-selection--single .select2-selection__placeholder{color:#6c757d}
.select2-dropdown{border:1px solid #dee2e6;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.12);overflow:hidden}
.select2-container--default .select2-results__option--highlighted{background:#eff6ff;color:#1d4ed8}
.select2-container--default .select2-results__option[aria-selected=true]{background:#f0fdf4;color:#15803d}
.select2-search--dropdown .select2-search__field{border-radius:6px;border:1px solid #dee2e6;padding:6px 10px;font-size:13px}
.select2-container{width:100%!important}
</style>
@endpush

@push('scripts')
{{-- Select2 JS --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const PRODUCT_CATEGORIES = @json($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->category_name, 'metal_type' => $c->metal_type]));
</script>
<script>
let rowCount = 0;
let toastTimer = null;

// ── Select2 init ──────────────────────────────────────────────────────────────
$(document).ready(function () {
    $('#contact_id').select2({
        placeholder: '-- Select Supplier --',
        allowClear: true,
        width: '100%',
    });
});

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

function getMetalTypeFromCategory(categoryId) {
    const cat = PRODUCT_CATEGORIES.find(c => c.id == categoryId);
    return cat ? cat.metal_type : 'other';
}
// ── Build one table row ──────────────────────────────────────────────────────
function buildRow(idx) {
    return `
    <tr id="row_${idx}" data-idx="${idx}">
        <td class="text-center">
            <div class="row-num">${idx}</div>
        </td>

      <td>
    <select class="form-select" name="product_category_id_${idx}" onchange="calcRow(${idx})">
        <option value="">-- Category --</option>
        ${PRODUCT_CATEGORIES.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
    </select>
</td>

        <td>
            <select class="form-select" name="purity_${idx}">
                <option value="">— Select —</option>
                <optgroup label="Gold">
                    <option value="24KT">24KT (99.9%)</option>
                    <option value="22KT" selected>22KT (91.6%)</option>
                    <option value="18KT">18KT (75%)</option>
                    <option value="14KT">14KT (58.5%)</option>
                </optgroup>
                <optgroup label="Silver">
                    <option value="999">999 Fine</option>
                    <option value="925">925 Sterling</option>
                    <option value="80">80</option>
                </optgroup>
                <optgroup label="Other">
                    <option value="950">Platinum 950</option>
                    <option value="Other">Other</option>
                </optgroup>
            </select>
        </td>

        <td>
            <input type="text" class="form-control" name="hsn_code_${idx}"
                   value="71131910" placeholder="71131910">
        </td>

        <td>
            <input type="number" class="form-control text-center" name="pieces_${idx}"
                   value="1" min="1" step="1" placeholder="1"
                   oninput="calcRow(${idx})">
        </td>

        <td>
            <input type="number" class="form-control" name="gross_weight_${idx}"
                   placeholder="0.000" step="0.001" min="0.001"
                   oninput="calcRow(${idx})">
        </td>

        <td>
            <div class="input-group">
            
                <input type="number" class="form-control" name="rate_per_gram_${idx}"
                       placeholder="0.00" step="0.01"
                       oninput="calcRow(${idx})">
            </div>
        </td>

        <td>
            <input type="text" class="form-control calc-field" id="taxable_${idx}"
                   readonly placeholder="Auto">
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="cgst_rate_${idx}"
                       value="1.50" step="0.01" oninput="calcRow(${idx})">
                
            </div>
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="sgst_rate_${idx}"
                       value="1.50" step="0.01" oninput="calcRow(${idx})">
                
            </div>
        </td>

        <td>
            <div class="input-group">
                
                <input type="number" class="form-control" name="huid_charges_${idx}"
                       value="0" step="0.01" oninput="calcRow(${idx})">
            </div>
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="huid_cgst_rate_${idx}"
                       value="9" step="0.01" oninput="calcRow(${idx})" title="CGST% on HUID">
               
            </div>
        </td>

        <td>
            <div class="input-group">
                <input type="number" class="form-control" name="huid_sgst_rate_${idx}"
                       value="9" step="0.01" oninput="calcRow(${idx})" title="SGST% on HUID">
               
            </div>
        </td>

        <td>
            <input type="text" class="form-control line-total" id="line_total_${idx}"
                   readonly placeholder="—">
        </td>

        <td class="text-center">
            <button type="button" class="btn-remove-row" onclick="removeRow(${idx})" title="Remove row">✕</button>
        </td>
    </tr>`;
}

// ── Add / Remove rows ────────────────────────────────────────────────────────
function addMetalRow() {
    rowCount++;
    document.getElementById('metalRows').insertAdjacentHTML('beforeend', buildRow(rowCount));
    renumberRows();
    updateBadge();
}

function removeRow(idx) {
    const rows = document.querySelectorAll('#metalRows tr');
    if (rows.length <= 1) { showToast('At least one metal line required!', 'error'); return; }
    document.getElementById('row_' + idx)?.remove();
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

// ── Calc single row ──────────────────────────────────────────────────────────
function calcRow(idx) {
    const gw   = parseFloat(document.querySelector(`[name=gross_weight_${idx}]`)?.value) || 0;
    const rate = parseFloat(document.querySelector(`[name=rate_per_gram_${idx}]`)?.value) || 0;
    const cr   = parseFloat(document.querySelector(`[name=cgst_rate_${idx}]`)?.value) || 0;
    const sr   = parseFloat(document.querySelector(`[name=sgst_rate_${idx}]`)?.value) || 0;
    const huid = parseFloat(document.querySelector(`[name=huid_charges_${idx}]`)?.value) || 0;
    const hcr  = parseFloat(document.querySelector(`[name=huid_cgst_rate_${idx}]`)?.value) || 0;
    const hsr  = parseFloat(document.querySelector(`[name=huid_sgst_rate_${idx}]`)?.value) || 0;

    const taxable  = gw * rate;
    const cgst     = (taxable * cr) / 100;
    const sgst     = (taxable * sr) / 100;
    const huidCgst = (huid * hcr) / 100;
    const huidSgst = (huid * hsr) / 100;
    const totalTax = cgst + sgst + huidCgst + huidSgst;
    const total    = taxable + huid + totalTax;

    const taxEl   = document.getElementById('taxable_' + idx);
    const totalEl = document.getElementById('line_total_' + idx);
    if (taxEl)   taxEl.value   = taxable > 0 ? fmt(taxable) : '';
    if (totalEl) totalEl.value = total   > 0 ? fmt(total)   : '';

    calcFooter();
}

// ── Calc footer + adjustments ────────────────────────────────────────────────
function calcFooter() {
    const rows = document.querySelectorAll('#metalRows tr');
    let totalPcs = 0, totalWeight = 0, totalTaxable = 0, totalHuid = 0, grandTotal = 0, totalTax = 0;

    rows.forEach(tr => {
        const idx = tr.dataset.idx;
        if (!idx) return;
        const pcs  = parseInt(document.querySelector(`[name=pieces_${idx}]`)?.value) || 0;
        const gw   = parseFloat(document.querySelector(`[name=gross_weight_${idx}]`)?.value) || 0;
        const rate = parseFloat(document.querySelector(`[name=rate_per_gram_${idx}]`)?.value) || 0;
        const cr   = parseFloat(document.querySelector(`[name=cgst_rate_${idx}]`)?.value) || 0;
        const sr   = parseFloat(document.querySelector(`[name=sgst_rate_${idx}]`)?.value) || 0;
        const huid = parseFloat(document.querySelector(`[name=huid_charges_${idx}]`)?.value) || 0;
        const hcr  = parseFloat(document.querySelector(`[name=huid_cgst_rate_${idx}]`)?.value) || 0;
        const hsr  = parseFloat(document.querySelector(`[name=huid_sgst_rate_${idx}]`)?.value) || 0;

        const taxable  = gw * rate;
        const cgst     = (taxable * cr) / 100;
        const sgst     = (taxable * sr) / 100;
        const huidCgst = (huid * hcr) / 100;
        const huidSgst = (huid * hsr) / 100;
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

// ── Calc summary with discount / TDS / TCS ───────────────────────────────────
function calcSummary(grandTotal, totalTaxable, totalPcs, totalWeight, totalTax) {
    if (grandTotal === undefined) {
        calcFooter();
        return;
    }

    const discVal  = parseFloat(document.getElementById('discount_type_toggle').value) || 0;
    const discType = document.getElementById('discount_type').value;
    const discAmt  = discType === 'percent' ? (grandTotal * discVal / 100) : discVal;

    const tdsPercent = parseFloat(document.getElementById('tds_percent').value) || 0;
    const tdsAmt     = totalTaxable * tdsPercent / 100;

    const tcsPercent = parseFloat(document.getElementById('tcs_percent').value) || 0;
    const tcsAmt     = totalTaxable * tcsPercent / 100;

    const netPayable = grandTotal - discAmt - tdsAmt + tcsAmt;

    document.getElementById('discount_display').textContent = fmt(discAmt);
    document.getElementById('tds_display').textContent      = fmt(tdsAmt);
    document.getElementById('tcs_display').textContent      = fmt(tcsAmt);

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

// ── Gather all rows for submit ────────────────────────────────────────────────
function gatherMetalItems() {
    const items = [];
    document.querySelectorAll('#metalRows tr').forEach(tr => {
        const idx = tr.dataset.idx;
        if (!idx) return;
        items.push({
           product_category_id: document.querySelector(`[name=product_category_id_${idx}]`)?.value,
metal_type: getMetalTypeFromCategory(document.querySelector(`[name=product_category_id_${idx}]`)?.value),
            purity:         document.querySelector(`[name=purity_${idx}]`)?.value,
            hsn_code:       document.querySelector(`[name=hsn_code_${idx}]`)?.value,
            pieces:         document.querySelector(`[name=pieces_${idx}]`)?.value,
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

// ── Submit ────────────────────────────────────────────────────────────────────
document.getElementById('createPurchaseForm').addEventListener('submit', function (e) {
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
        showToast('Add at least one metal line!', 'error');
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Save Purchase';
        return;
    }

    // Read supplier from Select2
    const contactId = $('#contact_id').val();
    if (!contactId) {
        showToast('Please select a supplier!', 'error');
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Save Purchase';
        return;
    }

    const discVal    = parseFloat(document.getElementById('discount_type_toggle').value) || 0;
    const discType   = document.getElementById('discount_type').value;
    const tdsPercent = parseFloat(document.getElementById('tds_percent').value) || 0;
    const tcsPercent = parseFloat(document.getElementById('tcs_percent').value) || 0;

    const payload = {
        contact_id:     contactId,
        purchase_date:  document.getElementById('purchase_date').value,
        invoice_no:     document.getElementById('invoice_no').value.trim(),
        reference_no:   document.getElementById('reference_no').value.trim(),
        notes:          document.getElementById('notes').value.trim(),
        discount_type:  discType,
        discount_value: discVal,
        tds_percent:    tdsPercent,
        tcs_percent:    tcsPercent,
        metal_items:    metalItems,
        _token:         document.querySelector('[name="_token"]').value,
    };

    fetch("{{ route('purchases.store') }}", {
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
        btnText.textContent = 'Save Purchase';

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
        btnText.textContent = 'Save Purchase';
        showToast('Network error. Try again.', 'error');
    });
});

// ── Init ──────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    addMetalRow();
});


// ── Add Supplier Canvas ───────────────────────────────────────────────────────
function openAddSupplier() {
    document.getElementById('addSupplierOverlay').style.display = 'block';
    document.getElementById('addSupplierCanvas').style.transform = 'translateX(0)';
    clearSupplierForm();
}

function closeAddSupplier() {
    document.getElementById('addSupplierCanvas').style.transform = 'translateX(100%)';
    setTimeout(() => document.getElementById('addSupplierOverlay').style.display = 'none', 350);
}

function clearSupplierForm() {
    ['sup_name','sup_phone','sup_whatsapp','sup_email','sup_gstin','sup_city','sup_state','sup_notes']
        .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    ['sup_nameError','sup_phoneError','sup_emailError']
        .forEach(id => { const el = document.getElementById(id); if (el) { el.textContent=''; el.classList.remove('show'); }});
}

function copySupplierMobile() {
    const mobile = document.getElementById('sup_phone').value.trim();
    if (!mobile) { showToast('Enter mobile number first!', 'error'); return; }
    document.getElementById('sup_whatsapp').value = mobile;
}

function saveNewSupplier() {
    // Clear previous errors
    ['sup_nameError','sup_phoneError','sup_emailError']
        .forEach(id => { const el = document.getElementById(id); if (el) { el.textContent=''; el.classList.remove('show'); }});

    const name  = document.getElementById('sup_name').value.trim();
    const phone = document.getElementById('sup_phone').value.trim();

    // Basic client-side validation
    if (!name) {
        const e = document.getElementById('sup_nameError');
        e.textContent = 'Supplier name is required.'; e.classList.add('show');
        document.getElementById('sup_name').focus(); return;
    }
    if (!phone || !/^[0-9]{10}$/.test(phone)) {
        const e = document.getElementById('sup_phoneError');
        e.textContent = 'Enter a valid 10-digit mobile number.'; e.classList.add('show');
        document.getElementById('sup_phone').focus(); return;
    }

    const btn     = document.getElementById('saveSupplierBtn');
    const spinner = document.getElementById('supplierSpinner');
    const btnText = document.getElementById('supplierBtnText');
    const btnIcon = document.getElementById('supplierBtnIcon');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Saving...';

    const payload = {
        name:     name,
        phone:    phone,
        whatsapp: document.getElementById('sup_whatsapp').value.trim() || null,
        email:    document.getElementById('sup_email').value.trim()    || null,
        gstin:    document.getElementById('sup_gstin').value.trim()    || null,
        city:     document.getElementById('sup_city').value.trim()     || null,
        state:    document.getElementById('sup_state').value.trim()    || null,
        notes:    document.getElementById('sup_notes').value.trim()    || null,
        type:     'supplier',
        status:   'active',
        _token:   document.querySelector('[name="_token"]').value,
    };

    fetch("{{ route('contacts.store') }}", {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': payload._token, 'Accept': 'application/json' },
        body:    JSON.stringify(payload),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Save Supplier';

        if (data.status === 'success') {
            const contact = data.contact;

            // ✨ Add new supplier to Select2 and auto-select it
            const newOption = new Option(
                contact.name + (contact.phone ? ' (' + contact.phone + ')' : ''),
                contact.id,
                true, true
            );
            $('#contact_id').append(newOption).trigger('change');

            showToast('Supplier "' + contact.name + '" added & selected! 🎉', 'success');
            closeAddSupplier();
        } else if (data.errors) {
            // Show server validation errors inline
            Object.entries(data.errors).forEach(([field, msgs]) => {
                const map = { name:'sup_nameError', phone:'sup_phoneError', email:'sup_emailError' };
                const errId = map[field];
                if (errId) {
                    const el = document.getElementById(errId);
                    el.textContent = msgs[0]; el.classList.add('show');
                }
            });
            showToast(Object.values(data.errors)[0][0], 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Save Supplier';
        showToast('Network error. Try again.', 'error');
    });
}

// Wire up button + overlay click-outside-to-close
document.getElementById('openAddSupplierBtn').addEventListener('click', openAddSupplier);
document.getElementById('addSupplierOverlay').addEventListener('click', closeAddSupplier);
</script>
@endpush