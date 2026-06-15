{{-- resources/views/sales/returns/show.blade.php --}}
@extends('layouts.app')
@section('title', 'Return — ' . $return->return_no)

@section('content')

@php
    $restockedCount = $return->items->filter(fn($i) => (bool)$i->restock === true)->count();
    // Only show Print Tags if at least one restocked item is still in_stock (not re-sold)
    $printableCount = $return->items->filter(function($i) {
        if (!(bool)$i->restock) return false;
        $si = $i->stockItem;
        return !$si || $si->status !== 'sold';
    })->count();
@endphp

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Return Details</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Sales</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sale-returns.index') }}">Returns</a></li>
            <li class="breadcrumb-item">{{ $return->return_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2 align-items-center flex-wrap">
            {{-- <a href="{{ route('sale-returns.invoice', $return) }}"
               class="btn btn-light-brand" target="_blank">
                <i class="feather-printer me-2"></i> Print
            </a> --}}
            {{-- Print Tags button — only shown if at least one item is still in stock --}}
            @if($printableCount > 0 && $return->status === 'completed')
            <a href="{{ route('sale-returns.tags', $return) }}"
               class="btn btn-warning" target="_blank">
                <i class="feather-tag me-2"></i> Print Tags
                <span class="badge bg-dark ms-1">{{ $restockedCount }}</span>
            </a>
            @endif
            <a href="{{ route('sales.show', $return->sale) }}"
               class="btn btn-light-brand">
                <i class="feather-file-text me-2"></i> Original Sale
            </a>
            <a href="{{ route('sale-returns.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- Error flash (e.g. redirected from tags when all items re-sold) --}}
    @if(session('error'))
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" style="border-radius:10px;">
        <i class="feather-alert-circle fs-18"></i>
        {{ session('error') }}
    </div>
    @endif

    {{-- Status Banner --}}
    @if($return->status === 'cancelled')
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" style="border-radius:10px;">
        <i class="feather-x-circle fs-18"></i>
        <strong>This return has been cancelled.</strong> Stock was re-marked as sold.
    </div>
    @endif

    <div class="row g-4">

        {{-- LEFT COLUMN --}}
        <div class="col-lg-8">

            {{-- Return Header Card --}}
            <div class="card mb-4">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-rotate-ccw me-2 text-danger"></i>
                        Return — <span class="text-danger">{{ $return->return_no }}</span>
                    </h6>
                    @php
                        $sm = match($return->status) {
                            'completed' => ['bg-soft-success','text-success','Completed'],
                            'cancelled' => ['bg-soft-danger','text-danger','Cancelled'],
                            default     => ['bg-soft-secondary','text-secondary','—'],
                        };
                    @endphp
                    <span class="badge {{ $sm[0] }} {{ $sm[1] }} fs-12 px-3 py-2">{{ $sm[2] }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Return No</div>
                            <div class="fw-bold text-danger fs-14">{{ $return->return_no }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Return Date</div>
                            <div class="fw-semibold fs-13">{{ $return->return_date->format('d M Y') }}</div>
                            @if($return->return_time)
                            <div class="fs-11 text-muted">{{ \Carbon\Carbon::parse($return->return_time)->format('h:i A') }}</div>
                            @endif
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Original Invoice</div>
                            <a href="{{ route('sales.show', $return->sale) }}" class="fw-bold text-primary fs-14">
                                {{ $return->sale->invoice_no }}
                            </a>
                            <div class="fs-11 text-muted">{{ $return->sale->sale_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Processed By</div>
                            <div class="fw-semibold fs-13">{{ $return->createdBy->name ?? '—' }}</div>
                        </div>
                    </div>

                    @if($return->reason)
                    <div class="mt-3 rounded p-3" style="background:#fef2f2;border:1px solid #fecaca;">
                        <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Reason for Return</div>
                        <div class="fs-13 text-danger">{{ $return->reason }}</div>
                    </div>
                    @endif

                    @if($return->notes)
                    <div class="mt-2 rounded p-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Notes</div>
                        <div class="fs-13">{{ $return->notes }}</div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Returned Items --}}
            <div class="card mb-4">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-package me-2 text-warning"></i>
                        Returned Items
                        <span class="badge bg-soft-danger text-danger ms-2">{{ $return->items->count() }} pcs</span>
                    </h6>
                    {{-- Quick tag print link inside the items card too --}}
                    @if($printableCount > 0 && $return->status === 'completed')
                    <a href="{{ route('sale-returns.tags', $return) }}" target="_blank"
                       class="btn btn-sm btn-warning">
                        <i class="feather-tag me-1"></i> Print Tags ({{ $restockedCount }})
                    </a>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Tag No</th>
                                    <th>Product</th>
                                    <th>Metal / Purity</th>
                                    <th>Weight</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end">Making</th>
                                    <th class="text-end">Tax</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center">Restocked</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($return->items as $i => $item)
                                <tr>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                    <td>
                                        <span style="background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:6px;padding:2px 9px;font-size:11px;font-weight:700;font-family:monospace;">
                                            {{ $item->tag_no }}
                                        </span>
                                    </td>
                                    <td>
                                       <div class="fw-semibold fs-13">{{ $item->productMaster?->product_name ?? $item->product_name }}</div>
                                        <div class="fs-11 text-muted">{{ $item->product_type }}</div>
                                        @if($item->huid_number)
                                        <div class="fs-10 text-muted">{{ $item->huid_number }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-warning text-warning" style="font-size:10px">{{ $item->metal_type }}</span>
                                        <div class="fs-11 text-muted mt-1">{{ $item->purity }}</div>
                                    </td>
                                    <td>
                                        <div class="fs-12">{{ number_format($item->gross_weight, 3) }}g</div>
                                        <div class="fs-11 text-muted">Net: {{ number_format($item->net_weight, 3) }}g</div>
                                    </td>
                                    <td class="text-end fs-13">₹{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end fs-13">₹{{ number_format($item->making_charge, 2) }}</td>
                                    <td class="text-end fs-12 text-muted">
                                        ₹{{ number_format($item->cgst_amount + $item->sgst_amount, 2) }}
                                    </td>
                                    <td class="text-end fw-bold text-danger">₹{{ number_format($item->total, 2) }}</td>
                                    <td class="text-center">
                                        @if($item->restock)
                                            <span class="badge bg-soft-success text-success">
                                                <i class="feather-check me-1"></i>Yes
                                            </span>
                                        @else
                                            <span class="badge bg-soft-secondary text-secondary">No</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="8" class="text-end fw-bold text-muted fs-12 pe-3">TOTAL REFUND →</td>
                                    <td class="text-end fw-bold text-danger fs-14">
                                        ₹{{ number_format($return->total_refund_amount, 2) }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN --}}
        <div class="col-lg-4">

            {{-- Customer Card --}}
            <div class="card mb-4">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0"><i class="feather-user me-2 text-primary"></i>Customer</h6>
                </div>
                <div class="card-body">
                    @if($return->customer)
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:44px;height:44px;border-radius:50%;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700;color:#3b82f6;flex-shrink:0;">
                            {{ strtoupper(substr($return->customer->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold fs-14">{{ $return->customer->name }}</div>
                            @if($return->customer->phone)
                            <div class="fs-12 text-muted">📱 {{ $return->customer->phone }}</div>
                            @endif
                            @if($return->customer->email)
                            <div class="fs-12 text-muted">✉️ {{ $return->customer->email }}</div>
                            @endif
                        </div>
                    </div>
                    @else
                    <div class="text-center py-2 text-muted">
                        <i class="feather-user-x d-block mb-1" style="font-size:28px;opacity:.3"></i>
                        Walk-in Customer
                    </div>
                    @endif
                </div>
            </div>

            {{-- Refund Summary Card --}}
            <div class="card mb-4" style="background:linear-gradient(135deg,#450a0a 0%,#7f1d1d 100%);border:none;">
                <div class="card-body py-4 text-white">
                    <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3">
                        <i class="feather-credit-card me-1"></i>Refund Summary
                    </p>

                    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid rgba(255,255,255,.1)">
                        <span class="fs-13 opacity-80">Gross Refund</span>
                        <span class="fw-semibold">₹{{ number_format($return->total_refund_amount, 2) }}</span>
                    </div>
                    @if($return->restocking_fee > 0)
                    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid rgba(255,255,255,.1)">
                        <span class="fs-13 opacity-80">Restocking Fee</span>
                        <span class="fw-semibold text-warning">- ₹{{ number_format($return->restocking_fee, 2) }}</span>
                    </div>
                    @endif
                    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid rgba(255,255,255,.1)">
                        <span class="fs-13 opacity-80">GST Refunded</span>
                        <span class="fw-semibold">₹{{ number_format($return->cgst_amount + $return->sgst_amount, 2) }}</span>
                    </div>
                    <div class="mt-3 rounded p-3 text-center"
                         style="background:rgba(16,185,129,0.2);border:2px solid rgba(16,185,129,0.5)">
                        <div class="fs-11 opacity-70 text-uppercase fw-semibold mb-1">Net Refund Amount</div>
                        <div class="fw-bold text-success" style="font-size:32px;line-height:1.1">
                            ₹{{ number_format($return->net_refund_amount, 2) }}
                        </div>
                    </div>

                    {{-- Refund Method --}}
                    <div class="mt-3 rounded p-3" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15)">
                        <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-2">Refund Method</div>
                        @php
                            $refundIcon = match($return->refund_method) {
                                'cash'         => ['💵', 'Cash Refund'],
                                'card'         => ['💳', 'Card Refund'],
                                'gpay'         => ['📱', 'GPay / UPI Refund'],
                                'store_credit' => ['🎫', 'Store Credit'],
                                'exchange'     => ['🔄', 'Exchange'],
                                default        => ['—', ucfirst($return->refund_method)],
                            };
                        @endphp
                        <div class="fw-bold fs-15">{{ $refundIcon[0] }} {{ $refundIcon[1] }}</div>

                        @if($return->refund_method === 'card' && ($return->card_last4 || $return->card_txn_id))
                        <div class="mt-2 fs-12 opacity-70">
                            @if($return->card_last4) <div>Card ending: ****{{ $return->card_last4 }}</div> @endif
                            @if($return->card_txn_id) <div>Txn ID: {{ $return->card_txn_id }}</div> @endif
                        </div>
                        @endif

                        @if($return->refund_method === 'gpay' && ($return->upi_txn_id || $return->upi_id))
                        <div class="mt-2 fs-12 opacity-70">
                            @if($return->upi_txn_id) <div>UPI Txn: {{ $return->upi_txn_id }}</div> @endif
                            @if($return->upi_id) <div>UPI ID: {{ $return->upi_id }}</div> @endif
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Cancel Return --}}
            @if($return->status !== 'cancelled')
            <div class="card border-danger">
                <div class="card-body py-3 text-center">
                    <p class="fs-12 text-muted mb-2">Cancel this return to re-mark stock as sold</p>
                    <button type="button" class="btn btn-outline-danger btn-sm px-4"
                            onclick="cancelReturn({{ $return->id }})">
                        <i class="feather-x-circle me-1"></i> Cancel Return
                    </button>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
window.cancelReturn = function(id) {
    if (!confirm('Cancel this return? Stock will be re-marked as sold.')) return;
    fetch('/sales-returns/' + id, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    }).then(r => r.json()).then(function(data) {
        if (data.status === 'success') {
            alert(data.message);
            location.reload();
        } else {
            alert(data.message || 'Something went wrong!');
        }
    }).catch(() => alert('Network error. Try again.'));
};
</script>
@endpush