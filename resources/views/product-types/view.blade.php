{{-- resources/views/product-types/view.blade.php --}}
@extends('layouts.app')
@section('title', 'View Product Type')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">View Product Type</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('product-types.index') }}">Product Types</a></li>
            <li class="breadcrumb-item">View</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            @can('edit product-types')
            <a href="{{ route('product-types.edit', $productType) }}" class="btn btn-primary">
                <i class="feather-edit-3 me-2"></i> Edit
            </a>
            @endcan
            <a href="{{ route('product-types.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card stretch stretch-full">
                <div class="card-body">

                    {{-- Header with Avatar --}}
                    <div class="d-flex align-items-center gap-4 mb-4 pb-4 border-bottom">
                        <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                             style="width:60px;height:60px;border-radius:16px;font-size:24px;flex-shrink:0;
                                    background:{{ match($productType->category?->metal_type ?? 'other') {
                                        'gold'     => '#f59e0b',
                                        'silver'   => '#6b7280',
                                        'diamond'  => '#06b6d4',
                                        'platinum' => '#8b5cf6',
                                        default    => '#10b981'
                                    } }};">
                            {{ strtoupper(substr($productType->type_name, 0, 1)) }}
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1">{{ $productType->type_name }}</h4>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-soft-dark text-dark fw-semibold">{{ strtoupper($productType->type_code) }}</span>
                                @if($productType->status === 'active')
                                    <span class="badge bg-soft-success text-success">Active</span>
                                @else
                                    <span class="badge bg-soft-danger text-danger">Inactive</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Details Grid --}}
                    <div class="row g-4">

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Type Name</p>
                                <p class="fw-semibold mb-0">{{ $productType->type_name }}</p>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Type Code</p>
                                <p class="fw-semibold mb-0">{{ strtoupper($productType->type_code) }}</p>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Product Category</p>
                                <p class="fw-semibold mb-0">
                                    @if($productType->category)
                                        <span class="badge bg-soft-primary text-primary">{{ $productType->category->category_name }}</span>
                                    @else
                                        <span class="text-muted">Not assigned</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Sort Order</p>
                                <p class="fw-semibold mb-0">{{ $productType->sort_order }}</p>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Status</p>
                                <p class="fw-semibold mb-0">
                                    @if($productType->status === 'active')
                                        <span class="badge bg-soft-success text-success">Active</span>
                                    @else
                                        <span class="badge bg-soft-danger text-danger">Inactive</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Created By</p>
                                <p class="fw-semibold mb-0">{{ $productType->createdBy?->name ?? '—' }}</p>
                            </div>
                        </div>

                        @if($productType->description)
                        <div class="col-lg-12">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Description</p>
                                <p class="mb-0">{{ $productType->description }}</p>
                            </div>
                        </div>
                        @endif

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Created At</p>
                                <p class="fw-semibold mb-0">{{ $productType->created_at?->format('d M Y, h:i A') ?? '—' }}</p>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="p-3 rounded bg-soft-light border">
                                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Last Updated</p>
                                <p class="fw-semibold mb-0">{{ $productType->updated_at?->format('d M Y, h:i A') ?? '—' }}</p>
                            </div>
                        </div>

                    </div>

                    <hr class="mt-4">

                    <div class="d-flex gap-2 justify-content-end">
                        @can('delete product-types')
                        <button type="button" class="btn btn-danger" onclick="deleteType({{ $productType->id }})">
                            <i class="feather-trash-2 me-2"></i> Delete
                        </button>
                        @endcan
                        @can('edit product-types')
                        <a href="{{ route('product-types.edit', $productType) }}" class="btn btn-primary">
                            <i class="feather-edit-3 me-2"></i> Edit
                        </a>
                        @endcan
                    </div>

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
.bg-soft-light { background:#f8f9fa; }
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
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function deleteType(id) {
    if (!confirm('Are you sure you want to delete this product type?')) return;
    fetch(`/product-types/${id}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = "{{ route('product-types.index') }}", 1500);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}
</script>
@endpush