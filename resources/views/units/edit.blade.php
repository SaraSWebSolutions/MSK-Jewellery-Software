@extends('layouts.app')
@section('title', 'Edit Unit')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Unit</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('units.index') }}">Units</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('units.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card stretch stretch-full">
                <div class="card-body">

                    <div class="mb-4">
                        <h5 class="fw-bold mb-1">Unit Information</h5>
                        <span class="fs-12 text-muted">Update the unit details below</span>
                    </div>

                    <form id="editUnitForm" novalidate>
                        @csrf

                        <div class="row">

                            {{-- Unit Name --}}
                            <div class="col-lg-12 mb-4">
                                <label class="form-label fw-semibold">
                                    Unit Name <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-box"></i></div>
                                    <input type="text" name="unit_name" id="unit_name"
                                           class="form-control"
                                           value="{{ $unit->unit_name }}">
                                </div>
                                <div class="field-error" id="unit_nameError"></div>
                            </div>

                            {{-- Unit Code --}}
                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">
                                    Unit Code <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-hash"></i></div>
                                    <input type="text" name="unit_code" id="unit_code"
                                           class="form-control"
                                           value="{{ $unit->unit_code }}">
                                </div>
                                <div class="field-error" id="unit_codeError"></div>
                            </div>

                            {{-- Unit Type --}}
                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">
                                    Unit Type <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-tag"></i></div>
                                    <select name="unit_type" id="unit_type" class="form-control">
                                        @foreach($unitTypes as $value => $label)
                                            <option value="{{ $value }}"
                                                {{ $unit->unit_type == $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field-error" id="unit_typeError"></div>
                            </div>

                            {{-- Sort Order --}}
                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">Sort Order</label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-sort-desc"></i></div>
                                    <input type="number" name="sort_order" id="sort_order"
                                           class="form-control"
                                           value="{{ $unit->sort_order ?? 0 }}" min="0">
                                </div>
                                <div class="field-error" id="sort_orderError"></div>
                            </div>

                            {{-- Status --}}
                            <div class="col-lg-6 mb-4">
                                <label class="form-label fw-semibold">
                                    Status <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-text"><i class="feather-toggle-right"></i></div>
                                    <select name="status" id="status" class="form-control">
                                        <option value="active" {{ $unit->status == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $unit->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                                <div class="field-error" id="statusError"></div>
                            </div>

                            {{-- Description --}}
                            <div class="col-lg-12 mb-4">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" id="description"
                                          class="form-control"
                                          rows="3">{{ $unit->description }}</textarea>
                                <div class="field-error" id="descriptionError"></div>
                            </div>

                        </div>

                        <hr>

                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('units.index') }}" class="btn btn-light-brand">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-save me-2" id="btnIcon"></i>
                                <span id="btnText">Update Unit</span>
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
    position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;
    border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;
    font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,0.15);
    transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1);
}
.ajax-toast.show { transform:translateX(0); }
.ajax-toast.toast-success { background:#d1fae5;border-left:4px solid #10b981;color:#065f46; }
.ajax-toast.toast-error   { background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b; }
.ajax-toast .toast-close  { margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6; }
.field-error { font-size:12px;color:#ef4444;margin-top:4px;display:none; }
.field-error.show { display:block; }
.form-control.input-error { border-color:#ef4444!important; }
</style>
@endpush

@push('scripts')
<script>
let toastTimer = null;

function showToast(message, type = 'success') {
    const toast = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = message;
    document.getElementById('toastIcon').textContent = type === 'success' ? '✅' : '❌';
    toast.className = 'ajax-toast ' + (type === 'success' ? 'toast-success' : 'toast-error');
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 4000);
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(el => {
        el.textContent = '';
        el.classList.remove('show');
    });
    document.querySelectorAll('.form-control').forEach(el => {
        el.classList.remove('input-error');
    });
}

function showFieldError(fieldId, errorId, message) {
    document.getElementById(fieldId)?.classList.add('input-error');
    const err = document.getElementById(errorId);
    if (err) {
        err.textContent = message;
        err.classList.add('show');
    }
}

document.getElementById('editUnitForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    const btn = document.getElementById('submitBtn');
    const spinner = document.getElementById('btnSpinner');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Updating...';

    const formData = {
        unit_name: document.getElementById('unit_name').value.trim(),
        unit_code: document.getElementById('unit_code').value.trim(),
        unit_type: document.getElementById('unit_type').value,
        sort_order: document.getElementById('sort_order').value,
        status: document.getElementById('status').value,
        description: document.getElementById('description').value.trim(),
        _token: document.querySelector('input[name="_token"]').value,
        _method: 'PUT'
    };

    fetch("{{ route('units.update', $unit->id) }}", {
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
        btnText.textContent = 'Update Unit';

        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = data.redirect, 1500);
        } 
        else if (data.errors) {
            Object.keys(data.errors).forEach(field => {
                showFieldError(field, field + 'Error', data.errors[field][0]);
            });
            showToast('Please fix the errors below.', 'error');
        } 
        else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Unit';
        showToast('Something went wrong.', 'error');
    });
});
</script>
@endpush