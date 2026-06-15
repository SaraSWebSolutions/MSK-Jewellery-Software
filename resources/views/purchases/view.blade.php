{{-- resources/views/purchases/view.blade.php --}}
@extends('layouts.app')
@section('title', 'Purchase — ' . $purchase->purchase_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">{{ $purchase->purchase_no }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Purchases</a></li>
            <li class="breadcrumb-item">{{ $purchase->purchase_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            @php $hasRemaining = $purchase->items->where('remaining_weight','>',0)->count() > 0; @endphp
            @if($hasRemaining)
            <a href="{{ route('purchases.split.create', $purchase) }}" class="btn btn-info">
                <i class="feather-scissors me-2"></i> Split by Product
            </a>
            @endif
            <a href="{{ route('purchases.edit', $purchase) }}" class="btn btn-primary">
                <i class="feather-edit-3 me-2"></i> Edit
            </a>
            <a href="{{ route('purchases.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    @php
        $totalGross     = $purchase->items->sum('gross_weight');
        $totalRemaining = $purchase->items->sum('remaining_weight');
        $totalSplit     = $totalGross - $totalRemaining;
        $pct            = $totalGross > 0 ? ($totalSplit / $totalGross) * 100 : 0;
        $statusMap = [
            'pending'         => ['bg-soft-warning',  'text-warning',  'Pending'],
            'partially_split' => ['bg-soft-info',     'text-info',     'Partially Split'],
            'fully_split'     => ['bg-soft-success',  'text-success',  'Fully Split'],
        ];
        $sm = $statusMap[$purchase->status] ?? ['bg-soft-secondary','text-secondary','—'];
    @endphp

    {{-- ── Top Summary Cards ── --}}
    <div class="row mb-4">
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Gross Weight</p>
                <h4 class="fw-bold mb-1">{{ number_format($totalGross, 3) }} <small class="fs-12 text-muted">g</small></h4>
                <span class="badge bg-soft-secondary text-secondary fs-11">
                    {{ $purchase->items->count() }} Metal Line{{ $purchase->items->count() !== 1 ? 's' : '' }}
                </span>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Split Weight</p>
                <h4 class="fw-bold mb-1 text-info">{{ number_format($totalSplit, 3) }} <small class="fs-12 text-muted">g</small></h4>
                @php $totalSplitCount = $purchase->items->sum(fn($i) => $i->splits->count()); @endphp
                <span class="badge bg-soft-info text-info fs-11">{{ $totalSplitCount }} Products</span>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Remaining</p>
                <h4 class="fw-bold mb-1 {{ $totalRemaining > 0 ? 'text-warning' : 'text-success' }}">
                    {{ number_format($totalRemaining, 3) }} <small class="fs-12 text-muted">g</small>
                </h4>
                <div class="progress mt-2" style="height:5px;border-radius:4px;">
                    <div class="progress-bar bg-info" style="width:{{ min(100,$pct) }}%"></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Grand Total</p>
                <h4 class="fw-bold mb-1 text-success">₹{{ number_format($purchase->grand_total, 2) }}</h4>
                <span class="badge {{ $sm[0] }} {{ $sm[1] }} fs-11">{{ $sm[2] }}</span>
            </div>
        </div>
    </div>

    <div class="row">

        {{-- ── LEFT: Purchase Info + Metal Lines + Tax Breakdown ── --}}
        <div class="col-lg-4 mb-4">

            <div class="card stretch stretch-full mb-4">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0"><i class="feather-file-text me-2 text-primary"></i>Purchase Info</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted fs-12 ps-3" style="width:45%">Purchase No</td><td class="fw-semibold pe-3">{{ $purchase->purchase_no }}</td></tr>
                        <tr><td class="text-muted fs-12 ps-3">Supplier</td><td class="fw-semibold pe-3">{{ $purchase->supplier->name ?? '—' }}</td></tr>
                        <tr><td class="text-muted fs-12 ps-3">GSTIN</td><td class="pe-3 fs-12">{{ $purchase->supplier->gstin ?? '—' }}</td></tr>
                        <tr><td class="text-muted fs-12 ps-3">Date</td><td class="pe-3">{{ $purchase->purchase_date->format('d M Y') }}</td></tr>
                        <tr><td class="text-muted fs-12 ps-3">Invoice No</td><td class="pe-3">{{ $purchase->invoice_no ?: '—' }}</td></tr>
                        <tr><td class="text-muted fs-12 ps-3">Reference No</td><td class="pe-3">{{ $purchase->reference_no ?: '—' }}</td></tr>
                        <tr><td class="text-muted fs-12 ps-3">Created By</td><td class="pe-3">{{ $purchase->createdBy->name ?? '—' }}</td></tr>
                        @if($purchase->notes)
                        <tr><td class="text-muted fs-12 ps-3">Notes</td><td class="pe-3 fs-12">{{ $purchase->notes }}</td></tr>
                        @endif
                    </table>
                </div>
            </div>

            <div class="card stretch stretch-full mb-4">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0"><i class="feather-layers me-2 text-warning"></i>Metal Lines</h6>
                </div>
                <div class="card-body p-0">
                    @foreach($purchase->items as $idx => $item)
                    @php
                        $itemSplit = $item->gross_weight - $item->remaining_weight;
                        $itemPct   = $item->gross_weight > 0 ? ($itemSplit / $item->gross_weight) * 100 : 0;
                        $mc = ['gold'=>'#f59e0b','silver'=>'#6b7280','platinum'=>'#8b5cf6','diamond'=>'#06b6d4'][$item->metal_type] ?? '#10b981';
                    @endphp
                    <div class="px-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="fw-bold fs-13" style="color:{{ $mc }}">{{ ucfirst($item->metal_type) }} {{ $item->purity }}</span>
                            <span class="badge bg-soft-primary text-primary fs-11">Line {{ $idx + 1 }}</span>
                        </div>
                        <div class="row g-0 text-center mb-1">
                            <div class="col-4"><div class="fs-10 text-muted">Gross</div><div class="fw-bold fs-12">{{ number_format($item->gross_weight, 3) }}g</div></div>
                            <div class="col-4"><div class="fs-10 text-muted">Split</div><div class="fw-bold fs-12 text-info">{{ number_format($itemSplit, 3) }}g</div></div>
                            <div class="col-4"><div class="fs-10 text-muted">Remaining</div><div class="fw-bold fs-12 {{ $item->remaining_weight > 0 ? 'text-warning' : 'text-success' }}">{{ number_format($item->remaining_weight, 3) }}g</div></div>
                        </div>
                        <div class="progress mb-1" style="height:4px;border-radius:4px;background:#e2e8f0">
                            <div class="progress-bar" style="width:{{ min(100,$itemPct) }}%;background:{{ $mc }}"></div>
                        </div>
                        <div class="d-flex justify-content-between fs-11 text-muted">
                            <span>₹{{ number_format($item->rate_per_gram, 2) }}/g</span>
                            <span class="fw-bold text-success">₹{{ number_format($item->total_amount, 2) }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- <div class="card stretch stretch-full">
                <div class="card-header py-3">
                    <h6 class="fw-bold mb-0"><i class="feather-percent me-2 text-info"></i>Tax Breakdown</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-borderless mb-0">
                        @foreach($purchase->items as $idx => $item)
                        <tr class="{{ $idx > 0 ? 'border-top' : '' }}">
                            <td colspan="2" class="ps-3 py-1">
                                <span class="fs-11 fw-bold text-muted text-uppercase">Line {{ $idx+1 }}: {{ ucfirst($item->metal_type) }} {{ $item->purity }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted fs-12 ps-3" style="width:58%">{{ number_format($item->gross_weight,3) }}g × ₹{{ number_format($item->rate_per_gram,2) }}</td>
                            <td class="pe-3">₹{{ number_format($item->taxable_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted fs-12 ps-3">CGST {{ $item->cgst_rate }}% + SGST {{ $item->sgst_rate }}%</td>
                            <td class="pe-3 text-danger">₹{{ number_format($item->cgst_amount + $item->sgst_amount, 2) }}</td>
                        </tr>
                        @if($item->huid_charges > 0)
                        <tr>
                            <td class="text-muted fs-12 ps-3">HUID + GST</td>
                            <td class="pe-3 text-danger">₹{{ number_format($item->huid_charges + $item->huid_cgst_amount + $item->huid_sgst_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="text-muted fs-12 ps-3 fw-semibold">Line Total</td>
                            <td class="pe-3 fw-bold text-success">₹{{ number_format($item->total_amount, 2) }}</td>
                        </tr>
                        @endforeach
                        <tr class="border-top" style="background:#f8fafc">
                            <td class="ps-3 py-2 fw-bold fs-14">Grand Total</td>
                            <td class="pe-3 py-2 fw-bold fs-16 text-success">₹{{ number_format($purchase->grand_total, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div> --}}

        </div>

        {{-- ── RIGHT: Split History Per Metal Line ── --}}
        <div class="col-lg-8 mb-4">

            @foreach($purchase->items as $idx => $item)
            @php
                $mc = ['gold'=>'#f59e0b','silver'=>'#6b7280','platinum'=>'#8b5cf6','diamond'=>'#06b6d4'][$item->metal_type] ?? '#10b981';
            @endphp
            <div class="card stretch stretch-full mb-4">
                <div class="card-header d-flex align-items-center justify-content-between py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="feather-layers me-2" style="color:{{ $mc }}"></i>
                        Line {{ $idx+1 }}: {{ ucfirst($item->metal_type) }} {{ $item->purity }}
                        <span class="badge bg-soft-info text-info ms-1">{{ $item->splits->count() }} splits</span>
                        @if($item->remaining_weight > 0)
                        <span class="badge bg-soft-warning text-warning ms-1 fs-10">{{ number_format($item->remaining_weight,3) }}g remaining</span>
                        @else
                        <span class="badge bg-soft-success text-success ms-1 fs-10">Fully Split</span>
                        @endif
                    </h6>
                    @if($item->remaining_weight > 0)
                    <a href="{{ route('purchases.split.create', $purchase) }}" class="btn btn-sm btn-info">
                        <i class="feather-plus me-1"></i> Add Split
                    </a>
                    @endif
                </div>

                @if($item->splits->isEmpty())
                <div class="card-body text-center py-4 text-muted">
                    <i class="feather-scissors d-block mb-2" style="font-size:28px;opacity:.4"></i>
                    No splits for this metal line yet.
                </div>
                @else
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Tag No</th>
                                    <th>Product</th>
                                    {{-- ✅ NEW: Sub Type column --}}
                                    <th>Sub Type</th>
                                    <th>HUID</th>
                                    <th>Date</th>
                                    <th class="text-center">Wt (g)</th>
                                    <th class="text-center">Pcs</th>
                                  
                                    <th class="text-center">Stock</th>
                                    <th class="text-end pe-3">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($item->splits as $si => $split)
                                <tr id="split-row-{{ $split->id }}">
                                    <td class="text-muted fs-12 ps-3">{{ $si + 1 }}</td>
                                    <td><code class="fs-12 text-dark">{{ $split->tag_no }}</code></td>
                                    <td>
                                        @if($split->productType)
                                        <span class="badge bg-soft-primary text-primary">{{ $split->productType->type_name }}</span>
                                        @endif
                                        @if($split->product_name)
                                        <div class="fs-11 text-muted mt-1">
                                            {{ $split->productMaster?->product_name ?? $split->product_name }}
                                        </div>
                                        @endif
                                    </td>

                                    {{-- ✅ NEW: Sub Type badge --}}
                                    <td>
                                        @if($split->productSubType)
                                            <span class="badge bg-soft-warning text-warning">
                                                {{ $split->productSubType->sub_type_name }}
                                            </span>
                                        @else
                                            <span class="text-muted fs-12">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($split->huid_number)
                                        <span style="font-family:monospace;font-weight:700;font-size:12px;letter-spacing:1px;">{{ $split->huid_number }}</span>
                                        @else
                                        <span class="text-muted fs-12">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted fs-12">{{ \Carbon\Carbon::parse($split->split_date)->format('d M Y') }}</td>
                                    <td class="text-center fw-bold text-info">{{ number_format($split->weight, 3) }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-soft-secondary text-secondary">{{ $split->pieces }}</span>
                                    </td>
                                  
                                   <td class="text-center">
    @php
        $stockItems = $split->stockItems ?? collect();
        $allSold    = $stockItems->isNotEmpty() && $stockItems->every(fn($s) => $s->status === 'sold');
        $anySold    = $stockItems->some(fn($s) => $s->status === 'sold');
        $allInStock = $stockItems->isNotEmpty() && $stockItems->every(fn($s) => $s->status === 'in_stock');
    @endphp

    @if($allSold)
        <span class="badge bg-soft-danger text-danger fs-11">🔴 Sold</span>
    @elseif($anySold)
        <span class="badge bg-soft-warning text-warning fs-11">🟡 Partial</span>
    @elseif($allInStock)
        <span class="badge bg-soft-success text-success fs-11"><i class="feather-check me-1"></i>In Stock</span>
    @else
        <span class="badge bg-soft-warning text-warning fs-11">Pending</span>
    @endif
</td>

<td class="text-end pe-3">
    <div class="hstack gap-1 justify-content-end">

        {{-- Tag button: enabled only when at least one item is in_stock --}}
        @if($allInStock || (!$allSold && $stockItems->some(fn($s) => $s->status === 'in_stock')))
            <a href="{{ route('purchases.tags', $purchase) }}?splits={{ $split->id }}"
               class="btn btn-xs btn-soft-success" title="View / Print Tag" target="_blank">
                <i class="feather-tag"></i>
            </a>
        @else
            <span class="btn btn-xs btn-soft-success"
                  style="opacity:.35;cursor:not-allowed;pointer-events:none;"
                  title="{{ $allSold ? 'Already sold' : 'Not in stock' }}">
                <i class="feather-tag"></i>
            </span>
        @endif

        <button class="btn btn-xs btn-soft-danger"
            onclick="deleteSplit({{ $split->id }}, {{ $split->weight }})"
            title="Delete">
            <i class="feather-trash-2"></i>
        </button>
    </div>
</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer py-2">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="fs-11 text-muted">Total Split</div>
                            <div class="fw-bold text-info">{{ number_format($item->splits->sum('weight'), 3) }} g</div>
                        </div>
                        <div class="col-4">
                            <div class="fs-11 text-muted">Total Pieces</div>
                            <div class="fw-bold">{{ $item->splits->sum('pieces') }} pcs</div>
                        </div>
                       
                    </div>
                </div>
                @endif
            </div>
            @endforeach

        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.btn-xs{padding:3px 8px;font-size:12px;border-radius:5px;border:none;cursor:pointer}
.btn-soft-success{background:#dcfce7;color:#166534}.btn-soft-success:hover{background:#bbf7d0}
.btn-soft-danger{background:#fee2e2;color:#991b1b}.btn-soft-danger:hover{background:#fecaca}
</style>
@endpush

@push('scripts')
<script>
let toastTimer=null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

function deleteSplit(splitId, weight) {
    if (!confirm(`Delete this split (${parseFloat(weight).toFixed(3)}g)?\nWeight will be restored & stock item removed.`)) return;
    fetch(`/purchases/splits/${splitId}`, {
        method:'DELETE',
        headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'}
    })
    .then(r => r.json()).then(data => {
        if (data.status==='success') {
            showToast(data.message,'success');
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast(data.message,'error');
        }
    }).catch(() => showToast('Something went wrong!','error'));
}
</script>
@endpush