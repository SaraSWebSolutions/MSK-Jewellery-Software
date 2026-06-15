{{-- resources/views/customer_schemes/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Customer Scheme Enrollments')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ════════════════════════════════════════════════════════════
     OFFCANVAS 1 — Enroll Customer (replaces enrollModal)
════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="enrollCanvas" style="width:520px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-user-plus me-2 text-primary"></i>Enroll Customer in Scheme
            </h5>
            <small class="text-muted">Fill details to create a new enrollment</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="enrollForm" novalidate>
            @csrf

            {{-- Customer Select2 --}}
           <div class="mb-3">
    <label class="sm-label">Customer <span class="text-danger">*</span></label>
    <div class="d-flex align-items-center gap-2">
        <div class="sm-ig" style="flex:1;min-width:0;">
            <span class="sm-igt"><i class="feather-user"></i></span>
            <select id="e_contact_id" class="sm-fc" style="width:100%;">
                <option value="">— Search customer —</option>
                @foreach($customers as $c)
                <option value="{{ $c->id }}"
                        data-phone="{{ $c->phone }}"
                        data-code="{{ $c->code }}">
                    {{ $c->name }}{{ $c->code ? ' ('.$c->code.')' : '' }}
                </option>
                @endforeach
            </select>
        </div>
        <button type="button"
                class="btn btn-outline-primary flex-shrink-0"
                id="enrollAddCustomerBtn"
                title="Add new customer"
                style="height:38px;width:38px;padding:0;border-radius:6px;">
            <i class="feather-user-plus" style="font-size:15px;"></i>
        </button>
    </div>
    <div class="fs-12 text-muted mt-1" id="customerPhonePreview"></div>
    <div class="sm-err" id="err_contact_id"></div>
</div>
<div id="inlineCustomerPanel" style="display:none;">
    <div class="card border-0 mb-3"
         style="background:#f0fdf4;border-left:3px solid #22c55e!important;border-radius:10px;">
        <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="fw-semibold fs-13 text-success">
                    <i class="feather-user-plus me-2"></i>New Customer
                </span>
                <button type="button" id="closeInlineCustomerEnroll"
                        class="btn btn-sm btn-light-brand"
                        style="padding:2px 8px;font-size:11px;border-radius:6px;">
                    ✕ Cancel
                </button>
            </div>

            <div class="mb-2">
                <label class="sm-label">Full Name <span class="text-danger">*</span></label>
                <div class="sm-ig">
                    <span class="sm-igt"><i class="feather-user"></i></span>
                    <input type="text" id="enr_cc_name" class="sm-fc" placeholder="Customer full name">
                </div>
                <div class="sm-err" id="enr_cc_nameError"></div>
            </div>

            <div class="mb-2">
                <label class="sm-label">Mobile Number</label>
                <div class="sm-ig">
                    <span class="sm-igt"><i class="feather-phone"></i></span>
                    <input type="text" id="enr_cc_phone" class="sm-fc"
                           placeholder="10-digit mobile" maxlength="15">
                </div>
                <div class="sm-err" id="enr_cc_phoneError"></div>
            </div>

            <div class="mb-3">
                <label class="sm-label">Address</label>
                <textarea id="enr_cc_address" class="sm-fc"
                          style="border-radius:6px;resize:vertical;border:1px solid #d0d5dd;
                                 padding:8px 10px;width:100%;font-size:13px;"
                          rows="2" placeholder="Full address..."></textarea>
            </div>

            <button type="button" class="btn btn-success btn-sm w-100"
                    id="saveInlineCustomerEnrollBtn">
                <span class="spinner-border spinner-border-sm me-2 d-none"
                      id="enrCcSpinner"></span>
                <i class="feather-save me-1" id="enrCcBtnIcon"></i>
                Save & Select Customer
            </button>
        </div>
    </div>
</div>

           {{-- Scheme --}}
{{-- Scheme --}}
<div class="mb-3">
    <label class="sm-label">Gold Scheme <span class="text-danger">*</span></label>
    <select id="e_gold_scheme_id" class="sm-fc" style="width:100%;" onchange="loadSchemeInfo()">
        <option value="">— Select Scheme —</option>
        @foreach($schemes as $s)
        <option value="{{ $s->id }}"
                data-code="{{ $s->scheme_code }}"
                data-type="{{ $s->scheme_type_label }}"
                data-duration="{{ $s->duration_months }}"
                data-min="{{ $s->min_installment }}"
                data-color="{{ $s->type_color }}">
            {{ $s->scheme_name }}
        </option>
        @endforeach
    </select>
    <div class="sm-err" id="err_gold_scheme_id"></div>
</div>

            {{-- Scheme Info Preview --}}
            <div id="schemeInfoCard" style="display:none;background:#f8f9ff;border:1px solid #e0e7ff;border-radius:10px;padding:14px;margin-bottom:16px;">
                <div style="font-size:12px;font-weight:700;color:#4338ca;margin-bottom:10px;">
                    <i class="feather-info me-1"></i>Scheme Details
                </div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
                    <div class="si-item"><div class="si-lbl">Duration</div><div class="si-val" id="si_duration">—</div></div>
                    <div class="si-item"><div class="si-lbl">Bonus Months</div><div class="si-val" id="si_bonus">—</div></div>
                    <div class="si-item"><div class="si-lbl">Payment Mode</div><div class="si-val" id="si_payment">—</div></div>
                    <div class="si-item"><div class="si-lbl">Min Installment</div><div class="si-val" id="si_min">—</div></div>
                    <div class="si-item"><div class="si-lbl">Wastage Off</div><div class="si-val" id="si_wastage">—</div></div>
                    <div class="si-item"><div class="si-lbl">Making Off</div><div class="si-val" id="si_making">—</div></div>
                    <div class="si-item"><div class="si-lbl">Accumulation</div><div class="si-val" id="si_accum">—</div></div>
                    <div class="si-item"><div class="si-lbl">Gold Purity</div><div class="si-val" id="si_purity">—</div></div>
                    <div class="si-item"><div class="si-lbl">Bonus Type</div><div class="si-val" id="si_bonus_type">—</div></div>
                </div>
            </div>

            {{-- Row: Amount + Start Date --}}
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="sm-label">Installment Amount (₹) <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="e_installment_amount" class="sm-fc" placeholder="e.g. 1000" min="1" step="0.01">
                    </div>
                    <small id="e_amount_hint" style="font-size:11px;color:#6b7280;display:none;"></small>
                    <div class="sm-err" id="err_installment_amount"></div>
                </div>
                <div class="col-6">
                    <label class="sm-label">Start Date <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-calendar"></i></span>
                        <input type="date" id="e_start_date" class="sm-fc" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="sm-err" id="err_start_date"></div>
                </div>
            </div>

            {{-- Payment Mode --}}
            <div class="mb-3">
                <label class="sm-label">Payment Mode <span class="text-danger">*</span></label>
                <div class="sm-ig">
                    <span class="sm-igt"><i class="feather-repeat"></i></span>
                    <select id="e_payment_mode" class="sm-fc">
                        <option value="monthly">Monthly</option>
                        <option value="weekly">Weekly</option>
                        <option value="daily">Daily</option>
                        <option value="anytime">Any Time</option>
                    </select>
                </div>
            </div>

            {{-- Notes --}}
            <div class="mb-4">
                <label class="sm-label">Notes</label>
                <textarea id="e_notes" class="sm-fc" style="border-radius:6px;resize:vertical;border:1px solid #d0d5dd;padding:8px 10px;width:100%;font-size:13px;" rows="2" placeholder="Any special notes..."></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="button" class="btn btn-primary flex-fill" id="enrollBtn" onclick="saveEnrollment()">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="enrollSpinner"></span>
                    <i class="feather-user-plus me-2" id="enrollIcon"></i>
                    <span id="enrollBtnText">Enroll Customer</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════
     OFFCANVAS 2 — Record Payment (replaces paymentModal)
════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="paymentCanvas" style="width:500px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <span class="me-2 text-success fw-bold" style="font-size:16px;">₹</span>Record Payment
            </h5>
            <small class="text-muted" id="pm_enr_subtitle">Enrollment details</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">

        {{-- Info bar --}}
        <div style="background:#f8f9ff;border:1px solid #e0e7ff;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <div>
                <div style="font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;">Enrollment</div>
                <div id="pm_enr_no" style="font-size:14px;font-weight:700;color:#4338ca;"></div>
            </div>
            <div>
                <div style="font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;">Customer</div>
                <div id="pm_cust" style="font-size:13px;font-weight:600;"></div>
            </div>
            <div>
                <div style="font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;">Std. Installment</div>
                <div id="pm_std" style="font-size:13px;font-weight:700;color:#10b981;"></div>
            </div>
            <div>
                <div style="font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;">Installment No.</div>
                <div id="pm_inst_no" style="font-size:13px;font-weight:700;color:#7c3aed;"></div>
            </div>
        </div>

        <form id="paymentForm" novalidate>
            <input type="hidden" id="pm_enrollment_id">
            <input type="hidden" id="pm_accumulation_mode">
            <input type="hidden" id="pm_gold_purity">

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="sm-label">Amount Paid (₹) <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="pm_amount_paid" class="sm-fc" min="1" step="0.01" oninput="calcGoldGrams()">
                    </div>
                    <div class="sm-err" id="err_pm_amount"></div>
                </div>
                <div class="col-6">
                    <label class="sm-label">Payment Date <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-calendar"></i></span>
                        <input type="date" id="pm_payment_date" class="sm-fc" value="{{ date('Y-m-d') }}" onchange="fetchGoldRate()">
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="sm-label">Payment Method <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-credit-card"></i></span>
                        <select id="pm_payment_method" class="sm-fc">
                            <option value="cash">💵 Cash</option>
                            <option value="upi">📱 UPI</option>
                            <option value="card">💳 Card</option>
                            <option value="bank_transfer">🏦 Bank Transfer</option>
                            <option value="cheque">📝 Cheque</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="col-6">
                    <label class="sm-label">Reference / Txn No.</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-hash"></i></span>
                        <input type="text" id="pm_reference_no" class="sm-fc" placeholder="UPI ID / Cheque no.">
                    </div>
                </div>
            </div>

            {{-- Gold Rate Section --}}
            <div id="goldRateSection" style="display:none;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:14px;margin-bottom:14px;">
                <div style="font-size:12px;font-weight:700;color:#92400e;margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                    🪙 Gold Rate (Auto-fetched from Daily Rates)
                    <span id="goldRateSpinner" style="display:none;">
                        <span class="spinner-border spinner-border-sm text-warning"></span>
                    </span>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;align-items:end;">
                    <div>
                        <div style="font-size:11px;color:#6b7280;margin-bottom:4px;">Rate / gram</div>
                        <div id="goldRateDisplay" style="font-size:20px;font-weight:800;color:#92400e;">—</div>
                        <div id="goldRateDateInfo" style="font-size:10px;color:#6b7280;margin-top:2px;"></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:#6b7280;margin-bottom:4px;">Purity</div>
                        <div id="goldPurityDisplay" style="font-size:15px;font-weight:700;">—</div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:#6b7280;margin-bottom:4px;">Grams to Credit</div>
                        <div id="goldGramsDisplay" style="font-size:20px;font-weight:800;color:#10b981;">—</div>
                        <div style="font-size:10px;color:#6b7280;">Amount ÷ Rate</div>
                    </div>
                </div>
                <div id="goldRateWarning" style="display:none;margin-top:10px;padding:8px;background:#fee2e2;border-radius:6px;font-size:12px;color:#991b1b;"></div>
            </div>

            {{-- Cash Credit Section --}}
            <div id="cashCreditSection" style="display:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;margin-bottom:14px;">
                <div style="font-size:12px;font-weight:700;color:#065f46;margin-bottom:8px;">💰 Cash / Wallet Credit</div>
                <div>
                    <div style="font-size:11px;color:#6b7280;">Amount to Credit</div>
                    <div id="cashCreditDisplay" style="font-size:20px;font-weight:800;color:#10b981;">₹0.00</div>
                </div>
            </div>

            <div class="mb-4">
                <label class="sm-label">Notes</label>
                <textarea id="pm_notes" class="sm-fc" style="border-radius:6px;resize:vertical;border:1px solid #d0d5dd;padding:8px 10px;width:100%;font-size:13px;" rows="2" placeholder="Optional notes..."></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="button" class="btn btn-success flex-fill" id="payBtn" onclick="savePayment()">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="paySpinner"></span>
                    <i class="feather-check me-2" id="payIcon"></i>
                    <span id="payBtnText">Record Payment</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════
     OFFCANVAS 3 — Close Early
════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="closeEarlyCanvas" style="width:420px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0 text-danger">
                <i class="feather-x-circle me-2"></i>Close Enrollment Early
            </h5>
            <small class="text-muted">This action cannot be undone</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <input type="hidden" id="ce_enrollment_id">

        <div class="mb-3">
            <label class="sm-label">Closure Reason <span class="text-danger">*</span></label>
            <textarea id="ce_closure_reason" class="sm-fc"
                      style="border-radius:6px;resize:vertical;border:1px solid #d0d5dd;padding:8px 10px;width:100%;font-size:13px;"
                      rows="4" placeholder="Reason for early closure..."></textarea>
        </div>
        <div class="mb-4">
            <label class="sm-label">Penalty Amount (₹)</label>
            <div class="sm-ig">
                <span class="sm-igt">₹</span>
                <input type="number" id="ce_penalty" class="sm-fc" value="0" min="0" step="0.01">
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="button" class="btn btn-light-brand flex-fill"
                    data-bs-dismiss="offcanvas">Cancel</button>
            <button type="button" class="btn btn-danger flex-fill" onclick="saveCloseEarly()">
                <i class="feather-x-circle me-2"></i>Close Enrollment
            </button>
        </div>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Customer Scheme Enrollments</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Customer Schemes</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Filter">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:180px;">
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Status</p>
                    @foreach(['all'=>'All','active'=>'Active','completed'=>'Completed','closed_early'=>'Closed Early','defaulted'=>'Defaulted','on_hold'=>'On Hold'] as $v=>$l)
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="{{ $v }}">{{ $l }}</a>
                    @endforeach
                </div>
            </div>
            <button class="btn btn-primary" onclick="openEnrollCanvas()">
                <i class="feather-plus me-2"></i> Enroll Customer
            </button>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- Stats --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:16px;margin-bottom:24px;">
        <div class="stat-card">
            <div class="stat-icon" style="background:#ede9fe;">📋</div>
            <div><div class="stat-num">{{ $stats['total'] }}</div><div class="stat-lbl">Total</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5;">✅</div>
            <div><div class="stat-num">{{ $stats['active'] }}</div><div class="stat-lbl">Active</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;">🏆</div>
            <div><div class="stat-num">{{ $stats['completed'] }}</div><div class="stat-lbl">Completed</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;">⚠️</div>
            <div><div class="stat-num" style="color:#ef4444;">{{ $stats['overdue'] }}</div><div class="stat-lbl">Overdue</div></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7;">💰</div>
            <div><div class="stat-num" style="font-size:16px;">₹{{ number_format($stats['total_collected'],0) }}</div><div class="stat-lbl">Total Collected</div></div>
        </div>
    </div>

    {{-- Table --}}
    <div class="card stretch stretch-full">
        <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fs-12">Show</span>
                <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                    <option value="10">10</option><option value="25">25</option><option value="50">50</option>
                </select>
                <span class="text-muted fs-12">entries</span>
            </div>
            <div class="input-group" style="max-width:280px;">
                <span class="input-group-text"><i class="feather-search"></i></span>
                <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search customer, scheme, enrollment no...">
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Enrollment No.</th>
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Installment</th>
                            <th style="min-width:160px;">Progress</th>
                            <th>Accumulation</th>
                            <th>Next Due</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="enrollTableBody">
                        @forelse($enrollments as $i => $enr)
                        @include('customer_schemes._row', ['enr' => $enr, 'i' => $i])
                        @empty
                        <tr id="noDataRow">
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="feather-users fs-30 d-block mb-2"></i>
                                No enrollments yet. <a href="javascript:void(0);" onclick="openEnrollCanvas()">Enroll a customer now</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer d-flex align-items-center justify-content-between py-3">
            <div class="text-muted fs-12">
                Showing <span id="showFrom">1</span>–<span id="showTo">10</span> of <span id="totalRows">{{ $enrollments->count() }}</span> entries
            </div>
            <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
        </div>
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
/* ── Toast ── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:99999;min-width:320px;max-width:440px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast.toast-warning{background:#fef3c7;border-left:4px solid #f59e0b;color:#92400e;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}

/* ── Stats ── */
.stat-card{background:#fff;border-radius:12px;padding:18px;border:1px solid #e5e7eb;display:flex;align-items:center;gap:14px;}
.stat-icon{width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.stat-num{font-size:22px;font-weight:700;color:#111827;line-height:1;}
.stat-lbl{font-size:11px;color:#6b7280;margin-top:3px;}

/* ── Form elements ── */
.sm-label{display:block;font-size:13px;font-weight:600;margin-bottom:5px;color:#344054;}
.sm-err{font-size:12px;color:#ef4444;margin-top:3px;display:none;}
.sm-err.show{display:block;}
.sm-ig{display:flex;align-items:stretch;border:1px solid #d0d5dd;border-radius:6px;overflow:hidden;background:#fff;}
.sm-ig:focus-within{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.12);}
.sm-igt{display:flex;align-items:center;justify-content:center;padding:0 10px;background:#f9fafb;border-right:1px solid #d0d5dd;color:#667085;font-size:13px;flex-shrink:0;}
.sm-fc{flex:1 1 auto;min-width:0;width:100%;border:none!important;outline:none!important;box-shadow:none!important;padding:8px 10px;font-size:13px;color:#101828;background:#fff;appearance:auto;}
.sm-fc::placeholder{color:#98a2b3;}

/* ── Scheme info items ── */
.si-item{background:#fff;border-radius:6px;padding:8px 10px;border:1px solid #e0e7ff;}
.si-lbl{font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;margin-bottom:2px;}
.si-val{font-size:13px;font-weight:700;color:#1e1b4b;}

/* ── Progress bar ── */
.prog-bar{height:6px;background:#e5e7eb;border-radius:4px;overflow:hidden;}
.prog-fill{height:100%;border-radius:4px;transition:width .3s;}

/* ── Offcanvas ── */
.offcanvas-end{box-shadow:-8px 0 32px rgba(0,0,0,.12);}

/* ── Select2 inside offcanvas ── */
.select2-container{width:100%!important;}
.select2-container .select2-selection--single{
    height:38px;border:none!important;
    display:flex;align-items:center;background:transparent;
}
.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:38px;padding-left:8px;color:#101828;font-size:13px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;}
.select2-dropdown{z-index:10060;}
.select2-results__option{padding:8px 12px;font-size:13px;}
.select2-results__option--highlighted{background:#eff6ff!important;color:#1d4ed8!important;}
.select2-results__option[aria-selected="true"]{background:#dbeafe!important;color:#1e40af!important;}

/* Select2 custom option template */
.s2-opt{display:flex;align-items:center;gap:10px;}
.s2-av{width:30px;height:30px;border-radius:50%;background:#7c3aed;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;}
.s2-name{font-size:13px;font-weight:600;line-height:1.2;color:#101828;}
.s2-meta{font-size:11px;color:#6b7280;margin-top:1px;}
.select2-results__option--highlighted .s2-name{color:#1d4ed8!important;}
.select2-results__option--highlighted .s2-meta{color:#3b82f6!important;}
.select2-results__option--highlighted .s2-av{background:#1d4ed8;}
/* Scheme Select2 border */
#e_gold_scheme_id + .select2-container .select2-selection--single {
    border: 1px solid #d0d5dd !important;
    border-radius: 6px !important;
    height: 38px;
}
#e_gold_scheme_id + .select2-container--open .select2-selection--single,
#e_gold_scheme_id + .select2-container--focus .select2-selection--single {
    border-color: #7c3aed !important;
    box-shadow: 0 0 0 3px rgba(124,58,237,.12) !important;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
const CSRF     = document.querySelector('meta[name="csrf-token"]').content;
const BASE_URL = '/customer-schemes';
let toastTimer = null, currentPage = 1, activeStatus = 'all';
let currentGoldRate = null;

/* ── Toast ── */
function showToast(msg, type='success'){
    const el=document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent=msg;
    document.getElementById('toastIcon').textContent=type==='success'?'✅':type==='warning'?'⚠️':'❌';
    el.className='ajax-toast toast-'+type;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer=setTimeout(()=>el.classList.remove('show'),5000);
}
function hideToast(){ document.getElementById('ajaxToast').classList.remove('show'); }

/* ── Select2 format functions ── */
function s2Format(opt){
    if(!opt.id) return opt.text;
    const el=opt.element;
    return $(`<div class="s2-opt">
        <div class="s2-av">${opt.text.charAt(0).toUpperCase()}</div>
        <div>
            <div class="s2-name">${opt.text}</div>
            <div class="s2-meta">${el.dataset.phone ? '📞 '+el.dataset.phone : ''}${el.dataset.code ? '  #'+el.dataset.code : ''}</div>
        </div>
    </div>`);
}
function s2Selected(opt){ return opt.text || opt.id; }

/* ── Init Select2 ── */
function initSelect2(){
    // Customer
    $('#e_contact_id').select2({
        dropdownParent: $('#enrollCanvas'),
        placeholder: '🔍 Search by name, code or phone...',
        allowClear: true,
        templateResult: s2Format,
        templateSelection: s2Selected,
        matcher: function(params, data) {
            if (!params.term || params.term.trim() === '') return data;
            const term  = params.term.toLowerCase();
            const el    = data.element;
            const name  = (data.text || '').toLowerCase();
            const phone = (el?.dataset?.phone || '').toLowerCase();
            const code  = (el?.dataset?.code  || '').toLowerCase();
            if (name.includes(term) || phone.includes(term) || code.includes(term)) return data;
            return null;
        },
    });

    // ✅ Scheme — THIS WAS MISSING
    $('#e_gold_scheme_id').select2({
        dropdownParent: $('#enrollCanvas'),
        placeholder: '🔍 Search scheme by name or code...',
        allowClear: true,
        templateResult: s2SchemeFormat,
        templateSelection: s2SchemeSelected,
        matcher: function(params, data) {
            if (!params.term || params.term.trim() === '') return data;
            const term = params.term.toLowerCase();
            const el   = data.element;
            const name = (data.text || '').toLowerCase();
            const code = (el?.dataset?.code || '').toLowerCase();
            const type = (el?.dataset?.type || '').toLowerCase();
            if (name.includes(term) || code.includes(term) || type.includes(term)) return data;
            return null;
        },
    });

    // ✅ Trigger loadSchemeInfo on Select2 change
    $('#e_gold_scheme_id').on('select2:select select2:clear', function(){
        loadSchemeInfo();
    });
}

/* ── Open Enroll Offcanvas ── */
function openEnrollCanvas(){
    document.getElementById('enrollForm').reset();
    $('#e_contact_id').val(null).trigger('change');
    $('#e_gold_scheme_id').val(null).trigger('change');
    document.getElementById('customerPhonePreview').textContent = '';
    document.getElementById('schemeInfoCard').style.display = 'none';
    document.getElementById('e_start_date').value = '{{ date("Y-m-d") }}';
    document.querySelectorAll('.sm-err').forEach(e=>{ e.textContent=''; e.classList.remove('show'); });

    // ✅ Reset inline panel
    closeEnrollCustomerPanel();

    new bootstrap.Offcanvas(document.getElementById('enrollCanvas')).show();
}
/* ── Load scheme info ── */
function loadSchemeInfo(){
    const id = $('#e_gold_scheme_id').val(); 
    const card = document.getElementById('schemeInfoCard');
    if(!id){ card.style.display='none'; return; }

    fetch(`${BASE_URL}/api/scheme-info/${id}`,{headers:{'Accept':'application/json'}})
    .then(r=>r.json())
    .then(({scheme})=>{
        document.getElementById('si_duration').textContent   = scheme.duration_months+' Months';
        document.getElementById('si_bonus').textContent      = scheme.bonus_months?'+'+scheme.bonus_months+' Bonus':'—';
        document.getElementById('si_payment').textContent    = scheme.payment_mode_label;
        document.getElementById('si_min').textContent        = '₹'+parseFloat(scheme.min_installment).toLocaleString('en-IN');
        document.getElementById('si_wastage').textContent    = scheme.wastage_discount_pct+'%';
        document.getElementById('si_making').textContent     = scheme.making_discount_pct+'%';
        document.getElementById('si_accum').textContent      = scheme.accumulation_mode_label;
        document.getElementById('si_purity').textContent     = scheme.gold_purity||'—';
        document.getElementById('si_bonus_type').textContent = scheme.bonus_type_label;
        document.getElementById('e_installment_amount').value = scheme.min_installment;
        document.getElementById('e_payment_mode').value = scheme.payment_mode;
        const hint = document.getElementById('e_amount_hint');
        hint.textContent = scheme.max_installment
            ? `Min: ₹${scheme.min_installment} · Max: ₹${scheme.max_installment}`
            : `Min: ₹${scheme.min_installment}`;
        hint.style.display = 'block';
        card.style.display = '';
    })
    .catch(()=>showToast('Could not load scheme info.','error'));
}

/* ── Save Enrollment ── */
function saveEnrollment(){
    document.querySelectorAll('.sm-err').forEach(e=>{ e.textContent=''; e.classList.remove('show'); });
    const btn=document.getElementById('enrollBtn');
    const sp=document.getElementById('enrollSpinner');
    const ic=document.getElementById('enrollIcon');
    const bt=document.getElementById('enrollBtnText');
    btn.disabled=true; sp.classList.remove('d-none'); ic.classList.add('d-none'); bt.textContent='Enrolling...';

    const payload={
        contact_id:         $('#e_contact_id').val(),
       gold_scheme_id: $('#e_gold_scheme_id').val(),   // ← already uses jQuery
        installment_amount: document.getElementById('e_installment_amount').value,
        start_date:         document.getElementById('e_start_date').value,
        payment_mode:       document.getElementById('e_payment_mode').value,
        notes:              document.getElementById('e_notes').value,
        _token: CSRF,
    };

    fetch(BASE_URL,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify(payload)})
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({status,data})=>{
        btn.disabled=false; sp.classList.add('d-none'); ic.classList.remove('d-none'); bt.textContent='Enroll Customer';
        if(data.status==='success'){
            showToast(data.message,'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('enrollCanvas'))?.hide();
            addTableRow(data.enrollment);
        } else if(data.errors){
            Object.keys(data.errors).forEach(f=>{
                const el=document.getElementById('err_'+f);
                if(el){ el.textContent=data.errors[f][0]; el.classList.add('show'); }
            });
            showToast('Please fix the errors.','error');
        } else showToast(data.message||'Error!','error');
    })
    .catch(()=>{
        btn.disabled=false; sp.classList.add('d-none'); ic.classList.remove('d-none'); bt.textContent='Enroll Customer';
        showToast('Network error.','error');
    });
}

/* ── Open Payment Offcanvas ── */
function openPaymentModal(id, enrNo, custName, stdAmount, accMode, goldPurity, paidCount, totalMonths){
    document.getElementById('pm_enrollment_id').value   = id;
    document.getElementById('pm_accumulation_mode').value = accMode;
    document.getElementById('pm_gold_purity').value     = goldPurity||'';
    document.getElementById('pm_enr_no').textContent    = enrNo;
    document.getElementById('pm_enr_subtitle').textContent = enrNo + ' · ' + custName;
    document.getElementById('pm_cust').textContent      = custName;
    document.getElementById('pm_std').textContent       = '₹'+parseFloat(stdAmount).toLocaleString('en-IN',{minimumFractionDigits:2});
   document.getElementById('pm_inst_no').textContent   = '#'+(( parseInt(paidCount) || 0 )+1)+' of '+totalMonths;
    document.getElementById('pm_amount_paid').value     = stdAmount;
    document.getElementById('pm_payment_date').value    = '{{ date("Y-m-d") }}';
    document.getElementById('pm_payment_method').value  = 'cash';
    document.getElementById('pm_reference_no').value    = '';
    document.getElementById('pm_notes').value           = '';
    document.getElementById('goldRateWarning').style.display = 'none';
    currentGoldRate = null;

    const accumulatesGold = ['gold_weight','both'].includes(accMode);
    const accumulatesCash = ['cash_amount','both'].includes(accMode);
    document.getElementById('goldRateSection').style.display  = accumulatesGold ? '' : 'none';
    document.getElementById('cashCreditSection').style.display = accumulatesCash ? '' : 'none';

    if(accumulatesGold){
        document.getElementById('goldPurityDisplay').textContent = goldPurity||'—';
        fetchGoldRate();
    }
    if(accumulatesCash) updateCashDisplay(stdAmount);

    new bootstrap.Offcanvas(document.getElementById('paymentCanvas')).show();
}

/* ── Gold rate fetch ── */
function fetchGoldRate(){
    const purity  = document.getElementById('pm_gold_purity').value;
    const date    = document.getElementById('pm_payment_date').value;
    const accMode = document.getElementById('pm_accumulation_mode').value;
    if(!['gold_weight','both'].includes(accMode)||!purity||!date) return;

    document.getElementById('goldRateSpinner').style.display = '';
    document.getElementById('goldRateDisplay').textContent   = '...';
    document.getElementById('goldGramsDisplay').textContent  = '...';
    document.getElementById('goldRateWarning').style.display = 'none';

    fetch(`${BASE_URL}/api/gold-rate?purity=${encodeURIComponent(purity)}&date=${date}`,{headers:{'Accept':'application/json'}})
    .then(r=>r.json())
    .then(data=>{
        document.getElementById('goldRateSpinner').style.display='none';
        if(data.status==='success'){
            currentGoldRate=data.rate;
            document.getElementById('goldRateDisplay').textContent='₹'+parseFloat(data.rate).toLocaleString('en-IN',{minimumFractionDigits:2});
            document.getElementById('goldRateDateInfo').textContent=data.is_exact?`Rate for ${data.effective_date}`:`⚠️ Using ${data.effective_date}`;
            if(!data.is_exact){
                document.getElementById('goldRateWarning').textContent=`No rate found for ${date}. Using latest from ${data.effective_date}.`;
                document.getElementById('goldRateWarning').style.display='';
            }
            calcGoldGrams();
        } else {
            currentGoldRate=null;
            document.getElementById('goldRateDisplay').textContent='Not found';
            document.getElementById('goldRateWarning').textContent=data.message;
            document.getElementById('goldRateWarning').style.display='';
        }
    })
    .catch(()=>{
        document.getElementById('goldRateSpinner').style.display='none';
        document.getElementById('goldRateDisplay').textContent='Error';
    });
}

function calcGoldGrams(){
    const amount  = parseFloat(document.getElementById('pm_amount_paid').value)||0;
    const accMode = document.getElementById('pm_accumulation_mode').value;
    if(['gold_weight','both'].includes(accMode)&&currentGoldRate&&amount>0){
        document.getElementById('goldGramsDisplay').textContent=(amount/currentGoldRate).toFixed(4)+' gm';
    }
    if(['cash_amount','both'].includes(accMode)) updateCashDisplay(amount);
}

function updateCashDisplay(amount){
    document.getElementById('cashCreditDisplay').textContent='₹'+parseFloat(amount||0).toLocaleString('en-IN',{minimumFractionDigits:2});
}

/* ── Save Payment ── */
function savePayment(){
    const btn=document.getElementById('payBtn');
    const sp=document.getElementById('paySpinner');
    const ic=document.getElementById('payIcon');
    const bt=document.getElementById('payBtnText');
    btn.disabled=true; sp.classList.remove('d-none'); ic.classList.add('d-none'); bt.textContent='Recording...';

    const id=document.getElementById('pm_enrollment_id').value;
    const payload={
        amount_paid:    document.getElementById('pm_amount_paid').value,
        payment_date:   document.getElementById('pm_payment_date').value,
        payment_method: document.getElementById('pm_payment_method').value,
        reference_no:   document.getElementById('pm_reference_no').value,
        notes:          document.getElementById('pm_notes').value,
        _token: CSRF,
    };

    fetch(`${BASE_URL}/${id}/payment`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify(payload)})
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({status,data})=>{
        btn.disabled=false; sp.classList.add('d-none'); ic.classList.remove('d-none'); bt.textContent='Record Payment';
        if(data.status==='success'){
            showToast(data.message,'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('paymentCanvas'))?.hide();
            updateTableRow(data.enrollment);
        } else {
            showToast(data.message||'Error!','error');
        }
    })
    .catch(()=>{
        btn.disabled=false; sp.classList.add('d-none'); ic.classList.remove('d-none'); bt.textContent='Record Payment';
        showToast('Network error.','error');
    });
}

/* ── Close Early ── */
function openCloseEarlyModal(id){
    document.getElementById('ce_enrollment_id').value = id;
    document.getElementById('ce_closure_reason').value = '';
    document.getElementById('ce_penalty').value = '0';
    new bootstrap.Offcanvas(document.getElementById('closeEarlyCanvas')).show();
}

function saveCloseEarly(){
    const id=document.getElementById('ce_enrollment_id').value;
    const payload={
        closure_reason: document.getElementById('ce_closure_reason').value,
        penalty_amount: document.getElementById('ce_penalty').value,
        _token: CSRF,
    };
    fetch(`${BASE_URL}/${id}/close-early`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify(payload)})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){
            showToast(data.message,'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('closeEarlyCanvas'))?.hide();
            setTimeout(()=>location.reload(),1000);
        } else showToast(data.message,'error');
    });
}

/* ── Delete ── */
function deleteEnrollment(id){
    if(!confirm('Delete this enrollment? This cannot be undone.')) return;
    fetch(`${BASE_URL}/${id}`,{method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){
            document.getElementById(`enr-row-${id}`)?.remove();
            showToast(data.message,'success');
            filterAndPaginate();
        } else showToast(data.message,'error');
    });
}

/* ── Build row HTML ── */
function buildRowHtml(e){
    const progressColor=e.status==='completed'?'#10b981':(e.is_overdue?'#ef4444':'#7c3aed');
    const accHtml=e.accumulation_mode==='none'?'<span class="text-muted fs-12">—</span>':
        (e.accumulates_gold&&e.gold_accumulated_gm>0?`<div class="fs-11">🪙 ${parseFloat(e.gold_accumulated_gm).toFixed(4)} gm</div>`:'')+
        (e.accumulates_cash&&e.cash_accumulated>0?`<div class="fs-11">💰 ₹${parseFloat(e.cash_accumulated).toLocaleString('en-IN',{minimumFractionDigits:2})}</div>`:'');
    const dueHtml=e.status==='active'
        ?(e.is_overdue
            ?`<span class="badge bg-soft-danger text-danger"><i class="feather-alert-circle me-1"></i>Overdue</span><div class="fs-11 text-muted">${e.next_due_date||''}</div>`
            :`<span class="fw-semibold fs-12">${e.next_due_date||'—'}</span>`)
        :'<span class="text-muted fs-12">—</span>';
    const payBtn=e.status==='active'
        ?`<button class="avatar-text avatar-md text-success" onclick="openPaymentModal(${e.id},'${e.enrollment_no}','${e.customer_name}',${e.installment_amount},'${e.accumulation_mode}','${e.gold_purity||''}',${e.total_paid_count},${e.total_months})" title="Record Payment"><span style="font-size:13px;font-weight:700;">₹</span></button>`:'';
    const delBtn=e.total_paid_count===0
        ?`<button class="avatar-text avatar-md text-danger" onclick="deleteEnrollment(${e.id})" title="Delete"><i class="feather feather-trash-2"></i></button>`:'';
    const closeBtn=e.status==='active'
        ?`<button class="avatar-text avatar-md text-warning" onclick="openCloseEarlyModal(${e.id})" title="Close Early"><i class="feather feather-x-circle"></i></button>`:'';
    const receiptBtn=['completed','closed_early'].includes(e.status)
        ?`<a href="${BASE_URL}/${e.id}/receipt" target="_blank" class="avatar-text avatar-md text-primary" title="Print Receipt"><i class="feather feather-printer"></i></a>`:'';

    return `<tr class="enr-row" id="enr-row-${e.id}" data-status="${e.status}">
        <td class="text-muted fs-12">—</td>
        <td><a href="${BASE_URL}/${e.id}" class="fw-semibold text-primary">${e.enrollment_no}</a><div class="fs-11 text-muted">${e.start_date||''}</div></td>
        <td><div class="fw-semibold">${e.customer_name}</div><div class="fs-11 text-muted">${e.customer_code} · ${e.customer_phone}</div></td>
        <td><div class="hstack gap-2"><div style="width:32px;height:32px;border-radius:8px;background:${e.type_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:11px;flex-shrink:0;">${e.scheme_name.substring(0,2).toUpperCase()}</div><div><div class="fw-semibold" style="font-size:13px;">${e.scheme_name}</div><div class="fs-11 text-muted">${e.scheme_type_label}</div></div></div></td>
        <td><span class="fw-semibold">₹${parseFloat(e.installment_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</span><div class="fs-11 text-muted">${e.payment_mode}</div></td>
        <td style="min-width:160px;"><div style="display:flex;align-items:center;gap:8px;"><div class="prog-bar" style="flex:1;"><div class="prog-fill" style="width:${e.progress_percent}%;background:${progressColor};"></div></div><span class="fs-11 text-muted">${e.total_paid_count}/${e.total_months}</span></div><div class="fs-11 text-muted mt-1">₹${parseFloat(e.total_paid_amount).toLocaleString('en-IN',{minimumFractionDigits:0})} paid</div></td>
        <td>${accHtml}</td>
        <td>${dueHtml}</td>
        <td><span class="badge ${e.status_badge_class}">${e.status_label}</span></td>
        <td><div class="hstack gap-1 justify-content-end"><a href="${BASE_URL}/${e.id}" class="avatar-text avatar-md" title="View"><i class="feather feather-eye"></i></a>${payBtn}${closeBtn}${receiptBtn}${delBtn}</div></td>
    </tr>`;
}

function addTableRow(e){
    const tbody=document.getElementById('enrollTableBody');
    const nd=document.getElementById('noDataRow');
    if(nd) nd.style.display='none';
    tbody.insertAdjacentHTML('afterbegin',buildRowHtml(e));
    filterAndPaginate();
}

function updateTableRow(e){
    const existing=document.getElementById(`enr-row-${e.id}`);
    if(existing) existing.outerHTML=buildRowHtml(e);
    filterAndPaginate();
}

/* ── Filter + Pagination ── */
function getAllRows(){ return Array.from(document.querySelectorAll('.enr-row')); }

function filterAndPaginate(){
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const allRows = getAllRows();
    const filtered = allRows.filter(row=>
        (!search||row.textContent.toLowerCase().includes(search))&&
        (activeStatus==='all'||row.dataset.status===activeStatus)
    );
    allRows.forEach(r=>r.style.display='none');
    const total=filtered.length,totalPages=Math.ceil(total/perPage)||1;
    if(currentPage>totalPages) currentPage=1;
    const start=(currentPage-1)*perPage,end=Math.min(start+perPage,total);
    filtered.forEach((r,i)=>r.style.display=(i>=start&&i<end)?'':'none');
    const nd=document.getElementById('noDataRow'); if(nd) nd.style.display=total===0?'':'none';
    document.getElementById('showFrom').textContent=total===0?0:start+1;
    document.getElementById('showTo').textContent=end;
    document.getElementById('totalRows').textContent=total;
    renderPagination(totalPages);
}

function renderPagination(totalPages){
    const ul=document.getElementById('paginationLinks'); ul.innerHTML='';
    const mk=(label,page,disabled,active)=>{
        const li=document.createElement('li');
        li.className=`page-item ${disabled?'disabled':''} ${active?'active':''}`;
        li.innerHTML=`<a class="page-link" href="javascript:void(0);">${label}</a>`;
        if(!disabled) li.addEventListener('click',()=>{currentPage=page;filterAndPaginate();});
        return li;
    };
    ul.appendChild(mk('«',currentPage-1,currentPage===1,false));
    for(let i=1;i<=totalPages;i++) ul.appendChild(mk(i,i,false,i===currentPage));
    ul.appendChild(mk('»',currentPage+1,currentPage===totalPages,false));
}

document.getElementById('searchInput').addEventListener('input',()=>{ currentPage=1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change',()=>{ currentPage=1; filterAndPaginate(); });
document.querySelectorAll('.filter-status').forEach(el=>el.addEventListener('click',function(){
    activeStatus=this.dataset.status; currentPage=1; filterAndPaginate();
}));

/* ── Select2 format — Scheme ── */
function s2SchemeFormat(opt){
    if(!opt.id) return opt.text;
    const el   = opt.element;
    const color= el.dataset.color || '#7c3aed';
    const initials = opt.text.substring(0,2).toUpperCase();
    return $(`<div class="s2-opt">
        <div class="s2-av" style="background:${color};border-radius:8px;">${initials}</div>
        <div>
            <div class="s2-name">${opt.text}</div>
            <div class="s2-meta">
                ${el.dataset.code ? '🏷 '+el.dataset.code : ''}
                ${el.dataset.type ? ' · '+el.dataset.type : ''}
                ${el.dataset.duration ? ' · '+el.dataset.duration+'M' : ''}
                ${el.dataset.min ? ' · Min ₹'+parseFloat(el.dataset.min).toLocaleString('en-IN') : ''}
            </div>
        </div>
    </div>`);
}
function s2SchemeSelected(opt){
    if(!opt.id) return opt.text;
    const el    = opt.element;
    const color = el?.dataset?.color || '#7c3aed';
    return $(`<div class="s2-opt">
        <div class="s2-av" style="background:${color};border-radius:8px;width:22px;height:22px;font-size:10px;">${opt.text.substring(0,2).toUpperCase()}</div>
        <div class="s2-name" style="font-size:13px;">${opt.text}${el?.dataset?.code ? ' <span style="color:#6b7280;font-weight:400;">('+el.dataset.code+')</span>' : ''}</div>
    </div>`);
}

document.addEventListener('DOMContentLoaded', () => {
    initSelect2();
    filterAndPaginate();
});

/* ════════════════════════════════════════════════
   INLINE CUSTOMER PANEL — Enroll Canvas
════════════════════════════════════════════════ */
function openEnrollCustomerPanel() {
    ['enr_cc_name','enr_cc_phone','enr_cc_address'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    ['enr_cc_nameError','enr_cc_phoneError'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.textContent = ''; el.classList.remove('show'); }
    });
    ['enr_cc_name','enr_cc_phone'].forEach(id => {
        document.getElementById(id)?.classList.remove('input-error');
    });
    document.getElementById('inlineCustomerPanel').style.display = 'block';
    document.getElementById('enr_cc_name').focus();
}

function closeEnrollCustomerPanel() {
    document.getElementById('inlineCustomerPanel').style.display = 'none';
}

// Toggle panel on button click
document.getElementById('enrollAddCustomerBtn').addEventListener('click', function () {
    const panel = document.getElementById('inlineCustomerPanel');
    if (panel.style.display === 'none' || panel.style.display === '') {
        openEnrollCustomerPanel();
    } else {
        closeEnrollCustomerPanel();
    }
});

// Close panel
document.getElementById('closeInlineCustomerEnroll').addEventListener('click', closeEnrollCustomerPanel);

// Save Inline Customer
document.getElementById('saveInlineCustomerEnrollBtn').addEventListener('click', function () {
    // Clear errors
    ['enr_cc_nameError','enr_cc_phoneError'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.textContent = ''; el.classList.remove('show'); }
    });
    ['enr_cc_name','enr_cc_phone'].forEach(id => {
        document.getElementById(id)?.classList.remove('input-error');
    });

    const btn     = document.getElementById('saveInlineCustomerEnrollBtn');
    const spinner = document.getElementById('enrCcSpinner');
    const icon    = document.getElementById('enrCcBtnIcon');
    btn.disabled  = true;
    spinner.classList.remove('d-none');
    icon.classList.add('d-none');

    const payload = {
        name:    document.getElementById('enr_cc_name').value.trim(),
        phone:   document.getElementById('enr_cc_phone').value.trim(),
        address: document.getElementById('enr_cc_address').value.trim(),
        type:    'customer',
        status:  'active',
        _token:  CSRF,
    };

    fetch("{{ route('contacts.store') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');

        if (d.status === 'success' && d.contact) {
            const { id, name, phone } = d.contact;
            const code  = d.contact.code ?? '';
            const label = name + (code ? ` (${code})` : '');

            // Inject into Select2 and auto-select
            const newOpt = new Option(label, id, true, true);
            newOpt.dataset.phone = phone ?? '';
            newOpt.dataset.code  = code;
            $('#e_contact_id').append(newOpt).trigger('change');

            // Show phone hint
            if (phone) {
                document.getElementById('customerPhonePreview').textContent = '📞 ' + phone;
            }

            // Close panel
            closeEnrollCustomerPanel();
            showToast(`Customer "${name}" created & selected!`, 'success');

        } else if (d.errors) {
            const map = {
                name:  ['enr_cc_name',  'enr_cc_nameError'],
                phone: ['enr_cc_phone', 'enr_cc_phoneError'],
            };
            Object.keys(d.errors).forEach(f => {
                if (map[f]) {
                    document.getElementById(map[f][0])?.classList.add('input-error');
                    const el = document.getElementById(map[f][1]);
                    if (el) { el.textContent = d.errors[f][0]; el.classList.add('show'); }
                }
            });
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(d.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        showToast('Something went wrong.', 'error');
    });
});
</script>
@endpush