{{-- resources/views/product-items/show.blade.php --}}
@extends('layouts.app')
@section('title', $productType->type_name . ' — Product Items')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- Stock Item Detail Modal --}}
<div class="modal fade" id="stockDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="feather-box me-2 text-primary"></i>Stock Item Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="stockDetailBody">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
            </div>
        </div>
    </div>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">{{ $productType->type_name }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('product-items.index') }}">Product Items</a></li>
            <li class="breadcrumb-item">{{ $productType->type_name }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('product-items.index') }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="main-content">

    {{-- ══ SUMMARY STAT CARDS ══ --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="fw-bold fs-22 text-primary">{{ $summary['total_pieces'] }}</div>
                    <div class="text-muted fs-11 fw-semibold text-uppercase">Total Items</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="fw-bold fs-22 text-success">{{ $summary['in_stock'] }}</div>
                    <div class="text-muted fs-11 fw-semibold text-uppercase">In Stock</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="fw-bold fs-22 text-danger">{{ $summary['sold'] }}</div>
                    <div class="text-muted fs-11 fw-semibold text-uppercase">Sold</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="fw-bold fs-18 text-warning">{{ number_format($summary['total_net_weight'], 3) }}g</div>
                    <div class="text-muted fs-11 fw-semibold text-uppercase">Total Net Wt</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="fw-bold fs-18 text-info">{{ number_format($summary['instock_net_wt'], 3) }}g</div>
                    <div class="text-muted fs-11 fw-semibold text-uppercase">Stock Net Wt</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <div class="fw-bold fs-18 text-success">₹{{ number_format($summary['total_sale_value'], 0) }}</div>
                    <div class="text-muted fs-11 fw-semibold text-uppercase">Stock Value</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ WEIGHT BREAKDOWN TABLE ══ --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-semibold"><i class="feather-activity me-2 text-warning"></i>Weight Breakdown by Status</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 text-center align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start ps-3" style="width:140px;">Status</th>
                            <th>Items</th>
                            <th>Gross Wt (g)</th>
                            <th>Stone Wt (g)</th>
                            <th>Net Wt (g)</th>
                            <th>Wastage Wt (g)</th>
                            <th>Sale Value (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-success-subtle">
                            <td class="text-start ps-3">
                                <span class="badge bg-soft-success text-success">In Stock</span>
                            </td>
                            <td class="fw-semibold">{{ $summary['in_stock'] }}</td>
                            <td class="fw-semibold">{{ number_format($summary['instock_gross_wt'], 3) }}</td>
                            <td>{{ number_format($summary['instock_stone_wt'], 3) }}</td>
                            <td class="fw-bold text-primary">{{ number_format($summary['instock_net_wt'], 3) }}</td>
                            <td class="text-muted">{{ number_format($summary['instock_wastage_wt'], 3) }}</td>
                            <td class="fw-semibold text-success">{{ number_format($summary['total_sale_value'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-start ps-3">
                                <span class="badge bg-soft-danger text-danger">Sold</span>
                            </td>
                            <td class="fw-semibold">{{ $summary['sold'] }}</td>
                            <td class="fw-semibold">{{ number_format($summary['sold_gross_wt'], 3) }}</td>
                            <td>{{ number_format($summary['sold_stone_wt'], 3) }}</td>
                            <td class="fw-bold text-primary">{{ number_format($summary['sold_net_wt'], 3) }}</td>
                            <td class="text-muted">—</td>
                            <td class="fw-semibold text-danger">{{ number_format($summary['sold_sale_value'], 2) }}</td>
                        </tr>
                        @if($summary['returned'] > 0)
                        <tr>
                            <td class="text-start ps-3">
                                <span class="badge bg-soft-warning text-warning">Returned</span>
                            </td>
                            <td class="fw-semibold">{{ $summary['returned'] }}</td>
                            <td class="text-muted">—</td>
                            <td class="text-muted">—</td>
                            <td class="text-muted">—</td>
                            <td class="text-muted">—</td>
                            <td class="text-muted">—</td>
                        </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="table-dark fw-bold">
                            <td class="text-start ps-3"><i class="feather-layers me-1"></i>TOTAL</td>
                            <td>{{ $summary['total_pieces'] }}</td>
                            <td>{{ number_format($summary['total_gross_weight'], 3) }}</td>
                            <td>{{ number_format($summary['total_stone_weight'], 3) }}</td>
                            <td class="text-warning fs-13">{{ number_format($summary['total_net_weight'], 3) }}</td>
                            <td>{{ number_format($summary['total_wastage_wt'], 3) }}</td>
                            <td class="text-warning">—</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- ══ MAIN TABS ══ --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header py-0 px-0 border-bottom">
            <ul class="nav nav-tabs card-header-tabs px-3" id="historyTabs">
                <li class="nav-item">
                    <a class="nav-link active fw-semibold py-3" data-bs-toggle="tab" href="#tabStock">
                        <i class="feather-box me-2"></i>Stock Items
                        <span class="badge bg-primary ms-2">{{ $stockItems->count() }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold py-3" data-bs-toggle="tab" href="#tabPurchases">
                        <i class="feather-shopping-bag me-2"></i>Purchase Split History
                        <span class="badge bg-secondary ms-2">{{ $purchaseSplits->count() }}</span>
                    </a>
                </li>
            </ul>
        </div>

        {{-- Filters --}}
        <div class="card-header d-flex align-items-center justify-content-between gap-3 py-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <select id="stockStatusFilter" class="form-select form-select-sm" style="width:140px;">
                    <option value="all">All Status</option>
                    <option value="in_stock">In Stock</option>
                    <option value="sold">Sold</option>
                    <option value="returned">Returned</option>
                </select>
                <select id="stockMetalFilter" class="form-select form-select-sm" style="width:140px;">
                    <option value="all">All Metals</option>
                    @foreach(['gold'=>'Gold','silver'=>'Silver','diamond'=>'Diamond','platinum'=>'Platinum','other'=>'Other'] as $k=>$v)
                    <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="input-group" style="max-width:260px;">
                <span class="input-group-text"><i class="feather-search"></i></span>
                <input type="text" id="stockSearch" class="form-control form-control-sm" placeholder="Search tag, name...">
            </div>
        </div>

        <div class="tab-content">

            {{-- ══ TAB 1: STOCK ITEMS ══ --}}
            <div class="tab-pane fade show active" id="tabStock">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Tag No</th>
                                <th>Product Name</th>
                                <th>Sub Type</th>
                                <th>Metal / Purity</th>
                                <th>Gross Wt (g)</th>
                                <th>Stone Wt (g)</th>
                                <th>Net Wt (g)</th>
                                <th>Wastage</th>
                                <th>Making Amt</th>
                                <th>Cost Price</th>
                                <th>Sale Price</th>
                                <th>Purchase Split</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="stockTableBody">
                            @forelse($stockItems as $i => $item)
                            <tr class="stock-row"
                                data-status="{{ $item->status }}"
                                data-metal="{{ $item->metal_type }}"
                                data-name="{{ strtolower(($item->productMaster?->product_name ?? $item->product_name) . ' ' . $item->tag_no) }}"
                                data-gross="{{ $item->gross_weight }}"
                                data-net="{{ $item->net_weight }}">

                                <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                <td><span class="badge bg-soft-dark text-dark fw-semibold">{{ $item->tag_no }}</span></td>
                                <td>
                                    {{-- ✅ Live name from ProductMaster --}}
                                    <div class="fw-semibold">{{ $item->productMaster?->product_name ?? $item->product_name }}</div>
                                    @if($item->huid_number)
                                    <div class="text-muted fs-11">HUID: {{ $item->huid_number }}</div>
                                    @endif
                                </td>
                                <td>
    @if($item->productSubType)
        <span class="badge bg-soft-warning text-warning">{{ $item->productSubType->sub_type_name }}</span>
    @elseif($item->purchaseSplit?->productSubType)
        <span class="badge bg-soft-warning text-warning">{{ $item->purchaseSplit->productSubType->sub_type_name }}</span>
    @else
        <span class="text-muted">—</span>
    @endif
</td>
                                <td>
                                    @if($item->metal_type)
                                    <span class="badge bg-soft-warning text-warning">{{ ucfirst($item->metal_type) }}</span>
                                    @if($item->purity)<div class="text-muted fs-11 mt-1">{{ $item->purity }}</div>@endif
                                    @else<span class="text-muted">—</span>@endif
                                </td>
                                <td class="fw-semibold fs-12">{{ number_format($item->gross_weight, 3) }}</td>
                                <td class="text-muted fs-12">{{ number_format($item->stone_weight, 3) }}</td>
                                <td class="fw-bold text-primary">{{ number_format($item->net_weight, 3) }}</td>
                                <td class="text-muted fs-12">
                                    @if($item->wastage_percent > 0)
                                        {{ number_format($item->wastage_percent, 2) }}%
                                        <div class="fs-10 text-muted">{{ number_format($item->wastage_weight, 3) }}g</div>
                                    @else —
                                    @endif
                                </td>
                                <td class="fs-12">
                                    @if($item->making_charge_amt > 0)
                                        ₹{{ number_format($item->making_charge_amt, 2) }}
                                        @if($item->making_charge_type)<div class="text-muted fs-10">{{ ucfirst(str_replace('_',' ',$item->making_charge_type)) }}</div>@endif
                                    @else —
                                    @endif
                                </td>
                                <td class="fs-12">{{ $item->cost_price > 0 ? '₹'.number_format($item->cost_price,2) : '—' }}</td>
                                <td class="fw-semibold">{{ $item->sale_price > 0 ? '₹'.number_format($item->sale_price,2) : '—' }}</td>
                                <td>
                                    @if($item->purchaseSplit)
                                        <span class="badge bg-soft-info text-info">{{ $item->purchaseSplit->tag_no }}</span>
                                        @if($item->purchaseSplit->bulkPurchase)
                                        <div class="text-muted fs-10 mt-1">{{ $item->purchaseSplit->bulkPurchase->purchase_no ?? '' }}</div>
                                        @endif
                                    @else <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $statusMap = ['in_stock'=>['bg-soft-success text-success','In Stock'],'sold'=>['bg-soft-danger text-danger','Sold'],'returned'=>['bg-soft-warning text-warning','Returned']];
                                        [$cls,$label] = $statusMap[$item->status] ?? ['bg-soft-secondary text-secondary',ucfirst($item->status)];
                                    @endphp
                                    <span class="badge {{ $cls }}">{{ $label }}</span>
                                </td>
                                <td>
                                    <div class="hstack gap-2 justify-content-end">
                                        <a href="javascript:void(0);" onclick="viewStockDetail({{ $item->id }})" class="avatar-text avatar-md" title="View">
                                            <i class="feather feather-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr id="noStockRow">
                                <td colspan="14" class="text-center py-5 text-muted">
                                    <i class="feather-box fs-30 d-block mb-2"></i>No stock items found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>

                        <tfoot>
                            <tr class="table-warning fw-bold fs-12">
                                <td colspan="5" class="ps-3"><i class="feather-layers me-1"></i>Filtered Total</td>
                                <td id="ftGrossWt">—</td>
                                <td id="ftStoneWt">—</td>
                                <td id="ftNetWt" class="text-primary">—</td>
                                <td>—</td>
                                <td id="ftMakingAmt">—</td>
                                <td id="ftCostPrice">—</td>
                                <td id="ftSalePrice">—</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-2 border-top">
                    <div class="text-muted fs-12">
                        Showing <span id="stockVisible">{{ $stockItems->count() }}</span> of {{ $stockItems->count() }} items
                        &nbsp;|&nbsp; Total Net Wt: <strong>{{ number_format($summary['total_net_weight'], 3) }}g</strong>
                        &nbsp;|&nbsp; In-Stock Net Wt: <strong class="text-primary">{{ number_format($summary['instock_net_wt'], 3) }}g</strong>
                        &nbsp;|&nbsp; Stock Value: <strong class="text-success">₹{{ number_format($summary['total_sale_value'], 2) }}</strong>
                    </div>
                </div>
            </div>

            {{-- ══ TAB 2: PURCHASE SPLIT HISTORY ══ --}}
            <div class="tab-pane fade" id="tabPurchases">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Split Tag</th>
                                <th>Purchase No</th>
                                <th>Split Date</th>
                                <th>Product Name</th>
                                <th>Weight (g)</th>
                                <th>Net Wt (g)</th>
                                <th>Pieces</th>
                                <th>Wastage %</th>
                                <th>Making Amt</th>
                                <th>Metal Cost</th>
                                <th>Total Cost</th>
                                <th>Sale Price</th>
                                <th>Stock Item</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchaseSplits as $i => $split)
                            <tr>
                                <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                <td><span class="badge bg-soft-info text-info fw-semibold">{{ $split->tag_no }}</span></td>
                                <td>
                                    @if($split->bulkPurchase)
                                        <a href="{{ route('purchases.show', $split->bulkPurchase) }}" class="fw-semibold text-primary">{{ $split->bulkPurchase->purchase_no ?? '—' }}</a>
                                        <div class="text-muted fs-10">{{ $split->bulkPurchase->supplier_name ?? '' }}</div>
                                    @else <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted fs-12">{{ $split->split_date ? $split->split_date->format('d M Y') : '—' }}</td>
                                <td class="fw-semibold">
                                    {{-- ✅ Live name from ProductMaster --}}
                                    {{ $split->productMaster?->product_name ?? $split->product_name }}
                                </td>
                                <td class="fw-semibold">{{ number_format($split->weight, 3) }}</td>
                                <td class="fw-bold text-primary">{{ number_format($split->net_weight, 3) }}</td>
                                <td class="text-center">{{ $split->pieces }}</td>
                                <td class="text-muted fs-12">
                                    @if($split->wastage_percent > 0)
                                        {{ number_format($split->wastage_percent, 2) }}%
                                        <div class="fs-10">{{ number_format($split->wastage_weight, 3) }}g</div>
                                    @else —
                                    @endif
                                </td>
                                <td class="fs-12">
                                    @if($split->making_charge_amt > 0)
                                        ₹{{ number_format($split->making_charge_amt, 2) }}
                                        @if($split->making_charge_type)<div class="text-muted fs-10">{{ ucfirst(str_replace('_',' ',$split->making_charge_type)) }}</div>@endif
                                    @else —
                                    @endif
                                </td>
                                <td class="fs-12">{{ $split->metal_cost > 0 ? '₹'.number_format($split->metal_cost,2) : '—' }}</td>
                                <td class="fw-semibold">{{ $split->total_cost > 0 ? '₹'.number_format($split->total_cost,2) : '—' }}</td>
                                <td class="fw-semibold text-success">{{ $split->sale_price > 0 ? '₹'.number_format($split->sale_price,2) : '—' }}</td>
                                <td>
                                    @if($split->stockItem)
                                        <a href="javascript:void(0);" onclick="viewStockDetail({{ $split->stockItem->id }})" class="badge bg-soft-success text-success">{{ $split->stockItem->tag_no }}</a>
                                    @else
                                        <span class="badge bg-soft-secondary text-secondary">Not Created</span>
                                    @endif
                                </td>
                                <td class="text-muted fs-12">{{ $split->notes ?: '—' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="15" class="text-center py-5 text-muted">
                                    <i class="feather-shopping-bag fs-30 d-block mb-2"></i>No purchase splits found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="table-warning fw-bold fs-12">
                                <td colspan="5" class="ps-3"><i class="feather-layers me-1"></i>Total</td>
                                <td>{{ number_format($summary['purchase_weight'], 3) }}</td>
                                <td>{{ number_format($purchaseSplits->sum('net_weight'), 3) }}</td>
                                <td>{{ $purchaseSplits->sum('pieces') }}</td>
                                <td>—</td>
                                <td>₹{{ number_format($purchaseSplits->sum('making_charge_amt'), 2) }}</td>
                                <td>₹{{ number_format($purchaseSplits->sum('metal_cost'), 2) }}</td>
                                <td>₹{{ number_format($purchaseSplits->sum('total_cost'), 2) }}</td>
                                <td>₹{{ number_format($purchaseSplits->sum('sale_price'), 2) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="card-footer py-2 text-muted fs-12">
                    {{ $purchaseSplits->count() }} split records &nbsp;|&nbsp;
                    Total Purchase Weight: <strong>{{ number_format($summary['purchase_weight'], 3) }}g</strong>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.nav-tabs .nav-link{color:#6c757d;border:none;border-bottom:2px solid transparent;}
.nav-tabs .nav-link.active{color:var(--bs-primary);border-bottom:2px solid var(--bs-primary);background:none;}
tfoot tr td{font-size:12px;}
</style>
@endpush

@push('scripts')
<script>
let toastTimer=null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

function filterStock() {
    const search  = document.getElementById('stockSearch').value.toLowerCase();
    const status  = document.getElementById('stockStatusFilter').value;
    const metal   = document.getElementById('stockMetalFilter').value;
    const rows    = document.querySelectorAll('.stock-row');

    let visible = 0;
    let totGross = 0, totStone = 0, totNet = 0, totMaking = 0, totCost = 0, totSale = 0;

    rows.forEach(row => {
        const match = (!search || row.dataset.name.includes(search))
                   && (status === 'all' || row.dataset.status === status)
                   && (metal  === 'all' || row.dataset.metal  === metal);
        row.style.display = match ? '' : 'none';
        if (match) {
            visible++;
            const cells = row.querySelectorAll('td');
            totGross  += parseFloat(cells[4]?.textContent) || 0;
            totStone  += parseFloat(cells[5]?.textContent) || 0;
            totNet    += parseFloat(cells[6]?.textContent) || 0;
            const clean = s => parseFloat((s||'').replace(/[₹,]/g,'')) || 0;
            totMaking += clean(cells[8]?.textContent);
            totCost   += clean(cells[9]?.textContent);
            totSale   += clean(cells[10]?.textContent);
        }
    });

    const nd = document.getElementById('noStockRow');
    if (nd) nd.style.display = visible === 0 ? '' : 'none';
    document.getElementById('stockVisible').textContent = visible;

    const fmt = n => n > 0 ? n.toFixed(3) : '—';
    const fmtMoney = n => n > 0 ? '₹' + n.toLocaleString('en-IN', {minimumFractionDigits:2}) : '—';
    document.getElementById('ftGrossWt').textContent   = fmt(totGross);
    document.getElementById('ftStoneWt').textContent   = fmt(totStone);
    document.getElementById('ftNetWt').textContent     = fmt(totNet);
    document.getElementById('ftMakingAmt').textContent = fmtMoney(totMaking);
    document.getElementById('ftCostPrice').textContent = fmtMoney(totCost);
    document.getElementById('ftSalePrice').textContent = fmtMoney(totSale);
}

document.getElementById('stockSearch').addEventListener('input', filterStock);
document.getElementById('stockStatusFilter').addEventListener('change', filterStock);
document.getElementById('stockMetalFilter').addEventListener('change', filterStock);
document.addEventListener('DOMContentLoaded', filterStock);

function viewStockDetail(id) {
    const modal = new bootstrap.Modal(document.getElementById('stockDetailModal'));
    document.getElementById('stockDetailBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
    modal.show();
    fetch(`/product-items/stock/${id}/detail`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            const d = res.data;
            // Use productMaster name if available
            const productName = (d.product_master && d.product_master.product_name)
                ? d.product_master.product_name
                : (d.product_name || '—');
            document.getElementById('stockDetailBody').innerHTML = `
            <div class="row g-3">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless">
                        <tr><th class="text-muted fw-semibold fs-12 w-40">Tag No</th><td><span class="badge bg-soft-dark text-dark">${d.tag_no||'—'}</span></td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">HUID</th><td>${d.huid_number||'—'}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Product</th><td class="fw-semibold">${productName}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Metal</th><td>${d.metal_type?`${d.metal_type} · ${d.purity||''}`:'—'}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">HSN</th><td>${d.hsn_code||'—'}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Size</th><td>${d.size||'—'}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Status</th><td><span class="badge bg-soft-${d.status==='in_stock'?'success text-success':d.status==='sold'?'danger text-danger':'warning text-warning'}">${d.status}</span></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless">
                        <tr><th class="text-muted fw-semibold fs-12 w-40">Gross Wt</th><td>${parseFloat(d.gross_weight||0).toFixed(3)}g</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Stone Wt</th><td>${parseFloat(d.stone_weight||0).toFixed(3)}g</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Net Wt</th><td class="fw-bold text-primary">${parseFloat(d.net_weight||0).toFixed(3)}g</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Wastage</th><td>${d.wastage_percent||0}% (${parseFloat(d.wastage_weight||0).toFixed(3)}g)</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Making</th><td>₹${parseFloat(d.making_charge_amt||0).toFixed(2)}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Cost Price</th><td>₹${parseFloat(d.cost_price||0).toFixed(2)}</td></tr>
                        <tr><th class="text-muted fw-semibold fs-12">Sale Price</th><td class="fw-bold text-success">₹${parseFloat(d.sale_price||0).toFixed(2)}</td></tr>
                    </table>
                </div>
                ${d.notes?`<div class="col-12"><div class="alert alert-light border fs-13"><strong>Notes:</strong> ${d.notes}</div></div>`:''}
            </div>`;
        }
    })
    .catch(() => showToast('Failed to load detail', 'error'));
}
</script>
@endpush