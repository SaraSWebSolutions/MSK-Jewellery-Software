@extends('layouts.app')
@section('title', 'Add Daily Rate')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Add Daily Rate</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('daily-rates.index') }}">Daily Rates</a></li>
            <li class="breadcrumb-item">Create</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('daily-rates.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card stretch stretch-full">
                <div class="card-header py-3 px-4">
                    <h6 class="fw-bold mb-0"><i class="feather-trending-up me-2 text-primary"></i>Rate Information</h6>
                </div>
                <div class="card-body p-4">

                    <form id="createRateForm" novalidate>
                        @csrf
                        <div class="row g-3">

                            {{-- Metal --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Metal <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-layers"></i></span>
                                    <select name="metal" id="metal" class="form-control">
                                        <option value="">-- Select Metal --</option>
                                        <option value="gold">Gold</option>
                                        <option value="silver">Silver</option>
                                        <option value="platinum">Platinum</option>
                                        <option value="palladium">Palladium</option>
                                        <option value="diamond">Diamond</option>
                                    </select>
                                </div>
                                <div class="field-error" id="metalError"></div>
                            </div>

                            {{-- Purity --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Purity <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-star"></i></span>
                                    <select name="purity" id="purity" class="form-control">
                                        <option value="">-- Select Purity --</option>
                                        <option value="24K">24K (999)</option>
                                        <option value="22K">22K (916)</option>
                                        <option value="18K">18K (750)</option>
                                        <option value="14K">14K (585)</option>
                                        <option value="80">Silver 80</option>
                                        <option value="999">Silver 999</option>
                                        <option value="925">Silver 925</option>
                                        <option value="950">Platinum 950</option>
                                    </select>
                                </div>
                                <div class="field-error" id="purityError"></div>
                            </div>

                            {{-- Rate --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Rate <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" name="rate" id="rate" class="form-control"
                                           placeholder="e.g. 5850.00" step="0.01" min="0">
                                </div>
                                <div class="field-error" id="rateError"></div>
                            </div>

                            {{-- Rate Per --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Rate Per <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-package"></i></span>
                                    <select name="rate_per" id="rate_per" class="form-control">
                                        <option value="gram">Per Gram</option>
                                        <option value="tola">Per Tola (11.66g)</option>
                                        <option value="ounce">Per Ounce (31.1g)</option>
                                    </select>
                                </div>
                                <div class="field-error" id="rate_perError"></div>
                            </div>

                            {{-- Currency --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Currency <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-credit-card"></i></span>
                                    <select name="currency" id="currency" class="form-control">
                                        <option value="INR">INR (₹)</option>
                                        {{-- <option value="USD">USD ($)</option>
                                        <option value="AED">AED (د.إ)</option>
                                        <option value="GBP">GBP (£)</option>
                                        <option value="EUR">EUR (€)</option> --}}
                                    </select>
                                </div>
                                <div class="field-error" id="currencyError"></div>
                            </div>

                            {{-- Effective Date --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Effective Date <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-calendar"></i></span>
                                    <input type="date" name="effective_date" id="effective_date"
                                           class="form-control" value="{{ date('Y-m-d') }}">
                                </div>
                                <div class="field-error" id="effective_dateError"></div>
                            </div>

                            {{-- Source --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Source</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-radio"></i></span>
                                    <select name="source" id="source" class="form-control">
                                        <option value="">-- Select Source --</option>
                                        <option value="IBJA">IBJA</option>
                                        <option value="MCX">MCX</option>
                                        <option value="RBI">RBI</option>
                                        <option value="Manual">Manual</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="field-error" id="sourceError"></div>
                            </div>

                            {{-- Sort Order --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Sort Order</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-list"></i></span>
                                    <input type="number" name="sort_order" id="sort_order"
                                           class="form-control" placeholder="0" value="0" min="0">
                                </div>
                                <div class="field-error" id="sort_orderError"></div>
                                <small class="text-muted fs-11 mt-1 d-block">Lower number = shown first</small>
                            </div>

                            {{-- Remarks --}}
                            <div class="col-lg-12">
                                <label class="form-label fw-semibold fs-13">Remarks</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-file-text"></i></span>
                                    <textarea name="remarks" id="remarks" class="form-control"
                                              rows="2" placeholder="Optional notes..."></textarea>
                                </div>
                                <div class="field-error" id="remarksError"></div>
                            </div>

                            {{-- Status --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Status <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-toggle-right"></i></span>
                                    <select name="status" id="status" class="form-control">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div class="field-error" id="statusError"></div>
                            </div>

                        </div>

                        <hr class="my-4">

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('daily-rates.index') }}" class="btn btn-light-brand">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-plus me-2" id="btnIcon"></i>
                                <span id="btnText">Add Rate</span>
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
let toastTimer = null;
function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (t === 'success' ? 'toast-success' : 'toast-error');
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; el.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(el => el.classList.remove('input-error'));
}
function showFieldError(fid, eid, msg) {
    document.getElementById(fid)?.classList.add('input-error');
    const e = document.getElementById(eid);
    if (e) { e.textContent = msg; e.classList.add('show'); }
}

document.getElementById('createRateForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    const btn     = document.getElementById('submitBtn');
    const spinner = document.getElementById('btnSpinner');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Saving...';

    const f = n => document.getElementById(n)?.value ?? '';
    const formData = {
        metal:          f('metal'),
        purity:         f('purity'),
        rate:           f('rate'),
        rate_per:       f('rate_per'),
        currency:       f('currency'),
        effective_date: f('effective_date'),
        source:         f('source'),
        remarks:        f('remarks'),
        sort_order:     f('sort_order'),
        status:         f('status'),
        _token:         document.querySelector('input[name="_token"]').value,
    };

    fetch("{{ route('daily-rates.store') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': formData._token, 'Accept': 'application/json' },
        body: JSON.stringify(formData),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Add Rate';

        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = data.redirect, 1500);
        } else if (data.errors) {
            Object.keys(data.errors).forEach(field => showFieldError(field, field + 'Error', data.errors[field][0]));
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Add Rate';
        showToast('Something went wrong.', 'error');
    });
});
</script>
@endpush