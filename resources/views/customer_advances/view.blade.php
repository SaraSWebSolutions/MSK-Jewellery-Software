@extends('layouts.app')
@section('title', 'Advance — ' . $customerAdvance->voucher_no)

@section('content')

{{-- Toast --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══════════════════════════════════════════════════════════
     PAYMENT OFFCANVAS  —  Add / Edit individual payment
══════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="paymentCanvas" style="width:460px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i id="pCanvasIcon" class="feather-plus-circle me-2 text-success"></i>
                <span id="pCanvasTitle">Add Payment</span>
            </h5>
            <small class="text-muted">
                Voucher: <span class="fw-semibold text-primary">{{ $customerAdvance->voucher_no }}</span>
            </small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body">
        <form id="paymentForm" novalidate>
            @csrf
            <input type="hidden" id="editPaymentId" value="">

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-text">₹</div>
                        <input type="number" id="p_amount" class="form-control"
                               placeholder="0.00" min="0.01" step="0.01">
                    </div>
                    <div class="field-error" id="p_amountError"></div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                    <input type="date" id="p_payment_date" class="form-control" value="{{ date('Y-m-d') }}">
                    <div class="field-error" id="p_payment_dateError"></div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-credit-card"></i></div>
                    <select id="p_payment_method" class="form-control">
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="field-error" id="p_payment_methodError"></div>
            </div>

            <div id="p_chequeFields" style="display:none;">
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Cheque No</label>
                        <input type="text" id="p_cheque_no" class="form-control" placeholder="Cheque number">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label fw-semibold">Bank Name</label>
                        <input type="text" id="p_bank_name" class="form-control" placeholder="Bank name">
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Reference / UTR No</label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-hash"></i></div>
                    <input type="text" id="p_reference_no" class="form-control"
                           placeholder="Transaction reference">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Notes</label>
                <textarea id="p_notes" class="form-control" rows="2"
                          placeholder="Payment remarks..."></textarea>
            </div>

            {{-- Print toggle --}}
            <div class="mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="autoPrintToggle" checked>
                    <label class="form-check-label fw-semibold fs-13" for="autoPrintToggle">
                        <i class="feather-printer me-1 text-primary"></i>
                        Auto-print receipt after saving
                    </label>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-success flex-fill" id="submitPaymentBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="pSpinner"></span>
                    <i class="feather-save me-2" id="pBtnIcon"></i>
                    <span id="pBtnText">Save Payment</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">{{ $customerAdvance->voucher_no }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('customer-advances.index') }}">Advances</a></li>
            <li class="breadcrumb-item">{{ $customerAdvance->voucher_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            @if($customerAdvance->status !== 'cancelled')
            @can('create customer-advances')
            <button class="btn btn-success" onclick="openAddPayment()">
                <i class="feather-plus me-2"></i>Add Payment
            </button>
            @endcan
            @endif
            <a href="{{ route('customer-advances.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="row">

        {{-- ══ LEFT: Voucher Info ══ --}}
        <div class="col-lg-4 mb-4">

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="hstack gap-3 mb-3">
                        <div class="d-flex align-items-center justify-content-center text-white fw-bold"
                             style="width:50px;height:50px;border-radius:50%;background:#3b82f6;font-size:20px;flex-shrink:0;">
                            {{ strtoupper(substr($customerAdvance->contact->name ?? '?', 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold fs-15">{{ $customerAdvance->contact->name ?? '—' }}</div>
                            <div class="text-muted fs-12">{{ $customerAdvance->contact->phone ?? '' }}</div>
                        </div>
                    </div>
                    @if($customerAdvance->contact?->email)
                    <div class="mb-2">
                        <span class="text-muted fs-11">Email</span>
                        <div class="fs-13">{{ $customerAdvance->contact->email }}</div>
                    </div>
                    @endif
                    @if($customerAdvance->contact?->code)
                    <div class="mb-2">
                        <span class="text-muted fs-11">Code</span>
                        <span class="badge bg-soft-info text-info ms-1">{{ $customerAdvance->contact->code }}</span>
                    </div>
                    @endif
                    <a href="{{ route('contacts.show', $customerAdvance->contact_id) }}"
                       class="btn btn-sm btn-light-brand w-100 mt-2">
                        <i class="feather-external-link me-2"></i>View Contact
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0"><i class="feather-file-text me-2 text-primary"></i>Voucher Summary</h6>
                </div>
                <div class="card-body">
                    <div class="hstack justify-content-between mb-2">
                        <span class="text-muted fs-12">Voucher No</span>
                        <span class="badge bg-soft-primary text-primary fw-semibold">{{ $customerAdvance->voucher_no }}</span>
                    </div>
                    <div class="hstack justify-content-between mb-2">
                        <span class="text-muted fs-12">Status</span>
                        @php $sc=['pending'=>'info','partially_used'=>'warning','used'=>'success','cancelled'=>'danger'][$customerAdvance->status]??'secondary'; @endphp
                        <span class="badge bg-soft-{{ $sc }} text-{{ $sc }}" id="voucherStatusBadge">
                            {{ ucfirst(str_replace('_',' ',$customerAdvance->status)) }}
                        </span>
                    </div>
                    <div class="hstack justify-content-between mb-2">
                        <span class="text-muted fs-12">Payments</span>
                        <span class="badge bg-soft-secondary text-secondary" id="paymentsCountBadge">
                            {{ $customerAdvance->payments->count() }}
                        </span>
                    </div>
            
                    <hr class="my-3">
                    <div class="hstack justify-content-between mb-2">
                        <span class="text-muted fs-12">Total Collected</span>
                        <span class="fw-bold fs-15" id="totalAmtDisplay">₹{{ number_format($customerAdvance->total_amount,2) }}</span>
                    </div>
                    <div class="hstack justify-content-between mb-2">
                        <span class="text-muted fs-12">Used in Sales</span>
                        <span class="text-success fw-semibold">₹{{ number_format($customerAdvance->used_amount,2) }}</span>
                    </div>
                    <div class="hstack justify-content-between mb-3">
                        <span class="text-muted fs-12">Balance</span>
                        <span class="text-primary fw-bold fs-16" id="balanceDisplay">₹{{ number_format($customerAdvance->balance,2) }}</span>
                    </div>
                    @php $pct = $customerAdvance->total_amount > 0 ? round(($customerAdvance->used_amount / $customerAdvance->total_amount) * 100) : 0; @endphp
                    <div class="progress mb-1" style="height:6px;border-radius:4px;">
                        <div class="progress-bar bg-primary" id="usedProgressBar" style="width:{{ $pct }}%;"></div>
                    </div>
                    <div class="text-muted fs-11" id="usedPctText">{{ $pct }}% used</div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="mb-2">
                        <span class="text-muted fs-11">Created By</span>
                        <div class="fw-semibold fs-13">{{ $customerAdvance->createdBy->name ?? '—' }}</div>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted fs-11">Created At</span>
                        <div class="fw-semibold fs-13">{{ $customerAdvance->created_at?->format('d M Y, h:i A') }}</div>
                    </div>
                    @if($customerAdvance->notes)
                    <div>
                        <span class="text-muted fs-11">Notes</span>
                        <div class="p-2 bg-light rounded fs-12 mt-1">{{ $customerAdvance->notes }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ RIGHT: Payments Table ══ --}}
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm stretch stretch-full">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-list me-2 text-primary"></i>
                        Payment History
                        <span class="badge bg-soft-primary text-primary ms-2" id="payCountBadge">
                            {{ $customerAdvance->payments->count() }}
                        </span>
                    </h6>
                    @if($customerAdvance->status !== 'cancelled')
                    @can('create customer-advances')
                    <button class="btn btn-sm btn-success" onclick="openAddPayment()">
                        <i class="feather-plus me-1"></i>Add Payment
                    </button>
                    @endcan
                    @endif
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Added By</th>
                                    <th>Notes</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="paymentsTableBody">
                                @forelse($customerAdvance->payments as $i => $pay)
                                <tr id="pay-row-{{ $pay->id }}"
                                    data-id="{{ $pay->id }}"
                                    data-amount="{{ $pay->amount }}"
                                    data-payment_date="{{ $pay->payment_date?->format('Y-m-d') }}"
                                    data-payment_method="{{ $pay->payment_method }}"
                                    data-cheque_no="{{ $pay->cheque_no }}"
                                    data-bank_name="{{ $pay->bank_name }}"
                                    data-reference_no="{{ $pay->reference_no }}"
                                    data-notes="{{ $pay->notes }}"
                                    data-print_url="{{ route('customer-advances.payments.receipt', [$customerAdvance, $pay]) }}">

                                    <td><span class="badge bg-soft-secondary text-secondary">{{ $i + 1 }}</span></td>
                                    <td>{{ $pay->payment_date?->format('d M Y') }}</td>
                                    <td class="fw-semibold text-success">₹{{ number_format($pay->amount,2) }}</td>
                                    <td>
                                        @php
                                            $mi=['cash'=>['feather-dollar-sign','secondary'],'bank_transfer'=>['feather-repeat','info'],'cheque'=>['feather-file-text','warning'],'upi'=>['feather-smartphone','success'],'card'=>['feather-credit-card','primary'],'other'=>['feather-more-horizontal','secondary']];
                                            [$picon,$pcolor] = $mi[$pay->payment_method] ?? ['feather-help-circle','secondary'];
                                        @endphp
                                        <span class="badge bg-soft-{{ $pcolor }} text-{{ $pcolor }}">
                                            <i class="{{ $picon }} me-1"></i>{{ $pay->payment_method_label }}
                                        </span>
                                    </td>
                                    <td class="fs-12 text-muted">{{ $pay->reference_no ?: ($pay->cheque_no ?: '—') }}</td>
                                    <td class="fs-12 text-muted">{{ $pay->createdBy->name ?? '—' }}</td>
                                    <td class="fs-12 text-muted" style="max-width:110px;">
                                        <span class="d-inline-block text-truncate" style="max-width:100px;"
                                              title="{{ $pay->notes }}">{{ $pay->notes ?: '—' }}</span>
                                    </td>
                                    <td>
                                        <div class="hstack gap-1 justify-content-end">
                                            {{-- Print receipt --}}
                                            <a href="{{ route('customer-advances.payments.receipt', [$customerAdvance, $pay]) }}"
                                               target="_blank"
                                               class="avatar-text avatar-md text-primary" title="Print Receipt">
                                                <i class="feather feather-printer"></i>
                                            </a>
                                            @can('edit customer-advances')
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md" title="Edit"
                                               onclick="openEditPayment(this)"
                                               data-row="pay-row-{{ $pay->id }}">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete customer-advances')
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md text-danger" title="Delete"
                                               onclick="deletePayment({{ $pay->id }})">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noPayRow">
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="feather-credit-card fs-28 d-block mb-2"></i>
                                        No payments yet.
                                        @if($customerAdvance->status !== 'cancelled')
                                        <a href="javascript:void(0);" onclick="openAddPayment()"
                                           class="d-block mt-2 text-primary">+ Add first payment</a>
                                        @endif
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer py-3">
                    <div class="hstack justify-content-end gap-4">
                        <span class="text-muted fs-12">
                            Total Collected:
                            <strong id="footerTotal">₹{{ number_format($customerAdvance->total_amount,2) }}</strong>
                        </span>
                        <span class="text-muted fs-12">
                            Balance:
                            <strong class="text-primary" id="footerBalance">₹{{ number_format($customerAdvance->balance,2) }}</strong>
                        </span>
                    </div>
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
</style>
@endpush

@push('scripts')
<script>
const CSRF       = document.querySelector('meta[name="csrf-token"]').content;
const ADVANCE_ID = {{ $customerAdvance->id }};
const STORE_URL  = `/customer-advances/${ADVANCE_ID}/payments`;
let isEditPay    = false;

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

/* ── Errors ── */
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
function resetPayForm() {
    document.getElementById('paymentForm').reset();
    document.getElementById('editPaymentId').value = '';
    document.getElementById('p_chequeFields').style.display = 'none';
    document.getElementById('p_payment_date').value = '{{ date("Y-m-d") }}';
    document.getElementById('autoPrintToggle').checked = true;
    clearErrors();
}

/* ── Open ADD ── */
function openAddPayment() {
    isEditPay = false;
    resetPayForm();
    document.getElementById('pCanvasIcon').className = 'feather-plus-circle me-2 text-success';
    document.getElementById('pCanvasTitle').textContent = 'Add Payment';
    document.getElementById('pBtnText').textContent = 'Save Payment';
    new bootstrap.Offcanvas(document.getElementById('paymentCanvas')).show();
}

/* ── Open EDIT ── */
function openEditPayment(btn) {
    isEditPay = true;
    resetPayForm();
    const row = document.getElementById(btn.dataset.row);
    const d   = row.dataset;

    document.getElementById('pCanvasIcon').className = 'feather-edit-3 me-2 text-warning';
    document.getElementById('pCanvasTitle').textContent = 'Edit Payment';
    document.getElementById('pBtnText').textContent = 'Update Payment';
    document.getElementById('editPaymentId').value    = d.id;
    document.getElementById('p_amount').value         = d.amount;
    document.getElementById('p_payment_date').value   = d.payment_date;
    document.getElementById('p_payment_method').value = d.payment_method;
    document.getElementById('p_cheque_no').value      = d.cheque_no || '';
    document.getElementById('p_bank_name').value      = d.bank_name || '';
    document.getElementById('p_reference_no').value   = d.reference_no || '';
    document.getElementById('p_notes').value          = d.notes || '';

    document.getElementById('p_chequeFields').style.display =
        d.payment_method === 'cheque' ? 'block' : 'none';

    new bootstrap.Offcanvas(document.getElementById('paymentCanvas')).show();
}

/* ── Cheque toggle ── */
document.getElementById('p_payment_method').addEventListener('change', function () {
    document.getElementById('p_chequeFields').style.display = this.value === 'cheque' ? 'block' : 'none';
});

/* ── Method config ── */
const METHOD_CFG = {
    cash:          ['feather-dollar-sign','secondary','Cash'],
    bank_transfer: ['feather-repeat','info','Bank Transfer'],
    cheque:        ['feather-file-text','warning','Cheque'],
    upi:           ['feather-smartphone','success','UPI'],
    card:          ['feather-credit-card','primary','Card'],
    other:         ['feather-more-horizontal','secondary','Other'],
};

/* ── Submit ── */
document.getElementById('paymentForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();
    const payId   = document.getElementById('editPaymentId').value;
    const autoPrt = document.getElementById('autoPrintToggle').checked;
    const btn     = document.getElementById('submitPaymentBtn');
    const spinner = document.getElementById('pSpinner');
    const icon    = document.getElementById('pBtnIcon');
    const txt     = document.getElementById('pBtnText');

    btn.disabled = true; spinner.classList.remove('d-none'); icon.classList.add('d-none');
    txt.textContent = 'Saving...';

    const payload = {
        payment_date:   document.getElementById('p_payment_date').value,
        amount:         document.getElementById('p_amount').value,
        payment_method: document.getElementById('p_payment_method').value,
        cheque_no:      document.getElementById('p_cheque_no').value,
        bank_name:      document.getElementById('p_bank_name').value,
        reference_no:   document.getElementById('p_reference_no').value,
        notes:          document.getElementById('p_notes').value,
        _token: CSRF,
    };

    const url    = isEditPay ? `${STORE_URL}/${payId}` : STORE_URL;
    const method = isEditPay ? 'PUT' : 'POST';

    fetch(url, {
        method,
        headers: { 'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json' },
        body: JSON.stringify(payload),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        btn.disabled = false; spinner.classList.add('d-none'); icon.classList.remove('d-none');
        txt.textContent = isEditPay ? 'Update Payment' : 'Save Payment';

        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('paymentCanvas'))?.hide();

            if (isEditPay) {
                updatePaymentRow(d.payment, d.print_url);
            } else {
                appendPaymentRow(d.payment, d.print_url);
            }

            if (d.advance) updateSummaryCards(d.advance);

            // ── Auto-print receipt in new tab ──
            if (autoPrt && d.print_url) {
                setTimeout(() => window.open(d.print_url, '_blank'), 600);
            }

        } else if (d.errors) {
            Object.keys(d.errors).forEach(f => showFieldError('p_'+f, 'p_'+f+'Error', d.errors[f][0]));
            showToast('Please fix the errors.', 'error');
        } else {
            showToast(d.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false; spinner.classList.add('d-none'); icon.classList.remove('d-none');
        txt.textContent = isEditPay ? 'Update Payment' : 'Save Payment';
        showToast('Something went wrong.', 'error');
    });
});

/* ── Append new row ── */
function appendPaymentRow(pay, printUrl) {
    const tbody = document.getElementById('paymentsTableBody');
    document.getElementById('noPayRow')?.remove();

    const rowCount = tbody.querySelectorAll('tr').length + 1;
    const [ic, cl, lb] = METHOD_CFG[pay.payment_method] ?? ['feather-help-circle','secondary','Other'];

    const tr = document.createElement('tr');
    tr.id = `pay-row-${pay.id}`;
    setRowData(tr, pay, printUrl);
    tr.innerHTML = buildRowHTML(rowCount, pay, ic, cl, lb, printUrl);
    tbody.appendChild(tr);
}

/* ── Update existing row ── */
function updatePaymentRow(pay, printUrl) {
    const tr = document.getElementById(`pay-row-${pay.id}`);
    if (!tr) return;
    const rowNum = tr.querySelector('td:first-child .badge')?.textContent || '?';
    const [ic, cl, lb] = METHOD_CFG[pay.payment_method] ?? ['feather-help-circle','secondary','Other'];
    tr.innerHTML = buildRowHTML(rowNum, pay, ic, cl, lb, printUrl);
    setRowData(tr, pay, printUrl);
}

function setRowData(tr, pay, printUrl) {
    tr.dataset.id             = pay.id;
    tr.dataset.amount         = pay.amount;
    tr.dataset.payment_date   = pay.payment_date;
    tr.dataset.payment_method = pay.payment_method;
    tr.dataset.cheque_no      = pay.cheque_no || '';
    tr.dataset.bank_name      = pay.bank_name || '';
    tr.dataset.reference_no   = pay.reference_no || '';
    tr.dataset.notes          = pay.notes || '';
    tr.dataset.print_url      = printUrl || '';
}

function buildRowHTML(num, pay, ic, cl, lb, printUrl) {
    return `
    <td><span class="badge bg-soft-secondary text-secondary">${num}</span></td>
    <td>${formatDate(pay.payment_date)}</td>
    <td class="fw-semibold text-success">₹${fmtNum(pay.amount)}</td>
    <td><span class="badge bg-soft-${cl} text-${cl}"><i class="${ic} me-1"></i>${lb}</span></td>
    <td class="fs-12 text-muted">${pay.reference_no || pay.cheque_no || '—'}</td>
    <td class="fs-12 text-muted">${pay.created_by?.name ?? '—'}</td>
    <td class="fs-12 text-muted"><span class="d-inline-block text-truncate" style="max-width:100px;" title="${pay.notes||''}">${pay.notes||'—'}</span></td>
    <td>
        <div class="hstack gap-1 justify-content-end">
            <a href="${printUrl}" target="_blank" class="avatar-text avatar-md text-primary" title="Print Receipt">
                <i class="feather feather-printer"></i>
            </a>
            <a href="javascript:void(0);" class="avatar-text avatar-md" title="Edit"
               onclick="openEditPayment(this)" data-row="pay-row-${pay.id}">
                <i class="feather feather-edit-3"></i>
            </a>
            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger" title="Delete"
               onclick="deletePayment(${pay.id})">
                <i class="feather feather-trash-2"></i>
            </a>
        </div>
    </td>`;
}

/* ── Delete payment ── */
function deletePayment(payId) {
    if (!confirm('Delete this payment?')) return;
    fetch(`${STORE_URL}/${payId}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            document.getElementById(`pay-row-${payId}`)?.remove();
            if (d.advance) updateSummaryCards(d.advance);
            showToast(d.message, 'success');
            renumberRows();
            const tbody = document.getElementById('paymentsTableBody');
            if (!tbody.querySelector('tr')) {
                tbody.innerHTML = `<tr id="noPayRow"><td colspan="8" class="text-center py-5 text-muted">
                    <i class="feather-credit-card fs-28 d-block mb-2"></i>No payments yet.
                    <a href="javascript:void(0);" onclick="openAddPayment()" class="d-block mt-2 text-primary">+ Add first payment</a>
                </td></tr>`;
            }
        } else { showToast(d.message, 'error'); }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}

/* ── Update summary cards ── */
function updateSummaryCards(adv) {
    const total   = parseFloat(adv.total_amount);
    const used    = parseFloat(adv.used_amount);
    const balance = total - used;
    const pct     = total > 0 ? Math.round((used / total) * 100) : 0;

    document.getElementById('totalAmtDisplay').textContent = '₹' + fmtNum(total);
    document.getElementById('balanceDisplay').textContent  = '₹' + fmtNum(balance);
    document.getElementById('footerTotal').textContent     = '₹' + fmtNum(total);
    document.getElementById('footerBalance').textContent   = '₹' + fmtNum(balance);
    document.getElementById('usedProgressBar').style.width = pct + '%';
    document.getElementById('usedPctText').textContent     = pct + '% used';

    const sColors = { pending:'info', partially_used:'warning', used:'success', cancelled:'danger' };
    const sLabels = { pending:'Pending', partially_used:'Partially Used', used:'Used', cancelled:'Cancelled' };
    const sb = document.getElementById('voucherStatusBadge');
    sb.className = `badge bg-soft-${sColors[adv.status]||'secondary'} text-${sColors[adv.status]||'secondary'}`;
    sb.textContent = sLabels[adv.status] || adv.status;

    const cnt = document.getElementById('paymentsTableBody').querySelectorAll('tr:not(#noPayRow)').length;
    document.getElementById('payCountBadge').textContent      = cnt;
    document.getElementById('paymentsCountBadge').textContent = cnt;
}

/* ── Renumber rows ── */
function renumberRows() {
    document.querySelectorAll('#paymentsTableBody tr:not(#noPayRow)').forEach((tr, i) => {
        const b = tr.querySelector('td:first-child .badge');
        if (b) b.textContent = i + 1;
    });
}

/* ── Helpers ── */
function fmtNum(n) {
    return parseFloat(n).toLocaleString('en-IN', { minimumFractionDigits:2, maximumFractionDigits:2 });
}
function formatDate(str) {
    if (!str) return '—';
    return new Date(str).toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
}
</script>
@endpush