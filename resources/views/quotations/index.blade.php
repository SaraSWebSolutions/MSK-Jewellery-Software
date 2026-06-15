{{-- resources/views/quotations/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Quotations')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Quotations</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Quotations</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('quotations.create') }}" class="btn btn-primary">
            <i class="feather-plus me-2"></i>New Quotation
        </a>
    </div>
</div>

<div class="main-content">

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6">
            <div class="card text-center py-3">
                <div class="fs-11 text-muted text-uppercase fw-semibold">Total Quotations</div>
                <div class="fw-bold fs-28 text-primary">{{ $totalQuotations }}</div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="card text-center py-3">
                <div class="fs-11 text-muted text-uppercase fw-semibold">Draft</div>
                <div class="fw-bold fs-28 text-secondary">{{ $draftCount }}</div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="card text-center py-3">
                <div class="fs-11 text-muted text-uppercase fw-semibold">Sent / Open</div>
                <div class="fw-bold fs-28 text-info">{{ $sentCount }}</div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="card text-center py-3">
                <div class="fs-11 text-muted text-uppercase fw-semibold">Converted</div>
                <div class="fw-bold fs-28 text-success">{{ $convertedCount }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold mb-0"><i class="feather-file-text me-2 text-primary"></i>All Quotations</h6>
            <input type="text" id="tableSearch" class="form-control" style="max-width:240px" placeholder="Search...">
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="quotTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Quot. No</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Valid Until</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($quotations as $i => $q)
                        <tr>
                            <td class="text-muted fs-12">{{ $i + 1 }}</td>
                            <td>
                                <a href="{{ route('quotations.show', $q) }}" class="fw-bold text-primary">
                                    {{ $q->quotation_no }}
                                </a>
                                @if($q->converted_to_sale_id)
                                <div class="fs-10 text-success mt-1">
                                    → <a href="{{ route('sales.show', $q->converted_to_sale_id) }}" class="text-success">
                                        {{ $q->sale?->invoice_no }}
                                    </a>
                                </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold fs-13">{{ $q->customer?->name ?? 'Walk-in' }}</div>
                                @if($q->customer?->phone)
                                <div class="fs-11 text-muted">{{ $q->customer->phone }}</div>
                                @endif
                            </td>
                            <td class="fs-13">{{ $q->quotation_date->format('d M Y') }}</td>
                            <td>
                                @if($q->valid_until)
                                <span class="fs-13 {{ $q->isExpired() ? 'text-danger fw-semibold' : '' }}">
                                    {{ $q->valid_until->format('d M Y') }}
                                </span>
                                @else
                                <span class="text-muted fs-12">—</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold">{{ $q->items->count() }}</td>
                            <td class="fw-bold text-success">₹{{ number_format($q->total_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $q->statusBadgeClass() }} fs-11">
                                    {{ ucfirst($q->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    <a href="{{ route('quotations.show', $q) }}"
                                       class="btn btn-sm btn-light-brand py-1 px-2" title="View">
                                        <i class="feather-eye"></i>
                                    </a>
                                  
                                    @if(!in_array($q->status, ['converted','rejected']))
                                    <a href="{{ route('quotations.edit', $q) }}"
                                       class="btn btn-sm btn-light-brand py-1 px-2" title="Edit">
                                        <i class="feather-edit-2"></i>
                                    </a>
                                    @endif
                                    @if($q->status !== 'converted')
                                    <button class="btn btn-sm btn-success py-1 px-2"
                                            title="Convert to Sale"
                                            onclick="openConvertModal({{ $q->id }}, '{{ $q->quotation_no }}', {{ $q->total_amount }})">
                                        <i class="feather-shopping-cart"></i>
                                    </button>
                                    @endif
                                    @if(!in_array($q->status, ['converted']))
                                    <button class="btn btn-sm btn-danger py-1 px-2"
                                            onclick="deleteQuotation({{ $q->id }}, this)" title="Delete">
                                        <i class="feather-trash-2"></i>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="feather-file-text d-block mb-2" style="font-size:36px;opacity:.2"></i>
                                No quotations yet. <a href="{{ route('quotations.create') }}">Create one</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     CUSTOM MODAL + BACKDROP
     Rendered as DIRECT children of <body> via @stack('modals')
     in layouts/app.blade.php — zero Bootstrap Modal JS used.
     This completely avoids stacking-context / blur issues.
══════════════════════════════════════════════════════════ --}}

{{-- Dark backdrop --}}
<div id="cvtBackdrop" onclick="closeConvertModal()"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:9998;"></div>

{{-- The modal itself --}}
<div id="convertModal"
     style="display:none;position:fixed;inset:0;z-index:9999;
            align-items:center;justify-content:center;padding:16px;">
    <div id="convertModalDialog"
         style="width:100%;max-width:490px;
                background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);
                border-radius:16px;overflow:hidden;color:#fff;
                box-shadow:0 30px 80px rgba(0,0,0,.6);
                transform:translateY(-24px);transition:transform .3s cubic-bezier(.34,1.4,.64,1),opacity .25s ease;
                opacity:0;">

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;
                    padding:20px 24px 12px;border-bottom:1px solid rgba(255,255,255,.1)">
            <h5 style="margin:0;font-weight:700;font-size:16px">
                <i class="feather-shopping-cart me-2 text-warning"></i>Convert to Sale
            </h5>
            <button onclick="closeConvertModal()"
                    style="background:none;border:none;color:#fff;font-size:22px;
                           cursor:pointer;opacity:.65;line-height:1;padding:0">✕</button>
        </div>

        {{-- Body --}}
        <div style="padding:20px 24px">

            <p style="font-size:13px;opacity:.85;margin-bottom:16px">
                Converting&nbsp;<strong id="cvt_quot_no" style="color:#fbbf24"></strong>
                &nbsp;—&nbsp;Total:&nbsp;<strong id="cvt_total" style="color:#34d399;font-size:16px"></strong>
            </p>

            {{-- Sale Date --}}
            <div style="margin-bottom:14px">
                <label style="font-size:12px;opacity:.7;display:block;margin-bottom:4px">
                    Sale Date <span style="color:#f87171">*</span>
                </label>
                <input type="date" id="cvt_sale_date" class="cvt-input form-control"
                       value="{{ date('Y-m-d') }}">
            </div>

            {{-- Payment method --}}
            <div style="margin-bottom:14px">
                <label style="font-size:12px;opacity:.7;display:block;margin-bottom:8px">Payment Method</label>
                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    <button type="button" class="pay-pill active" data-pay="cash"     onclick="cvtSelectPay('cash')">💵 Cash</button>
                    <button type="button" class="pay-pill"        data-pay="card"     onclick="cvtSelectPay('card')">💳 Card</button>
                    <button type="button" class="pay-pill"        data-pay="gpay"     onclick="cvtSelectPay('gpay')">📱 GPay/UPI</button>
                    <button type="button" class="pay-pill"        data-pay="multiple" onclick="cvtSelectPay('multiple')">🔀 Split</button>
                    <button type="button" class="pay-pill"        data-pay="credit"   onclick="cvtSelectPay('credit')">📋 Credit</button>
                </div>
                <input type="hidden" id="cvt_payment_type" value="cash">
            </div>

            {{-- Cash --}}
            <div id="cvt_box_cash">
                <label style="font-size:12px;opacity:.7;display:block;margin-bottom:4px">Paid Amount ₹</label>
                <input type="number" id="cvt_paid_amount" class="cvt-input form-control fw-bold"
                       style="font-size:20px;height:50px;margin-bottom:8px" placeholder="0.00" step="0.01">
                <div style="display:flex;justify-content:space-between;background:rgba(255,255,255,.08);
                            border-radius:8px;padding:10px 14px">
                    <span style="font-size:13px;opacity:.75">Change Return</span>
                    <span style="font-weight:700;color:#fbbf24" id="cvt_change">₹0.00</span>
                </div>
            </div>

            {{-- Card --}}
            <div id="cvt_box_card" class="d-none">
                <label style="font-size:12px;opacity:.7;display:block;margin-bottom:4px">Paid Amount ₹</label>
                <input type="number" id="cvt_paid_card" class="cvt-input form-control fw-bold"
                       style="font-size:18px;height:46px;margin-bottom:8px" placeholder="0.00" step="0.01">
                <div class="row g-2">
                    <div class="col-6"><input type="text" id="cvt_card_last4"  class="cvt-input form-control" maxlength="4" placeholder="Last 4 digits" oninput="this.value=this.value.replace(/\D/g,'')"></div>
                    <div class="col-6"><input type="text" id="cvt_card_bank"   class="cvt-input form-control" placeholder="Bank name"></div>
                    <div class="col-6"><input type="text" id="cvt_card_txn"    class="cvt-input form-control" placeholder="Txn / Approval ID"></div>
                    <div class="col-6"><input type="text" id="cvt_card_holder" class="cvt-input form-control" placeholder="Card holder name"></div>
                </div>
            </div>

            {{-- GPay --}}
            <div id="cvt_box_gpay" class="d-none">
                <label style="font-size:12px;opacity:.7;display:block;margin-bottom:4px">Paid Amount ₹</label>
                <input type="number" id="cvt_paid_gpay" class="cvt-input form-control fw-bold"
                       style="font-size:18px;height:46px;margin-bottom:8px" placeholder="0.00" step="0.01">
                <div class="row g-2">
                    <div class="col-6"><input type="text" id="cvt_upi_txn"  class="cvt-input form-control" placeholder="UPI Txn ID"></div>
                    <div class="col-6"><input type="text" id="cvt_upi_id"   class="cvt-input form-control" placeholder="9876@okaxis"></div>
                    <div class="col-6"><input type="text" id="cvt_upi_name" class="cvt-input form-control" placeholder="Payer name"></div>
                    <div class="col-6"><input type="text" id="cvt_upi_bank" class="cvt-input form-control" placeholder="Bank ref"></div>
                </div>
            </div>

            {{-- Split --}}
            <div id="cvt_box_multiple" class="d-none">
                <div class="row g-2">
                    <div class="col-4">
                        <label style="font-size:11px;opacity:.6;display:block;margin-bottom:4px">💵 Cash</label>
                        <input type="number" id="cvt_cash_amt" class="cvt-input form-control" placeholder="0.00" step="0.01" oninput="cvtSplitChange()">
                    </div>
                    <div class="col-4">
                        <label style="font-size:11px;opacity:.6;display:block;margin-bottom:4px">💳 Card</label>
                        <input type="number" id="cvt_card_amt" class="cvt-input form-control" placeholder="0.00" step="0.01" oninput="cvtSplitChange()">
                    </div>
                    <div class="col-4">
                        <label style="font-size:11px;opacity:.6;display:block;margin-bottom:4px">📱 GPay</label>
                        <input type="number" id="cvt_gpay_amt" class="cvt-input form-control" placeholder="0.00" step="0.01" oninput="cvtSplitChange()">
                    </div>
                </div>
                <div style="display:flex;justify-content:space-between;background:rgba(0,0,0,.25);
                            border-radius:8px;padding:10px 14px;margin-top:10px">
                    <span style="font-size:12px;opacity:.75">Balance Remaining</span>
                    <span style="font-weight:700" id="cvt_split_bal">₹0.00</span>
                </div>
            </div>

            {{-- Credit --}}
            <div id="cvt_box_credit" class="d-none">
                <div style="background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.4);
                            border-radius:10px;padding:16px;text-align:center">
                    <div style="font-size:12px;opacity:.8;margin-bottom:4px">📋 Full Credit Sale</div>
                    <div style="font-weight:700;font-size:22px;color:#f87171" id="cvt_credit_display">₹0.00</div>
                </div>
            </div>

        </div>{{-- /body --}}

        {{-- Footer --}}
        <div style="display:flex;justify-content:flex-end;gap:10px;
                    padding:16px 24px 20px;border-top:1px solid rgba(255,255,255,.1)">
            <button type="button" onclick="closeConvertModal()"
                    class="btn btn-outline-light">Cancel</button>
            <button type="button" id="cvtConfirmBtn" onclick="confirmConvert()"
                    class="btn btn-success fw-bold px-4">
                <span class="spinner-border spinner-border-sm me-2 d-none" id="cvtSpinner"></span>
                <i class="feather-check-circle me-1"></i>Confirm &amp; Convert
            </button>
        </div>

    </div>{{-- /dialog --}}
</div>{{-- /modal --}}

@endsection

@push('styles')
<style>
/* ── Toast ─────────────────────────────────────── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:99999;min-width:320px;max-width:420px;
    border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;
    font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.25);
    transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}

/* ── Payment pills ──────────────────────────────── */
.pay-pill{padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;
    border:1.5px solid rgba(255,255,255,0.25);background:rgba(255,255,255,0.08);
    color:rgba(255,255,255,0.7);transition:all .15s;white-space:nowrap}
.pay-pill:hover{background:rgba(255,255,255,0.2);color:#fff;border-color:rgba(255,255,255,.5)}
.pay-pill.active{background:rgba(16,185,129,0.3);border-color:#10b981;color:#fff}

/* ── Modal inputs ───────────────────────────────── */
.cvt-input{
    background:rgba(255,255,255,0.12)!important;
    border:1px solid rgba(255,255,255,0.22)!important;
    color:#fff!important;
    font-size:13px!important;
    border-radius:8px!important;
}
.cvt-input::placeholder{color:rgba(255,255,255,0.35)!important}
.cvt-input:focus{
    background:rgba(255,255,255,0.2)!important;
    border-color:rgba(255,255,255,0.55)!important;
    box-shadow:none!important;
    outline:none!important;
}
</style>
@endpush

@push('scripts')
<script>
/* ══════════════════════════════════════════
   STATE
══════════════════════════════════════════ */
var cvtQuotationId = null;
var cvtGrandTotal  = 0;
var cvtPayType     = 'cash';

/* ══════════════════════════════════════════
   TOAST
══════════════════════════════════════════ */
function showToast(m, t) {
    t = t || 'success';
    var el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent    = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    setTimeout(function(){ el.classList.remove('show'); }, 4500);
}
function hideToast(){ document.getElementById('ajaxToast').classList.remove('show'); }
function fmt(n){
    return '₹' + parseFloat(n || 0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
}

/* ══════════════════════════════════════════
   TABLE SEARCH
══════════════════════════════════════════ */
document.getElementById('tableSearch').addEventListener('input', function(){
    var q = this.value.toLowerCase();
    document.querySelectorAll('#quotTable tbody tr').forEach(function(tr){
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});

/* ══════════════════════════════════════════
   DELETE
══════════════════════════════════════════ */
function deleteQuotation(id, btn){
    if(!confirm('Delete this quotation?')) return;
    btn.disabled = true;
    fetch('/quotations/' + id, {
        method: 'DELETE',
        headers:{
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
        if(data.status === 'success'){ showToast(data.message); btn.closest('tr').remove(); }
        else { showToast(data.message,'error'); btn.disabled = false; }
    })
    .catch(function(){ showToast('Network error!','error'); btn.disabled = false; });
}

/* ══════════════════════════════════════════
   OPEN MODAL — pure JS, no Bootstrap Modal
══════════════════════════════════════════ */
function openConvertModal(id, quotNo, total){
    cvtQuotationId = id;
    cvtGrandTotal  = total;

    document.getElementById('cvt_quot_no').textContent        = quotNo;
    document.getElementById('cvt_total').textContent          = fmt(total);
    document.getElementById('cvt_paid_amount').value          = total.toFixed(2);
    document.getElementById('cvt_credit_display').textContent = fmt(total);
    document.getElementById('cvt_sale_date').value            = new Date().toISOString().split('T')[0];

    // Reset fields
    ['cvt_cash_amt','cvt_card_amt','cvt_gpay_amt',
     'cvt_card_last4','cvt_card_bank','cvt_card_txn','cvt_card_holder',
     'cvt_upi_txn','cvt_upi_id','cvt_upi_name','cvt_upi_bank'].forEach(function(fid){
        var el = document.getElementById(fid);
        if(el) el.value = '';
    });

    cvtCalcChange();
    cvtSelectPay('cash');

    // Show backdrop + modal
    document.getElementById('cvtBackdrop').style.display = 'block';
    var modal  = document.getElementById('convertModal');
    var dialog = document.getElementById('convertModalDialog');
    modal.style.display  = 'flex';
    document.body.style.overflow = 'hidden';

    // Animate in (double rAF so display:flex is painted first)
    requestAnimationFrame(function(){
        requestAnimationFrame(function(){
            dialog.style.opacity   = '1';
            dialog.style.transform = 'translateY(0)';
        });
    });
}

/* ══════════════════════════════════════════
   CLOSE MODAL
══════════════════════════════════════════ */
function closeConvertModal(){
    var dialog = document.getElementById('convertModalDialog');
    dialog.style.opacity   = '0';
    dialog.style.transform = 'translateY(-24px)';
    setTimeout(function(){
        document.getElementById('convertModal').style.display  = 'none';
        document.getElementById('cvtBackdrop').style.display   = 'none';
        document.body.style.overflow = '';
    }, 280);
}

// ESC key
document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') closeConvertModal();
});

/* ══════════════════════════════════════════
   PAYMENT SELECTOR
══════════════════════════════════════════ */
function cvtSelectPay(type){
    cvtPayType = type;
    document.getElementById('cvt_payment_type').value = type;
    document.querySelectorAll('#convertModal .pay-pill').forEach(function(b){
        b.classList.toggle('active', b.dataset.pay === type);
    });
    ['cash','card','gpay','multiple','credit'].forEach(function(t){
        document.getElementById('cvt_box_' + t).classList.toggle('d-none', t !== type);
    });
    if(type === 'cash')   { document.getElementById('cvt_paid_amount').value = cvtGrandTotal.toFixed(2); cvtCalcChange(); }
    if(type === 'card')   { document.getElementById('cvt_paid_card').value   = cvtGrandTotal.toFixed(2); }
    if(type === 'gpay')   { document.getElementById('cvt_paid_gpay').value   = cvtGrandTotal.toFixed(2); }
    if(type === 'credit') { document.getElementById('cvt_credit_display').textContent = fmt(cvtGrandTotal); }
    if(type === 'multiple') cvtSplitChange();
}

document.getElementById('cvt_paid_amount').addEventListener('input', cvtCalcChange);
function cvtCalcChange(){
    var paid = parseFloat(document.getElementById('cvt_paid_amount').value) || 0;
    document.getElementById('cvt_change').textContent = fmt(Math.max(0, paid - cvtGrandTotal));
}

function cvtSplitChange(){
    var cash = parseFloat(document.getElementById('cvt_cash_amt').value) || 0;
    var card = parseFloat(document.getElementById('cvt_card_amt').value) || 0;
    var gpay = parseFloat(document.getElementById('cvt_gpay_amt').value) || 0;
    var bal  = cvtGrandTotal - cash - card - gpay;
    var balEl = document.getElementById('cvt_split_bal');
    balEl.textContent = fmt(Math.abs(bal));
    balEl.style.color = Math.abs(bal) < 0.01 ? '#34d399' : (bal > 0 ? '#fbbf24' : '#f87171');
}

/* ══════════════════════════════════════════
   CONFIRM CONVERT
══════════════════════════════════════════ */
function confirmConvert(){
    if(!cvtQuotationId) return;
    var saleDate = document.getElementById('cvt_sale_date').value;
    if(!saleDate){ showToast('Please select a sale date','error'); return; }

    var paidAmount=0, cashAmt=0, cardAmt=0, gpayAmt=0;
    if(cvtPayType==='cash')     paidAmount = parseFloat(document.getElementById('cvt_paid_amount').value)||0;
    if(cvtPayType==='card')     paidAmount = parseFloat(document.getElementById('cvt_paid_card').value)||0;
    if(cvtPayType==='gpay')     paidAmount = parseFloat(document.getElementById('cvt_paid_gpay').value)||0;
    if(cvtPayType==='credit')   paidAmount = 0;
    if(cvtPayType==='multiple'){
        cashAmt    = parseFloat(document.getElementById('cvt_cash_amt').value)||0;
        cardAmt    = parseFloat(document.getElementById('cvt_card_amt').value)||0;
        gpayAmt    = parseFloat(document.getElementById('cvt_gpay_amt').value)||0;
        paidAmount = cashAmt + cardAmt + gpayAmt;
        if(Math.abs(paidAmount - cvtGrandTotal) > 1){
            showToast("Split amounts don't match the total!",'error'); return;
        }
    }

    var btn = document.getElementById('cvtConfirmBtn');
    var sp  = document.getElementById('cvtSpinner');
    btn.disabled = true; sp.classList.remove('d-none');

    var payload = {
        sale_date:        saleDate,
        payment_type:     cvtPayType,
        paid_amount:      paidAmount,
        cash_amount:      cvtPayType==='multiple'?cashAmt:(cvtPayType==='cash'?paidAmount:0),
        card_amount:      cvtPayType==='multiple'?cardAmt:(cvtPayType==='card'?paidAmount:0),
        gpay_amount:      cvtPayType==='multiple'?gpayAmt:(cvtPayType==='gpay'?paidAmount:0),
        card_last4:       (document.getElementById('cvt_card_last4')||{}).value||'',
        card_bank:        (document.getElementById('cvt_card_bank')||{}).value||'',
        card_txn_id:      (document.getElementById('cvt_card_txn')||{}).value||'',
        card_holder_name: (document.getElementById('cvt_card_holder')||{}).value||'',
        upi_txn_id:       (document.getElementById('cvt_upi_txn')||{}).value||'',
        upi_id:           (document.getElementById('cvt_upi_id')||{}).value||'',
        upi_payer_name:   (document.getElementById('cvt_upi_name')||{}).value||'',
        upi_bank_ref:     (document.getElementById('cvt_upi_bank')||{}).value||'',
    };

    fetch('/quotations/' + cvtQuotationId + '/convert', {
        method: 'POST',
        headers:{
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN':  document.querySelector('meta[name="csrf-token"]').content,
            'Accept':        'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(function(r){ return r.json().then(function(data){ return {status:r.status,data:data}; }); })
    .then(function(res){
        btn.disabled = false; sp.classList.add('d-none');
        if(res.data.status === 'success'){
            showToast(res.data.message,'success');
            closeConvertModal();
            setTimeout(function(){ window.location.href = res.data.redirect; }, 1500);
        } else {
            showToast(res.data.message || 'Something went wrong!','error');
        }
    })
    .catch(function(){
        btn.disabled=false; sp.classList.add('d-none');
        showToast('Network error!','error');
    });
}
</script>
@endpush