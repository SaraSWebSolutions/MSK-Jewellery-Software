{{-- resources/views/purchases/split.blade.php --}}
@extends('layouts.app')
@section('title', 'Split Purchase — ' . $purchase->purchase_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- QR Labels Modal --}}
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold">
                    <i class="feather-tag me-2 text-primary"></i>QR Labels — Ready to Print
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="alert alert-soft-info mb-0 fs-12 py-2 flex-grow-1 me-3">
                        <i class="feather-info me-1"></i>
                        Labels include: Shop Name, Product, Tag No, Net Weight, HUID, Rack, Cost, QR Code
                    </div>
                    <button class="btn btn-primary" onclick="printQRLabels()">
                        <i class="feather-printer me-2"></i>Print All
                    </button>
                </div>
                <div id="qrLabelsArea" class="d-flex flex-wrap gap-3 justify-content-center p-2"></div>
            </div>
            <div class="modal-footer py-2">
                <button class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Split Purchase — {{ $purchase->purchase_no }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Purchases</a></li>
            <li class="breadcrumb-item"><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->purchase_no }}</a></li>
            <li class="breadcrumb-item">Split</li>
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
        <div class="col-lg-12">

            {{-- ── Purchase Header Banner ── --}}
            <div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f,#2d5986);border:none;">
                <div class="card-body py-3">
                    <div class="row text-white text-center">
                        <div class="col-6 col-md-3 border-end border-white border-opacity-25 mb-2 mb-md-0">
                            <div class="fs-11 opacity-75 text-uppercase fw-semibold">Purchase No</div>
                            <div class="fw-bold fs-15">{{ $purchase->purchase_no }}</div>
                            <div class="fs-11 opacity-75">{{ $purchase->supplier->name ?? '' }}</div>
                        </div>
                        <div class="col-6 col-md-3 border-end border-white border-opacity-25 mb-2 mb-md-0">
                            <div class="fs-11 opacity-75 text-uppercase fw-semibold">Metal Lines Available</div>
                            <div class="fw-bold fs-15">{{ $availableItems->count() }} line(s)</div>
                            <div class="fs-11 opacity-75">{{ $purchase->purchase_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-6 col-md-3 border-end border-white border-opacity-25">
                            <div class="fs-11 opacity-75 text-uppercase fw-semibold">Total Gross Wt</div>
                            <div class="fw-bold fs-15">{{ number_format($availableItems->sum('gross_weight'),3) }} g</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fs-11 opacity-75 text-uppercase fw-semibold">Available to Split</div>
                            <div class="fw-bold fs-22 text-warning">{{ number_format($availableItems->sum('remaining_weight'),3) }} g</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Per-Line Remaining Weight Cards ── --}}
            <div class="row mb-4" id="metalLineCards">
                @foreach($availableItems as $ml)
                @php
                    $mlc = ['gold'=>'#f59e0b','silver'=>'#6b7280','platinum'=>'#8b5cf6','diamond'=>'#06b6d4'][$ml->metal_type] ?? '#10b981';
                    $mlSplitPct = $ml->gross_weight > 0 ? (($ml->gross_weight - $ml->remaining_weight) / $ml->gross_weight) * 100 : 0;
                @endphp
                <div class="{{ $availableItems->count() <= 2 ? 'col-md-6' : ($availableItems->count() == 3 ? 'col-md-4' : 'col-md-3') }} mb-3">
                    <div class="card h-100" style="border-left:4px solid {{ $mlc }}">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div class="fw-bold fs-13" style="color:{{ $mlc }}">
                                    {{ ucfirst($ml->metal_type) }}
                                    @if($ml->purity)
                                        <span class="badge ms-1" style="background:{{ $mlc }}22;color:{{ $mlc }};font-size:11px;">{{ $ml->purity }}</span>
                                    @endif
                                </div>
                                <span class="badge bg-soft-secondary text-secondary fs-10" id="mlBadge_{{ $ml->id }}">
                                    {{ number_format($ml->remaining_weight,3) }}g left
                                </span>
                            </div>
                            <div class="fs-11 text-muted mb-2">
                                ₹{{ number_format($ml->rate_per_gram,2) }}/g
                                @if($ml->hsn_code) · HSN {{ $ml->hsn_code }} @endif
                            </div>
                            <div class="progress" style="height:5px;border-radius:3px;background:#e2e8f0">
                                <div class="progress-bar" id="mlBar_{{ $ml->id }}" style="width:{{ $mlSplitPct }}%;background:{{ $mlc }}"></div>
                            </div>
                            <div class="d-flex justify-content-between fs-10 text-muted mt-1">
                                <span>{{ number_format($ml->gross_weight - $ml->remaining_weight,3) }}g split</span>
                                <span id="mlRemText_{{ $ml->id }}">{{ number_format($ml->remaining_weight,3) }}g rem</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <form id="splitForm" novalidate>
                @csrf

                <div class="card stretch stretch-full mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between py-3">
                        <div>
                            <h6 class="fw-bold mb-0">
                                <i class="feather-scissors me-2 text-info"></i>
                                Split by Product
                                <span class="badge bg-soft-info text-info ms-1" id="rowCountBadge">0 rows</span>
                            </h6>
                            <small class="text-muted fs-11">
                              Metal Line → Category → Type → <strong>Sub Type</strong> → Product Master → Fill Wastage & Making → Assign Rack
                            </small>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addRow()">
                            <i class="feather-plus me-1"></i> Add Row
                        </button>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive" style="overflow-x:auto;">
                            <table class="table table-bordered mb-0 split-table" id="splitTable" style="min-width:2150px;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width:36px">#</th>
                                        <th style="min-width:165px">Metal Line <span class="text-danger">*</span></th>
                                        <th style="min-width:135px">Category</th>
                                        <th style="min-width:130px">Product Type <span class="text-danger">*</span></th>
                                        <th style="min-width:140px">
                                            Sub Type
                                            <div style="font-size:9px;color:#94a3b8;font-weight:400">filters by type ↑</div>
                                        </th>
                                        <th style="min-width:180px">
                                            Product Master
                                            <span class="badge bg-soft-success text-success ms-1" style="font-size:9px">auto-fill ↓</span>
                                        </th>
                                        <th style="min-width:80px">Purity</th>
                                        <th style="min-width:65px">
                                            Pcs <span class="text-danger">*</span>
                                            <div style="font-size:9px;color:#94a3b8;font-weight:400">drives ↑</div>
                                        </th>
                                        <th style="min-width:130px">
                                            Gross Wt (g) <span class="text-danger">*</span>
                                            <div style="font-size:9px;color:#94a3b8;font-weight:400">grows with Pcs ↓</div>
                                        </th>
                                        <th style="min-width:150px">
                                            HUID No
                                            <span class="badge bg-soft-warning text-warning" style="font-size:8px">BIS</span>
                                            <div style="font-size:9px;color:#94a3b8;font-weight:400">grows with Pcs ↓</div>
                                        </th>
                                        {{-- Size moved after HUID --}}
                                        <th style="min-width:110px">
                                            Size
                                            <div style="font-size:9px;color:#94a3b8;font-weight:400">e.g. 16, M, 6</div>
                                        </th>
                                        {{-- Narration moved after Size --}}
                                        <th style="min-width:120px">
                                            Narration
                                        </th>
                                        <th style="min-width:130px">
                                            Wastage
                                            <span class="badge bg-soft-danger text-danger" style="font-size:8px">%</span>
                                        </th>
                                        <th style="min-width:170px">
                                            Making Charge
                                            <span class="badge bg-soft-purple text-purple" style="font-size:8px">₹</span>
                                        </th>
                                        <th style="min-width:160px">Cost Summary</th>
                                        <th style="min-width:160px">
                                            <i class="feather-grid me-1 text-info" style="font-size:11px"></i>Rack
                                            <div style="font-size:9px;color:#94a3b8;font-weight:400">assign to counter</div>
                                        </th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="splitRows"></tbody>
                                <tfoot>
                                    <tr class="table-light fw-semibold">
                                        <td colspan="7" class="text-end text-muted fs-12 pe-3">Totals:</td>
                                        <td id="totalPieces" class="fw-bold">0</td>
                                        <td id="totalWeightUsed" class="fw-bold text-primary">0.000 g</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td>
                                            <div class="fs-11 text-muted">Metal: <span id="footerMetalCost" class="fw-bold text-primary">₹0.00</span></div>
                                            <div class="fs-11 text-muted">Making: <span id="footerMakingAmt" class="fw-bold text-purple">₹0.00</span></div>
                                            <div class="fs-12 fw-bold text-success">Total: <span id="footerTotalCost">₹0.00</span></div>
                                        </td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="row align-items-center">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="form-label fw-semibold mb-1">Split Date <span class="text-danger">*</span></label>
                                <input type="date" id="split_date" class="form-control form-control-sm"
                                       style="max-width:200px;" value="{{ date('Y-m-d') }}">
                                <div class="field-error" id="split_dateError"></div>
                            </div>
                            <div class="col-md-8">
                                <div id="weightAlertBox" class="d-none alert py-2 mb-0 fs-13"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert mb-4" style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 16px">
                    <div class="d-flex align-items-start gap-2">
                        <i class="feather-alert-circle mt-1 text-warning"></i>
                        <div class="fs-12">
                            <strong>How it works:</strong>
                            Select <strong>Category → Product Type → Sub Type</strong> (filters automatically).
                            Then pick <strong>Product Master</strong> (auto-fills weight, wastage & making charge).
                            Add <strong>Rack</strong> to assign to a counter.
                            <span class="badge ms-1" style="background:#fdf4ff;color:#9333ea;font-size:10px;border:1px solid #e9d5ff;">MRP products</span>
                            use a single weight &amp; HUID regardless of piece count.
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end mb-5">
                    <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-light-brand">Cancel</a>
                    <button type="submit" class="btn btn-success" id="submitBtn">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                        <i class="feather-tag me-2" id="btnIcon"></i>
                        <span id="btnText">Save & Generate QR Tags</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

