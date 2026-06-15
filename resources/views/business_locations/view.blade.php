@extends('layouts.app')

@section('title', 'View Location')

@section('content')

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Location Details</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('business-locations.index') }}">Locations</a></li>
            <li class="breadcrumb-item">View</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            <a href="{{ route('business-locations.edit', $businessLocation) }}" class="btn btn-primary">
                <i class="feather-edit-3 me-2"></i> Edit
            </a>
            <a href="{{ route('business-locations.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="row">

        {{-- Left: Summary Card --}}
        <div class="col-lg-4">
            <div class="card stretch stretch-full">
                <div class="card-body text-center py-5">
                    <div class="avatar-text bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3"
                         style="width:80px;height:80px;border-radius:16px;font-size:32px;">
                        <i class="feather-map-pin"></i>
                    </div>
                    <h5 class="fw-bold mb-1">{{ $businessLocation->name }}</h5>
                    <p class="text-muted mb-2">{{ $businessLocation->email ?? '—' }}</p>
                    <span class="badge bg-soft-info text-info fs-12 mb-2">{{ $businessLocation->code }}</span>
                    <div class="mt-2">
                        @if($businessLocation->is_default)
                            <span class="badge bg-soft-warning text-warning me-1">
                                <i class="feather-star me-1"></i> Default
                            </span>
                        @endif
                        @if($businessLocation->status === 'active')
                            <span class="badge bg-soft-success text-success">Active</span>
                        @else
                            <span class="badge bg-soft-danger text-danger">Inactive</span>
                        @endif
                    </div>
                </div>
                <div class="card-footer text-center py-3">
                    <span class="fs-12 text-muted">
                        <i class="feather-users me-1"></i>
                        {{ $businessLocation->users->count() }} Users Assigned
                    </span>
                </div>
            </div>
        </div>

        {{-- Right: Details --}}
        <div class="col-lg-8">
            <div class="card stretch stretch-full">
                <div class="card-body">
                    <h5 class="fw-bold mb-4">Location Information</h5>

                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Location Name</div>
                        <div class="col-8">{{ $businessLocation->name }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Code</div>
                        <div class="col-8"><span class="badge bg-soft-info text-info">{{ $businessLocation->code }}</span></div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Email</div>
                        <div class="col-8">{{ $businessLocation->email ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Phone</div>
                        <div class="col-8">{{ $businessLocation->phone ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Mobile</div>
                        <div class="col-8">{{ $businessLocation->mobile ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">GSTIN</div>
                        <div class="col-8">{{ $businessLocation->gstin ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Address</div>
                        <div class="col-8">{{ $businessLocation->address ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">City / State</div>
                        <div class="col-8">{{ $businessLocation->city ?? '—' }} / {{ $businessLocation->state ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Pincode</div>
                        <div class="col-8">{{ $businessLocation->pincode ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Country</div>
                        <div class="col-8">{{ $businessLocation->country ?? '—' }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Currency</div>
                        <div class="col-8">{{ $businessLocation->currency }}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-4 text-muted fw-semibold">Created At</div>
                        <div class="col-8">{{ $businessLocation->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@endsection