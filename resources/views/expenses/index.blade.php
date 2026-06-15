{{-- resources/views/expenses/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Expenses')

@section('content')

{{-- ══ TOAST ══ --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══════════════════════════════════════════════════════════
     OFFCANVAS — Add / Edit Expense
══════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="expenseCanvas" style="width:520px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i id="canvasIcon" class="feather-plus-circle me-2 text-primary"></i>
                <span id="canvasTitle">Add Expense</span>
            </h5>
            <small class="text-muted">Expense No:
                <span id="expenseNoPreview" class="fw-semibold text-primary">—</span>
            </small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">
        <form id="expenseForm" novalidate>
            @csrf
            <input type="hidden" id="editExpenseId" value="">

            {{-- Category + Title --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-tag"></i></div>
                    <select id="expense_category_id" class="form-control">
                        <option value="">— Select Category —</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}"
                                data-color="{{ $cat->color }}"
                                data-icon="{{ $cat->icon }}">
                            {{ $cat->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="field-error" id="expense_category_idError"></div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Title / Description <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-file-text"></i></div>
                    <input type="text" id="title" class="form-control"
                           placeholder="e.g. March Rent, Staff Salary...">
                </div>
                <div class="field-error" id="titleError"></div>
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
                    <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                    <input type="date" id="expense_date" class="form-control"
                           value="{{ date('Y-m-d') }}">
                    <div class="field-error" id="expense_dateError"></div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Vendor / Payee</label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-user"></i></div>
                    <input type="text" id="vendor_name" class="form-control"
                           placeholder="Vendor or payee name">
                </div>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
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
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Status</label>
                    <div class="input-group">
                        <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                        <select id="status" class="form-control">
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Cheque fields --}}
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
                           placeholder="Transaction / reference number">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Notes</label>
                <textarea id="notes" class="form-control" rows="2"
                          placeholder="Additional notes..."></textarea>
            </div>

            {{-- Live Summary Card --}}
            <div id="summaryCard" class="card border-0 mb-4"
                 style="display:none;background:rgba(239,68,68,.06);border-left:3px solid #ef4444!important;">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Category</span>
                        <span class="fw-semibold fs-13" id="sumCategory">—</span>
                    </div>
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Amount</span>
                        <span class="fw-bold text-danger fs-18" id="sumAmount">₹0.00</span>
                    </div>
                    <div class="hstack justify-content-between mb-1">
                        <span class="text-muted fs-12">Method</span>
                        <span class="fw-semibold fs-12" id="sumMethod">—</span>
                    </div>
                    <div class="hstack justify-content-between">
                        <span class="text-muted fs-12">Date</span>
                        <span class="fw-semibold fs-12" id="sumDate">—</span>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-fill" id="submitExpenseBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="expSpinner"></span>
                    <i class="feather-save me-2" id="expBtnIcon"></i>
                    <span id="expBtnText">Save Expense</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Expenses</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Expenses</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Category filter --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Filter">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:200px;">
                    <div class="px-3 py-2 text-muted fs-11 fw-semibold text-uppercase">Filter by Category</div>
                    <a href="javascript:void(0);" class="dropdown-item filter-cat active" data-cat="all">
                        <span class="wd-7 ht-7 bg-secondary rounded-circle d-inline-block me-2"></span>All Categories
                    </a>
                    <div class="dropdown-divider"></div>
                    @foreach($categories as $cat)
                    <a href="javascript:void(0);" class="dropdown-item filter-cat" data-cat="{{ $cat->id }}">
                        <span class="wd-7 ht-7 rounded-circle d-inline-block me-2"
                              style="background:{{ $cat->color }};"></span>{{ $cat->name }}
                    </a>
                    @endforeach
                    <div class="dropdown-divider"></div>
                    <div class="px-3 py-2 text-muted fs-11 fw-semibold text-uppercase">Filter by Status</div>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="all">All Status</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="paid">✅ Paid</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="pending">⏳ Pending</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="approved">👍 Approved</a>
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="rejected">❌ Rejected</a>
                </div>
            </div>

            {{-- Export --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" title="Export">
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

            {{-- Categories manage --}}
            <a href="{{ route('expenses.categories.index') }}" class="btn btn-light-brand" title="Manage Categories">
                <i class="feather-settings me-2"></i>Categories
            </a>

            <button class="btn btn-primary" onclick="openAddCanvas()">
                <i class="feather-plus me-2"></i>Add Expense
            </button>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- ══ STATS ══ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">This Month</div>
                            <div class="fs-18 fw-bold text-danger">₹{{ number_format($totalThisMonth,2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;color:#ef4444;">
                            <i class="feather-calendar"></i>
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
                            <div class="text-muted fs-12 mb-1">Today</div>
                            <div class="fs-18 fw-bold">₹{{ number_format($todayTotal,2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(249,115,22,.1);display:flex;align-items:center;justify-content:center;color:#f97316;">
                            <i class="feather-sun"></i>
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
                            <div class="text-muted fs-12 mb-1">Pending Approval</div>
                            <div class="fs-18 fw-bold text-warning">{{ $pendingCount }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(234,179,8,.1);display:flex;align-items:center;justify-content:center;color:#eab308;">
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
                            <div class="text-muted fs-12 mb-1">All Time Total</div>
                            <div class="fs-18 fw-bold text-primary">₹{{ number_format($totalAllTime,2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,.1);display:flex;align-items:center;justify-content:center;color:#6366f1;">
                            <i class="feather-trending-up"></i>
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
                    <div class="input-group" style="max-width:260px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm"
                               placeholder="Search expenses...">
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
                                    <th>Expense No</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Date</th>
                                    <th>Vendor</th>
                                    <th>Payment</th>
                                    <th class="text-end">Amount</th>
                                    <th>Status</th>
                                    <th>By</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="expenseTableBody">
                                @forelse($expenses as $exp)
                                <tr class="expense-row"
                                    id="exp-row-{{ $exp->id }}"
                                    data-status="{{ $exp->status }}"
                                    data-cat="{{ $exp->expense_category_id }}"
                                    data-id="{{ $exp->id }}"
                                    data-expense_no="{{ $exp->expense_no }}"
                                    data-expense_category_id="{{ $exp->expense_category_id }}"
                                    data-title="{{ $exp->title }}"
                                    data-amount="{{ $exp->amount }}"
                                    data-expense_date="{{ $exp->expense_date?->format('Y-m-d') }}"
                                    data-payment_method="{{ $exp->payment_method }}"
                                    data-reference_no="{{ $exp->reference_no }}"
                                    data-cheque_no="{{ $exp->cheque_no }}"
                                    data-bank_name="{{ $exp->bank_name }}"
                                    data-vendor_name="{{ $exp->vendor_name }}"
                                    data-notes="{{ $exp->notes }}"
                                    data-exp_status="{{ $exp->status }}">

                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="chk_{{ $exp->id }}">
                                            <label class="custom-control-label" for="chk_{{ $exp->id }}"></label>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-danger text-danger fw-semibold">
                                            {{ $exp->expense_no }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-semibold fs-13">{{ $exp->title }}</div>
                                        @if($exp->notes)
                                        <div class="text-muted fs-11 text-truncate" style="max-width:160px;">{{ $exp->notes }}</div>
                                        @endif
                                    </td>

                                    <td>
                                        @if($exp->category)
                                        <span class="badge fw-semibold" style="background:{{ $exp->category->color }}20;color:{{ $exp->category->color }};border:1px solid {{ $exp->category->color }}40;">
                                            <i class="{{ $exp->category->icon }} me-1" style="font-size:10px;"></i>
                                            {{ $exp->category->name }}
                                        </span>
                                        @else
                                        <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td class="fs-13 text-muted">
                                        {{ $exp->expense_date?->format('d M Y') }}
                                    </td>

                                    <td class="fs-12 text-muted">{{ $exp->vendor_name ?: '—' }}</td>

                                    <td>
                                        @php
                                            $pmIcon = match($exp->payment_method) {
                                                'cash'          => '💵',
                                                'upi'           => '📱',
                                                'card'          => '💳',
                                                'bank_transfer' => '🏦',
                                                'cheque'        => '📄',
                                                default         => '💰',
                                            };
                                        @endphp
                                        <span class="fs-12">{{ $pmIcon }} {{ $exp->payment_method_label }}</span>
                                    </td>

                                    <td class="text-end fw-bold text-danger fs-14">
                                        ₹{{ number_format($exp->amount, 2) }}
                                    </td>

                                    <td>
                                        <span class="badge bg-soft-{{ $exp->status_color }} text-{{ $exp->status_color }}">
                                            {{ ucfirst($exp->status) }}
                                        </span>
                                    </td>

                                    <td class="fs-12 text-muted">{{ $exp->createdBy?->name ?? '—' }}</td>

                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md" title="Edit"
                                               onclick="openEditCanvas(this)"
                                               data-row="exp-row-{{ $exp->id }}">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md text-danger" title="Delete"
                                               onclick="deleteExpense({{ $exp->id }})">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="feather-file-minus fs-30 d-block mb-2 opacity-50"></i>
                                        No expenses found. Click <strong>Add Expense</strong> to get started.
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
                        of <span id="totalRows">{{ $expenses->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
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
.expense-row td { vertical-align: middle; }
</style>
@endpush

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let isEditMode = false;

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
    document.getElementById('expenseForm').reset();
    document.getElementById('editExpenseId').value = '';
    document.getElementById('expense_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('chequeFields').style.display = 'none';
    document.getElementById('summaryCard').style.display = 'none';
    clearErrors();
}

/* ── Open ADD ── */
function openAddCanvas() {
    isEditMode = false;
    resetForm();
    document.getElementById('canvasIcon').className = 'feather-plus-circle me-2 text-primary';
    document.getElementById('canvasTitle').textContent = 'Add Expense';
    document.getElementById('expBtnText').textContent = 'Save Expense';

    fetch("{{ route('expenses.api.next-expense-no') }}")
        .then(r => r.json())
        .then(d => document.getElementById('expenseNoPreview').textContent = d.expense_no)
        .catch(() => {});

    new bootstrap.Offcanvas(document.getElementById('expenseCanvas')).show();
}

/* ── Open EDIT ── */
function openEditCanvas(btn) {
    isEditMode = true;
    resetForm();
    const row = document.getElementById(btn.dataset.row);
    const d   = row.dataset;

    document.getElementById('canvasIcon').className  = 'feather-edit-3 me-2 text-warning';
    document.getElementById('canvasTitle').textContent = 'Edit Expense';
    document.getElementById('expBtnText').textContent  = 'Update Expense';
    document.getElementById('expenseNoPreview').textContent = d.expense_no;
    document.getElementById('editExpenseId').value     = d.id;

    document.getElementById('expense_category_id').value = d.expense_category_id;
    document.getElementById('title').value               = d.title;
    document.getElementById('amount').value              = d.amount;
    document.getElementById('expense_date').value        = d.expense_date;
    document.getElementById('payment_method').value      = d.payment_method;
    document.getElementById('reference_no').value        = d.reference_no || '';
    document.getElementById('cheque_no').value           = d.cheque_no || '';
    document.getElementById('bank_name').value           = d.bank_name || '';
    document.getElementById('vendor_name').value         = d.vendor_name || '';
    document.getElementById('notes').value               = d.notes || '';
    document.getElementById('status').value              = d.exp_status;

    if (d.payment_method === 'cheque') {
        document.getElementById('chequeFields').style.display = 'block';
    }

    updateSummary();
    new bootstrap.Offcanvas(document.getElementById('expenseCanvas')).show();
}

/* ── Cheque toggle ── */
document.getElementById('payment_method').addEventListener('change', function () {
    document.getElementById('chequeFields').style.display = this.value === 'cheque' ? 'block' : 'none';
    updateSummary();
});
['amount','expense_date','expense_category_id','title'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', updateSummary);
    document.getElementById(id)?.addEventListener('change', updateSummary);
});

/* ── Live summary ── */
function updateSummary() {
    const cat  = document.getElementById('expense_category_id');
    const amt  = document.getElementById('amount').value;
    const meth = document.getElementById('payment_method');
    const date = document.getElementById('expense_date').value;
    const card = document.getElementById('summaryCard');
    if (cat.value && amt) {
        card.style.display = 'block';
        document.getElementById('sumCategory').textContent = cat.options[cat.selectedIndex]?.text || '—';
        document.getElementById('sumAmount').textContent   = '₹' + parseFloat(amt).toFixed(2);
        document.getElementById('sumMethod').textContent   = meth.options[meth.selectedIndex]?.text || '—';
        document.getElementById('sumDate').textContent     = date ? new Date(date).toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'}) : '—';
    } else {
        card.style.display = 'none';
    }
}

/* ── Submit ── */
document.getElementById('expenseForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();
    const editId  = document.getElementById('editExpenseId').value;
    const btn     = document.getElementById('submitExpenseBtn');
    const spinner = document.getElementById('expSpinner');
    const icon    = document.getElementById('expBtnIcon');
    const txt     = document.getElementById('expBtnText');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    icon.classList.add('d-none');
    txt.textContent = 'Saving...';

    const payload = {
        expense_category_id: document.getElementById('expense_category_id').value,
        title:               document.getElementById('title').value,
        amount:              document.getElementById('amount').value,
        expense_date:        document.getElementById('expense_date').value,
        payment_method:      document.getElementById('payment_method').value,
        reference_no:        document.getElementById('reference_no').value,
        cheque_no:           document.getElementById('cheque_no').value,
        bank_name:           document.getElementById('bank_name').value,
        vendor_name:         document.getElementById('vendor_name').value,
        notes:               document.getElementById('notes').value,
        status:              document.getElementById('status').value,
        _token: CSRF,
    };

    const url    = isEditMode ? `/expenses/${editId}` : "{{ route('expenses.store') }}";
    const method = isEditMode ? 'PUT' : 'POST';

    fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify(payload),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = isEditMode ? 'Update Expense' : 'Save Expense';

        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('expenseCanvas'))?.hide();
            setTimeout(() => location.reload(), 1200);
        } else if (d.errors) {
            Object.keys(d.errors).forEach(f => showFieldError(f, f + 'Error', d.errors[f][0]));
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(d.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = isEditMode ? 'Update Expense' : 'Save Expense';
        showToast('Something went wrong.', 'error');
    });
});

/* ── Delete ── */
function deleteExpense(id) {
    if (!confirm('Delete this expense?')) return;
    fetch(`/expenses/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            document.getElementById(`exp-row-${id}`)?.remove();
            showToast(d.message, 'success');
            filterAndPaginate();
        } else { showToast(d.message, 'error'); }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}

/* ── Checkbox all ── */
document.getElementById('checkAll').addEventListener('change', function () {
    document.querySelectorAll('.checkbox').forEach(c => c.checked = this.checked);
});

/* ── Filter + paginate ── */
let currentPage = 1, activeCat = 'all', activeStatus = 'all';

function getAllRows() { return Array.from(document.querySelectorAll('.expense-row')); }

function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const rows    = getAllRows();

    const filtered = rows.filter(r => {
        const matchSearch = !search || r.textContent.toLowerCase().includes(search);
        const matchCat    = activeCat === 'all' || r.dataset.cat === activeCat;
        const matchStatus = activeStatus === 'all' || r.dataset.status === activeStatus;
        return matchSearch && matchCat && matchStatus;
    });

    rows.forEach(r => r.style.display = 'none');
    const total = filtered.length;
    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage - 1) * perPage;
    const end   = Math.min(start + perPage, total);
    filtered.forEach((r, i) => r.style.display = (i >= start && i < end) ? '' : 'none');

    const no = document.getElementById('noDataRow');
    if (no) no.style.display = total === 0 ? '' : 'none';

    document.getElementById('showFrom').textContent  = total ? start + 1 : 0;
    document.getElementById('showTo').textContent    = end;
    document.getElementById('totalRows').textContent = total;
    renderPagination(totalPages);
}

function renderPagination(tp) {
    const ul = document.getElementById('paginationLinks');
    ul.innerHTML = '';
    const mk = (lbl, pg, dis) => {
        const li = document.createElement('li');
        li.className = `page-item ${dis ? 'disabled' : ''} ${lbl === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#">${lbl}</a>`;
        li.addEventListener('click', e => {
            e.preventDefault();
            if (!dis) { currentPage = pg; filterAndPaginate(); }
        });
        ul.appendChild(li);
    };
    mk('«', currentPage - 1, currentPage === 1);
    for (let i = 1; i <= tp; i++) mk(i, i, false);
    mk('»', currentPage + 1, currentPage === tp);
}

document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage = 1; filterAndPaginate(); });

document.querySelectorAll('.filter-cat').forEach(el => {
    el.addEventListener('click', function () {
        activeCat = this.dataset.cat;
        currentPage = 1;
        filterAndPaginate();
    });
});
document.querySelectorAll('.filter-status').forEach(el => {
    el.addEventListener('click', function () {
        activeStatus = this.dataset.status;
        currentPage = 1;
        filterAndPaginate();
    });
});

/* ── CSV export ── */
function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display !== 'none');
    let csv = 'Expense No,Title,Category,Date,Vendor,Payment Method,Amount,Status,Created By\n';
    rows.forEach(r => {
        const c = r.querySelectorAll('td');
        csv += [c[1]?.textContent.trim(), c[2]?.textContent.trim(), c[3]?.textContent.trim(),
                c[4]?.textContent.trim(), c[5]?.textContent.trim(), c[6]?.textContent.trim(),
                c[7]?.textContent.trim(), c[8]?.textContent.trim(), c[9]?.textContent.trim()]
               .map(v => `"${v}"`).join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'expenses.csv';
    a.click();
}

document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush