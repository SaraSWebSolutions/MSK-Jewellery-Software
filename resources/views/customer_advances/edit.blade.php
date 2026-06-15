@extends('layouts.app')
@section('title', 'Edit Advance — ' . $customerAdvance->voucher_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Advance Voucher</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('customer-advances.index') }}">Advance Vouchers</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('customer-advances.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card stretch stretch-full">
                <div class="card-body">

                    <div class="mb-4">
                        <h5 class="fw-bold mb-1">Edit Advance Voucher</h5>
                        <span class="fs-12 text-muted">Voucher: <strong>{{ $customerAdvance->voucher_no }}</strong></span>
                    </div>

                    <form id="editAdvanceForm" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-user"></i></div>
                                <select name="contact_id" id="contact_id" class="form-control">
                                    <option value="">-- Select Customer --</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ $c->id == $customerAdvance->contact_id ? 'selected' : '' }}>
                                            {{ $c->name }} {{ $c->code ? "({$c->code})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field-error" id="contact_idError"></div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text">₹</div>
                                    <input type="number" name="amount" id="amount" class="form-control"
                                           value="{{ $customerAdvance->amount }}" min="0.01" step="0.01">
                                </div>
                                <div class="field-error" id="amountError"></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="payment_date" class="form-control"
                                       value="{{ $customerAdvance->payment_date->format('Y-m-d') }}">
                                <div class="field-error" id="payment_dateError"></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-credit-card"></i></div>
                                <select name="payment_method" id="payment_method" class="form-control">
                                    @foreach(['cash'=>'Cash','bank_transfer'=>'Bank Transfer','cheque'=>'Cheque','upi'=>'UPI','card'=>'Card','other'=>'Other'] as $val=>$label)
                                        <option value="{{ $val }}" {{ $customerAdvance->payment_method==$val?'selected':'' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field-error" id="payment_methodError"></div>
                        </div>

                        <div id="chequeFields" style="{{ $customerAdvance->payment_method==='cheque'?'display:block':'display:none' }}">
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label fw-semibold">Cheque No</label>
                                    <input type="text" name="cheque_no" id="cheque_no" class="form-control"
                                           value="{{ $customerAdvance->cheque_no }}">
                                    <div class="field-error" id="cheque_noError"></div>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label fw-semibold">Bank Name</label>
                                    <input type="text" name="bank_name" id="bank_name" class="form-control"
                                           value="{{ $customerAdvance->bank_name }}">
                                    <div class="field-error" id="bank_nameError"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Reference / UTR No</label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-hash"></i></div>
                                <input type="text" name="reference_no" id="reference_no" class="form-control"
                                       value="{{ $customerAdvance->reference_no }}">
                            </div>
                            <div class="field-error" id="reference_noError"></div>
                        </div>

                        {{-- <div class="mb-3">
                            <label class="form-label fw-semibold">Business Location</label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-map-pin"></i></div>
                                <select name="business_location_id" id="business_location_id" class="form-control">
                                    <option value="">-- Select Location --</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" {{ $customerAdvance->business_location_id==$loc->id?'selected':'' }}>
                                            {{ $loc->name }} ({{ $loc->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field-error" id="business_location_idError"></div>
                        </div> --}}

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Status</label>
                            <div class="input-group">
                                <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                                <select name="status" id="status" class="form-control">
                                    @foreach(['pending'=>'Pending','partially_used'=>'Partially Used','used'=>'Used','cancelled'=>'Cancelled'] as $val=>$label)
                                        <option value="{{ $val }}" {{ $customerAdvance->status==$val?'selected':'' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" id="notes" class="form-control" rows="3">{{ $customerAdvance->notes }}</textarea>
                        </div>

                        <hr>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('customer-advances.index') }}" class="btn btn-light-brand">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-save me-2" id="btnIcon"></i>
                                <span id="btnText">Update Voucher</span>
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,0.15);transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none;}
.field-error.show{display:block;}
.form-control.input-error{border-color:#ef4444!important;}
</style>
@endpush

@push('scripts')
<script>
let toastTimer=null;
function showToast(msg,type='success'){
    const t=document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent=msg;
    t.className='ajax-toast '+(type==='success'?'toast-success':'toast-error');
    document.getElementById('toastIcon').textContent=type==='success'?'✅':'❌';
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer=setTimeout(()=>t.classList.remove('show'),4000);
}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

function clearErrors(){
    document.querySelectorAll('.field-error').forEach(e=>{e.textContent='';e.classList.remove('show');});
    document.querySelectorAll('.form-control').forEach(e=>e.classList.remove('input-error'));
}
function showFieldError(fId,eId,msg){
    document.getElementById(fId)?.classList.add('input-error');
    const e=document.getElementById(eId);
    if(e){e.textContent=msg;e.classList.add('show');}
}

document.getElementById('payment_method').addEventListener('change',function(){
    document.getElementById('chequeFields').style.display=this.value==='cheque'?'block':'none';
});

document.getElementById('editAdvanceForm').addEventListener('submit',function(e){
    e.preventDefault();
    clearErrors();
    const btn=document.getElementById('submitBtn');
    const spinner=document.getElementById('btnSpinner');
    const icon=document.getElementById('btnIcon');
    const txt=document.getElementById('btnText');
    btn.disabled=true; spinner.classList.remove('d-none'); icon.classList.add('d-none'); txt.textContent='Saving...';

    const payload={
        contact_id:document.getElementById('contact_id').value,
        amount:document.getElementById('amount').value,
        payment_date:document.getElementById('payment_date').value,
        payment_method:document.getElementById('payment_method').value,
        cheque_no:document.getElementById('cheque_no').value,
        bank_name:document.getElementById('bank_name').value,
        reference_no:document.getElementById('reference_no').value,
        business_location_id:document.getElementById('business_location_id').value,
        notes:document.getElementById('notes').value,
        status:document.getElementById('status').value,
        _method:'PUT',
        _token:document.querySelector('meta[name="csrf-token"]').content,
    };

    fetch("{{ route('customer-advances.update', $customerAdvance) }}",{
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':payload._token,'Accept':'application/json'},
        body:JSON.stringify(payload),
    })
    .then(r=>r.json().then(d=>({ok:r.ok,d})))
    .then(({ok,d})=>{
        btn.disabled=false; spinner.classList.add('d-none'); icon.classList.remove('d-none'); txt.textContent='Update Voucher';
        if(d.status==='success'){
            showToast(d.message,'success');
            setTimeout(()=>window.location.href="{{ route('customer-advances.index') }}",1500);
        }else if(d.errors){
            Object.keys(d.errors).forEach(f=>showFieldError(f,f+'Error',d.errors[f][0]));
            showToast('Please fix the errors.','error');
        }else{
            showToast(d.message||'Something went wrong!','error');
        }
    })
    .catch(()=>{
        btn.disabled=false; spinner.classList.add('d-none'); icon.classList.remove('d-none'); txt.textContent='Update Voucher';
        showToast('Something went wrong.','error');
    });
});
</script>
@endpush