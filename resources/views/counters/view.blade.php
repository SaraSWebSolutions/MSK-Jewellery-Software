{{-- resources/views/counters/view.blade.php --}}
@extends('layouts.app')
@section('title', 'View Counter')

@section('content')

{{-- PAGE HEADER --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Counter Details</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('counters.index') }}">Counters</a></li>
            <li class="breadcrumb-item">View</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2">
            @can('edit counters')
            <a href="{{ route('counters.edit', $counter) }}" class="btn btn-primary">
                <i class="feather-edit-3 me-2"></i>Edit
            </a>
            @endcan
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

                {{-- Card Header with avatar --}}
                <div class="card-header py-4 px-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                             style="width:52px;height:52px;border-radius:14px;font-size:22px;background:{{ $counter->avatar_color }};">
                            {{ strtoupper(substr($counter->counter_name, 0, 1)) }}
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">{{ $counter->counter_name }}</h5>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-soft-dark text-dark fw-semibold">{{ strtoupper($counter->counter_code) }}</span>
                                @if($counter->status === 'active')
                                    <span class="badge bg-soft-success text-success">Active</span>
                                @else
                                    <span class="badge bg-soft-danger text-danger">Inactive</span>
                                @endif
                                @if($counter->location)
                                    <span class="text-muted fs-12">
                                        <i class="feather-map-pin me-1"></i>{{ $counter->location }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4" style="width:35%">Counter Name</td>
                                    <td class="fw-semibold fs-13 py-3 px-4">{{ $counter->counter_name }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Counter Code</td>
                                    <td class="py-3 px-4">
                                        <span class="badge bg-soft-dark text-dark fw-semibold">{{ strtoupper($counter->counter_code) }}</span>
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Location</td>
                                    <td class="fw-semibold fs-13 py-3 px-4">
                                        @if($counter->location)
                                            <i class="feather-map-pin me-1 text-primary fs-12"></i>{{ $counter->location }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Incharge Name</td>
                                    <td class="fw-semibold fs-13 py-3 px-4">{{ $counter->incharge_name ?: '—' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Mobile Number</td>
                                    <td class="py-3 px-4">
                                        @if($counter->mobile_number)
                                            <a href="tel:{{ $counter->mobile_number }}" class="fw-semibold fs-13 text-primary">
                                                <i class="feather-phone me-1 fs-12"></i>{{ $counter->mobile_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Sort Order</td>
                                    <td class="py-3 px-4">
                                        <span class="badge bg-soft-secondary text-secondary">{{ $counter->sort_order }}</span>
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Status</td>
                                    <td class="py-3 px-4">
                                        @if($counter->status === 'active')
                                            <span class="badge bg-soft-success text-success">Active</span>
                                        @else
                                            <span class="badge bg-soft-danger text-danger">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Created By</td>
                                    <td class="fw-semibold fs-13 py-3 px-4">{{ $counter->createdBy?->name ?? '—' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Created At</td>
                                    <td class="fw-semibold fs-13 py-3 px-4">{{ $counter->created_at->format('d M Y, h:i A') }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted fw-semibold fs-13 py-3 px-4">Updated At</td>
                                    <td class="fw-semibold fs-13 py-3 px-4">{{ $counter->updated_at->format('d M Y, h:i A') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer py-3 px-4 d-flex gap-2 justify-content-end">
                    @can('edit counters')
                    <a href="{{ route('counters.edit', $counter) }}" class="btn btn-primary btn-sm">
                        <i class="feather-edit-3 me-1"></i>Edit Counter
                    </a>
                    @endcan
                    <a href="{{ route('counters.index') }}" class="btn btn-light-brand btn-sm">
                        <i class="feather-arrow-left me-1"></i>Back to List
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection