@extends('layouts.app')
@section('title', 'View Daily Rate')

@section('content')

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Rate Details</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('daily-rates.index') }}">Daily Rates</a></li>
            <li class="breadcrumb-item">View</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            @can('edit daily-rates')
            <a href="{{ route('daily-rates.edit', $dailyRate) }}" class="btn btn-primary btn-sm">
                <i class="feather-edit-3 me-2"></i>Edit
            </a>
            @endcan
            <a href="{{ route('daily-rates.index') }}" class="btn btn-light-brand btn-sm">
                <i class="feather-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card stretch stretch-full">
                <div class="card-body p-4">

                    {{-- Metal Icon & Header --}}
                    <div class="d-flex align-items-center gap-4 mb-4 pb-4 border-bottom">
                        <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                             style="width:64px;height:64px;border-radius:16px;font-size:28px;flex-shrink:0;
                                    background:{{ $dailyRate->avatar_color }};">
                            {{ $dailyRate->metal_icon }}
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1">{{ ucfirst($dailyRate->metal) }} — {{ $dailyRate->purity }}</h4>
                            <p class="text-muted mb-0 fs-13">
                                Effective: {{ $dailyRate->effective_date->format('d M Y') }}
                                &nbsp;•&nbsp; Source: {{ $dailyRate->source ?: 'N/A' }}
                            </p>
                        </div>
                        <div class="ms-auto">
                            @if($dailyRate->status === 'active')
                                <span class="badge bg-soft-success text-success fs-13 px-3 py-2">Active</span>
                            @else
                                <span class="badge bg-soft-danger text-danger fs-13 px-3 py-2">Inactive</span>
                            @endif
                        </div>
                    </div>

                    {{-- Rate Highlight Box --}}
                    <div class="bg-soft-warning rounded-3 p-4 mb-4 text-center">
                        <p class="text-muted fs-13 mb-1">Current Rate</p>
                        <h2 class="fw-bold text-warning mb-1">
                            {{ $dailyRate->currency }} {{ number_format($dailyRate->rate, 2) }}
                        </h2>
                        <p class="text-muted fs-12 mb-0">per {{ $dailyRate->rate_per }}</p>
                    </div>

                    {{-- Details Grid --}}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Metal</p>
                                <p class="fw-semibold mb-0 fs-14">{{ ucfirst($dailyRate->metal) }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Purity</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->purity }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Currency</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->currency }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Rate Per</p>
                                <p class="fw-semibold mb-0 fs-14 text-capitalize">{{ $dailyRate->rate_per }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Sort Order</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->sort_order }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Added By</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->createdBy?->name ?? '—' }}</p>
                            </div>
                        </div>
                        @if($dailyRate->remarks)
                        <div class="col-md-12">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Remarks</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->remarks }}</p>
                            </div>
                        </div>
                        @endif
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Created At</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <p class="text-muted fs-11 text-uppercase fw-semibold mb-1">Updated At</p>
                                <p class="fw-semibold mb-0 fs-14">{{ $dailyRate->updated_at->format('d M Y, h:i A') }}</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection