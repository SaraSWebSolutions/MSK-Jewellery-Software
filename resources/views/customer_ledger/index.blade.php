@extends('layouts.app')
@section('title', 'Customer Ledger')

@section('content')

{{-- Toast --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══ OFFCANVAS — Manual Entry ══ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="manualCanvas" style="width:460px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-edit me-2 text-primary"></i> Manual Ledger Entry
            </h5>
            <small class="text-muted">Add a manual debit or credit to a customer account</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="manualForm" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
                <select id="m_contact_id" class="form-control select2-customer" style="width:100%;"></select>
                <div class="field-error" id="m_contact_idError"></div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Entry Type <span class="text-danger">*</span></label>
                <div class="row g-2">
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="transaction_type" id="typeDebit" value="manual_debit" checked>
                        <label class="btn btn-outline-danger w-100" for="typeDebit">
                            <i class="feather-arrow-up-circle me-1"></i> Debit (Owes)
                        </label>
                    </div>
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="transaction_type" id="typeCredit" value="manual_credit">
                        <label class="btn btn-outline-success w-100" for="typeCredit">
                            <i class="feather-arrow-down-circle me-1"></i> Credit (Paid)
                        </label>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-text">₹</div>
                        <input type="number" id="m_amount" class="form-control" placeholder="0.00" min="0.01" step="0.01">
                    </div>
                    <div class="field-error" id="m_amountError"></div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                    <input type="date" id="m_date" class="form-control" value="{{ date('Y-m-d') }}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Payment Method</label>
                <select id="m_payment_method" class="form-control">
                    <option value="">— Select —</option>
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cheque">Cheque</option>
                    <option value="upi">UPI</option>
                    <option value="card">Card</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <input type="text" id="m_description" class="form-control" placeholder="e.g. Adjustment, Opening balance...">
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Notes</label>
                <textarea id="m_notes" class="form-control" rows="2" placeholder="Remarks..."></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-fill" id="manualSubmitBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="manualSpinner"></span>
                    <i class="feather-save me-2"></i> Save Entry
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Customer Ledger</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Customer Ledger</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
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
            <button class="btn btn-primary" onclick="openManualCanvas()">
                <i class="feather-plus me-2"></i>Manual Entry
            </button>
        </div>
    </div>
</div>

{{-- ══ MAIN CONTENT ══ --}}
<div class="main-content">

    {{-- Stats Row --}}
    @php
        $totalDebit   = $summaries->sum('total_debit');
        $totalCredit  = $summaries->sum('total_credit');
        $netBalance   = $totalDebit - $totalCredit;
        $totalCust    = $summaries->count();
        $outstanding  = $summaries->where('balance', '>', 0)->count();
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="hstack justify-content-between">
                        <div>
                            <div class="text-muted fs-12 mb-1">Total Invoiced (Dr)</div>
                            <div class="fs-18 fw-bold text-danger">₹{{ number_format($totalDebit, 2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;">
                            <i class="feather-arrow-up-circle text-danger"></i>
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
                            <div class="text-muted fs-12 mb-1">Total Received (Cr)</div>
                            <div class="fs-18 fw-bold text-success">₹{{ number_format($totalCredit, 2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(16,185,129,.1);display:flex;align-items:center;justify-content:center;">
                            <i class="feather-arrow-down-circle text-success"></i>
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
                            <div class="text-muted fs-12 mb-1">Net Outstanding</div>
                            <div class="fs-18 fw-bold text-primary">₹{{ number_format($netBalance, 2) }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(59,130,246,.1);display:flex;align-items:center;justify-content:center;">
                            <i class="feather-trending-up text-primary"></i>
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
                            <div class="text-muted fs-12 mb-1">Customers with Dues</div>
                            <div class="fs-18 fw-bold text-warning">{{ $outstanding }}</div>
                        </div>
                        <div style="width:42px;height:42px;border-radius:10px;background:rgba(245,158,11,.1);display:flex;align-items:center;justify-content:center;">
                            <i class="feather-users text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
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
                    <div class="d-flex gap-2">
                        {{-- Balance filter --}}
                        <select id="balanceFilter" class="form-select form-select-sm" style="width:150px;">
                            <option value="all">All Customers</option>
                            <option value="outstanding">Outstanding Only</option>
                            <option value="clear">No Dues</option>
                        </select>
                        <div class="input-group" style="max-width:250px;">
                            <span class="input-group-text"><i class="feather-search"></i></span>
                            <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search customer...">
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer</th>
                                    <th>Transactions</th>
                                    <th class="text-end">Total Debit (Dr)</th>
                                    <th class="text-end">Total Credit (Cr)</th>
                                    <th class="text-end">Balance</th>
                                    <th>Last Entry</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ledgerTableBody">
                                @forelse($summaries as $s)
                                @php $contact = $s->contact; @endphp
                                <tr class="ledger-row"
                                    data-balance="{{ $s->balance }}"
                                    data-name="{{ strtolower($contact->name ?? '') }}">
                                    <td class="text-muted fs-12">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="hstack gap-2">
                                            <div style="width:36px;height:36px;border-radius:50%;background:#3b82f6;color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;flex-shrink:0;">
                                                {{ strtoupper(substr($contact->name ?? '?', 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-semibold fs-13">{{ $contact->name ?? '—' }}</div>
                                                <div class="fs-12 text-muted">{{ $contact->phone ?? '' }}{{ $contact->code ? ' • '.$contact->code : '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-secondary text-secondary">{{ number_format($s->txn_count) }} entries</span>
                                    </td>
                                    <td class="text-end text-danger fw-semibold">₹{{ number_format($s->total_debit, 2) }}</td>
                                    <td class="text-end text-success fw-semibold">₹{{ number_format($s->total_credit, 2) }}</td>
                                    <td class="text-end">
                                        @if($s->balance > 0)
                                            <span class="fw-bold text-danger">₹{{ number_format($s->balance, 2) }} Dr</span>
                                        @elseif($s->balance < 0)
                                            <span class="fw-bold text-success">₹{{ number_format(abs($s->balance), 2) }} Cr</span>
                                        @else
                                            <span class="text-muted">₹0.00 Nil</span>
                                        @endif
                                    </td>
                                    <td class="fs-12 text-muted">
                                        {{ $s->last_txn_date ? \Carbon\Carbon::parse($s->last_txn_date)->format('d M Y') : '—' }}
                                    </td>
                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('customer-ledger.show', $s->contact_id) }}"
                                               class="btn btn-sm btn-light-brand" title="View Statement">
                                                <i class="feather-eye me-1"></i> Statement
                                            </a>
                                            <a href="{{ route('customer-ledger.print', $s->contact_id) }}"
                                               target="_blank"
                                               class="btn btn-sm btn-light-brand" title="Print">
                                                <i class="feather-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="feather-book-open fs-30 d-block mb-2"></i>
                                        No ledger entries found. Entries are created automatically from Sales, Advances & Schemes.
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
                        of <span id="totalRows">{{ $summaries->count() }}</span> entries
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
.select2-container{width:100%!important;}
.select2-container .select2-selection--single{height:38px;border-radius:.375rem;border-color:#dee2e6;display:flex;align-items:center;}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:38px;padding-left:10px;color:#495057;}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;}
.select2-dropdown{z-index:10050;}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

/* ── Select2 ── */
$('#m_contact_id').select2({
    dropdownParent: $('#manualCanvas'),
    placeholder: '🔍 Search customer...',
    allowClear: true,
    ajax: {
        url: "{{ route('customer-ledger.customers') }}",
        dataType: 'json',
        delay: 250,
        data: p => ({ q: p.term }),
        processResults: d => ({ results: d.map(c => ({ id: c.id, text: c.name + (c.code ? ' ('+c.code+')' : ''), phone: c.phone })) })
    }
});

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

/* ── Manual Canvas ── */
function openManualCanvas() {
    new bootstrap.Offcanvas(document.getElementById('manualCanvas')).show();
}

/* ── Manual Form Submit ── */
document.getElementById('manualForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('manualSubmitBtn');
    const spin = document.getElementById('manualSpinner');
    btn.disabled = true; spin.classList.remove('d-none');

    fetch("{{ route('customer-ledger.store-manual') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify({
            contact_id:       $('#m_contact_id').val(),
            transaction_type: document.querySelector('input[name="transaction_type"]:checked')?.value,
            amount:           document.getElementById('m_amount').value,
            transaction_date: document.getElementById('m_date').value,
            payment_method:   document.getElementById('m_payment_method').value,
            description:      document.getElementById('m_description').value,
            notes:            document.getElementById('m_notes').value,
        }),
    })
    .then(r => r.json())
    .then(d => {
        btn.disabled = false; spin.classList.add('d-none');
        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('manualCanvas'))?.hide();
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(d.message || 'Error!', 'error');
        }
    })
    .catch(() => { btn.disabled = false; spin.classList.add('d-none'); showToast('Something went wrong!', 'error'); });
});

/* ── Filter + Paginate ── */
let currentPage = 1;
function getAllRows() { return Array.from(document.querySelectorAll('.ledger-row')); }

function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const bal     = document.getElementById('balanceFilter').value;

    const filtered = getAllRows().filter(r => {
        const matchS = !search || r.dataset.name.includes(search) || r.textContent.toLowerCase().includes(search);
        const b = parseFloat(r.dataset.balance);
        const matchB = bal === 'all' || (bal === 'outstanding' && b > 0) || (bal === 'clear' && b <= 0);
        return matchS && matchB;
    });

    getAllRows().forEach(r => r.style.display = 'none');
    const total = filtered.length, tp = Math.ceil(total / perPage) || 1;
    if (currentPage > tp) currentPage = 1;
    const start = (currentPage-1)*perPage, end = Math.min(start+perPage, total);
    filtered.forEach((r,i) => r.style.display = (i>=start && i<end) ? '' : 'none');

    const no = document.getElementById('noDataRow');
    if (no) no.style.display = total === 0 ? '' : 'none';
    document.getElementById('showFrom').textContent = total ? start+1 : 0;
    document.getElementById('showTo').textContent = end;
    document.getElementById('totalRows').textContent = total;
    renderPagination(tp);
}

function renderPagination(tp) {
    const ul = document.getElementById('paginationLinks'); ul.innerHTML='';
    const mk = (lbl,pg,dis) => {
        const li = document.createElement('li');
        li.className = `page-item ${dis?'disabled':''} ${lbl===currentPage?'active':''}`;
        li.innerHTML = `<a class="page-link" href="#">${lbl}</a>`;
        li.addEventListener('click', e => { e.preventDefault(); if(!dis){currentPage=pg;filterAndPaginate();} });
        ul.appendChild(li);
    };
    mk('«',currentPage-1,currentPage===1);
    for(let i=1;i<=tp;i++) mk(i,i,false);
    mk('»',currentPage+1,currentPage===tp);
}

document.getElementById('searchInput').addEventListener('input', ()=>{currentPage=1;filterAndPaginate();});
document.getElementById('perPageSelect').addEventListener('change', ()=>{currentPage=1;filterAndPaginate();});
document.getElementById('balanceFilter').addEventListener('change', ()=>{currentPage=1;filterAndPaginate();});

/* ── CSV Export ── */
function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display !== 'none');
    let csv = 'Customer,Phone,Transactions,Total Debit,Total Credit,Balance,Last Entry\n';
    rows.forEach(r => {
        const c = r.querySelectorAll('td');
        csv += [c[1]?.textContent.trim(), c[2]?.textContent.trim(),
                c[3]?.textContent.trim(), c[4]?.textContent.trim(),
                c[5]?.textContent.trim(), c[6]?.textContent.trim()]
               .map(v => `"${v.replace(/\s+/g,' ')}"`).join(',') + '\n';
    });
    const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
    a.download = 'customer_ledger.csv'; a.click();
}

document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush