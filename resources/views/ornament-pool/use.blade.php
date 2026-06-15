{{-- resources/views/ornament-pool/use.blade.php --}}
@extends('layouts.app')
@section('title', 'Use ' . ucfirst($pool->metal_type) . ' Ornament Pool')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Use Ornament Pool — {{ ucfirst($pool->metal_type) }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('ornament-pool.index') }}">Ornament Pool</a></li>
            <li class="breadcrumb-item">Use</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('ornament-pool.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            {{-- Pool Status Card --}}
            @php $color = $pool->color; @endphp
            <div class="card mb-4" style="border-left:4px solid {{ $color }};background:{{ $color }}08">
                <div class="card-body py-3">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="fs-11 text-muted text-uppercase fw-semibold">Metal</div>
                            <div class="fw-bold fs-16" style="color:{{ $color }}">
                                {{ ucfirst($pool->metal_type) }}
                                @if($pool->purity)
                                <span class="fs-12">({{ $pool->purity }})</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="fs-11 text-muted text-uppercase fw-semibold">Total in Pool</div>
                            <div class="fw-bold fs-16 text-primary">{{ number_format($pool->total_weight,3) }}g</div>
                        </div>
                        <div class="col-4">
                            <div class="fs-11 text-muted text-uppercase fw-semibold">Available Now</div>
                            <div class="fw-bold text-success" style="font-size:24px;line-height:1.1">
                                {{ number_format($pool->available_weight,3) }}g
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Use Form --}}
            <div class="card stretch stretch-full">
                <div class="card-header py-3"
                     style="background:linear-gradient(135deg,#1a3558,#25527e);border:none">
                    <h6 class="fw-bold mb-0 text-white">
                        <i class="feather-shopping-bag me-2 text-warning"></i>
                        Create New Purchase from Ornament Pool
                    </h6>
                </div>
                <div class="card-body">

                    <div class="alert mb-4" style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 16px">
                        <div class="d-flex align-items-start gap-2">
                            <i class="feather-info mt-1 text-warning"></i>
                            <div class="fs-12">
                                This will create a new <strong>Bulk Purchase</strong> using the weight
                                you select from this ornament pool. After saving, you will be taken
                                directly to the <strong>Split page</strong> to tag items.
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">

                        <div class="col-md-12">
                            <label class="form-label fw-semibold">
                                Supplier <span class="text-danger">*</span>
                            </label>
                            <select id="contact_id" class="form-select">
                                <option value="">-- Select Supplier --</option>
                                @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">
                                    {{ $s->name }}
                                    @if($s->phone)({{ $s->phone }})@endif
                                </option>
                                @endforeach
                            </select>
                            <div class="field-error" id="contact_idError"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">
                                Weight to Use (g) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" id="weight_used" class="form-control fw-bold"
                                       style="font-size:18px;height:48px"
                                       step="0.001" min="0.001"
                                       max="{{ $pool->available_weight }}"
                                       placeholder="0.000"
                                       oninput="calcEstimate()">
                                <span class="input-group-text fw-bold">g</span>
                            </div>
                            <div class="fs-11 text-muted mt-1">
                                Max available: <strong class="text-success">{{ number_format($pool->available_weight,3) }}g</strong>
                            </div>
                            <div class="field-error" id="weight_usedError"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">
                                Rate per gram (₹) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">₹</span>
                                <input type="number" id="rate_per_gram" class="form-control fw-bold"
                                       style="font-size:18px;height:48px"
                                       step="0.01" min="0.01"
                                       placeholder="0.00"
                                       oninput="calcEstimate()">
                                <span class="input-group-text text-muted" style="font-size:11px">/g</span>
                            </div>
                            <div class="fs-11 text-muted mt-1">Enter today's market rate</div>
                            <div class="field-error" id="rate_per_gramError"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" id="usage_date" class="form-control"
                                   style="height:48px" value="{{ date('Y-m-d') }}">
                            <div class="field-error" id="usage_dateError"></div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Notes (optional)</label>
                            <input type="text" id="notes" class="form-control"
                                   placeholder="Any notes about this usage...">
                        </div>

                    </div>

                    {{-- Live Estimate --}}
                    <div id="estimateBox" class="d-none mt-4 rounded p-3"
                         style="background:linear-gradient(135deg,#1a3558,#25527e)">
                        <div class="row text-white text-center">
                            <div class="col-4">
                                <div class="fs-11 opacity-60 text-uppercase mb-1">Metal Value</div>
                                <div class="fw-bold fs-16" id="est_metal">₹0.00</div>
                            </div>
                            <div class="col-4">
                                <div class="fs-11 opacity-60 text-uppercase mb-1">GST (3%)</div>
                                <div class="fw-bold fs-16 text-warning" id="est_gst">₹0.00</div>
                            </div>
                            <div class="col-4">
                                <div class="fs-11 opacity-60 text-uppercase mb-1">Total Estimate</div>
                                <div class="fw-bold text-success" style="font-size:22px" id="est_total">₹0.00</div>
                            </div>
                        </div>
                        <div class="text-center mt-2">
                            <span class="fs-11 opacity-60 text-white">
                                After saving → you will be taken to the Split page to tag products
                            </span>
                        </div>
                    </div>

                </div>

                <div class="card-footer d-flex gap-2 justify-content-end">
                    <a href="{{ route('ornament-pool.index') }}" class="btn btn-light-brand">Cancel</a>
                    <button type="button" class="btn btn-success fw-bold px-5"
                            id="submitBtn" onclick="submitUse()"
                            style="height:48px;font-size:16px">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                        <i class="feather-arrow-right-circle me-2" id="btnIcon"></i>
                        <span id="btnText">Create Purchase & Go to Split</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none}
