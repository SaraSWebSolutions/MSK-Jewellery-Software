@extends('layouts.app')

@section('title', 'Edit User')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit User</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('users.index') }}" class="btn btn-light-brand">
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
                        <h5 class="fw-bold mb-1">Edit User: {{ $user->name }}</h5>
                        <span class="fs-12 text-muted">Update user information and role</span>
                    </div>

                    <form id="editUserForm" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-user"></i></div>
                                    <input type="text" name="name" id="name" class="form-control" value="{{ $user->name }}">
                                </div>
                                <div class="field-error" id="nameError"></div>
                            </div>

                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger"></span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-mail"></i></div>
                                    <input type="email" name="email" id="email" class="form-control" value="{{ $user->email }}">
                                </div>
                                <div class="field-error" id="emailError"></div>
                            </div>

                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Mobile Number</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-phone"></i></div>
                                    <input type="text" name="phone" id="phone" class="form-control" value="{{ $user->phone }}">
                                </div>
                                <div class="field-error" id="phoneError"></div>
                            </div>
                            {{-- Business Location --}}
{{-- <div class="col-lg-6 mb-4">
    <label class="form-label fw-semibold">Business Location</label>
    <div class="input-group">
        <div class="input-group-text"><i class="feather-map-pin"></i></div>
        <select name="business_location_id" id="business_location_id" class="form-control">
            <option value="">-- Select Location --</option>
            @foreach($locations as $location)
                <option value="{{ $location->id }}"
                    {{ $user->business_location_id == $location->id ? 'selected' : '' }}>
                    {{ $location->name }} ({{ $location->code }})
                </option>
            @endforeach
        </select>
    </div>
    <div class="field-error" id="business_location_idError"></div>
</div> --}}

                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Assign Role <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-shield"></i></div>
                                    <select name="role" id="role" class="form-control">
                                        <option value="">-- Select Role --</option>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->name }}"
                                                {{ $user->hasRole($role->name) ? 'selected' : '' }}>
                                                {{ ucfirst($role->name) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field-error" id="roleError"></div>
                            </div>

                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                                    <select name="status" id="status" class="form-control">
                                        <option value="active"   {{ $user->status === 'active'   ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $user->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                                <div class="field-error" id="statusError"></div>
                            </div>

                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">New Password <span class="text-muted fs-11">(leave blank to keep current)</span></label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-lock"></i></div>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter new password">
                                    <span class="input-group-text c-pointer" onclick="togglePass('password', 'eyeIcon1')">
                                        <i class="feather-eye" id="eyeIcon1"></i>
                                    </span>
                                </div>
                                <div class="field-error" id="passwordError"></div>
                            </div>

                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Confirm New Password</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-lock"></i></div>
                                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Confirm new password">
                                    <span class="input-group-text c-pointer" onclick="togglePass('password_confirmation', 'eyeIcon2')">
                                        <i class="feather-eye" id="eyeIcon2"></i>
                                    </span>
                                </div>
                                <div class="field-error" id="password_confirmationError"></div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('users.index') }}" class="btn btn-light-brand">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-save me-2" id="btnIcon"></i>
                                <span id="btnText">Update User</span>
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
    transform: translateX(120%); transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.ajax-toast.show { transform: translateX(0); }
.ajax-toast.toast-success { background: #d1fae5; border-left: 4px solid #10b981; color: #065f46; }
.ajax-toast.toast-error   { background: #fee2e2; border-left: 4px solid #ef4444; color: #991b1b; }
.ajax-toast .toast-close  { margin-left: auto; background: none; border: none; cursor: pointer; font-size: 16px; color: inherit; opacity: 0.6; }
.field-error { font-size: 12px; color: #ef4444; margin-top: 4px; display: none; }
.field-error.show { display: block; }
.form-control.input-error { border-color: #ef4444 !important; }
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

function hideToast() {
    document.getElementById('ajaxToast').classList.remove('show');
}

function togglePass(fieldId, iconId) {
    const input = document.getElementById(fieldId);
    const icon  = document.getElementById(iconId);
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.classList.toggle('feather-eye');
    icon.classList.toggle('feather-eye-off');
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; el.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(el => el.classList.remove('input-error'));
}

function showFieldError(fieldId, errorId, message) {
    document.getElementById(fieldId)?.classList.add('input-error');
    const err = document.getElementById(errorId);
    if (err) { err.textContent = message; err.classList.add('show'); }
}

document.getElementById('editUserForm').addEventListener('submit', function(e) {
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
        name:                  document.getElementById('name').value.trim(),
        email:                 document.getElementById('email').value.trim(),
        phone:                 document.getElementById('phone').value.trim(),
        //  business_location_id:  document.getElementById('business_location_id').value,
        role:                  document.getElementById('role').value,
        status:                document.getElementById('status').value,
        password:              document.getElementById('password').value,
        password_confirmation: document.getElementById('password_confirmation').value,
        _method:               'PUT',
        _token:                document.querySelector('input[name="_token"]').value,
    };

    fetch("{{ route('users.update', $user) }}", {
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
        btnText.textContent = 'Update User';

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
        btnText.textContent = 'Update User';
        showToast('Something went wrong. Please try again.', 'error');
    });
});
</script>
@endpush