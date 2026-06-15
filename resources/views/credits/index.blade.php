{{-- resources/views/credits/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Credit Ledger')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Credit Ledger</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Credits</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto d-flex gap-2">
        <form method="GET" action="{{ route('credits.index') }}" class="d-flex gap-2">
            <input type="text" name="search" class="form-control form-control-sm"
                   placeholder="Search credit/customer/invoice…"
                   value="{{ request('search') }}" style="min-width:220px;">
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="feather-search"></i>
            </button>
            @if(request('search'))
            <a href="{{ route('credits.index') }}" class="btn btn-sm btn-outline-danger">✕</a>
            @endif
        </form>
      
    </div>
</div>

<div class="main-content">

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon-circle" style="background:#fee2e2;">
                        <i class="feather-credit-card text-danger fs-20"></i>
                    </div>
                    <div>
                        <div class="fs-12 text-muted">Total Outstanding</div>
                        <div class="fw-bold fs-20 text-danger">₹{{ number_format($totalOutstanding, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon-circle" style="background:#fef3c7;">
                        <i class="feather-alert-circle text-warning fs-20"></i>
                    </div>
                    <div>
                        <div class="fs-12 text-muted">Overdue Credits</div>
                        <div class="fw-bold fs-20 text-warning">{{ $overdueCount }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon-circle" style="background:#ede9fe;">
                        <i class="feather-clock fs-20" style="color:#7c3aed"></i>
                    </div>
                    <div>
                        <div class="fs-12 text-muted">Partial Payments</div>
                        <div class="fw-bold fs-20" style="color:#7c3aed">{{ $partialCount }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon-circle" style="background:#dbeafe;">
                        <i class="feather-file-text text-primary fs-20"></i>
                    </div>
                    <div>
                        <div class="fs-12 text-muted">Open Credits</div>
                        <div class="fw-bold fs-20 text-primary">{{ $openCount }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Credits table --}}
    <div class="card">
        <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="fw-bold mb-0">
                <i class="feather-list me-2 text-primary"></i>All Credit Bills
                <span class="badge bg-soft-primary text-primary ms-1">{{ $credits->count() }}</span>
            </h6>
            <div class="d-flex gap-2 flex-wrap">
                <button class="filter-pill active" data-filter="all"     onclick="filterTable('all')">All</button>
                <button class="filter-pill"        data-filter="open"    onclick="filterTable('open')">Open</button>
                <button class="filter-pill"        data-filter="partial" onclick="filterTable('partial')">Partial</button>
                <button class="filter-pill"        data-filter="overdue" onclick="filterTable('overdue')">Overdue</button>
                <button class="filter-pill"        data-filter="paid"    onclick="filterTable('paid')">Paid</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="creditTable">
                    <thead class="table-light">
                        <tr>
                            <th>Credit No</th>
                            <th>Customer</th>
                            <th>Invoice</th>
                            <th>Date</th>
                            <th>Due Date</th>
                            <th class="text-end">Bill Amount</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($credits as $cr)
                        <tr data-status="{{ $cr->status }}">
                            <td>
                                <a href="{{ route('credits.show', $cr) }}"
                                   class="fw-bold text-primary fs-13 text-decoration-none">
                                    {{ $cr->credit_no }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold fs-13">{{ $cr->contact?->name ?? 'Walk-in' }}</div>
                                @if($cr->contact?->phone)
                                <div class="fs-11 text-muted">{{ $cr->contact->phone }}</div>
                                @endif
                            </td>
                            <td>
                                @if($cr->sale)
                                <a href="{{ route('sales.show', $cr->sale) }}"
                                   class="text-primary fw-semibold fs-12 text-decoration-none">
                                    {{ $cr->sale->invoice_no }}
                                </a>
                                @else
                                <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="fs-12">{{ $cr->credit_date->format('d M Y') }}</td>
                            <td>
                                @if($cr->due_date)
                                <span class="fs-12 {{ $cr->isOverdue() && $cr->status !== 'paid' ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ $cr->due_date->format('d M Y') }}
                                    @if($cr->isOverdue() && $cr->status !== 'paid')
                                    <br><span style="font-size:10px">⚠ {{ $cr->due_date->diffInDays(today()) }}d overdue</span>
                                    @endif
                                </span>
                                @else
                                <span class="text-muted fs-12">—</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">₹{{ number_format($cr->credit_amount, 2) }}</td>
                            <td class="text-end text-success fw-semibold">₹{{ number_format($cr->paid_amount, 2) }}</td>
                            <td class="text-end fw-bold {{ $cr->balance_amount > 0 ? 'text-danger' : 'text-success' }}">
                                ₹{{ number_format($cr->balance_amount, 2) }}
                            </td>
                            <td>{!! $cr->status_badge !!}</td>
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    @if(in_array($cr->status, ['open','partial','overdue']))
                                   <button class="btn btn-sm btn-success px-2 py-1"
        onclick="openPayModal({{ $cr->id }}, '{{ $cr->credit_no }}', {{ $cr->balance_amount }})"
        title="Collect Payment">
    <span style="font-size:13px;font-weight:700;">₹</span>
</button>
                                    @endif
                                  
                                   {{-- Find this line in the table actions and update it --}}
<button class="btn btn-sm btn-outline-secondary px-2 py-1"
        onclick="viewHistory({{ $cr->id }}, '{{ $cr->credit_no }}')"
        title="Payment History">
    <i class="feather-clock" style="font-size:13px"></i>
</button>
                                    @if($cr->sale)
                                    <a href="{{ route('sales.show', $cr->sale) }}"
                                       class="btn btn-sm btn-outline-secondary px-2 py-1" title="View Invoice">
                                        <i class="feather-file-text" style="font-size:13px"></i>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="feather-credit-card d-block mb-2" style="font-size:36px;opacity:.2"></i>
                                No credit bills found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Collect Payment Offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="payOffcanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:min(460px,100vw)">

    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#78350f,#d97706)">
        <div>
            <h6 class="fw-bold text-white mb-0">
                <i class="feather-dollar-sign me-2"></i>Collect Payment
            </h6>
            <div class="fs-11 text-white opacity-75 mt-1" id="payOffcanvasSubtitle">
                — · Balance: ₹0.00
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body p-4">

        {{-- Balance highlight --}}
        <div class="rounded-3 p-3 mb-4 text-center"
             style="background:linear-gradient(135deg,#fef2f2,#fee2e2);border:2px solid #fca5a5;">
            <div class="fs-11 fw-semibold text-uppercase text-muted mb-1">Balance Due</div>
            <div class="fw-bold text-danger" id="payOffcanvasBalance"
                 style="font-size:32px;line-height:1.1;">₹0.00</div>
        </div>

        {{-- Amount --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">
                Amount Collecting ₹ <span class="text-danger">*</span>
            </label>
            <div class="input-group mb-1">
                <span class="input-group-text fw-bold fs-15">₹</span>
                <input type="number" id="payAmount" class="form-control fw-bold"
                       style="font-size:24px;height:56px" placeholder="0.00"
                       step="0.01" min="0.01" oninput="calcPayRemaining()">
                <button class="btn btn-outline-danger fw-semibold px-3" onclick="setFullAmount()">
                    Full
                </button>
            </div>
            <div class="d-flex justify-content-between align-items-center rounded px-3 py-2"
                 style="background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;">
                <span class="text-muted">Remaining after this payment</span>
                <span class="fw-bold" id="payRemainingDisplay" style="color:#dc2626;">—</span>
            </div>
        </div>

        {{-- Date --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">
                Payment Date <span class="text-danger">*</span>
            </label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-calendar"></i></div>
                <input type="date" id="payDate" class="form-control" value="{{ date('Y-m-d') }}">
            </div>
        </div>

        {{-- Method pills --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">
                Payment Method <span class="text-danger">*</span>
            </label>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="pay-method-pill active" data-method="cash"   onclick="selectPayMethod('cash')">💵 Cash</button>
                <button type="button" class="pay-method-pill"        data-method="card"   onclick="selectPayMethod('card')">💳 Card</button>
                <button type="button" class="pay-method-pill"        data-method="gpay"   onclick="selectPayMethod('gpay')">📱 GPay</button>
                <button type="button" class="pay-method-pill"        data-method="bank"   onclick="selectPayMethod('bank')">🏦 Bank</button>
                <button type="button" class="pay-method-pill"        data-method="cheque" onclick="selectPayMethod('cheque')">📑 Cheque</button>
            </div>
            <input type="hidden" id="payMethod" value="cash">
        </div>

        {{-- Reference --}}
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">
                Reference No / Cheque No
                <span class="fs-11 text-muted">(optional)</span>
            </label>
            <input type="text" id="payRef" class="form-control"
                   placeholder="Txn ID / Cheque number">
        </div>

        {{-- Notes --}}
        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">Notes (optional)</label>
            <input type="text" id="payNotes" class="form-control"
                   placeholder="Any note about this payment…">
        </div>

        <div class="rounded-3 p-3"
             style="background:#f0fdf4;border:1px solid #86efac;font-size:12px;color:#065f46;">
            <i class="feather-info me-1"></i>
            A receipt will be generated. View it from the Payment History column.
        </div>
    </div>

    <div class="border-top px-4 py-3 d-flex gap-2" style="background:#fff;">
        <button type="button" class="btn btn-light fw-semibold"
                data-bs-dismiss="offcanvas">Cancel</button>
        <button type="button" class="btn btn-success fw-bold flex-grow-1"
                id="paySubmitBtn" onclick="submitPayment()"
                style="height:48px;font-size:15px;">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="paySpinner"></span>
            <i class="feather-check-circle me-2" id="payIcon"></i>
            Save Payment
        </button>
    </div>
</div>

{{-- Payment History Offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="historyOffcanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:min(560px,100vw)">

    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#1a3558,#25527e)">
        <div>
            <h6 class="fw-bold text-white mb-0">
                <i class="feather-clock me-2"></i>Payment History
            </h6>
            <div class="fs-11 text-white opacity-75 mt-1" id="historyOffcanvasSubtitle">
                Loading…
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body p-0">

        {{-- Summary strip --}}
        <div id="historySummaryStrip"
             style="background:#f0f4ff;border-bottom:1px solid #dbeafe;
                    padding:12px 20px;display:flex;gap:16px;flex-wrap:wrap;">
            <div class="text-center">
                <div style="font-size:10px;text-transform:uppercase;color:#6b7280;font-weight:600;">Bill Amount</div>
                <div class="fw-bold fs-15 text-primary" id="hsBillAmount">—</div>
            </div>
            <div class="text-center">
                <div style="font-size:10px;text-transform:uppercase;color:#6b7280;font-weight:600;">Total Paid</div>
                <div class="fw-bold fs-15 text-success" id="hsTotalPaid">—</div>
            </div>
            <div class="text-center">
                <div style="font-size:10px;text-transform:uppercase;color:#6b7280;font-weight:600;">Balance</div>
                <div class="fw-bold fs-15" id="hsBalance" style="color:#dc2626;">—</div>
            </div>
        </div>

        {{-- History content --}}
        <div id="historyOffcanvasBody" style="padding:0;">
            <div class="text-center py-5 text-muted">
                <span class="spinner-border spinner-border-sm"></span> Loading…
            </div>
        </div>

    </div>

    <div class="border-top px-4 py-3 d-flex gap-2 justify-content-between align-items-center"
         style="background:#f8fafc;">
        <span class="fs-11 text-muted">
            <i class="feather-info me-1"></i>Click 🖨 to print individual receipts
        </span>
        <button type="button" class="btn btn-light fw-semibold"
                data-bs-dismiss="offcanvas">Close</button>
    </div>
</div>

{{-- Receipt Preview Modal (triggered from history) --}}
<div class="modal fade" id="receiptPreviewModal" tabindex="-1" style="z-index:1060">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header py-3 border-0"
                 style="background:linear-gradient(135deg,#1a3558,#25527e)">
                <h6 class="modal-title fw-bold text-white mb-0">
                    <i class="feather-printer me-2"></i>Payment Receipt
                </h6>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="receiptIframe"
                        style="width:100%;height:480px;border:none;"
                        src="about:blank"></iframe>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-2 gap-2">
                <button type="button" class="btn btn-light fw-semibold"
                        data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary fw-bold px-4"
                        onclick="triggerIframePrint()">
                    <i class="feather-printer me-2"></i>Print
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.2);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.stat-icon-circle{width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.filter-pill{padding:5px 14px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid #dee2e6;background:#fff;color:#6c757d;transition:all .18s}
.filter-pill.active{background:#1a3558;border-color:#1a3558;color:#fff}
.filter-pill:hover:not(.active){background:#f8fafc;border-color:#94a3b8}
.pay-method-pill{padding:7px 16px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;
  border:1.5px solid #dee2e6;background:#fff;color:#6c757d;transition:all .18s}
.pay-method-pill:hover{background:#f8fafc;border-color:#94a3b8}
.pay-method-pill.active{background:#d97706;border-color:#d97706;color:#fff;box-shadow:0 0 0 3px rgba(217,119,6,.2)}
</style>
@endpush

@push('scripts')
<script>
let payModalCreditId   = null;
let payModalBalanceRaw = 0;
let toastTimer         = null;

function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4500);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }
function fmt(n) { return '₹' + parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2}); }

// ── Filter rows ───────────────────────────────────────────────────────
function filterTable(status) {
    document.querySelectorAll('.filter-pill').forEach(b =>
        b.classList.toggle('active', b.dataset.filter === status)
    );
    document.querySelectorAll('#creditTable tbody tr[data-status]').forEach(tr => {
        tr.style.display = (status === 'all' || tr.dataset.status === status) ? '' : 'none';
    });
}

// ── Open offcanvas ────────────────────────────────────────────────────
function openPayModal(creditId, creditNo, balance) {
    payModalCreditId   = creditId;
    payModalBalanceRaw = parseFloat(balance);

    document.getElementById('payOffcanvasSubtitle').textContent =
        creditNo + ' · Balance: ' + fmt(balance);
    document.getElementById('payOffcanvasBalance').textContent = fmt(balance);
    document.getElementById('payAmount').value  = balance.toFixed(2);
    document.getElementById('payRef').value     = '';
    document.getElementById('payNotes').value   = '';
    document.getElementById('payDate').value    = '{{ date("Y-m-d") }}';
    selectPayMethod('cash');
    calcPayRemaining();

    new bootstrap.Offcanvas(document.getElementById('payOffcanvas')).show();
}

// ── Method pills ──────────────────────────────────────────────────────
function selectPayMethod(method) {
    document.getElementById('payMethod').value = method;
    document.querySelectorAll('.pay-method-pill').forEach(b =>
        b.classList.toggle('active', b.dataset.method === method)
    );
}

// ── Remaining calc ────────────────────────────────────────────────────
function setFullAmount() {
    document.getElementById('payAmount').value = payModalBalanceRaw.toFixed(2);
    calcPayRemaining();
}

function calcPayRemaining() {
    const paying = parseFloat(document.getElementById('payAmount').value) || 0;
    const rem    = Math.max(0, payModalBalanceRaw - paying);
    const el     = document.getElementById('payRemainingDisplay');
    if (!el) return;
    el.textContent = rem <= 0 ? '₹0.00 ✓ Fully cleared' : fmt(rem);
    el.style.color = rem <= 0 ? '#059669' : '#dc2626';
}

// ── Submit ────────────────────────────────────────────────────────────
function submitPayment() {
    const amount = parseFloat(document.getElementById('payAmount').value) || 0;
    if (amount <= 0) { showToast('Enter a valid amount.', 'error'); return; }
    if (amount > payModalBalanceRaw + 0.01) {
        showToast('Amount exceeds balance due of ' + fmt(payModalBalanceRaw), 'error'); return;
    }

    const btn = document.getElementById('paySubmitBtn');
    const sp  = document.getElementById('paySpinner');
    const ic  = document.getElementById('payIcon');
    btn.disabled = true; sp.classList.remove('d-none'); ic.classList.add('d-none');

    fetch(`/credits/${payModalCreditId}/pay`, {
        method : 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept'      : 'application/json',
        },
        body: JSON.stringify({
            amount_paid    : amount,
            payment_method : document.getElementById('payMethod').value,
            reference_no   : document.getElementById('payRef').value.trim()   || null,
            notes          : document.getElementById('payNotes').value.trim() || null,
            payment_date   : document.getElementById('payDate').value,
        })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false; sp.classList.add('d-none'); ic.classList.remove('d-none');
        if (data.status === 'success') {
            showToast(data.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('payOffcanvas'))?.hide();
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(data.message || 'Error saving payment.', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false; sp.classList.add('d-none'); ic.classList.remove('d-none');
        showToast('Network error. Please try again.', 'error');
    });
}

// ── Payment history modal ─────────────────────────────────────────────
function viewHistory(creditId) {
    document.getElementById('historyBody').innerHTML =
        '<div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Loading…</div>';
    new bootstrap.Modal(document.getElementById('historyModal')).show();

    fetch(`/credits/${creditId}/history`, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            if (!data.length) {
                document.getElementById('historyBody').innerHTML =
                    '<div class="text-center py-4 text-muted">No payments recorded yet.</div>';
                return;
            }
            const rows = data.map((p, i) => `
                <tr style="background:${i%2===0?'#fff':'#f8fafc'}">
                    <td class="px-3 py-2"><span style="font-family:monospace;font-weight:700;color:#1e3a5f">${p.receipt_no}</span></td>
                    <td class="px-3 py-2 fs-12">${p.payment_date}</td>
                    <td class="px-3 py-2 fw-bold text-success">₹${parseFloat(p.amount_paid).toLocaleString('en-IN',{minimumFractionDigits:2})}</td>
                    <td class="px-3 py-2"><span class="badge bg-soft-primary text-primary">${p.payment_method}</span></td>
                    <td class="px-3 py-2 fs-11 text-muted">${p.reference_no||'—'}</td>
                    <td class="px-3 py-2 fs-11 text-muted">${p.notes||'—'}</td>
                </tr>`).join('');
            document.getElementById('historyBody').innerHTML = `
                <table class="table table-sm mb-0" style="font-size:12px">
                    <thead class="table-light">
                        <tr>
                            <th class="px-3">Receipt No</th>
                            <th class="px-3">Date</th>
                            <th class="px-3">Amount</th>
                            <th class="px-3">Method</th>
                            <th class="px-3">Ref</th>
                            <th class="px-3">Notes</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>`;
        })
        .catch(() => {
            document.getElementById('historyBody').innerHTML =
                '<div class="text-center py-4 text-danger">Failed to load history.</div>';
        });
}


// ── Payment history offcanvas ─────────────────────────────────────────
function viewHistory(creditId, creditNo) {
    document.getElementById('historyOffcanvasSubtitle').textContent = (creditNo || '') + ' · Loading…';
    document.getElementById('hsBillAmount').textContent = '—';
    document.getElementById('hsTotalPaid').textContent  = '—';
    document.getElementById('hsBalance').textContent    = '—';
    document.getElementById('historyOffcanvasBody').innerHTML =
        '<div class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm"></span> Loading…</div>';

    new bootstrap.Offcanvas(document.getElementById('historyOffcanvas')).show();

    fetch(`/credits/${creditId}/history`, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            const payments = data.payments || [];
            const summary  = data.summary  || {};

            document.getElementById('historyOffcanvasSubtitle').textContent =
                (creditNo || 'Credit') + ' · ' + payments.length + ' receipt' + (payments.length !== 1 ? 's' : '');

            // ── Summary strip ──────────────────────────────────────
            if (summary.credit_amount !== undefined) {
                document.getElementById('hsBillAmount').textContent = fmt(summary.credit_amount);
                document.getElementById('hsTotalPaid').textContent  = fmt(summary.paid_amount);
                document.getElementById('hsBalance').textContent    = fmt(summary.balance_amount);
                document.getElementById('hsBalance').style.color    =
                    summary.balance_amount > 0 ? '#dc2626' : '#059669';
            }

            if (!payments.length) {
                document.getElementById('historyOffcanvasBody').innerHTML =
                    `<div class="text-center py-5 text-muted">
                        <i class="feather-clock d-block mb-2" style="font-size:32px;opacity:.2"></i>
                        No payments recorded yet.
                    </div>`;
                return;
            }

            // ── Running balance ────────────────────────────────────
            let running = parseFloat(summary.credit_amount || 0);

            const methodIcons = {
                cash:'💵', card:'💳', gpay:'📱', upi:'📱', bank:'🏦', cheque:'📑'
            };

            const rows = payments.map((p, i) => {
                running -= parseFloat(p.amount_paid);
                const bal  = Math.max(0, running);
                const icon = methodIcons[p.payment_method_raw] || '💰';

                return `
                <tr style="background:${i%2===0?'#fff':'#f8fafc'};border-bottom:1px solid #f0f4f8;">
                    <td style="padding:10px 14px;color:#6b7280;font-size:12px;">${i+1}</td>
                    <td style="padding:10px 14px;">
                        <span style="font-family:monospace;font-weight:700;color:#1e3a5f;font-size:12px;">
                            ${p.receipt_no}
                        </span>
                    </td>
                    <td style="padding:10px 14px;font-size:12px;white-space:nowrap;">
                        ${p.payment_date}
                    </td>
                    <td style="padding:10px 14px;">
                        <span style="background:#fef3c7;color:#92400e;border-radius:12px;
                                     padding:2px 8px;font-size:11px;font-weight:600;">
                            ${icon} ${p.payment_method}
                        </span>
                    </td>
                    <td style="padding:10px 14px;font-size:11px;color:#6b7280;">
                        ${p.reference_no || '—'}
                    </td>
                    <td style="padding:10px 14px;text-align:right;font-weight:800;
                               color:#059669;font-size:14px;">
                        ${fmt(p.amount_paid)}
                    </td>
                    <td style="padding:10px 14px;text-align:right;font-size:12px;
                               font-weight:700;color:${bal>0?'#dc2626':'#059669'};">
                        ${fmt(bal)}
                        ${bal <= 0 ? '<div style="font-size:10px;color:#059669;">✓ Cleared</div>' : ''}
                    </td>
                    <td style="padding:10px 14px;font-size:11px;color:#6b7280;">
                        ${p.notes || '—'}
                    </td>
                    <td style="padding:10px 14px;text-align:center;">
                        <button onclick="openReceipt(${p.id})"
                                style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;
                                       border-radius:6px;padding:4px 10px;font-size:11px;
                                       font-weight:600;cursor:pointer;
                                       display:inline-flex;align-items:center;gap:4px;">
                            <i class="feather-printer" style="font-size:11px;"></i> Print
                        </button>
                    </td>
                </tr>`;
            }).join('');

            document.getElementById('historyOffcanvasBody').innerHTML = `
                <div class="table-responsive">
                    <table style="width:100%;font-size:12px;border-collapse:collapse;">
                        <thead>
                            <tr style="background:#1e3a5f;color:#fff;font-size:10px;
                                        font-weight:700;text-transform:uppercase;letter-spacing:.3px;">
                                <th style="padding:10px 14px;">#</th>
                                <th style="padding:10px 14px;">Receipt No</th>
                                <th style="padding:10px 14px;">Date</th>
                                <th style="padding:10px 14px;">Method</th>
                                <th style="padding:10px 14px;">Reference</th>
                                <th style="padding:10px 14px;text-align:right;">Amount</th>
                                <th style="padding:10px 14px;text-align:right;">Balance After</th>
                                <th style="padding:10px 14px;">Notes</th>
                                <th style="padding:10px 14px;text-align:center;">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                        <tfoot>
                            <tr style="background:#f0f4ff;font-weight:800;border-top:2px solid #1e3a5f;">
                                <td colspan="5" style="padding:10px 14px;color:#1e3a5f;font-size:12px;">TOTALS</td>
                                <td style="padding:10px 14px;text-align:right;font-size:14px;color:#059669;">
                                    ${fmt(summary.paid_amount || 0)}
                                </td>
                                <td style="padding:10px 14px;text-align:right;font-size:14px;
                                           color:${(summary.balance_amount||0)>0?'#dc2626':'#059669'};">
                                    ${fmt(summary.balance_amount || 0)}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>`;
        })
        .catch(() => {
            document.getElementById('historyOffcanvasBody').innerHTML =
                '<div class="text-center py-5 text-danger">Failed to load history.</div>';
        });
}

// ── Open receipt blade in new tab and auto-print ──────────────────────
function openReceipt(paymentId) {
    // Opens credits/receipt/{payment} in new tab
    // The receipt blade has a Print button + auto-print on ?auto=1
    window.open(`/credits/receipt/${paymentId}?auto=1`, '_blank');
}

</script>
@endpush