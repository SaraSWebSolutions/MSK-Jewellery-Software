{{-- resources/views/counters/edit.blade.php --}}
@extends('layouts.app')
@section('title', 'Edit Counter')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- PAGE HEADER --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Counter</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('counters.index') }}">Counters</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            <a href="{{ route('counters.show', $counter) }}" class="btn btn-light-brand">
                <i class="feather-eye me-2"></i>View
            </a>
            <a href="{{ route('counters.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

{{-- MAIN CONTENT --}}
<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card stretch stretch-full">
                <div class="card-header py-3 px-4">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-map-pin me-2 text-primary"></i>
                        Counter Information &nbsp;
                        <span class="badge bg-soft-dark text-dark fw-semibold fs-12">{{ strtoupper($counter->counter_code) }}</span>
                    </h6>
                </div>
                <div class="card-body p-4">

                    <form id="editCounterForm" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            {{-- Counter Name --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">
                                    Counter Name <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-map-pin"></i></span>
                                    <input type="text" name="counter_name" id="counter_name"
                                           class="form-control"
                                           value="{{ old('counter_name', $counter->counter_name) }}">
                                </div>
                                <div class="field-error" id="counter_nameError"></div>
                            </div>

                            {{-- Counter Code --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">
                                    Counter Code <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-hash"></i></span>
                                    <input type="text" name="counter_code" id="counter_code"
                                           class="form-control"
                                           value="{{ old('counter_code', $counter->counter_code) }}">
                                </div>
                                <div class="field-error" id="counter_codeError"></div>
                            </div>

                            {{-- Location --}}
                            <div class="col-lg-12">
                                <label class="form-label fw-semibold fs-13">Location</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-navigation"></i></span>
                                    <input type="text" name="location" id="location"
                                           class="form-control"
                                           value="{{ old('location', $counter->location) }}">
                                </div>
                                <div class="field-error" id="locationError"></div>
                            </div>

                            {{-- Incharge Name --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Incharge Name</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-user"></i></span>
                                    <input type="text" name="incharge_name" id="incharge_name"
                                           class="form-control"
                                           value="{{ old('incharge_name', $counter->incharge_name) }}">
                                </div>
                                <div class="field-error" id="incharge_nameError"></div>
                            </div>

                            {{-- Mobile Number --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Mobile Number</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-phone"></i></span>
                                    <input type="text" name="mobile_number" id="mobile_number"
                                           class="form-control"
                                           value="{{ old('mobile_number', $counter->mobile_number) }}">
                                </div>
                                <div class="field-error" id="mobile_numberError"></div>
                            </div>

                            {{-- Sort Order --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">Sort Order</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-list"></i></span>
                                    <input type="number" name="sort_order" id="sort_order"
                                           class="form-control" min="0"
                                           value="{{ old('sort_order', $counter->sort_order) }}">
                                </div>
                                <div class="field-error" id="sort_orderError"></div>
                                <small class="text-muted fs-11 mt-1 d-block">Lower number = shown first</small>
                            </div>

                            {{-- Status --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold fs-13">
                                    Status <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="feather-toggle-right"></i></span>
                                    <select name="status" id="status" class="form-control">
                                        <option value="active"   {{ old('status', $counter->status) === 'active'   ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ old('status', $counter->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                                <div class="field-error" id="statusError"></div>
                            </div>

                        </div>

                        <hr class="my-4">

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('counters.index') }}" class="btn btn-light-brand">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-save me-2" id="btnIcon"></i>
                                <span id="btnText">Update Counter</span>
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

document.getElementById('editCounterForm').addEventListener('submit', function (e) {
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
        counter_name:  f('counter_name'),
        counter_code:  f('counter_code'),
        location:      f('location'),
        incharge_name: f('incharge_name'),
        mobile_number: f('mobile_number'),
        sort_order:    f('sort_order'),
        status:        f('status'),
        _method:       'PUT',
        _token:        document.querySelector('input[name="_token"]').value,
    };

    fetch("{{ route('counters.update', $counter) }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': formData._token, 'Accept': 'application/json' },
        body: JSON.stringify(formData),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Counter';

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
        btnText.textContent = 'Update Counter';
        showToast('Something went wrong.', 'error');
    });
});
</script>
@endpush