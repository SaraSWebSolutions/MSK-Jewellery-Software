@extends('layouts.app')
@section('title', 'Customer Advance Vouchers')

@section('content')

{{-- Toast --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══════════════════════════════════════════════════════════
     OFFCANVAS — Add / Edit Voucher (single canvas, dual mode)
══════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="advanceCanvas" style="width:500px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i id="canvasIcon" class="feather-plus-circle me-2 text-primary"></i>
                <span id="canvasTitle">Add Advance Voucher</span>
            </h5>
            <small class="text-muted">Voucher No:
                <span id="voucherNoPreview" class="fw-semibold text-primary">—</span>
            </small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">
        <form id="advanceForm" novalidate>
            @csrf
            <input type="hidden" id="editAdvanceId" value="">

            {{-- ── Customer Select2 ── --}}
            <div class="mb-3">
    <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
    <div class="d-flex align-items-center gap-2">
        <div style="flex:1;min-width:0;">
            <select id="contact_id" class="form-control select2-customer" style="width:100%;">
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
                id="openCreateCustomerBtn"
                data-action="open-customer-modal"
                title="Add new customer"
                style="height:38px;width:38px;padding:0;border-radius:6px;">
            <i class="feather-user-plus" style="font-size:15px;"></i>
        </button>
    </div>
    <div class="text-muted fs-12 mt-1" id="customerPhone"></div>
    <div class="field-error" id="contact_idError"></div>
</div>

<div id="inlineCustomerPanel" style="display:none;">
    <div class="card border-0 mb-3" style="background:#f0fdf4;border-left:3px solid #22c55e!important;border-radius:10px;">
        <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="fw-semibold fs-13 text-success">
                    <i class="feather-user-plus me-2"></i>New Customer
                </span>
                <button type="button" id="closeInlineCustomer"
                        class="btn btn-sm btn-light-brand"
                        style="padding:2px 8px;font-size:11px;border-radius:6px;">
                    ✕ Cancel
                </button>
            </div>

            <div class="mb-2">
                <label class="form-label fw-semibold fs-12">Full Name <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                    <div class="input-group-text"><i class="feather-user"></i></div>
                    <input type="text" id="cc_name" class="form-control" placeholder="Customer full name">
                </div>
                <div class="field-error" id="cc_nameError"></div>
            </div>

            <div class="mb-2">
                <label class="form-label fw-semibold fs-12">Mobile Number</label>
                <div class="input-group input-group-sm">
                    <div class="input-group-text"><i class="feather-phone"></i></div>
                    <input type="text" id="cc_phone" class="form-control" placeholder="10-digit mobile" maxlength="15">
                </div>
                <div class="field-error" id="cc_phoneError"></div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold fs-12">Address</label>
                <textarea id="cc_address" class="form-control form-control-sm" rows="2"
                          placeholder="Full address..."></textarea>
            </div>

            <button type="button" class="btn btn-success btn-sm w-100" id="saveInlineCustomerBtn">
                <span class="spinner-border spinner-border-sm me-2 d-none" id="ccSpinner"></span>
                <i class="feather-save me-1" id="ccBtnIcon"></i>
                Save & Select Customer
            </button>
        </div>
    </div>
</div>

           

            {{-- ── First Payment section (shown in Add mode only) ── --}}
            <div id="firstPaymentSection">
                <div class="d-flex align-items-center gap-2 mb-3 mt-2">
                    <div class="flex-grow-1 border-top"></div>
                    <span class="text-muted fs-11 fw-semibold text-uppercase">First Payment</span>
                    <div class="flex-grow-1 border-top"></div>
                </div>

                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-text">₹</div>
                            <input type="number" id="amount" class="form-control"
                                   placeholder="0.00" min="0.01" step="0.01">
                        </div>
                        <div class="field-error" id="amountError"></div>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" id="payment_date" class="form-control"
                               value="{{ date('Y-m-d') }}">
                        <div class="field-error" id="payment_dateError"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-credit-card"></i></div>
                        <select id="payment_method" class="form-control">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                            <option value="upi">UPI</option>
                            <option value="card">Card</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="field-error" id="payment_methodError"></div>
                </div>

                <div id="chequeFields" style="display:none;">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Cheque No</label>
                            <input type="text" id="cheque_no" class="form-control" placeholder="Cheque number">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Bank Name</label>
                            <input type="text" id="bank_name" class="form-control" placeholder="Bank name">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Reference / UTR No</label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-hash"></i></div>
                        <input type="text" id="reference_no" class="form-control"
                               placeholder="Transaction reference">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Notes</label>
                    <textarea id="payment_notes" class="form-control" rows="2"
                              placeholder="Payment remarks..."></textarea>
                </div>
            </div>

            {{-- ── Status (Edit mode only) ── --}}
            <div id="statusField" style="display:none;">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                        <select id="status" class="form-control">
                            <option value="pending">Pending</option>
                            <option value="partially_used">Partially Used</option>
                            <option value="used">Used</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- ── Voucher Notes ── --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">Voucher Notes</label>
                <textarea id="notes" class="form-control" rows="2"
                          placeholder="General voucher remarks..."></textarea>
            </div>

            {{-- ── Live Summary (Add mode) ── --}}
            <div id="summaryCard" class="card border-0 mb-4"
                 style="display:none;background:rgba(59,130,246,.07);border-left:3px solid #3b82f6!important;">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Customer</span>
                        <span class="fw-semibold fs-13" id="sumCustomer">—</span>
                    </div>
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">First Payment</span>
                        <span class="fw-bold text-primary fs-15" id="sumAmount">₹0.00</span>
                    </div>
                    <div class="hstack justify-content-between">
                        <span class="text-muted fs-12">Method</span>
                        <span class="fw-semibold fs-12" id="sumMethod">—</span>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-fill" id="submitAdvanceBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="advSpinner"></span>
                    <i class="feather-save me-2" id="advBtnIcon"></i>
                    <span id="advBtnText">Save Voucher</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Customer Advance Vouchers</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Advance Vouchers</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:180px;">
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="all">
                        <span class="wd-7 ht-7 bg-secondary rounded-circle d-inline-block me-3"></span>All Status
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="pending">
                        <span class="wd-7 ht-7 bg-info rounded-circle d-inline-block me-3"></span>Pending
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="partially_used">
                        <span class="wd-7 ht-7 bg-warning rounded-circle d-inline-block me-3"></span>Partially Used
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="used">
                        <span class="wd-7 ht-7 bg-success rounded-circle d-inline-block me-3"></span>Used
                    </a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="cancelled">
                        <span class="wd-7 ht-7 bg-danger rounded-circle d-inline-block me-3"></span>Cancelled
                    </a>
                </div>
            </div>

            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown">
                    <i class="feather-paperclip"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <a href="javascript:void(0);" class="dropdown-item" onclick="exportCSV()">
                        <i class="bi bi-filetype-csv me-3"></i>CSV
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="javascript:void(0);" class="dropdown-item" onclick="window.print()">
                        <i class="bi bi-printer me-3"></i>Print
                    </a>
                </div>
            </div>

            @can('create customer-advances')
            <button class="btn btn-primary" onclick="openAddCanvas()">
                <i class="feather-plus me-2"></i>Add Advance
            </button>
            @endcan
        </div>
    </div>
</div>

{{-- ══ STATS ══ --}}
<div class="main-content">
    <div class="row g-3 mb-4">
        @php
            $totalAmt    = $advances->sum('total_amount');
            $usedAmt     = $advances->sum('used_amount');
            $pendingBal  = $advances->whereIn('status',['pending','partially_used'])->sum(fn($a)=>$a->total_amount-$a->used_amount);
        @endphp
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Total Collected</div>
                            <div class="fs-18 fw-bold">₹{{ number_format($totalAmt,2) }}</div>
                        </div>
                        <div class="avatar-text bg-soft-primary text-primary" style="width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                            <i class="feather-trending-up"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Pending Balance</div>
                            <div class="fs-18 fw-bold text-info">₹{{ number_format($pendingBal,2) }}</div>
                        </div>
                        <div class="avatar-text bg-soft-info text-info" style="width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                            <i class="feather-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Used in Sales</div>
                            <div class="fs-18 fw-bold text-success">₹{{ number_format($usedAmt,2) }}</div>
                        </div>
                        <div class="avatar-text bg-soft-success text-success" style="width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                            <i class="feather-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Total Vouchers</div>
                            <div class="fs-18 fw-bold">{{ $advances->count() }}</div>
                        </div>
                        <div class="avatar-text bg-soft-warning text-warning" style="width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                            <i class="feather-file-text"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ TABLE ══ --}}
    <div class="row">
        <div class="col-lg-12">
            <div class="card stretch stretch-full">
                <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-12">Show</span>
                        <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-muted fs-12">entries</span>
                    </div>
                    <div class="input-group" style="max-width:250px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm"
                               placeholder="Search vouchers...">
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th class="wd-30">
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input" id="checkAll">
                                            <label class="custom-control-label" for="checkAll"></label>
                                        </div>
                                    </th>
                                    <th>Voucher No</th>
                                    <th>Customer</th>
                                    <th>Payments</th>
                                    <th>Total Collected</th>
                                    <th>Used</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="advanceTableBody">
                                @forelse($advances as $adv)
                                <tr class="advance-row"
                                    id="adv-row-{{ $adv->id }}"
                                    data-status="{{ $adv->status }}"
                                    data-id="{{ $adv->id }}"
                                    data-contact_id="{{ $adv->contact_id }}"
                                    data-business_location_id="{{ $adv->business_location_id }}"
                                    data-notes="{{ $adv->notes }}"
                                    data-voucher_no="{{ $adv->voucher_no }}"
                                    data-adv_status="{{ $adv->status }}">

                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox"
                                                   id="chk_{{ $adv->id }}">
                                            <label class="custom-control-label" for="chk_{{ $adv->id }}"></label>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-primary text-primary fw-semibold">
                                            {{ $adv->voucher_no }}
                                        </span>
                                    </td>

                                    <td>
                                        <a href="{{ route('contacts.show', $adv->contact_id) }}"
                                           class="hstack gap-2 text-inherit">
                                            <div class="avatar-text d-flex align-items-center justify-content-center text-white"
                                                 style="width:34px;height:34px;border-radius:50%;background:#3b82f6;font-size:13px;font-weight:700;flex-shrink:0;">
                                                {{ strtoupper(substr($adv->contact->name ?? '?', 0, 1)) }}
                                            </div>
                                            <div>
                                                <span class="fw-semibold d-block fs-13">{{ $adv->contact->name ?? '—' }}</span>
                                                <span class="fs-12 text-muted">{{ $adv->contact->phone ?? '' }}</span>
                                            </div>
                                        </a>
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-secondary text-secondary">
                                            {{ $adv->payments->count() }} payment{{ $adv->payments->count() !== 1 ? 's' : '' }}
                                        </span>
                                    </td>

                                    <td class="fw-semibold">₹{{ number_format($adv->total_amount, 2) }}</td>
                                    <td class="text-success">₹{{ number_format($adv->used_amount, 2) }}</td>
                                    <td class="fw-bold text-primary">₹{{ number_format($adv->balance, 2) }}</td>

                                    <td>
                                        @php $sc=['pending'=>'info','partially_used'=>'warning','used'=>'success','cancelled'=>'danger'][$adv->status]??'secondary'; @endphp
                                        <span class="badge bg-soft-{{ $sc }} text-{{ $sc }}">
                                            {{ ucfirst(str_replace('_',' ',$adv->status)) }}
                                        </span>
                                    </td>

                                    <td class="fs-12 text-muted">{{ $adv->createdBy->name ?? '—' }}</td>

                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('customer-advances.show', $adv) }}"
                                               class="avatar-text avatar-md" title="View & Payments">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            @can('edit customer-advances')
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md" title="Edit Voucher"
                                               onclick="openEditCanvas(this)"
                                               data-row="adv-row-{{ $adv->id }}">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete customer-advances')
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md text-danger" title="Delete"
                                               onclick="deleteAdvance({{ $adv->id }})">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="feather-file-text fs-30 d-block mb-2"></i>
                                        No advance vouchers found.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <div class="text-muted fs-12">
                        Showing <span id="showFrom">1</span> to <span id="showTo">10</span>
                        of <span id="totalRows">{{ $advances->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none;}
.field-error.show{display:block;}
.form-control.input-error{border-color:#ef4444!important;}
.offcanvas-end{box-shadow:-8px 0 32px rgba(0,0,0,.12);}
.select2-container{width:100%!important;}
.select2-container .select2-selection--single{height:38px;border-radius:0 .375rem .375rem 0;border-color:#dee2e6;display:flex;align-items:center;}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:38px;padding-left:10px;color:#495057;}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;}
.select2-dropdown{z-index:10050;}
/* ── Select2 Core ── */
.select2-container { width: 100% !important; }

.select2-container .select2-selection--single {
    height: 38px;
    border-radius: 0 .375rem .375rem 0;
    border-color: #dee2e6;
    display: flex;
    align-items: center;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 38px;
    padding-left: 10px;
    color: #495057;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}

/* ── Dropdown z-index (must be above offcanvas) ── */
.select2-dropdown { z-index: 10050; }

/* ── Normal option ── */
.select2-results__option {
    padding: 8px 12px;
    background: #ffffff;
    color: #212529;
}

/* ── Hover state ── */
.select2-results__option--highlighted {
    background: #eff6ff !important;   /* light blue, NOT dark blue */
    color: #1d4ed8 !important;
}

/* ── Already selected option in list ── */
.select2-results__option[aria-selected="true"] {
    background: #dbeafe !important;
    color: #1e40af !important;
}

/* ── Custom option template styles ── */
.s2-opt {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 2px 0;
}
.s2-av {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #3b82f6;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    flex-shrink: 0;
}
.s2-name {
    font-size: 13px;
    font-weight: 600;
    color: #212529;
    line-height: 1.3;
}
.s2-meta {
    font-size: 11px;
    color: #6b7280;
    line-height: 1.2;
}

/* When option is highlighted, keep text dark (not white) */
.select2-results__option--highlighted .s2-name { color: #1d4ed8 !important; }
.select2-results__option--highlighted .s2-meta { color: #3b82f6 !important; }
.select2-results__option--highlighted .s2-av   { background: #1d4ed8; }
.s2-opt{display:flex;align-items:center;gap:10px;}
.s2-av{width:30px;height:30px;border-radius:50%;background:#3b82f6;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;}
.s2-name{font-size:13px;font-weight:600;line-height:1.2;}
.s2-meta{font-size:11px;color:#6b7280;}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let isEditMode = false;

/* ── Select2 ── */
function initSelect2() {
    $('#contact_id').select2({
        dropdownParent: $('#advanceCanvas'),
        placeholder: '🔍 Search by name, phone or code...',
        allowClear: true,
        templateResult: s2Format,
        templateSelection: s2Selected,
        matcher: function(params, data) {
            if (!params.term || params.term.trim() === '') return data;
            const term = params.term.toLowerCase();
            const el   = data.element;
            const name  = (data.text || '').toLowerCase();
            const phone = (el?.dataset?.phone || '').toLowerCase();
            const code  = (el?.dataset?.code  || '').toLowerCase();
            if (name.includes(term) || phone.includes(term) || code.includes(term)) {
                return data;
            }
            return null;
        },
    });

    $('#contact_id').on('change', function () {
        const opt = this.options[this.selectedIndex];
        document.getElementById('customerPhone').textContent =
            opt?.dataset?.phone ? '📞 ' + opt.dataset.phone : '';
        updateSummary();
    });
}
function s2Format(opt) {
    if (!opt.id) return opt.text;
    const el = opt.element;
    return $(`<div class="s2-opt">
        <div class="s2-av">${opt.text.charAt(0).toUpperCase()}</div>
        <div>
            <div class="s2-name">${opt.text}</div>
            <div class="s2-meta">${el.dataset.phone ? '📞 '+el.dataset.phone : ''}${el.dataset.code ? '  #'+el.dataset.code : ''}</div>
        </div></div>`);
}
function s2Selected(opt) { return opt.text || opt.id; }

/* ── Toast ── */
let toastTimer;
function showToast(msg, type='success') {
    const t = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    t.className = 'ajax-toast ' + (type==='success' ? 'toast-success' : 'toast-error');
    document.getElementById('toastIcon').textContent = type==='success' ? '✅' : '❌';
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

/* ── Field errors ── */
function clearErrors() {
    document.querySelectorAll('.field-error').forEach(e => { e.textContent=''; e.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(e => e.classList.remove('input-error'));
}
function showFieldError(fId, eId, msg) {
    document.getElementById(fId)?.classList.add('input-error');
    const e = document.getElementById(eId);
    if (e) { e.textContent = msg; e.classList.add('show'); }
}

/* ── Reset form ── */
function resetForm() {
    document.getElementById('advanceForm').reset();
    document.getElementById('editAdvanceId').value = '';
    $('#contact_id').val(null).trigger('change');
    document.getElementById('customerPhone').textContent = '';
    document.getElementById('chequeFields').style.display = 'none';
    document.getElementById('summaryCard').style.display = 'none';
    document.getElementById('payment_date').value = '{{ date("Y-m-d") }}';
    clearErrors();
}

/* ── Open ADD ── */
function openAddCanvas() {
    isEditMode = false;
    resetForm();
    document.getElementById('canvasIcon').className = 'feather-plus-circle me-2 text-primary';
    document.getElementById('canvasTitle').textContent = 'Add Advance Voucher';
    document.getElementById('advBtnText').textContent = 'Save Voucher';
    document.getElementById('firstPaymentSection').style.display = 'block';
    document.getElementById('statusField').style.display = 'none';

    fetch("{{ route('customer-advances.api.next-voucher-no') }}")
        .then(r => r.json())
        .then(d => document.getElementById('voucherNoPreview').textContent = d.voucher_no)
        .catch(() => {});

    new bootstrap.Offcanvas(document.getElementById('advanceCanvas')).show();
}

/* ── Open EDIT ── */
function openEditCanvas(btn) {
    isEditMode = true;
    resetForm();
    const row = document.getElementById(btn.dataset.row);
    const d = row.dataset;

    document.getElementById('canvasIcon').className = 'feather-edit-3 me-2 text-warning';
    document.getElementById('canvasTitle').textContent = 'Edit Advance Voucher';
    document.getElementById('voucherNoPreview').textContent = d.voucher_no;
    document.getElementById('advBtnText').textContent = 'Update Voucher';
    document.getElementById('editAdvanceId').value = d.id;
    document.getElementById('firstPaymentSection').style.display = 'none';
    document.getElementById('statusField').style.display = 'block';
    // document.getElementById('business_location_id').value = d.business_location_id || '';
    document.getElementById('notes').value = d.notes || '';
    document.getElementById('status').value = d.adv_status;

    $('#contact_id').val(d.contact_id).trigger('change');
    const opt = document.querySelector(`#contact_id option[value="${d.contact_id}"]`);
    if (opt?.dataset?.phone)
        document.getElementById('customerPhone').textContent = '📞 ' + opt.dataset.phone;

    new bootstrap.Offcanvas(document.getElementById('advanceCanvas')).show();
}

/* ── Cheque toggle ── */
document.getElementById('payment_method').addEventListener('change', function () {
    document.getElementById('chequeFields').style.display = this.value === 'cheque' ? 'block' : 'none';
    updateSummary();
});
document.getElementById('amount').addEventListener('input', updateSummary);

/* ── Live summary ── */
function updateSummary() {
    const cust = document.getElementById('contact_id');
    const amt  = document.getElementById('amount').value;
    const meth = document.getElementById('payment_method');
    const card = document.getElementById('summaryCard');
    if (cust.value && amt) {
        card.style.display = 'block';
        document.getElementById('sumCustomer').textContent = cust.options[cust.selectedIndex]?.text || '—';
        document.getElementById('sumAmount').textContent   = '₹' + parseFloat(amt).toFixed(2);
        document.getElementById('sumMethod').textContent   = meth.options[meth.selectedIndex]?.text || '—';
    } else {
        card.style.display = 'none';
    }
}

/* ── Submit (Add or Edit) ── */
document.getElementById('advanceForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();
    const editId  = document.getElementById('editAdvanceId').value;
    const btn     = document.getElementById('submitAdvanceBtn');
    const spinner = document.getElementById('advSpinner');
    const icon    = document.getElementById('advBtnIcon');
    const txt     = document.getElementById('advBtnText');

    btn.disabled = true; spinner.classList.remove('d-none'); icon.classList.add('d-none');
    txt.textContent = 'Saving...';

    const payload = {
        contact_id:            document.getElementById('contact_id').value,
        notes:                 document.getElementById('notes').value,
        status:                document.getElementById('status').value,
        // first payment fields (only used on store)
        amount:                document.getElementById('amount').value,
        payment_date:          document.getElementById('payment_date').value,
        payment_method:        document.getElementById('payment_method').value,
        cheque_no:             document.getElementById('cheque_no').value,
        bank_name:             document.getElementById('bank_name').value,
        reference_no:          document.getElementById('reference_no').value,
        payment_notes:         document.getElementById('payment_notes').value,
        _token: CSRF,
    };

    const url    = isEditMode ? `/customer-advances/${editId}` : "{{ route('customer-advances.store') }}";
    const method = isEditMode ? 'PUT' : 'POST';

    fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify(payload),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        btn.disabled = false; spinner.classList.add('d-none'); icon.classList.remove('d-none');
        txt.textContent = isEditMode ? 'Update Voucher' : 'Save Voucher';
        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('advanceCanvas'))?.hide();
            setTimeout(() => location.reload(), 1200);
        } else if (d.errors) {
            Object.keys(d.errors).forEach(f => showFieldError(f, f+'Error', d.errors[f][0]));
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(d.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false; spinner.classList.add('d-none'); icon.classList.remove('d-none');
        txt.textContent = isEditMode ? 'Update Voucher' : 'Save Voucher';
        showToast('Something went wrong.', 'error');
    });
});

/* ── Delete voucher ── */
function deleteAdvance(id) {
    if (!confirm('Are you sure? This will delete all payments too.')) return;
    fetch(`/customer-advances/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            document.getElementById(`adv-row-${id}`)?.remove();
            showToast(d.message, 'success');
            filterAndPaginate();
        } else { showToast(d.message, 'error'); }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}

/* ── Checkbox ── */
document.getElementById('checkAll').addEventListener('change', function () {
    document.querySelectorAll('.checkbox').forEach(c => c.checked = this.checked);
});

/* ── Filter + paginate ── */
let currentPage = 1, activeStatus = 'all';
function getAllRows() { return Array.from(document.querySelectorAll('.advance-row')); }

function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const rows    = getAllRows();
    const filtered = rows.filter(r => {
        const matchS  = !search || r.textContent.toLowerCase().includes(search);
        const matchSt = activeStatus === 'all' || r.dataset.status === activeStatus;
        return matchS && matchSt;
    });
    rows.forEach(r => r.style.display = 'none');
    const total = filtered.length, totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage - 1) * perPage, end = Math.min(start + perPage, total);
    filtered.forEach((r, i) => r.style.display = (i >= start && i < end) ? '' : 'none');
    const no = document.getElementById('noDataRow');
    if (no) no.style.display = total === 0 ? '' : 'none';
    document.getElementById('showFrom').textContent = total ? start + 1 : 0;
    document.getElementById('showTo').textContent   = end;
    document.getElementById('totalRows').textContent = total;
    renderPagination(totalPages);
}

function renderPagination(tp) {
    const ul = document.getElementById('paginationLinks'); ul.innerHTML = '';
    const mk = (lbl, pg, dis) => {
        const li = document.createElement('li');
        li.className = `page-item ${dis ? 'disabled' : ''} ${lbl === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#">${lbl}</a>`;
        li.addEventListener('click', e => { e.preventDefault(); if (!dis) { currentPage = pg; filterAndPaginate(); } });
        ul.appendChild(li);
    };
    mk('«', currentPage - 1, currentPage === 1);
    for (let i = 1; i <= tp; i++) mk(i, i, false);
    mk('»', currentPage + 1, currentPage === tp);
}

document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage = 1; filterAndPaginate(); });
document.querySelectorAll('.filter-status').forEach(el => {
    el.addEventListener('click', function () { activeStatus = this.dataset.status; currentPage = 1; filterAndPaginate(); });
});

/* ── CSV ── */
function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display !== 'none');
    let csv = 'Voucher No,Customer,Payments,Total,Used,Balance,Status,Created By\n';
    rows.forEach(r => {
        const c = r.querySelectorAll('td');
        csv += [c[1]?.textContent.trim(),c[2]?.textContent.trim(),c[3]?.textContent.trim(),
                c[4]?.textContent.trim(),c[5]?.textContent.trim(),c[6]?.textContent.trim(),
                c[7]?.textContent.trim(),c[8]?.textContent.trim()]
               .map(v => `"${v}"`).join(',') + '\n';
    });
    const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
    a.download = 'customer_advances.csv'; a.click();
}

document.addEventListener('DOMContentLoaded', () => { initSelect2(); filterAndPaginate(); });

/* ════════════════════════════════════════════════
   INLINE CUSTOMER PANEL
════════════════════════════════════════════════ */
function openCustomerPanel() {
    // Reset fields
    ['cc_name','cc_phone','cc_address'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    ['cc_nameError','cc_phoneError'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.textContent = ''; el.classList.remove('show'); }
    });
    ['cc_name','cc_phone'].forEach(id => {
        document.getElementById(id)?.classList.remove('input-error');
    });
    document.getElementById('inlineCustomerPanel').style.display = 'block';
    document.getElementById('cc_name').focus();
}

function closeCustomerPanel() {
    document.getElementById('inlineCustomerPanel').style.display = 'none';
}

// Open panel on button click
document.body.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-action="open-customer-modal"]');
    if (btn) {
        e.preventDefault();
        e.stopPropagation();
        const panel = document.getElementById('inlineCustomerPanel');
        if (panel.style.display === 'none' || panel.style.display === '') {
            openCustomerPanel();
        } else {
            closeCustomerPanel();
        }
    }
});

// Close panel
document.getElementById('closeInlineCustomer').addEventListener('click', closeCustomerPanel);

// Save Inline Customer
document.getElementById('saveInlineCustomerBtn').addEventListener('click', function () {
    // Clear errors
    ['cc_nameError','cc_phoneError'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.textContent = ''; el.classList.remove('show'); }
    });
    ['cc_name','cc_phone'].forEach(id => {
        document.getElementById(id)?.classList.remove('input-error');
    });

    const btn     = document.getElementById('saveInlineCustomerBtn');
    const spinner = document.getElementById('ccSpinner');
    const icon    = document.getElementById('ccBtnIcon');
    btn.disabled  = true;
    spinner.classList.remove('d-none');
    icon.classList.add('d-none');

    const payload = {
        name:    document.getElementById('cc_name').value.trim(),
        phone:   document.getElementById('cc_phone').value.trim(),
        address: document.getElementById('cc_address').value.trim(),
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

            // Inject new customer into Select2 and auto-select
            const newOpt = new Option(label, id, true, true);
            newOpt.dataset.phone = phone ?? '';
            newOpt.dataset.code  = code;
            $('#contact_id').append(newOpt).trigger('change');

            // Show phone hint
            if (phone) document.getElementById('customerPhone').textContent = '📞 ' + phone;
            updateSummary();

            // Close inline panel
            closeCustomerPanel();
            showToast(`Customer "${name}" created & selected!`, 'success');

        } else if (d.errors) {
            const map = {
                name:  ['cc_name',  'cc_nameError'],
                phone: ['cc_phone', 'cc_phoneError'],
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