@endsection

@push('styles')
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:11px;color:#ef4444;margin-top:2px;display:none}
.field-error.show{display:block}
.form-control.input-error,.form-select.input-error{border-color:#ef4444!important}
.alert-soft-info{background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:10px 14px}
.split-table thead th{background:#f1f5f9;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#475569;padding:9px 8px;white-space:nowrap;border-bottom:2px solid #e2e8f0}
.split-table td{vertical-align:middle;padding:7px 8px;border-color:#e9ecef}
.split-table .form-control{font-size:12px;padding:5px 8px;height:34px}
.split-table .input-group-text{height:34px;font-size:11px;background:#f8fafc;color:#64748b}
.row-num{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;background:#e0e7ff;border-radius:50%;font-size:11px;font-weight:700;color:#4f46e5}
.huid-input{font-family:'Courier New',monospace!important;font-size:12px!important;letter-spacing:2px;text-transform:uppercase;font-weight:700}
.piece-label{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;background:#e0e7ff;border-radius:4px;font-size:10px;font-weight:700;color:#4f46e5;flex-shrink:0}
.purity-pill{display:inline-block;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:700;background:#fef3c7;color:#92400e;min-width:48px;text-align:center}
.piece-row{display:flex;align-items:center;gap:4px;margin-bottom:4px}
.piece-row:last-child{margin-bottom:0}
.pm-hint{font-size:10px;color:#94a3b8;margin-top:1px}
.cost-cell{background:#f8fafc;border-radius:6px;padding:6px 8px;font-size:11px}
.cost-cell .cost-line{display:flex;justify-content:space-between;margin-bottom:2px}
.cost-cell .cost-total{display:flex;justify-content:space-between;font-size:13px;font-weight:800;color:#059669;border-top:1px dashed #e2e8f0;padding-top:4px;margin-top:2px}
.mc-type-btn{border:1px solid #e2e8f0;background:#fff;padding:2px 8px;font-size:10px;font-weight:600;border-radius:4px;cursor:pointer;transition:all .2s}
.mc-type-btn.active{background:#7c3aed;color:#fff;border-color:#7c3aed}
.rack-badge{display:inline-flex;align-items:center;gap:4px;background:#eff6ff;color:#1d4ed8;font-size:10px;font-weight:600;padding:2px 7px;border-radius:4px;margin-top:3px;border:1px solid #bfdbfe}
.sub-type-badge{display:inline-flex;align-items:center;gap:4px;background:#fdf4ff;color:#9333ea;font-size:10px;font-weight:600;padding:2px 7px;border-radius:4px;margin-top:3px;border:1px solid #e9d5ff}
.mrp-badge{display:inline-flex;align-items:center;gap:4px;background:#fdf4ff;color:#9333ea;font-size:10px;font-weight:700;padding:2px 8px;border-radius:4px;border:1px solid #e9d5ff;margin-top:3px}
@keyframes autoFill{0%{background:#d1fae5}100%{background:transparent}}
.auto-filled{animation:autoFill 1.5s ease-out}
.text-purple{color:#7c3aed!important}
.wastage-info-box{font-size:10px;color:#d97706;background:#fffbeb;border:1px solid #fde68a;border-radius:4px;padding:2px 6px;margin-top:3px;display:none}
.wastage-info-box.show{display:block}
.net-wt-badge{font-size:10px;font-weight:700;color:#059669;margin-top:2px}
.split-table .select2-container{width:100%!important}
.split-table .select2-container .select2-selection--single{height:34px!important;border-radius:6px;border:1px solid #dee2e6;background:#fff;display:flex;align-items:center}
.split-table .select2-container .select2-selection__rendered{line-height:32px!important;font-size:12px!important;padding-left:8px!important;color:#374151;padding-right:24px!important}
.split-table .select2-container .select2-selection__arrow{height:32px!important;top:1px!important}
.s2-subtype .select2-selection--single{border-color:#e9d5ff!important;background:#fdf4ff!important}
.s2-rack .select2-selection--single{border-color:#bfdbfe!important;background:#eff6ff!important}
.s2-metal .select2-selection--single{border-color:#c7d2fe!important;background:#eef2ff!important;font-weight:600!important}
.select2-dropdown{font-size:12px;border-radius:8px;border:1px solid #e2e8f0;box-shadow:0 4px 20px rgba(0,0,0,.1);z-index:9999}
.select2-container--default .select2-search--dropdown .select2-search__field{border:1px solid #e2e8f0;border-radius:6px;font-size:12px;padding:5px 8px}
.select2-container--default .select2-results__option{font-size:12px;padding:5px 10px}
.select2-container--default .select2-results__option--highlighted{background:#6366f1}
.select2-container--default .select2-results__option[aria-selected=true]{background:#e0e7ff;color:#3730a3}
.qr-label{width:240px;border:1.5px solid #222;border-radius:6px;padding:10px 12px;font-family:Arial,sans-serif;background:#fff;page-break-inside:avoid}
.qr-label .shop{font-size:13px;font-weight:900;color:#1e3a5f;letter-spacing:.5px}
.qr-label .ptype{font-size:12px;font-weight:700;color:#111;margin-top:1px}
.qr-label .tagno{font-size:10px;color:#555;font-family:monospace}
.qr-label .top-row{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:4px}
.qr-label .wt-block{text-align:right}
.qr-label .wt-lbl{font-size:9px;color:#999}
.qr-label .wt-val{font-size:18px;font-weight:900;color:#111;line-height:1.1}
.qr-label .divider{border-top:1px dashed #ccc;margin:5px 0}
.qr-label .huid-row{display:flex;align-items:center;gap:5px}
.qr-label .huid-lbl{font-size:8px;color:#888;writing-mode:vertical-rl;transform:rotate(180deg);letter-spacing:.3px;flex-shrink:0}
.qr-label .huid-val{font-size:13px;font-weight:800;font-family:monospace;letter-spacing:2px;color:#111}
.qr-label .qr-center{text-align:center;margin-top:6px}
.qr-label .rack-row{display:flex;align-items:center;gap:4px;margin-top:4px;font-size:10px;color:#1d4ed8;background:#eff6ff;border-radius:4px;padding:2px 6px}
@media print{body *{visibility:hidden!important}#printArea,#printArea *{visibility:visible!important}#printArea{position:fixed;top:0;left:0;width:100%;display:flex;flex-wrap:wrap;gap:8px;padding:8px}.qr-label{page-break-inside:avoid}}
.huid-input.huid-checking{border-color:#f59e0b!important;background:#fffbeb!important}
.huid-input.huid-valid{border-color:#10b981!important;background:#f0fdf4!important}
.huid-input.huid-duplicate{border-color:#ef4444!important;background:#fef2f2!important}
.huid-error-msg{font-size:10px;color:#ef4444;font-weight:600;margin-top:2px;display:none}
.huid-error-msg.show{display:block}
.huid-ok-msg{font-size:10px;color:#10b981;font-weight:600;margin-top:2px;display:none}
.huid-ok-msg.show{display:block}
/* MRP mode — purple tinted weight/huid fields */
.mrp-mode-input{border-color:#e9d5ff!important;background:#fdf4ff!important}
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const SHOP_NAME       = "MSK";
const CSRF            = document.querySelector('meta[name="csrf-token"]').content;
const metalLines      = @json($metalLinesJson);
const categories      = @json($categoriesJson);
const productMasters  = @json($productMastersJson);
const productTypes    = @json($productTypesJson);
const productSubTypes = @json($productSubTypesJson);
const counters        = @json($countersJson);

let lineWeightUsed = {};
metalLines.forEach(l => lineWeightUsed[l.id] = 0);

let rowCount   = 0;
let toastTimer = null;

// ── MRP mode tracker: rowMrpMode[idx] = true means this row is MRP mode ──
const rowMrpMode = {};

/* ══════════════════════════════════════════════════════════════════════
   HELPERS
══════════════════════════════════════════════════════════════════════ */
function getGrossWt(idx) {
    const isMrp = !!rowMrpMode[idx];
    if (isMrp) {
        // MRP: only wt_{idx}_1 exists, represents total weight for all pcs
        return parseFloat(parseFloat(document.getElementById(`wt_${idx}_1`)?.value || 0).toFixed(3));
    }
    // Normal: sum all per-piece weight inputs
    const pcs = parseInt(document.getElementById(`pc_${idx}`)?.value) || 1;
    let total = 0;
    for (let i = 1; i <= pcs; i++) total += parseFloat(document.getElementById(`wt_${idx}_${i}`)?.value) || 0;
    return parseFloat(total.toFixed(3));
}

function fmtRs(v) {
    return '₹' + parseFloat(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent    = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (t === 'success' ? 'toast-success' : 'toast-error');
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
}

function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

/* ══════════════════════════════════════════════════════════════════════
   OPTION BUILDERS
══════════════════════════════════════════════════════════════════════ */
function metalLineOpts(sel = '') {
    return metalLines.map(l =>
        `<option value="${l.id}" ${l.id == sel ? 'selected' : ''}>${l.label} — ${l.remaining_weight.toFixed(3)}g left</option>`
    ).join('');
}

function categoryOpts(metalType = null, sel = '') {
    const list = metalType ? categories.filter(c => !c.metal_type || c.metal_type === metalType) : categories;
    return `<option value="">— Category —</option>` + list.map(c =>
        `<option value="${c.id}" ${c.id == sel ? 'selected' : ''}>${c.name}</option>`
    ).join('');
}

function ptOpts(sel = '') {
    return `<option value="">— Type —</option>` + productTypes.map(pt =>
        `<option value="${pt.id}" ${pt.id == sel ? 'selected' : ''}>${pt.name}</option>`
    ).join('');
}

function subTypeOpts(typeId = null, sel = '') {
    const list = typeId ? productSubTypes.filter(s => s.type_id == typeId) : productSubTypes;
    if (!list.length) return `<option value="">— No sub types —</option>`;
    return `<option value="">— Sub Type —</option>` + list.map(s =>
        `<option value="${s.id}" ${s.id == sel ? 'selected' : ''}
            data-type="${s.type_id}">${s.name}</option>`
    ).join('');
}

// ornament_type is included in data attribute so JS can detect MRP
function pmOpts(catId = null, metalType = null, subTypeId = null, sel = '') {
    let list = productMasters;
    if (catId)     list = list.filter(p => p.category_id == catId);
    if (metalType) list = list.filter(p => !p.metal_type || p.metal_type === metalType);
    if (subTypeId) list = list.filter(p => p.product_sub_type_id == subTypeId);
    if (!list.length) return `<option value="">— No products —</option>`;
    return `<option value="">— Select Product —</option>` + list.map(p =>
        `<option value="${p.id}" ${p.id == sel ? 'selected' : ''}
            data-pt="${p.product_type_id}"
            data-st="${p.product_sub_type_id ?? ''}"
            data-purity="${p.purity ?? ''}"
            data-gross="${p.gross_wt ?? 0}"
            data-name="${p.name}"
            data-wastage="${p.wastage_percent ?? 0}"
            data-mc-type="${p.making_charge_type ?? 'per_gram'}"
            data-mc-rate="${p.making_charge_rate ?? 0}"
            data-ornament-type="${p.ornament_type ?? ''}">
            [${p.code}] ${p.name}${p.purity ? ' · ' + p.purity : ''}${p.gross_wt > 0 ? ' · ' + parseFloat(p.gross_wt).toFixed(3) + 'g' : ''}
        </option>`
    ).join('');
}

function counterOpts(sel = '') {
    return `<option value="">— Select Rack —</option>` + counters.map(c =>
        `<option value="${c.id}" ${c.id == sel ? 'selected' : ''}
            data-code="${c.code}" data-loc="${c.loc}">
            ${c.name} (${c.code})${c.loc ? ' · ' + c.loc : ''}
        </option>`
    ).join('');
}

/* ══════════════════════════════════════════════════════════════════════
   SELECT2 HELPERS
══════════════════════════════════════════════════════════════════════ */
function s2Parent(idx) {
    const row = document.getElementById(`row_${idx}`);
    if (!row) return $(document.body);
    const wrap = row.closest('.table-responsive');
    return wrap ? $(wrap) : $(document.body);
}

function initRowSelect2(idx) {
    const parent = s2Parent(idx);

    $(`#ml_${idx}`).select2({ dropdownParent: parent, placeholder: '— Metal Line —', allowClear: false, width: '100%' })
        .addClass('s2-metal').on('change', () => onLineChange(idx));

    $(`#cat_${idx}`).select2({ dropdownParent: parent, placeholder: '— Category —', allowClear: true, width: '100%' })
        .on('change', () => onCatChange(idx));

    $(`#pt_${idx}`).select2({ dropdownParent: parent, placeholder: '— Type —', allowClear: true, width: '100%' })
        .on('change', () => onPtChange(idx));

    $(`#st_${idx}`).select2({ dropdownParent: parent, placeholder: '— Sub Type —', allowClear: true, width: '100%' })
        .addClass('s2-subtype').on('change', () => onStChange(idx));

    $(`#pm_${idx}`).select2({ dropdownParent: parent, placeholder: '— Select Product —', allowClear: true, width: '100%' })
        .on('change', () => onPMChange(idx));

    $(`#rack_${idx}`).select2({ dropdownParent: parent, placeholder: '— Select Rack —', allowClear: true, width: '100%' })
        .addClass('s2-rack').on('change', () => onRackChange(idx));
}

function refreshS2(id, newHtml, placeholder, extraClass, onChangeFn) {
    const $el = $(`#${id}`);
    if ($el.data('select2')) $el.select2('destroy');
    $el.html(newHtml);
    const idx  = id.replace(/[^0-9]/g, '');
    const opts = { dropdownParent: s2Parent(idx), placeholder, allowClear: true, width: '100%' };
    $el.select2(opts);
    if (extraClass) $el.addClass(extraClass);
    if (onChangeFn) $el.on('change', onChangeFn);
}

/* ══════════════════════════════════════════════════════════════════════
   MRP BADGE HELPERS
══════════════════════════════════════════════════════════════════════ */
function _showMrpBadge(idx) {
    let badge = document.getElementById(`mrpBadge_${idx}`);
    if (!badge) {
        badge = document.createElement('div');
        badge.id        = `mrpBadge_${idx}`;
        badge.className = 'mrp-badge';
        badge.innerHTML = `<i class="feather-tag" style="font-size:10px"></i> MRP — single weight &amp; HUID`;
        const pmHint = document.getElementById(`pmHint_${idx}`);
        if (pmHint) pmHint.insertAdjacentElement('afterend', badge);
    }
    badge.style.display = 'inline-flex';
}

function _clearMrpBadge(idx) {
    const badge = document.getElementById(`mrpBadge_${idx}`);
    if (badge) badge.style.display = 'none';
}

/* ══════════════════════════════════════════════════════════════════════
   COST CALCULATION
══════════════════════════════════════════════════════════════════════ */
function recalcCost(idx) {
    const lineId   = $(`#ml_${idx}`).val();
    const line     = metalLines.find(l => l.id == lineId);
    const ratePerG = line ? parseFloat(line.rate_per_gram) : 0;
    const pcs      = parseInt(document.getElementById(`pc_${idx}`)?.value) || 1;
    const grossWt  = getGrossWt(idx);
    const wastageP = parseFloat(document.getElementById(`wastage_${idx}`)?.value) || 0;
    const mcType   = document.getElementById(`mc_type_${idx}`)?.value || 'per_gram';
    const mcRate   = parseFloat(document.getElementById(`mc_rate_${idx}`)?.value) || 0;

  const wastageMode = document.getElementById(`wastage_mode_${idx}`)?.value || 'percent';
const wastageWt   = wastageMode === 'gram'
    ? parseFloat(parseFloat(wastageP).toFixed(3))                     // silver: direct grams
    : parseFloat((grossWt * wastageP / 100).toFixed(3));              // gold: percentage
const netWt = grossWt;
   
    const metalCost = parseFloat((netWt * ratePerG).toFixed(2));
    const makingAmt = mcType === 'per_gram'
                        ? parseFloat((netWt * mcRate).toFixed(2))
                        : parseFloat((pcs * mcRate).toFixed(2));
    const totalCost = parseFloat((metalCost + makingAmt).toFixed(2));

    const totalEl = document.getElementById(`wt_total_${idx}`);
    if (totalEl) totalEl.value = grossWt.toFixed(3);

    const wastageInfoEl = document.getElementById(`wastageInfo_${idx}`);
    if (wastageInfoEl) {
        if (grossWt > 0 && wastageP > 0) {
           wastageInfoEl.textContent = wastageMode === 'gram'
    ? `Wastage: ${wastageWt.toFixed(3)}g (fixed) — not deducted`
    : `Wastage: ${wastageWt.toFixed(3)}g (${wastageP}%) — not deducted`;
            wastageInfoEl.classList.add('show');
        } else wastageInfoEl.classList.remove('show');
    }

    const netWtEl = document.getElementById(`netWtDisplay_${idx}`);
    if (netWtEl) netWtEl.textContent = grossWt > 0 ? `Net: ${netWt.toFixed(3)}g` : '';

    const mcEl = document.getElementById(`metalCost_${idx}`);
    const maEl = document.getElementById(`makingAmt_${idx}`);
    const tcEl = document.getElementById(`totalCost_${idx}`);
    if (mcEl) mcEl.textContent = fmtRs(metalCost);
    if (maEl) maEl.textContent = fmtRs(makingAmt);
    if (tcEl) tcEl.textContent = fmtRs(totalCost);

    const mcHintEl = document.getElementById(`mcHint_${idx}`);
    if (mcHintEl) {
        mcHintEl.textContent = grossWt > 0
            ? (mcType === 'per_gram'
                ? `${netWt.toFixed(3)}g × ₹${mcRate}/g = ${fmtRs(makingAmt)}`
                : `${pcs} pcs × ₹${mcRate} = ${fmtRs(makingAmt)}`)
            : '';
    }
}

function syncTotalWeight(idx) {
    const grossWt = getGrossWt(idx);
    const totalEl = document.getElementById(`wt_total_${idx}`);
    if (totalEl) totalEl.value = grossWt.toFixed(3);
    recalcCost(idx);
    recalc();
}

/* ══════════════════════════════════════════════════════════════════════
   REBUILD PIECE INPUTS — respects MRP mode
   MRP mode  → always 1 weight field + 1 HUID field, no piece labels
   Normal    → one field per piece (existing behaviour)
══════════════════════════════════════════════════════════════════════ */
function rebuildPieceInputs(idx) {
    const isMrp = !!rowMrpMode[idx];
    const pcs   = parseInt(document.getElementById(`pc_${idx}`)?.value) || 1;
    const line  = metalLines.find(l => l.id == $(`#ml_${idx}`).val());
    const max   = line ? line.remaining_weight : 0;

    // ── HUID container ──────────────────────────────────────────────────────
    const huidCont = document.getElementById(`huidContainer_${idx}`);
    if (huidCont) {
        const existing = [];
        huidCont.querySelectorAll('input').forEach(inp => existing.push(inp.value));
        huidCont.innerHTML = '';

        // MRP → always exactly 1 HUID field, no piece-number labels
        const huidCount = isMrp ? 1 : pcs;
        for (let i = 1; i <= huidCount; i++) {
            const row = document.createElement('div');
            row.className = 'piece-row';
            row.innerHTML = `
                ${(!isMrp && pcs > 1) ? `<span class="piece-label">${i}</span>` : ''}
                <input type="text"
                       class="form-control huid-input${isMrp ? ' mrp-mode-input' : ''}"
                       id="huid_${idx}_${i}"
                       placeholder="X4SYXD" maxlength="10"
                       value="${existing[i - 1] || ''}"
                       oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'');checkHuid(${idx},${i})">
            `;
            huidCont.appendChild(row);
        }

        const huidHint = document.getElementById(`huidHint_${idx}`);
        if (huidHint) {
            if (isMrp) {
                huidHint.textContent = `1 HUID for all ${pcs} pcs (MRP)`;
                huidHint.style.color = '#9333ea';
            } else {
                huidHint.textContent = pcs > 1 ? `${pcs} HUIDs — 1 per piece` : '6-char BIS code';
                huidHint.style.color = pcs > 1 ? '#f59e0b' : '#94a3b8';
            }
        }
    }

    // ── Weight container ────────────────────────────────────────────────────
    const wtCont = document.getElementById(`wtContainer_${idx}`);
    if (wtCont) {
        const existingWts = [];
        wtCont.querySelectorAll('input[type="number"]').forEach(inp => existingWts.push(inp.value));
        wtCont.innerHTML = '';

        // MRP → always exactly 1 weight field (total for all pcs), no piece-number labels
        const wtCount = isMrp ? 1 : pcs;
        const autoWt  = (!isMrp && existingWts.length === 0 && pcs > 0) ? '' : '';

        for (let i = 1; i <= wtCount; i++) {
            const row = document.createElement('div');
            row.className = 'piece-row';
            row.innerHTML = `
                ${(!isMrp && pcs > 1) ? `<span class="piece-label">${i}</span>` : ''}
                <div class="input-group input-group-sm flex-nowrap">
                    <input type="number"
                           class="form-control${isMrp ? ' mrp-mode-input' : ''}"
                           id="wt_${idx}_${i}"
                           placeholder="0.000" step="0.001" min="0.001"
                           value="${existingWts[i - 1] || ''}"
                           oninput="syncTotalWeight(${idx})">
                    <span class="input-group-text" style="font-size:10px">g</span>
                </div>
            `;
            wtCont.appendChild(row);
        }

        const wtHint = document.getElementById(`wtHint_${idx}`);
        if (wtHint) {
            if (isMrp) {
                wtHint.textContent = `Total wt for all ${pcs} pcs | Max: ${max.toFixed(3)}g`;
                wtHint.style.color = '#9333ea';
            } else {
                wtHint.textContent = pcs > 1
                    ? `${pcs} gross wts | Max total: ${max.toFixed(3)}g`
                    : `Max: ${max.toFixed(3)}g`;
                wtHint.style.color = pcs > 1 ? '#f59e0b' : '#94a3b8';
            }
        }
    }

    recalcCost(idx);
    recalc();
}

function setMcType(idx, type) {
    const inputEl = document.getElementById(`mc_type_${idx}`);
    if (inputEl) inputEl.value = type;
    document.getElementById(`mcBtnG_${idx}`)?.classList.toggle('active', type === 'per_gram');
    document.getElementById(`mcBtnP_${idx}`)?.classList.toggle('active', type === 'per_piece');
    recalcCost(idx);
    recalc();
}

/* ══════════════════════════════════════════════════════════════════════
   CHANGE HANDLERS
══════════════════════════════════════════════════════════════════════ */
function onLineChange(idx) {
    const lineId = $(`#ml_${idx}`).val();
    const line   = metalLines.find(l => l.id == lineId);
    if (!line) return;

    document.getElementById(`purity_${idx}`).textContent = line.purity || '—';
    document.getElementById(`purity_val_${idx}`).value   = line.purity || '';

    refreshS2(`cat_${idx}`, categoryOpts(line.metal_type), '— Category —', null, () => onCatChange(idx));
    refreshS2(`pt_${idx}`,  ptOpts(),                      '— Type —',     null, () => onPtChange(idx));
    refreshS2(`st_${idx}`,  subTypeOpts(),                 '— Sub Type —', 's2-subtype', () => onStChange(idx));
    refreshS2(`pm_${idx}`,  pmOpts(null, line.metal_type), '— Select Product —', null, () => onPMChange(idx));
    document.getElementById(`pmHint_${idx}`).textContent = '';

    // Clear MRP mode when metal line changes
    rowMrpMode[idx] = false;
    _clearMrpBadge(idx);

    const pcs    = parseInt(document.getElementById(`pc_${idx}`)?.value) || 1;
    const wtHint = document.getElementById(`wtHint_${idx}`);
    if (wtHint) wtHint.textContent = pcs > 1
        ? `${pcs} gross wts | Max total: ${line.remaining_weight.toFixed(3)}g`
        : `Max: ${line.remaining_weight.toFixed(3)}g`;

    rebuildPieceInputs(idx);
    recalcCost(idx);
    recalc();
     syncWastageMode(idx);
}

function onCatChange(idx) {
    const catId = $(`#cat_${idx}`).val();
    const stId  = $(`#st_${idx}`).val();
    const line  = metalLines.find(l => l.id == $(`#ml_${idx}`).val());
    refreshS2(`pm_${idx}`, pmOpts(catId || null, line?.metal_type || null, stId || null), '— Select Product —', null, () => onPMChange(idx));
    document.getElementById(`pmHint_${idx}`).textContent = '';
}

function onPtChange(idx) {
    const ptId  = $(`#pt_${idx}`).val();
    const catId = $(`#cat_${idx}`).val();
    const line  = metalLines.find(l => l.id == $(`#ml_${idx}`).val());

    refreshS2(`st_${idx}`, subTypeOpts(ptId || null), '— Sub Type —', 's2-subtype', () => onStChange(idx));
    refreshS2(`pm_${idx}`, pmOpts(catId || null, line?.metal_type || null, null), '— Select Product —', null, () => onPMChange(idx));
    document.getElementById(`pmHint_${idx}`).textContent = '';
}

function onStChange(idx) {
    const stId  = $(`#st_${idx}`).val();
    const catId = $(`#cat_${idx}`).val();
    const line  = metalLines.find(l => l.id == $(`#ml_${idx}`).val());

    const hint = document.getElementById(`stHint_${idx}`);
    if (hint) {
        if (stId) {
            const opt = document.querySelector(`#st_${idx} option[value="${stId}"]`);
            hint.querySelector('span').textContent = opt?.textContent.trim() ?? '';
            hint.style.display = 'flex';
        } else {
            hint.style.display = 'none';
        }
    }

    refreshS2(`pm_${idx}`, pmOpts(catId || null, line?.metal_type || null, stId || null), '— Select Product —', null, () => onPMChange(idx));
    document.getElementById(`pmHint_${idx}`).textContent = '';
}

/* ── onPMChange — sets MRP mode when ornament_type === 'mrp' ── */
function onPMChange(idx) {
    const pmId = $(`#pm_${idx}`).val();

    // Cleared — exit MRP mode, restore normal behaviour
    if (!pmId) {
        rowMrpMode[idx] = false;
        _clearMrpBadge(idx);
        rebuildPieceInputs(idx);
        document.getElementById(`pmHint_${idx}`).textContent = '';
        return;
    }

    const opt = document.querySelector(`#pm_${idx} option[value="${pmId}"]`);
    if (!opt) return;

    const ptId         = opt.dataset.pt;
    const stId         = opt.dataset.st;
    const purity       = opt.dataset.purity || '';
    const gross        = parseFloat(opt.dataset.gross) || 0;
    const wastage      = parseFloat(opt.dataset.wastage) || 0;
    const mcType       = opt.dataset.mcType || 'per_gram';
    const mcRate       = parseFloat(opt.dataset.mcRate) || 0;
    const name         = opt.dataset.name || '';
    const ornamentType = opt.dataset.ornamentType || '';   // e.g. 'mrp'

    // ── Detect and set MRP mode ────────────────────────────────────────
    const isMrp = ornamentType === 'mrp';
    rowMrpMode[idx] = isMrp;
    if (isMrp) {
        _showMrpBadge(idx);
    } else {
        _clearMrpBadge(idx);
    }

    // Auto-set product type
    if (ptId) $(`#pt_${idx}`).val(ptId).trigger('change.select2');

    // Auto-set sub type if product master has one
    if (stId) {
        const subOpts = subTypeOpts(ptId || null, stId);
        const $st = $(`#st_${idx}`);
        if ($st.data('select2')) $st.select2('destroy');
        $st.html(subOpts);
        $st.val(stId);
        $st.select2({ dropdownParent: s2Parent(idx), placeholder: '— Sub Type —', allowClear: true, width: '100%' })
           .addClass('s2-subtype').on('change', () => onStChange(idx));
    }

    const line = metalLines.find(l => l.id == $(`#ml_${idx}`).val());
    const pur  = purity || line?.purity || '';
    document.getElementById(`purity_${idx}`).textContent = pur || '—';
    document.getElementById(`purity_val_${idx}`).value   = pur;

    // Auto-fill weight into field 1
    if (gross > 0) {
        // Rebuild inputs first so wt_{idx}_1 exists, then set value
        rebuildPieceInputs(idx);
        const wt1 = document.getElementById(`wt_${idx}_1`);
        if (wt1) { wt1.value = gross.toFixed(3); wt1.classList.add('auto-filled'); setTimeout(() => wt1.classList.remove('auto-filled'), 1500); }
    } else {
        rebuildPieceInputs(idx);
    }

    const wastageEl = document.getElementById(`wastage_${idx}`);
    if (wastageEl) {
        wastageEl.value = wastage;
        if (wastage > 0) { wastageEl.classList.add('auto-filled'); setTimeout(() => wastageEl.classList.remove('auto-filled'), 1500); }
    }

    setMcType(idx, mcType);
    const mcRateEl = document.getElementById(`mc_rate_${idx}`);
    if (mcRateEl && mcRate > 0) {
        mcRateEl.value = mcRate;
        mcRateEl.classList.add('auto-filled');
        setTimeout(() => mcRateEl.classList.remove('auto-filled'), 1500);
    }

    document.getElementById(`pmHint_${idx}`).textContent = name ? `✓ ${name}` : '';
    syncTotalWeight(idx);
}

function onRackChange(idx) {
    const val  = $(`#rack_${idx}`).val();
    const hint = document.getElementById(`rackHint_${idx}`);
    if (!hint) return;
    if (val) {
        const opt = document.querySelector(`#rack_${idx} option[value="${val}"]`);
        const loc = opt?.dataset.loc;
        hint.querySelector('span').textContent = loc ? `📍 ${loc}` : `✓ ${opt?.dataset.code}`;
        hint.style.display = 'flex';
    } else {
        hint.style.display = 'none';
    }
}

/* ══════════════════════════════════════════════════════════════════════
   ADD / REMOVE ROW
══════════════════════════════════════════════════════════════════════ */
function addRow() {
    rowCount++;
    const idx     = rowCount;
    const defLine = metalLines[0] || {};

    // initialise MRP mode as false for new row
    rowMrpMode[idx] = false;

    const tr = document.createElement('tr');
    tr.id          = `row_${idx}`;
    tr.dataset.idx = idx;

    tr.innerHTML = `
        <td class="text-center"><span class="row-num">${idx}</span></td>

        {{-- Metal Line --}}
        <td>
            <select id="ml_${idx}" style="width:100%">
                ${metalLineOpts(defLine.id || '')}
            </select>
        </td>

        {{-- Category --}}
        <td>
            <select id="cat_${idx}" style="width:100%">
                ${categoryOpts(defLine.metal_type || null)}
            </select>
        </td>

        {{-- Product Type --}}
        <td>
            <select id="pt_${idx}" style="width:100%">${ptOpts()}</select>
            <div class="field-error" id="ptErr_${idx}"></div>
        </td>

        {{-- Sub Type --}}
        <td>
            <select id="st_${idx}" style="width:100%">
                <option value="">— Select Type first —</option>
            </select>
            <div class="sub-type-badge" id="stHint_${idx}" style="display:none;margin-top:4px;">
                <i class="feather-layers" style="font-size:10px"></i>
                <span></span>
            </div>
        </td>

        {{-- Product Master --}}
        <td>
            <select id="pm_${idx}" style="width:100%">
                ${pmOpts(null, defLine.metal_type || null)}
            </select>
            <div class="pm-hint" id="pmHint_${idx}"></div>
            {{-- MRP badge injected here by _showMrpBadge() --}}
        </td>

        {{-- Purity --}}
        <td class="text-center">
            <span class="purity-pill" id="purity_${idx}">${defLine.purity || '—'}</span>
            <input type="hidden" id="purity_val_${idx}" value="${defLine.purity || ''}">
        </td>

        {{-- Pieces --}}
        <td>
            <input type="number" class="form-control text-center" id="pc_${idx}"
                   value="1" min="1" style="width:58px"
                   oninput="rebuildPieceInputs(${idx})">
            <div class="field-error" id="pcErr_${idx}"></div>
        </td>

        {{-- Gross Weight (single field for MRP, per-piece for normal) --}}
        <td>
            <input type="hidden" id="wt_total_${idx}" value="0">
            <div id="wtContainer_${idx}">
                <div class="piece-row">
                    <div class="input-group input-group-sm flex-nowrap">
                        <input type="number" class="form-control" id="wt_${idx}_1"
                               placeholder="0.000" step="0.001" min="0.001"
                               oninput="syncTotalWeight(${idx})">
                        <span class="input-group-text" style="font-size:10px">g</span>
                    </div>
                </div>
            </div>
            <div class="field-error" id="wtErr_${idx}"></div>
            <div style="font-size:9px;color:#94a3b8;margin-top:2px" id="wtHint_${idx}">Max: ${(defLine.remaining_weight || 0).toFixed(3)}g</div>
        </td>

        {{-- HUID (single field for MRP, per-piece for normal) --}}
        <td>
            <div id="huidContainer_${idx}">
                <div class="piece-row">
                    <input type="text" class="form-control huid-input" id="huid_${idx}_1"
                           placeholder="X4SYXD" maxlength="10"
                           oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'');checkHuid(${idx},1)">
                </div>
            </div>
            <div style="font-size:9px;color:#94a3b8;margin-top:2px" id="huidHint_${idx}">6-char BIS code</div>
        </td>

        {{-- Size — moved after HUID --}}
        <td>
            <input type="text" class="form-control" id="size_${idx}"
                   placeholder="e.g. 16, M, 6" maxlength="50"
                   style="font-size:12px;height:34px;">
            <div style="font-size:9px;color:#94a3b8;margin-top:2px">ring size / length</div>
        </td>

        {{-- Narration — moved after Size --}}
        <td>
            <input type="text" class="form-control" id="ref_${idx}"
                   placeholder="e.g. REF-001" maxlength="100"
                   style="font-size:12px;height:34px;">
            <div style="font-size:9px;color:#94a3b8;margin-top:2px">optional ref no</div>
        </td>

        {{-- Wastage --}}
       {{-- Wastage --}}
<td>
    <input type="hidden" id="wastage_mode_${idx}" value="percent">
    <div class="input-group input-group-sm">
        <input type="number" class="form-control" id="wastage_${idx}"
               placeholder="0.000" step="0.001" min="0" max="9999" value="0"
               oninput="recalcCost(${idx});recalc()">
        <span class="input-group-text fw-bold" id="wastageUnit_${idx}" style="font-size:10px">%</span>
    </div>
    <div class="wastage-info-box" id="wastageInfo_${idx}"></div>
    <div class="net-wt-badge" id="netWtDisplay_${idx}"></div>
</td>

        {{-- Making Charge --}}
        <td>
            <input type="hidden" id="mc_type_${idx}" value="per_gram">
            <div class="d-flex gap-1 mb-1">
                <button type="button" class="mc-type-btn active" id="mcBtnG_${idx}"
                        onclick="setMcType(${idx},'per_gram')">₹/g</button>
                <button type="button" class="mc-type-btn" id="mcBtnP_${idx}"
                        onclick="setMcType(${idx},'per_piece')">₹/pc</button>
            </div>
            <div class="input-group input-group-sm">
                <span class="input-group-text">₹</span>
                <input type="number" class="form-control" id="mc_rate_${idx}"
                       placeholder="0.00" step="0.01" min="0"
                       oninput="recalcCost(${idx});recalc()">
            </div>
            <div style="font-size:9px;color:#7c3aed;margin-top:2px" id="mcHint_${idx}"></div>
        </td>

        {{-- Cost Summary --}}
        <td>
            <div class="cost-cell">
                <div class="cost-line">
                    <span style="color:#64748b">Metal:</span>
                    <span class="fw-bold text-primary" id="metalCost_${idx}">₹0.00</span>
                </div>
                <div class="cost-line">
                    <span style="color:#64748b">Making:</span>
                    <span class="fw-bold text-purple" id="makingAmt_${idx}">₹0.00</span>
                </div>
                <div class="cost-total">
                    <span>Total:</span>
                    <span id="totalCost_${idx}">₹0.00</span>
                </div>
            </div>
        </td>

        {{-- Rack --}}
        <td>
            <select id="rack_${idx}" style="width:100%">
                ${counterOpts()}
            </select>
            <div class="rack-badge" id="rackHint_${idx}" style="display:none;margin-top:4px;">
                <i class="feather-grid" style="font-size:10px"></i>
                <span></span>
            </div>
        </td>

        {{-- Delete --}}
        <td class="text-center">
            <button type="button"
                    style="background:#fee2e2;border:none;color:#b91c1c;border-radius:6px;padding:4px 9px;cursor:pointer"
                    onclick="removeRow(${idx})" title="Remove">
                <i class="feather-trash-2"></i>
            </button>
        </td>
    `;

    document.getElementById('splitRows').appendChild(tr);
    initRowSelect2(idx);
    syncWastageMode(idx);
    updateBadge();
    recalcCost(idx);
    recalc();
}

function removeRow(idx) {
    ['ml','cat','pt','st','pm','rack'].forEach(prefix => {
        const $el = $(`#${prefix}_${idx}`);
        try { if ($el.data('select2')) $el.select2('destroy'); } catch(e) {}
    });
    delete rowMrpMode[idx];
    document.getElementById(`row_${idx}`)?.remove();
    updateBadge();
    recalc();
}

/* ══════════════════════════════════════════════════════════════════════
   GRAND RECALC
══════════════════════════════════════════════════════════════════════ */
function recalc() {
    metalLines.forEach(l => lineWeightUsed[l.id] = 0);
    let grandWt = 0, grandPcs = 0, grandMetal = 0, grandMaking = 0, grandTotal = 0;

    document.querySelectorAll('#splitRows tr').forEach(tr => {
        const idx    = tr.dataset.idx;
        const lineId = $(`#ml_${idx}`).val();
        const pcs    = parseInt(document.getElementById(`pc_${idx}`)?.value) || 0;
        const rowWt  = getGrossWt(idx);

        const totalEl = document.getElementById(`wt_total_${idx}`);
        if (totalEl) totalEl.value = rowWt.toFixed(3);

        if (lineId) lineWeightUsed[lineId] = (lineWeightUsed[lineId] || 0) + rowWt;

        grandWt  += rowWt;
        grandPcs += pcs;

        const line   = metalLines.find(l => l.id == lineId);
        const rateG  = line ? parseFloat(line.rate_per_gram) : 0;
        const mcType = document.getElementById(`mc_type_${idx}`)?.value || 'per_gram';
        const mcRate = parseFloat(document.getElementById(`mc_rate_${idx}`)?.value) || 0;
        const netWt  = rowWt;
        const mCost  = netWt * rateG;
        const mAmt   = mcType === 'per_gram' ? netWt * mcRate : pcs * mcRate;
        grandMetal  += mCost;
        grandMaking += mAmt;
        grandTotal  += mCost + mAmt;
    });

    document.getElementById('totalWeightUsed').textContent = grandWt.toFixed(3) + ' g';
    document.getElementById('totalPieces').textContent     = grandPcs;
    document.getElementById('footerMetalCost').textContent  = fmtRs(grandMetal);
    document.getElementById('footerMakingAmt').textContent  = fmtRs(grandMaking);
    document.getElementById('footerTotalCost').textContent  = fmtRs(grandTotal);

    let hasError = false, errorMsg = '';
    metalLines.forEach(line => {
        const used      = lineWeightUsed[line.id] || 0;
        const remaining = line.remaining_weight - used;
        const pct       = line.gross_weight > 0
                            ? ((line.gross_weight - line.remaining_weight + used) / line.gross_weight) * 100 : 0;
        const badge = document.getElementById(`mlBadge_${line.id}`);
        const bar   = document.getElementById(`mlBar_${line.id}`);
        const text  = document.getElementById(`mlRemText_${line.id}`);
        if (badge) badge.textContent = remaining.toFixed(3) + 'g left';
        if (bar)   bar.style.width   = Math.min(100, pct) + '%';
        if (text)  text.textContent  = remaining.toFixed(3) + 'g rem';
        if (remaining < -0.001) {
            if (badge) badge.className = 'badge bg-soft-danger text-danger fs-10';
            hasError = true;
            errorMsg = `Over by ${Math.abs(remaining).toFixed(3)}g on ${line.label}!`;
        } else if (used > 0 && remaining < 0.001) {
            if (badge) badge.className = 'badge bg-soft-success text-success fs-10';
        } else {
            if (badge) badge.className = 'badge bg-soft-secondary text-secondary fs-10';
        }
    });

    const box = document.getElementById('weightAlertBox');
    if (hasError) {
        box.className = 'alert alert-danger py-2 mb-0 fs-13';
        box.innerHTML = `<i class="feather-alert-circle me-1"></i>${errorMsg} Please reduce weight.`;
        box.classList.remove('d-none');
    } else if (grandWt > 0) {
        box.className = 'alert alert-info py-2 mb-0 fs-13';
        box.innerHTML = `<i class="feather-info me-1"></i>
            Total <strong>${grandWt.toFixed(3)}g</strong> across <strong>${grandPcs}</strong> pcs |
            Metal: <strong>${fmtRs(grandMetal)}</strong> |
            Making: <strong>${fmtRs(grandMaking)}</strong> |
            <strong class="text-success">Total Cost: ${fmtRs(grandTotal)}</strong>`;
        box.classList.remove('d-none');
    } else {
        box.classList.add('d-none');
    }
}

function updateBadge() {
    const n = document.querySelectorAll('#splitRows tr').length;
    document.getElementById('rowCountBadge').textContent = n + ' row' + (n !== 1 ? 's' : '');
}


function syncWastageMode(idx) {
    const lineId = $(`#ml_${idx}`).val();
    const line   = metalLines.find(l => l.id == lineId);
    const metal  = line?.metal_type?.toLowerCase() || '';

    const modeEl = document.getElementById(`wastage_mode_${idx}`);
    const unitEl = document.getElementById(`wastageUnit_${idx}`);
    const wEl    = document.getElementById(`wastage_${idx}`);

    if (metal === 'silver') {
        modeEl.value       = 'gram';
        unitEl.textContent = 'g';
        unitEl.style.color = '#1d4ed8';
        unitEl.style.background = '#eff6ff';
        wEl.placeholder    = '0.000';
        wEl.max            = '9999';
    } else {
        modeEl.value       = 'percent';
        unitEl.textContent = '%';
        unitEl.style.color = '';
        unitEl.style.background = '';
        wEl.placeholder    = '0.000';
        wEl.max            = '50';
    }

    // Reset wastage value on metal line switch
    wEl.value = '0';
    recalcCost(idx);
    recalc();
}

/* ══════════════════════════════════════════════════════════════════════
   HUID LIVE CHECK
══════════════════════════════════════════════════════════════════════ */
const huidCheckTimers = {};

function checkHuid(idx, pieceNum) {
    const input = document.getElementById(`huid_${idx}_${pieceNum}`);
    if (!input) return;

    const val = input.value.trim().toUpperCase();
    input.classList.remove('huid-checking','huid-valid','huid-duplicate','input-error');

    let errEl = document.getElementById(`huidErr_${idx}_${pieceNum}`);
    let okEl  = document.getElementById(`huidOk_${idx}_${pieceNum}`);

    if (!errEl) {
        errEl = document.createElement('div');
        errEl.id        = `huidErr_${idx}_${pieceNum}`;
        errEl.className = 'huid-error-msg';
        input.parentNode.insertAdjacentElement('afterend', errEl);
    }
    if (!okEl) {
        okEl = document.createElement('div');
        okEl.id        = `huidOk_${idx}_${pieceNum}`;
        okEl.className = 'huid-ok-msg';
        errEl.insertAdjacentElement('afterend', okEl);
    }

    errEl.textContent = ''; errEl.classList.remove('show');
    okEl.textContent  = ''; okEl.classList.remove('show');

    if (val.length < 4) return;

    clearTimeout(huidCheckTimers[`${idx}_${pieceNum}`]);
    huidCheckTimers[`${idx}_${pieceNum}`] = setTimeout(() => {

        // Check duplicates within current form rows first
        let inFormDuplicate = false;
        document.querySelectorAll('#splitRows tr').forEach(tr => {
            const ridx = tr.dataset.idx;
            const isMrpRow = !!rowMrpMode[ridx];
            // For MRP rows only huid_{ridx}_1 exists; for normal rows check all pcs
            const checkCount = isMrpRow ? 1 : (parseInt(document.getElementById(`pc_${ridx}`)?.value) || 1);
            for (let h = 1; h <= checkCount; h++) {
                if (ridx == idx && h == pieceNum) continue;
                const otherVal = document.getElementById(`huid_${ridx}_${h}`)?.value.trim().toUpperCase();
                if (otherVal && otherVal === val) inFormDuplicate = true;
            }
        });

        if (inFormDuplicate) {
            input.classList.add('huid-duplicate');
            errEl.textContent = `⚠ Duplicate in this form!`;
            errEl.classList.add('show');
            return;
        }

        input.classList.add('huid-checking');

        fetch(`{{ route('purchases.huid.check') }}?huid=${encodeURIComponent(val)}`, {
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            input.classList.remove('huid-checking');
            if (data.exists) {
                input.classList.add('huid-duplicate');
                errEl.textContent = `❌ HUID "${val}" already used${data.tag_no ? ' — Tag: ' + data.tag_no : ''}`;
                errEl.classList.add('show');
            } else {
                input.classList.add('huid-valid');
                okEl.textContent = `✓ Available`;
                okEl.classList.add('show');
            }
        })
        .catch(() => { input.classList.remove('huid-checking'); });

    }, 500);
}

/* ══════════════════════════════════════════════════════════════════════
   SUBMIT
══════════════════════════════════════════════════════════════════════ */
document.getElementById('splitForm').addEventListener('submit', function (e) {
    e.preventDefault();
    document.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; el.classList.remove('show'); });
    document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

    const rows = document.querySelectorAll('#splitRows tr');
    if (!rows.length) { showToast('Add at least one row!', 'error'); return; }

    const items = []; let valid = true;

    rows.forEach(tr => {
        const idx = tr.dataset.idx;

        const isMrpRow = !!rowMrpMode[idx];

        const lineId    = $(`#ml_${idx}`).val();
        const catId     = $(`#cat_${idx}`).val() || null;
        const ptId      = $(`#pt_${idx}`).val();
        const stId      = $(`#st_${idx}`).val() || null;
        const pmId      = $(`#pm_${idx}`).val() || null;
        const counterId = $(`#rack_${idx}`).val() || null;
        const size      = document.getElementById(`size_${idx}`)?.value.trim() || null;
        const refNo     = document.getElementById(`ref_${idx}`)?.value.trim() || null;

        const pmOpt  = pmId ? document.querySelector(`#pm_${idx} option[value="${pmId}"]`) : null;
        const pmName = pmOpt?.dataset.name || '';

        const purity = document.getElementById(`purity_val_${idx}`).value;
        const pc     = parseInt(document.getElementById(`pc_${idx}`).value) || 0;

        const wastagePercent   = parseFloat(document.getElementById(`wastage_${idx}`)?.value) || 0;
        const makingChargeType = document.getElementById(`mc_type_${idx}`)?.value || 'per_gram';
        const makingChargeRate = parseFloat(document.getElementById(`mc_rate_${idx}`)?.value) || 0;

        // ── HUID collection ─────────────────────────────────────────────────
        // MRP: only 1 HUID field exists (huid_{idx}_1)
        // Normal: one per piece
        let huids = [];
        if (isMrpRow) {
            const singleHuid = document.getElementById(`huid_${idx}_1`)?.value.trim() || '';
            huids = singleHuid ? [singleHuid] : [];
        } else {
            for (let h = 1; h <= pc; h++) huids.push(document.getElementById(`huid_${idx}_${h}`)?.value.trim() || '');
        }
        const huid = huids.filter(v => v !== '').join(',');

        // ── Weight collection ────────────────────────────────────────────────
        // MRP: 1 field = total weight → divide equally across pcs for weight_per_piece
        // Normal: one per piece
        let wtArr = []; let totalWt = 0;
        if (isMrpRow) {
            const singleWt = parseFloat(document.getElementById(`wt_${idx}_1`)?.value) || 0;
            totalWt = singleWt;
            const pieceWt = pc > 0 ? parseFloat((singleWt / pc).toFixed(3)) : singleWt;
            wtArr = Array(pc).fill(pieceWt);
        } else {
            for (let h = 1; h <= pc; h++) {
                const v = parseFloat(document.getElementById(`wt_${idx}_${h}`)?.value) || 0;
                wtArr.push(v);
                totalWt += v;
            }
        }

        // ── Validation ───────────────────────────────────────────────────────
        if (!lineId) { valid = false; showToast('Select metal line for each row', 'error'); return; }
        if (!ptId) {
            const er = document.getElementById(`ptErr_${idx}`);
            er.textContent = 'Select product type'; er.classList.add('show');
            valid = false;
        }
        if (totalWt <= 0) {
            document.getElementById(`wt_${idx}_1`)?.classList.add('input-error');
            const er = document.getElementById(`wtErr_${idx}`);
            er.textContent = 'Enter weight'; er.classList.add('show');
            valid = false;
        }
        if (pc <= 0) {
            document.getElementById(`pc_${idx}`).classList.add('input-error');
            const er = document.getElementById(`pcErr_${idx}`);
            er.textContent = 'Min 1'; er.classList.add('show');
            valid = false;
        }

        items.push({
            bulk_purchase_item_id  : lineId,
            product_category_id    : catId,
            product_type_id        : ptId,
            product_sub_type_id    : stId,
            product_master_id      : pmId,
            product_name           : pmName || null,
            purity,
            huid_number            : huid,
            weight_per_piece       : wtArr.map(w => parseFloat(w).toFixed(3)).join(','),
            weight                 : parseFloat(totalWt.toFixed(3)),
            pieces                 : pc,
            sale_price             : 0,
            wastage_percent        : wastagePercent,
            making_charge_type     : makingChargeType,
            making_charge_rate     : makingChargeRate,
            counter_id             : counterId || null,
            design_type_id         : null,
            size,
            reference_no           : refNo,
            wastage_percent : parseFloat(document.getElementById(`wastage_${idx}`)?.value) || 0,
    wastage_mode    : document.getElementById(`wastage_mode_${idx}`)?.value || 'percent',  // ← ADD
        });
    });

    if (document.querySelector('.huid-input.huid-duplicate')) {
        showToast('Fix duplicate HUID(s) before saving!', 'error');
        return;
    }

    if (!valid) { showToast('Please fix errors.', 'error'); return; }

    const usedByLine = {};
    items.forEach(item => {
        usedByLine[item.bulk_purchase_item_id] = (usedByLine[item.bulk_purchase_item_id] || 0) + item.weight;
    });
    for (const [lineId, used] of Object.entries(usedByLine)) {
        const line = metalLines.find(l => l.id == lineId);
        if (line && used > line.remaining_weight + 0.0005) {
            showToast(`${line.label}: ${used.toFixed(3)}g exceeds available ${line.remaining_weight.toFixed(3)}g!`, 'error');
            return;
        }
    }

    const splitDate = document.getElementById('split_date').value;
    if (!splitDate) {
        const er = document.getElementById('split_dateError');
        er.textContent = 'Select date'; er.classList.add('show');
        showToast('Select split date.', 'error');
        return;
    }

    const btn     = document.getElementById('submitBtn');
    const spinner = document.getElementById('btnSpinner');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');
    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Saving...';

    fetch("{{ route('purchases.split.store', $purchase) }}", {
        method  : 'POST',
        headers : { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body    : JSON.stringify({ split_date: splitDate, items }),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Save & Generate QR Tags';

        if (data.status === 'success') {
            showToast(data.message, 'success');

            // Open tags in new tab
            window.open(data.redirect, '_blank');

            // Reset form — destroy all select2, clear rows, add fresh row
            document.querySelectorAll('#splitRows tr').forEach(tr => {
                const ridx = tr.dataset.idx;
                ['ml','cat','pt','st','pm','rack'].forEach(prefix => {
                    const $el = $(`#${prefix}_${ridx}`);
                    try { if ($el.data('select2')) $el.select2('destroy'); } catch(e) {}
                });
                delete rowMrpMode[ridx];
            });
            document.getElementById('splitRows').innerHTML = '';
            rowCount = 0;
            metalLines.forEach(l => lineWeightUsed[l.id] = 0);

            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .catch(() => {});

            addRow();
            updateBadge();
            recalc();

        } else if (data.errors) {
            showToast(Object.values(data.errors)[0][0], 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Save & Generate QR Tags';
        showToast('Network error. Try again.', 'error');
    });
});

/* ══════════════════════════════════════════════════════════════════════
   QR LABELS
══════════════════════════════════════════════════════════════════════ */
function printQRLabels() {
    const html = document.getElementById('qrLabelsArea').innerHTML;
    let pd = document.getElementById('printArea');
    if (pd) pd.remove();
    pd = document.createElement('div');
    pd.id = 'printArea';
    pd.innerHTML = html;
    document.body.appendChild(pd);
    window.print();
    document.body.removeChild(pd);
}

document.addEventListener('DOMContentLoaded', () => addRow());
</script>
@endpush