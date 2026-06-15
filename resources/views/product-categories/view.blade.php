@extends('layouts.app')
@section('title', 'View Product Category')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Product Category Details</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('product-categories.index') }}">Product Categories</a></li>
            <li class="breadcrumb-item">View</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            @can('edit product-categories')
            <a href="{{ route('product-categories.edit', $productCategory) }}" class="btn btn-primary">
                <i class="feather-edit-3 me-2"></i> Edit
            </a>
            @endcan
            <a href="{{ route('product-categories.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            {{-- Main Info Card --}}
            <div class="card stretch stretch-full mb-4">
                <div class="card-body">

                    {{-- Header with avatar --}}
                    <div class="d-flex align-items-center gap-4 mb-4">
                        @php
                            $avatarColors = [
                                'gold'          => '#f59e0b',
                                'silver'        => '#6b7280',
                                'diamond'       => '#06b6d4',
                                'platinum'      => '#8b5cf6',
                                'loose_diamond' => '#0ea5e9',
                                'loose_stone'   => '#10b981',
                                'other'         => '#3b82f6',
                            ];
                            $color = $avatarColors[$productCategory->metal_type] ?? '#3b82f6';
                        @endphp
                        <div class="d-flex align-items-center justify-content-center text-white fw-bold"
                             style="width:64px;height:64px;border-radius:16px;font-size:26px;flex-shrink:0;background:{{ $color }};">
                            {{ strtoupper(substr($productCategory->category_name, 0, 1)) }}
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1">{{ $productCategory->category_name }}</h4>
                            <div class="d-flex align-items-center gap-2">
                                {{-- Metal badge --}}
                                @php
                                    $metalColors = [
                                        'gold'          => ['bg-soft-warning','text-warning'],
                                        'silver'        => ['bg-soft-secondary','text-secondary'],
                                        'diamond'       => ['bg-soft-info','text-info'],
                                        'platinum'      => ['bg-soft-primary','text-primary'],
                                        'loose_diamond' => ['bg-soft-info','text-info'],
                                        'loose_stone'   => ['bg-soft-success','text-success'],
                                        'other'         => ['bg-soft-dark','text-dark'],
                                    ];
                                    $mc = $metalColors[$productCategory->metal_type] ?? ['bg-soft-dark','text-dark'];
                                @endphp
                                <span class="badge {{ $mc[0] }} {{ $mc[1] }} fs-12 px-3 py-2">
                                    {{ $productCategory->metal_type_label }}
                                </span>
                                {{-- Status badge --}}
                                @if($productCategory->status === 'active')
                                    <span class="badge bg-soft-success text-success fs-12 px-3 py-2">Active</span>
                                @else
                                    <span class="badge bg-soft-danger text-danger fs-12 px-3 py-2">Inactive</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <hr>

                    {{-- Details grid --}}
                    <div class="row">
                        <div class="col-sm-6 mb-4">
                            <p class="fs-12 text-muted mb-1">Category Name</p>
                            <p class="fw-semibold mb-0">{{ $productCategory->category_name }}</p>
                        </div>
                        <div class="col-sm-6 mb-4">
                            <p class="fs-12 text-muted mb-1">Metal Type</p>
                            <p class="fw-semibold mb-0">{{ $productCategory->metal_type_label }}</p>
                        </div>
                        <div class="col-sm-6 mb-4">
                            <p class="fs-12 text-muted mb-1">Sort Order</p>
                            <p class="fw-semibold mb-0">{{ $productCategory->sort_order }}</p>
                        </div>
                        <div class="col-sm-6 mb-4">
                            <p class="fs-12 text-muted mb-1">Status</p>
                            <p class="fw-semibold mb-0 text-capitalize">{{ $productCategory->status }}</p>
                        </div>
                        <div class="col-sm-6 mb-4">
                            <p class="fs-12 text-muted mb-1">Created By</p>
                            <p class="fw-semibold mb-0">{{ $productCategory->createdBy->name ?? '—' }}</p>
                        </div>
                        <div class="col-sm-6 mb-4">
                            <p class="fs-12 text-muted mb-1">Created At</p>
                            <p class="fw-semibold mb-0">{{ $productCategory->created_at->format('d M Y, h:i A') }}</p>
                        </div>
                        <div class="col-sm-6">
                            <p class="fs-12 text-muted mb-1">Last Updated</p>
                            <p class="fw-semibold mb-0">{{ $productCategory->updated_at->format('d M Y, h:i A') }}</p>
                        </div>
                    </div>

                    @if($productCategory->description)
                    <hr>
                    <div>
                        <p class="fs-12 text-muted mb-1">Description</p>
                        <p class="mb-0">{{ $productCategory->description }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Danger Zone --}}
            @can('delete product-categories')
            <div class="card border-0" style="background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.2)!important;">
                <div class="card-body py-3 px-4">
                    <p class="fs-12 text-danger mb-2 fw-semibold"><i class="feather-alert-triangle me-1"></i> Danger Zone</p>
                    <p class="fs-12 text-muted mb-3">Permanently delete this category. This action cannot be undone.</p>
                    <button class="btn btn-sm btn-danger" onclick="deleteCategory({{ $productCategory->id }})">
                        <i class="feather-trash-2 me-2"></i> Delete Category
                    </button>
                </div>
            </div>
            @endcan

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

function deleteCategory(id) {
    if (!confirm('Are you sure you want to delete this category? This cannot be undone.')) return;
    fetch(`/product-categories/${id}`, {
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
            setTimeout(() => window.location.href = "{{ route('product-categories.index') }}", 1500);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(() => showToast('Something went wrong!', 'error'));
}
</script>
@endpush