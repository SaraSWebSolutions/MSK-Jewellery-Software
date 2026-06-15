{{-- resources/views/product-master/edit.blade.php --}}
@extends('layouts.app')
@section('title', 'Edit Product')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Product</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('product-master.index') }}">Product Master</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            <a href="{{ route('product-master.show', $productMaster) }}" class="btn btn-light-brand btn-sm">
                <i class="feather-eye me-1"></i>View
            </a>
            <a href="{{ route('product-master.index') }}" class="btn btn-light-brand btn-sm">
                <i class="feather-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
@php $p = $productMaster; @endphp
<form id="editProductForm" novalidate>
@csrf
@method('PUT')

<div class="row justify-content-center">
    <div class="col-xl-9 col-lg-10 col-md-12">

        <div class="card">
            <div class="card-body p-4">

                {{-- Section Title --}}
                <div class="mb-4">
                    <h6 class="fw-bold fs-15 mb-1">Product Information</h6>
                    <p class="text-muted fs-13 mb-0">Update the details for this product</p>
                </div>

                <div class="row g-3">

                    {{-- Product Name (full width) --}}
                    <div class="col-md-12">
                        <label class="form-label fw-semibold fs-13 mb-1">
                            Product Name <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-package"></i></span>
                            <input type="text" id="product_name" name="product_name"
                                   class="form-control"
                                   value="{{ old('product_name', $p->product_name) }}">
                        </div>
                        <div class="field-error" id="product_nameError"></div>
                    </div>

                    {{-- Product Code --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-13 mb-1">
                            Product Code <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-hash"></i></span>
                            <input type="text" id="product_code" name="product_code"
                                   class="form-control"
                                   value="{{ old('product_code', $p->product_code) }}">
                        </div>
                        <div class="field-error" id="product_codeError"></div>
                    </div>

                    {{-- HSN Code --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-13 mb-1">HSN Code</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-file-text"></i></span>
                            <input type="text" id="hsn_code" name="hsn_code"
                                   class="form-control"
                                   value="{{ old('hsn_code', $p->hsn_code) }}">
                        </div>
                    </div>

                    {{-- Category --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-13 mb-1">Product Category</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-tag"></i></span>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $p->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->category_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Product Type --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-13 mb-1">Product Type</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-layers"></i></span>
                            <select id="product_type_id" name="product_type_id" class="form-control">
                                <option value="">-- Select Type --</option>
                                @foreach($productTypes as $type)
                                <option value="{{ $type->id }}" {{ old('product_type_id', $p->product_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->type_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Ornament Type --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-13 mb-1">Ornament Type</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-star"></i></span>
                            <input type="text" id="ornament_type" name="ornament_type"
                                   class="form-control"
                                   value="{{ old('ornament_type', $p->ornament_type) }}">
                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold fs-13 mb-1">
                            Status <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-eye"></i></span>
                            <select id="status" name="status" class="form-control">
                                <option value="active"   {{ old('status', $p->status) === 'active'   ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $p->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>

                    {{-- Metal Type --}}
                    {{-- <div class="col-md-4">
                        <label class="form-label fw-semibold fs-13 mb-1">Metal Type</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-circle"></i></span>
                            <select id="metal_type" name="metal_type" class="form-control">
                                <option value="">-- Select --</option>
                                @foreach($metalTypes as $key => $label)
                                <option value="{{ $key }}" {{ old('metal_type', $p->metal_type) === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div> --}}

                    {{-- Purity --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold fs-13 mb-1">Purity / Touch (e.g. 22KT, 18KT, 80)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-award"></i></span>
                            <input type="text" id="purity" name="purity"
                                   class="form-control" placeholder="e.g. 22K, 18K, 925"
                                   value="{{ old('purity', $p->purity) }}">
                        </div>
                    </div>

                    {{-- Metal Color --}}
                    {{-- <div class="col-md-4">
                        <label class="form-label fw-semibold fs-13 mb-1">Metal Color</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="feather-droplet"></i></span>
                            <select id="metal_color" name="metal_color" class="form-control">
                                <option value="">-- Select --</option>
                                @foreach($metalColors as $key => $label)
                                <option value="{{ $key }}" {{ old('metal_color', $p->metal_color) === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div> --}}

                    {{-- Description (full width) --}}
                    <div class="col-md-12">
                        <label class="form-label fw-semibold fs-13 mb-1">Description</label>
                        <textarea id="description" name="description"
                                  class="form-control" rows="3">{{ old('description', $p->description) }}</textarea>
                    </div>

                </div>{{-- end row --}}

                <hr class="my-4">

                {{-- Action Buttons — bottom right --}}
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('product-master.index') }}" class="btn btn-outline-secondary px-4">
                        Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-4" id="submitBtn">
                        <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                        <i class="feather-save me-2" id="btnIcon"></i>
                        <span id="btnText">Update Product</span>
                    </button>
                </div>

            </div>{{-- end card-body --}}
        </div>{{-- end card --}}

    </div>
</div>

</form>
</div>

@endsection

@push('styles')
<style>
/* Toast */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:380px;border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:500;box-shadow:0 6px 24px rgba(0,0,0,0.12);transform:translateX(120%);transition:transform 0.4s cubic-bezier(0.34,1.56,0.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:15px;color:inherit;opacity:.6;}

/* Field errors */
.field-error{font-size:11px;color:#ef4444;margin-top:3px;display:none;}
.field-error.show{display:block;}
.form-control.input-error{border-color:#ef4444!important;background:#fff5f5;}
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
    document.querySelectorAll('.field-error').forEach(e => { e.textContent = ''; e.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(e => e.classList.remove('input-error'));
}
function showFieldError(fid, eid, msg) {
    document.getElementById(fid)?.classList.add('input-error');
    const e = document.getElementById(eid);
    if (e) { e.textContent = msg; e.classList.add('show'); }
}

// Kept for backwards compatibility (used if weight/stone sections are re-enabled)
function calcNetWt() {
    const gross = parseFloat(document.getElementById('gross_wt')?.value) || 0;
    const stone = parseFloat(document.getElementById('stone_wt')?.value) || 0;
    const less  = parseFloat(document.getElementById('less_wt')?.value)  || 0;
    const netEl = document.getElementById('net_wt');
    if (netEl) netEl.value = Math.max(0, gross - stone - less).toFixed(3);
}

document.getElementById('editProductForm').addEventListener('submit', function (e) {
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

    const f = id => document.getElementById(id)?.value ?? '';

    const formData = {
        product_name:         f('product_name'),
        product_code:         f('product_code'),
        hsn_code:             f('hsn_code'),
        category_id:          f('category_id'),
        product_type_id:      f('product_type_id'),
        ornament_type:        f('ornament_type'),
        metal_type:           f('metal_type'),
        purity:               f('purity'),
        metal_color:          f('metal_color'),
        gross_wt:             f('gross_wt'),
        stone_wt:             f('stone_wt'),
        less_wt:              f('less_wt'),
        net_wt:               f('net_wt'),
        wastage_percent:      f('wastage_percent'),
        stone_type:           f('stone_type'),
        stone_weight:         f('stone_weight'),
        stone_quality:        f('stone_quality'),
        making_charge_type:   f('making_charge_type'),
        making_charge_rate:   f('making_charge_rate'),
        mrp:                  f('mrp'),
        selling_price:        f('selling_price'),
        gst_percent:          f('gst_percent'),
        tag_no:               f('tag_no'),
        hallmark_no:          f('hallmark_no'),
        brand:                f('brand'),
        design_no:            f('design_no'),
        gender:               f('gender'),
        size:                 f('size'),
        counter_id:           f('counter_id'),
        description:          f('description'),
        status:               f('status'),
        _method:              'PUT',
        _token:               document.querySelector('input[name="_token"]').value,
    };

    fetch("{{ route('product-master.update', $productMaster) }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': formData._token,
            'Accept':       'application/json',
        },
        body: JSON.stringify(formData),
    })
    .then(res => res.json().then(data => ({ status: res.status, data })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Product';

        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = data.redirect, 1500);
        } else if (data.errors) {
            Object.keys(data.errors).forEach(field =>
                showFieldError(field, field + 'Error', data.errors[field][0])
            );
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = 'Update Product';
        showToast('Something went wrong.', 'error');
    });
});
</script>
@endpush