@extends('layouts.app')

@section('title', 'Edit Business Location')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Location</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('business-locations.index') }}">Locations</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('business-locations.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row">
        <div class="col-lg-12">
            <div class="card stretch stretch-full">
                <div class="card-body">

                    <div class="mb-4">
                        <h5 class="fw-bold mb-1">Edit: {{ $businessLocation->name }}</h5>
                        <span class="fs-12 text-muted">Update business location information</span>
                    </div>

                    <form id="editLocationForm" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <h6 class="fw-semibold text-muted mb-3 text-uppercase fs-11">
                                <i class="feather-info me-2"></i> Basic Information
                            </h6>
                            <div class="row">
                                <div class="col-lg-6 mb-4">
                                    <label class="form-label fw-semibold">Location Name <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-map-pin"></i></div>
                                        <input type="text" name="name" id="name" class="form-control" value="{{ $businessLocation->name }}">
                                    </div>
                                    <div class="field-error" id="nameError"></div>
                                </div>

                                <div class="col-lg-6 mb-4">
                                    <label class="form-label fw-semibold">Location Code <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-hash"></i></div>
                                        <input type="text" name="code" id="code" class="form-control" value="{{ $businessLocation->code }}">
                                    </div>
                                    <div class="field-error" id="codeError"></div>
                                </div>

                                <div class="col-lg-6 mb-4">
                                    <label class="form-label fw-semibold">Email</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-mail"></i></div>
                                        <input type="email" name="email" id="email" class="form-control" value="{{ $businessLocation->email }}">
                                    </div>
                                    <div class="field-error" id="emailError"></div>
                                </div>

                                <div class="col-lg-6 mb-4">
                                    <label class="form-label fw-semibold">Phone</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-phone"></i></div>
                                        <input type="text" name="phone" id="phone" class="form-control" value="{{ $businessLocation->phone }}">
                                    </div>
                                    <div class="field-error" id="phoneError"></div>
                                </div>

                                <div class="col-lg-6 mb-4">
                                    <label class="form-label fw-semibold">Mobile</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-smartphone"></i></div>
                                        <input type="text" name="mobile" id="mobile" class="form-control" value="{{ $businessLocation->mobile }}">
                                    </div>
                                    <div class="field-error" id="mobileError"></div>
                                </div>

                                <div class="col-lg-6 mb-4">
                                    <label class="form-label fw-semibold">GSTIN</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-file-text"></i></div>
                                        <input type="text" name="gstin" id="gstin" class="form-control" value="{{ $businessLocation->gstin }}">
                                    </div>
                                    <div class="field-error" id="gstinError"></div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <h6 class="fw-semibold text-muted mb-3 text-uppercase fs-11">
                                <i class="feather-map me-2"></i> Address Details
                            </h6>
                            <div class="row">
                                <div class="col-lg-12 mb-4">
                                    <label class="form-label fw-semibold">Address</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-map-pin"></i></div>
                                        <textarea name="address" id="address" class="form-control" rows="2">{{ $businessLocation->address }}</textarea>
                                    </div>
                                    <div class="field-error" id="addressError"></div>
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label class="form-label fw-semibold">City</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-navigation"></i></div>
                                        <input type="text" name="city" id="city" class="form-control" value="{{ $businessLocation->city }}">
                                    </div>
                                    <div class="field-error" id="cityError"></div>
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label class="form-label fw-semibold">State</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-flag"></i></div>
                                        <input type="text" name="state" id="state" class="form-control" value="{{ $businessLocation->state }}">
                                    </div>
                                    <div class="field-error" id="stateError"></div>
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label class="form-label fw-semibold">Pincode</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-tag"></i></div>
                                        <input type="text" name="pincode" id="pincode" class="form-control" value="{{ $businessLocation->pincode }}">
                                    </div>
                                    <div class="field-error" id="pincodeError"></div>
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label class="form-label fw-semibold">Country</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-globe"></i></div>
                                        <input type="text" name="country" id="country" class="form-control" value="{{ $businessLocation->country }}">
                                    </div>
                                    <div class="field-error" id="countryError"></div>
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label class="form-label fw-semibold">Currency</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-dollar-sign"></i></div>
                                        <select name="currency" id="currency" class="form-control">
                                            <option value="INR" {{ $businessLocation->currency === 'INR' ? 'selected' : '' }}>INR - Indian Rupee</option>
                                            <option value="USD" {{ $businessLocation->currency === 'USD' ? 'selected' : '' }}>USD - US Dollar</option>
                                            <option value="EUR" {{ $businessLocation->currency === 'EUR' ? 'selected' : '' }}>EUR - Euro</option>
                                            <option value="GBP" {{ $businessLocation->currency === 'GBP' ? 'selected' : '' }}>GBP - British Pound</option>
                                        </select>
                                    </div>
                                    <div class="field-error" id="currencyError"></div>
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                                        <select name="status" id="status" class="form-control">
                                            <option value="active"   {{ $businessLocation->status === 'active'   ? 'selected' : '' }}>Active</option>
                                            <option value="inactive" {{ $businessLocation->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="field-error" id="statusError"></div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <h6 class="fw-semibold text-muted mb-3 text-uppercase fs-11">
                                <i class="feather-settings me-2"></i> Settings
                            </h6>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1"
                                    {{ $businessLocation->is_default ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="is_default">
                                    Set as Default Location
                                    <span class="fs-12 text-muted d-block">This location will be selected by default across the system</span>
                                </label>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('business-locations.index') }}" class="btn btn-light-brand">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-save me-2" id="btnIcon"></i>
                                <span id="btnText">Update Location</span>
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
.ajax-toast {
    position: fixed; top: 20px; right: 20px; z-index: 9999;
    min-width: 320px; max-width: 400px; border-radius: 12px;
    padding: 14px 18px; display: flex; align-items: center; gap: 10px;
    font-size: 14px; font-weight: 500; box-shadow: 0 8px 32px rgba(0,0,0,0.15);
    transform: translateX(120%); transition: transform 0.4s cubic-bezier(0.34,1.56,0.64,1);
}
.ajax-toast.show { transform: translateX(0); }
.ajax-toast.toast-success { background:#d1fae5; border-left:4px solid #10b981; color:#065f46; }
.ajax-toast.toast-error   { background:#fee2e2; border-left:4px solid #ef4444; color:#991b1b; }
.ajax-toast .toast-close  { margin-left:auto; background:none; border:none; cursor:pointer; font-size:16px; color:inherit; opacity:0.6; }
.field-error { font-size:12px; color:#ef4444; margin-top:4px; display:none; }
.field-error.show { display:block; }
.form-control.input-error { border-color:#ef4444 !important; }
</style>
@endpush

@push('scripts')
<script>
let toastTimer = null;
function showToast(message, type = 'success') {
    const toast  = document.getElementById('ajaxToast');
    const msgEl  = document.getElementById('toastMessage');
    const iconEl = document.getElementById('toastIcon');
    msgEl.textContent = message;
    toast.className   = 'ajax-toast';
    toast.classList.add(type === 'success' ? 'toast-success' : 'toast-error');
    iconEl.textContent = type === 'success' ? '✅' : '❌';
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; el.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(el => el.classList.remove('input-error'));
}
function showFieldError(fieldId, errorId, message) {
    document.getElementById(fieldId)?.classList.add('input-error');
    const err = document.getElementById(errorId);
    if (err) { err.textContent = message; err.classList.add('show'); }
}

document.getElementById('editLocationForm').addEventListener('submit', function(e) {
    e.preventDefault();
    clearErrors();

    const btn     = document.getElementById('submitBtn');
    const spinner = document.getElementById('btnSpinner');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Updating...';

    const formData = {
        name:       document.getElementById('name').value.trim(),
        code:       document.getElementById('code').value.trim(),
        email:      document.getElementById('email').value.trim(),
        phone:      document.getElementById('phone').value.trim(),
        mobile:     document.getElementById('mobile').value.trim(),
        gstin:      document.getElementById('gstin').value.trim(),
        address:    document.getElementById('address').value.trim(),
        city:       document.getElementById('city').value.trim(),
        state:      document.getElementById('state').value.trim(),
        pincode:    document.getElementById('pincode').value.trim(),
        country:    document.getElementById('country').value.trim(),
        currency:   document.getElementById('currency').value,
        status:     document.getElementById('status').value,
        is_default: document.getElementById('is_default').checked ? 1 : 0,
        _method:    'PUT',
        _token:     document.querySelector('input[name="_token"]').value,
    };

    fetch("{{ route('business-locations.update', $businessLocation) }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': formData._token,
            'Accept': 'application/json',
        },
        body: JSON.stringify(formData),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Location';

        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = data.redirect, 1500);
        } else if (data.errors) {
            Object.keys(data.errors).forEach(field => {
                showFieldError(field, field + 'Error', data.errors[field][0]);
            });
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Location';
        showToast('Something went wrong. Please try again.', 'error');
    });
});
</script>
@endpush