@extends('layouts.app')
@section('title', 'Customer Statement — ' . $contact->name)

@section('content')

{{-- Toast --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Customer Statement</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('customer-ledger.index') }}">Customer Ledger</a></li>
            <li class="breadcrumb-item">{{ $contact->name }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            {{-- Jump to another customer --}}
            <select id="customerJump" class="form-select form-select-sm" style="min-width:200px;">
                <option value="">— Switch Customer —</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ $c->id == $contact->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <a href="{{ route('customer-ledger.print', $contact->id) }}?{{ http_build_query(request()->only('from','to')) }}"
               target="_blank" class="btn btn-light-brand">
                <i class="feather-printer me-2"></i>Print
            </a>
            <a href="{{ route('customer-ledger.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- Customer Info + Filters --}}
    <div class="row g-3 mb-4">
        {{-- Customer Card --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="hstack gap-3 mb-3">
                        <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#6366f1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;flex-shrink:0;">
                            {{ strtoupper(substr($contact->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold fs-15">{{ $contact->name }}</div>
                            <div class="text-muted fs-12">{{ $contact->phone ?? '—' }}</div>
                            @if($contact->code)
                                <div class="badge bg-soft-primary text-primary fs-11">{{ $contact->code }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="text-muted fs-11">Total Debit</div>
                            <div class="fw-bold text-danger fs-14">₹{{ number_format($totalDebit, 2) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted fs-11">Total Credit</div>
                            <div class="fw-bold text-success fs-14">₹{{ number_format($totalCredit, 2) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted fs-11">Balance</div>
                            <div class="fw-bold fs-14 {{ $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : 'text-muted') }}">
                                ₹{{ number_format(abs($balance), 2) }}
                                <small class="fs-10">{{ $balance > 0 ? 'Dr' : ($balance < 0 ? 'Cr' : '') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Date / Type Filter --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center">
                    <form method="GET" action="{{ route('customer-ledger.show', $contact->id) }}">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12">From Date</label>
                                <input type="date" name="from" class="form-control form-control-sm"
                                       value="{{ request('from') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12">To Date</label>
                                <input type="date" name="to" class="form-control form-control-sm"
                                       value="{{ request('to') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12">Transaction Type</label>
                                <select name="type" class="form-select form-select-sm">
                                    <option value="">All Types</option>
                                    <option value="sale"            {{ request('type')=='sale'            ? 'selected':'' }}>Sale</option>
                                    <option value="sale_return"     {{ request('type')=='sale_return'     ? 'selected':'' }}>Sale Return</option>
                                    <option value="advance_payment" {{ request('type')=='advance_payment' ? 'selected':'' }}>Advance Payment</option>
                                    <option value="advance_used"    {{ request('type')=='advance_used'    ? 'selected':'' }}>Advance Used</option>
                                    <option value="scheme_payment"  {{ request('type')=='scheme_payment'  ? 'selected':'' }}>Scheme Payment</option>
                                    <option value="manual_debit"    {{ request('type')=='manual_debit'    ? 'selected':'' }}>Manual Debit</option>
                                    <option value="manual_credit"   {{ request('type')=='manual_credit'   ? 'selected':'' }}>Manual Credit</option>
                                </select>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="feather-filter me-1"></i> Apply Filter
                                </button>
                                <a href="{{ route('customer-ledger.show', $contact->id) }}" class="btn btn-light-brand btn-sm">
                                    Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Ledger Table --}}
    <div class="card stretch stretch-full">
        <div class="card-header py-3">
            <h6 class="mb-0 fw-bold">
                <i class="feather-book me-2 text-primary"></i>
                Account Statement — {{ $contact->name }}
                @if(request('from') && request('to'))
                    <small class="text-muted fw-normal ms-2 fs-12">
                        ({{ \Carbon\Carbon::parse(request('from'))->format('d M Y') }} –
                         {{ \Carbon\Carbon::parse(request('to'))->format('d M Y') }})
                    </small>
                @endif
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Date</th>
                            <th>Ref No</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Method</th>
                            <th class="text-end">Debit (Dr)</th>
                            <th class="text-end">Credit (Cr)</th>
                            <th class="text-end pe-3">Balance</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Opening Balance Row (if date-filtered) --}}
                        @if($openingBalance != 0)
                        <tr class="table-secondary">
                            <td class="ps-3" colspan="6">
                                <span class="fw-semibold fs-12">Opening Balance</span>
                            </td>
                            <td class="text-end">{{ $openingBalance > 0 ? '₹'.number_format($openingBalance,2) : '—' }}</td>
                            <td class="text-end">{{ $openingBalance < 0 ? '₹'.number_format(abs($openingBalance),2) : '—' }}</td>
                            <td class="text-end pe-3 fw-bold">₹{{ number_format(abs($openingBalance),2) }} {{ $openingBalance > 0 ? 'Dr' : 'Cr' }}</td>
                            <td></td>
                        </tr>
                        @endif

                        @forelse($entries as $entry)
                        <tr>
                            <td class="ps-3 text-muted fs-12">{{ $loop->iteration }}</td>
                            <td class="fs-13">{{ $entry->transaction_date->format('d M Y') }}</td>
                            <td>
                                @if($entry->reference_no)
                                    <span class="badge bg-soft-primary text-primary">{{ $entry->reference_no }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-soft-{{ $entry->transaction_badge }} text-{{ $entry->transaction_badge }} fs-11">
                                    {{ $entry->transaction_label }}
                                </span>
                            </td>
                            <td class="fs-13">{{ $entry->description ?? '—' }}</td>
                            <td class="fs-12 text-muted text-capitalize">
                                {{ $entry->payment_method ? str_replace('_',' ',$entry->payment_method) : '—' }}
                            </td>
                            <td class="text-end fw-semibold {{ $entry->debit > 0 ? 'text-danger' : 'text-muted' }}">
                                {{ $entry->debit > 0 ? '₹'.number_format($entry->debit,2) : '—' }}
                            </td>
                            <td class="text-end fw-semibold {{ $entry->credit > 0 ? 'text-success' : 'text-muted' }}">
                                {{ $entry->credit > 0 ? '₹'.number_format($entry->credit,2) : '—' }}
                            </td>
                            <td class="text-end pe-3 fw-bold {{ $entry->running_balance > 0 ? 'text-danger' : ($entry->running_balance < 0 ? 'text-success' : 'text-muted') }}">
                                ₹{{ number_format(abs($entry->running_balance), 2) }}
                                <small class="fs-10">{{ $entry->running_balance > 0 ? 'Dr' : ($entry->running_balance < 0 ? 'Cr' : '') }}</small>
                            </td>
                            <td class="text-end pe-3">
                                @if(in_array($entry->transaction_type, ['manual_debit','manual_credit']))
                                    <a href="javascript:void(0);" onclick="deleteEntry({{ $entry->id }})"
                                       class="text-danger" title="Delete">
                                        <i class="feather-trash-2 fs-13"></i>
                                    </a>
                                @else
                                    @if($entry->transaction_type === 'sale')
                                        <a href="/sales/{{ $entry->reference_id }}" class="text-muted" title="View Sale">
                                            <i class="feather-external-link fs-13"></i>
                                        </a>
                                    @elseif(str_contains($entry->transaction_type, 'advance'))
                                        <a href="{{ route('customer-advances.show', $entry->reference_id) }}" class="text-muted" title="View Advance">
                                            <i class="feather-external-link fs-13"></i>
                                        </a>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="feather-book-open fs-30 d-block mb-2"></i>
                                No transactions found for this period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>

                    {{-- Totals Footer --}}
                    @if($entries->count())
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="6" class="ps-3 fw-bold">Totals</td>
                            <td class="text-end fw-bold text-danger">₹{{ number_format($totalDebit, 2) }}</td>
                            <td class="text-end fw-bold text-success">₹{{ number_format($totalCredit, 2) }}</td>
                            <td class="text-end pe-3 fw-bold {{ $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : 'text-muted') }}">
                                ₹{{ number_format(abs($balance), 2) }}
                                <small class="fs-10">{{ $balance > 0 ? 'Dr' : ($balance < 0 ? 'Cr' : 'Nil') }}</small>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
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
</style>
@endpush

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

/* Customer jump */
document.getElementById('customerJump').addEventListener('change', function() {
    if (this.value) window.location.href = `/customer-ledger/${this.value}`;
});

/* Toast */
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

/* Delete manual entry */
function deleteEntry(id) {
    if (!confirm('Delete this manual entry? Running balance will be recalculated.')) return;
    fetch(`/customer-ledger/manual/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            showToast(d.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else { showToast(d.message, 'error'); }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}
</script>
@endpush