.field-error.show{display:block}
.form-control.input-error,.form-select.input-error{border-color:#ef4444!important}
</style>
@endpush

@push('scripts')
<script>
let toastTimer = null;

function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 5000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function fmt(n) {
    return '₹' + parseFloat(n || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });
}

function calcEstimate() {
    const wt   = parseFloat(document.getElementById('weight_used').value) || 0;
    const rate = parseFloat(document.getElementById('rate_per_gram').value) || 0;
    if (wt <= 0 || rate <= 0) {
        document.getElementById('estimateBox').classList.add('d-none');
        return;
    }
    const metal = wt * rate;
    const gst   = metal * 0.03;
    const total = metal + gst;
    document.getElementById('est_metal').textContent = fmt(metal);
    document.getElementById('est_gst').textContent   = fmt(gst);
    document.getElementById('est_total').textContent = fmt(total);
    document.getElementById('estimateBox').classList.remove('d-none');
}

function submitUse() {
    // Clear errors
    document.querySelectorAll('.field-error').forEach(el => {
        el.textContent = ''; el.classList.remove('show');
    });
    document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

    const contactId   = document.getElementById('contact_id').value;
    const weightUsed  = document.getElementById('weight_used').value;
    const rate        = document.getElementById('rate_per_gram').value;
    const usageDate   = document.getElementById('usage_date').value;
    const notes       = document.getElementById('notes').value.trim();
    const maxWeight   = {{ $pool->available_weight }};

    let valid = true;

    if (!contactId) {
        document.getElementById('contact_id').classList.add('input-error');
        const e = document.getElementById('contact_idError');
        e.textContent = 'Please select a supplier.'; e.classList.add('show');
        valid = false;
    }
    if (!weightUsed || parseFloat(weightUsed) <= 0) {
        document.getElementById('weight_used').classList.add('input-error');
        const e = document.getElementById('weight_usedError');
        e.textContent = 'Enter weight to use.'; e.classList.add('show');
        valid = false;
    }
    if (parseFloat(weightUsed) > maxWeight + 0.0005) {
        document.getElementById('weight_used').classList.add('input-error');
        const e = document.getElementById('weight_usedError');
        e.textContent = `Max available is ${maxWeight.toFixed(3)}g.`; e.classList.add('show');
        valid = false;
    }
    if (!rate || parseFloat(rate) <= 0) {
        document.getElementById('rate_per_gram').classList.add('input-error');
        const e = document.getElementById('rate_per_gramError');
        e.textContent = 'Enter rate per gram.'; e.classList.add('show');
        valid = false;
    }
    if (!usageDate) {
        document.getElementById('usage_date').classList.add('input-error');
        const e = document.getElementById('usage_dateError');
        e.textContent = 'Select date.'; e.classList.add('show');
        valid = false;
    }

    if (!valid) return;

    const btn     = document.getElementById('submitBtn');
    const spinner = document.getElementById('btnSpinner');
    const btnIcon = document.getElementById('btnIcon');
    const btnText = document.getElementById('btnText');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Creating Purchase...';

    fetch("{{ route('ornament-pool.use.store', $pool) }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
        body: JSON.stringify({
            contact_id:    contactId,
            weight_used:   weightUsed,
            rate_per_gram: rate,
            usage_date:    usageDate,
            notes,
        }),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ data }) => {
        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = data.redirect, 1200);
        } else {
            btn.disabled = false;
            spinner.classList.add('d-none');
            btnIcon.classList.remove('d-none');
            btnText.textContent = 'Create Purchase & Go to Split';
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Create Purchase & Go to Split';
        showToast('Network error. Try again.', 'error');
    });
}
</script>
@endpush