{{-- resources/views/product-master/view.blade.php --}}
@extends('layouts.app')
@section('title', 'View Product')

@section('content')

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Product Details</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('product-master.index') }}">Product Master</a></li>
            <li class="breadcrumb-item">View</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            @can('edit product-master')
            <a href="{{ route('product-master.edit', $productMaster) }}" class="btn btn-primary btn-sm">
                <i class="feather-edit-3 me-1"></i>Edit
            </a>
            @endcan
            <a href="{{ route('product-master.index') }}" class="btn btn-light-brand btn-sm">
                <i class="feather-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
<div class="row justify-content-center">
<div class="col-xl-9 col-lg-10 col-md-12">

    {{-- ── Hero Card ── --}}
    <div class="card mb-3">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                     style="width:58px;height:58px;border-radius:16px;font-size:24px;background:{{ $productMaster->avatar_color }};">
                    {{ strtoupper(substr($productMaster->product_name, 0, 1)) }}
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-1">{{ $productMaster->product_name }}</h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-soft-dark text-dark fs-12">
                            <i class="feather-hash me-1"></i>{{ strtoupper($productMaster->product_code) }}
                        </span>
                        @if($productMaster->status === 'active')
                            <span class="badge bg-soft-success text-success fs-12">● Active</span>
                        @else
                            <span class="badge bg-soft-danger text-danger fs-12">● Inactive</span>
                        @endif
                        @if($productMaster->category)
                            <span class="badge bg-soft-primary text-primary fs-12">{{ $productMaster->category->category_name }}</span>
                        @endif
                        @if($productMaster->productType)
                            <span class="badge bg-soft-info text-info fs-12">{{ $productMaster->productType->type_name }}</span>
                        @endif
                    </div>
                </div>
                <div class="text-end text-muted fs-12 d-none d-md-block flex-shrink-0">
                    <div><i class="feather-calendar me-1"></i>{{ $productMaster->created_at->format('d M Y') }}</div>
                    @if($productMaster->createdBy)
                    <div class="mt-1"><i class="feather-user me-1"></i>{{ $productMaster->createdBy->name }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── Basic Information ── --}}
    <div class="card mb-3">
        <div class="card-body p-4">
            <div class="mb-3">
                <h6 class="fw-bold fs-15 mb-1">Basic Information</h6>
                <p class="text-muted fs-13 mb-0">Product identity &amp; classification</p>
            </div>
            <div class="row g-0">

                <div class="col-md-6">
                    <div class="vd-row border-bottom border-end-md">
                        <span class="vd-label"><i class="feather-file-text me-2 text-muted"></i>HSN Code</span>
                        <span class="vd-value">{{ $productMaster->hsn_code ?: '—' }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="vd-row border-bottom">
                        <span class="vd-label"><i class="feather-star me-2 text-muted"></i>Ornament Type</span>
                        <span class="vd-value">{{ $productMaster->ornament_type ?: '—' }}</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="vd-row border-end-md">
                        <span class="vd-label"><i class="feather-tag me-2 text-muted"></i>Category</span>
                        <span class="vd-value">
                            @if($productMaster->category)
                                <span class="badge bg-soft-primary text-primary">{{ $productMaster->category->category_name }}</span>
                            @else —
                            @endif
                        </span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="vd-row">
                        <span class="vd-label"><i class="feather-layers me-2 text-muted"></i>Product Type</span>
                        <span class="vd-value">
                            @if($productMaster->productType)
                                <span class="badge bg-soft-info text-info">{{ $productMaster->productType->type_name }}</span>
                            @else —
                            @endif
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ── Metal Details ── --}}
    <div class="card mb-3">
        <div class="card-body p-4">
            <div class="mb-3">
                <h6 class="fw-bold fs-15 mb-1">Metal Details</h6>
                <p class="text-muted fs-13 mb-0">Metal composition &amp; purity</p>
            </div>
            <div class="row g-0">

                <div class="col-md-4">
                    <div class="vd-row border-end-md">
                        <span class="vd-label"><i class="feather-circle me-2 text-muted"></i>Metal Type</span>
                        <span class="vd-value">{{ $productMaster->metal_type ? ucfirst($productMaster->metal_type) : '—' }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vd-row border-end-md">
                        <span class="vd-label"><i class="feather-award me-2 text-muted"></i>Purity</span>
                        <span class="vd-value">{{ $productMaster->purity ?: '—' }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vd-row">
                        <span class="vd-label"><i class="feather-droplet me-2 text-muted"></i>Metal Color</span>
                        <span class="vd-value">{{ $productMaster->metal_color ? ucfirst($productMaster->metal_color) : '—' }}</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ── Description ── --}}
    @if($productMaster->description)
    <div class="card mb-3">
        <div class="card-body p-4">
            <div class="mb-2">
                <h6 class="fw-bold fs-15 mb-1">Description</h6>
            </div>
            <p class="text-muted mb-0 fs-13 lh-base">{{ $productMaster->description }}</p>
        </div>
    </div>
    @endif

    {{-- ── Audit Info ── --}}
    <div class="card mb-3">
        <div class="card-body p-4">
            <div class="mb-3">
                <h6 class="fw-bold fs-15 mb-1">Audit Info</h6>
            </div>
            <div class="row g-0">
                <div class="col-md-4">
                    <div class="vd-row border-end-md">
                        <span class="vd-label"><i class="feather-user me-2 text-muted"></i>Created By</span>
                        <span class="vd-value">{{ $productMaster->createdBy?->name ?? '—' }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vd-row border-end-md">
                        <span class="vd-label"><i class="feather-calendar me-2 text-muted"></i>Created At</span>
                        <span class="vd-value">{{ $productMaster->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vd-row">
                        <span class="vd-label"><i class="feather-refresh-cw me-2 text-muted"></i>Updated At</span>
                        <span class="vd-value">{{ $productMaster->updated_at->format('d M Y, h:i A') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>
</div>

@endsection

@push('styles')
<style>
.vd-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 11px 16px;
    gap: 12px;
}
.vd-label {
    font-size: 12.5px;
    color: #6b7280;
    font-weight: 500;
    display: flex;
    align-items: center;
    flex-shrink: 0;
}
.vd-value {
    font-size: 13px;
    font-weight: 600;
    color: #2d2d44;
    text-align: right;
}
@media (min-width: 768px) {
    .border-end-md { border-right: 1px solid #dee2e6 !important; }
}
</style>
@endpush