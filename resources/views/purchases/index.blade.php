{{-- resources/views/purchases/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Bulk Purchases')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Bulk Purchases</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Purchases</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Filter --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Filter">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:200px;">
                    <p class="fs-11 text-muted text-uppercase fw-semibold px-2 mb-1">Status</p>
                    <a class="dropdown-item rounded filter-status active-filter" data-status="all">All</a>
                    <a class="dropdown-item rounded filter-status" data-status="pending">
                        <span class="wd-7 ht-7 bg-warning rounded-circle d-inline-block me-2"></span> Pending
                    </a>
                    <a class="dropdown-item rounded filter-status" data-status="partially_split">
                        <span class="wd-7 ht-7 bg-info rounded-circle d-inline-block me-2"></span> Partially Split
                    </a>
                    <a class="dropdown-item rounded filter-status" data-status="fully_split">
                        <span class="wd-7 ht-7 bg-success rounded-circle d-inline-block me-2"></span> Fully Split
                    </a>
                    <div class="dropdown-divider"></div>
                    <p class="fs-11 text-muted text-uppercase fw-semibold px-2 mb-1">Metal Type</p>
                    <a class="dropdown-item rounded filter-metal active-filter" data-metal="all">All Metals</a>
                    <a class="dropdown-item rounded filter-metal" data-metal="gold">🟡 Gold</a>
                    <a class="dropdown-item rounded filter-metal" data-metal="silver">⚪ Silver</a>
                    <a class="dropdown-item rounded filter-metal" data-metal="platinum">🔵 Platinum</a>
                    <a class="dropdown-item rounded filter-metal" data-metal="diamond">💎 Diamond</a>
                </div>
            </div>

            {{-- Export --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" title="Export">
                    <i class="feather-download"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item" onclick="exportCSV()">
                        <i class="feather-file-text me-2"></i> Export CSV
                    </a>
                    <a class="dropdown-item" onclick="window.print()">
                        <i class="feather-printer me-2"></i> Print
                    </a>
                </div>
            </div>

            <a href="{{ route('purchases.create') }}" class="btn btn-primary">
                <i class="feather-plus me-2"></i> New Purchase
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- ── Summary Cards ── --}}
    @php
        $totalPurchases  = $purchases->count();
        $totalWeight     = $purchases->sum(fn($p) => $p->items->sum('gross_weight'));
        $totalRemaining  = $purchases->sum(fn($p) => $p->items->sum('remaining_weight'));
        $totalValue      = $purchases->sum('grand_total');
        $pendingCount    = $purchases->where('status','pending')->count();
        $fullSplitCount  = $purchases->where('status','fully_split')->count();
    @endphp
    <div class="row mb-4">
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Bills</p>
                <h4 class="fw-bold mb-0">{{ $totalPurchases }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Gross Weight</p>
                <h4 class="fw-bold mb-0">{{ number_format($totalWeight, 3) }}<small class="fs-11 text-muted"> g</small></h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Remaining</p>
                <h4 class="fw-bold mb-0 text-warning">{{ number_format($totalRemaining, 3) }}<small class="fs-11 text-muted"> g</small></h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Pending</p>
                <h4 class="fw-bold mb-0 text-warning">{{ $pendingCount }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Fully Split</p>
                <h4 class="fw-bold mb-0 text-success">{{ $fullSplitCount }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Value</p>
                <h4 class="fw-bold mb-0 text-primary" style="font-size:15px;">₹{{ number_format($totalValue, 0) }}</h4>
            </div>
        </div>
    </div>

    {{-- ── Main Table ── --}}
    <div class="row">
        <div class="col-lg-12">
            <div class="card stretch stretch-full">

                <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-12">Show</span>
                        <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        <span class="text-muted fs-12">entries</span>
                    </div>
                    <div class="input-group" style="max-width:280px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm"
                               placeholder="Search purchase no, supplier...">
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="wd-30 ps-3">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="checkAll">
                                            <label class="custom-control-label" for="checkAll"></label>
                                        </div>
                                    </th>
                                    <th>#</th>
                                    <th>Purchase No</th>
                                    <th>Supplier</th>
                                    <th>Date</th>
                                    <th>Metal Lines</th>
                                    <th class="text-center">Total Wt (g)</th>
                                    <th class="text-center">Remaining (g)</th>
                                    <th class="text-end">Grand Total (₹)</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="purchaseTableBody">
                                @forelse($purchases as $i => $purchase)
                                @php
                                    $pTotalWeight     = $purchase->items->sum('gross_weight');
                                    $pTotalRemaining  = $purchase->items->sum('remaining_weight');
                                    $pTotalSplit      = $pTotalWeight - $pTotalRemaining;
                                    $pPct             = $pTotalWeight > 0 ? ($pTotalSplit / $pTotalWeight) * 100 : 0;
                                    $hasRemaining     = $pTotalRemaining > 0;
                                    // Unique metals in this purchase
                                    $metals           = $purchase->items->pluck('metal_type')->unique()->values();
                                    // For search/filter data attrs: comma-joined metals
                                    $metalStr         = $metals->join(',');
                                @endphp
                                <tr class="purchase-row"
                                    id="purchase-row-{{ $purchase->id }}"
                                    data-status="{{ $purchase->status }}"
                                    data-metal="{{ $metalStr }}"
                                    data-search="{{ strtolower($purchase->purchase_no . ' ' . ($purchase->supplier->name ?? '') . ' ' . ($purchase->invoice_no ?? '')) }}">

                                    <td class="ps-3">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input checkbox" id="check_{{ $purchase->id }}">
                                            <label class="custom-control-label" for="check_{{ $purchase->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>

                                    {{-- Purchase No --}}
                                    <td>
                                        <a href="{{ route('purchases.show', $purchase) }}" class="fw-bold text-primary">
                                            {{ $purchase->purchase_no }}
                                        </a>
                                        @if($purchase->invoice_no)
                                        <div class="fs-11 text-muted">Inv: {{ $purchase->invoice_no }}</div>
                                        @endif
                                        @if($purchase->reference_no)
                                        <div class="fs-11 text-muted">Ref: {{ $purchase->reference_no }}</div>
                                        @endif
                                    </td>

                                    {{-- Supplier --}}
                                    <td class="fw-semibold">{{ $purchase->supplier->name ?? '—' }}</td>

                                    {{-- Date --}}
                                    <td class="text-muted fs-12">{{ $purchase->purchase_date->format('d M Y') }}</td>

                                    {{-- Metal Lines (multi-badge) --}}
                                    <td>
                                        @foreach($purchase->items as $item)
                                        @php
                                            $mc = match($item->metal_type) {
                                                'gold'     => ['bg-soft-warning','text-warning','🟡'],
                                                'silver'   => ['bg-soft-secondary','text-secondary','⚪'],
                                                'platinum' => ['bg-soft-primary','text-primary','🔵'],
                                                'diamond'  => ['bg-soft-info','text-info','💎'],
                                                default    => ['bg-soft-dark','text-dark','⬛'],
                                            };
                                        @endphp
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <span class="badge {{ $mc[0] }} {{ $mc[1] }}" style="font-size:10px;">
                                                {{ $mc[2] }} {{ ucfirst($item->metal_type) }}
                                                @if($item->purity) · {{ $item->purity }} @endif
                                            </span>
                                            <span class="text-muted fs-11">{{ number_format($item->gross_weight,3) }}g</span>
                                        </div>
                                        @endforeach
                                        @if($purchase->items->count() > 1)
                                        <div class="fs-10 text-muted">{{ $purchase->items->count() }} lines</div>
                                        @endif
                                    </td>

                                    {{-- Total Weight --}}
                                    <td class="text-center fw-semibold">{{ number_format($pTotalWeight, 3) }}</td>

                                    {{-- Remaining --}}
                                    <td class="text-center">
                                        <span class="fw-semibold {{ $pTotalRemaining <= 0 ? 'text-success' : ($pPct > 70 ? 'text-danger' : 'text-warning') }}">
                                            {{ number_format($pTotalRemaining, 3) }}
                                        </span>
                                        <div class="progress mt-1 mx-auto" style="height:4px;width:64px;">
                                            <div class="progress-bar {{ $pTotalRemaining <= 0 ? 'bg-success' : 'bg-warning' }}"
                                                 style="width:{{ min(100,100-$pPct) }}%"></div>
                                        </div>
                                    </td>

                                    {{-- Grand Total --}}
                                    <td class="text-end fw-bold text-success">
                                        ₹{{ number_format($purchase->grand_total, 2) }}
                                    </td>

                                    {{-- Status --}}
                                    <td class="text-center">
                                        @php
                                            $sm = match($purchase->status) {
                                                'pending'         => ['bg-soft-warning','text-warning','Pending'],
                                                'partially_split' => ['bg-soft-info','text-info','Partial'],
                                                'fully_split'     => ['bg-soft-success','text-success','Fully Split'],
                                                default           => ['bg-soft-secondary','text-secondary','—'],
                                            };
                                        @endphp
                                        <span class="badge {{ $sm[0] }} {{ $sm[1] }}">{{ $sm[2] }}</span>
                                    </td>

                                    {{-- Actions --}}
                                    <td class="text-end pe-3">
                                        <div class="hstack gap-1 justify-content-end">
                                            <a href="{{ route('purchases.show', $purchase) }}"
                                               class="avatar-text avatar-md" title="View">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            @if($hasRemaining)
                                            <a href="{{ route('purchases.split.create', $purchase) }}"
                                               class="avatar-text avatar-md text-info" title="Split to Stock">
                                                <i class="feather feather-scissors"></i>
                                            </a>
                                            @endif
                                            <a href="{{ route('purchases.edit', $purchase) }}"
                                               class="avatar-text avatar-md" title="Edit">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md text-danger"
                                               onclick="deletePurchase({{ $purchase->id }})" title="Delete">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="feather-shopping-bag d-block mb-2" style="font-size:36px;opacity:.4"></i>
                                        No purchases found.
                                        <br>
                                        <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-primary mt-2">
                                            <i class="feather-plus me-1"></i> Add First Purchase
                                        </a>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <div class="text-muted fs-12">
                        Showing <span id="showFrom">1</span> to <span id="showTo">10</span>
                        of <span id="totalRows">{{ $purchases->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>

            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.filter-status.active-filter,.filter-metal.active-filter{background:#eff6ff;color:#1d4ed8;font-weight:600}
</style>
@endpush

@push('scripts')
<script>
let toastTimer=null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

function deletePurchase(id) {
    if (!confirm('Delete this purchase? This cannot be undone.')) return;
    fetch(`/purchases/${id}`, {
        method:'DELETE',
        headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'}
    })
    .then(r => r.json()).then(data => {
        if (data.status==='success') {
            document.getElementById(`purchase-row-${id}`)?.remove();
            showToast(data.message,'success');
            filterAndPaginate();
        } else {
            showToast(data.message,'error');
        }
    }).catch(() => showToast('Something went wrong!','error'));
}

document.getElementById('checkAll').addEventListener('change', function() {
    document.querySelectorAll('.checkbox').forEach(cb => cb.checked = this.checked);
});

let currentPage=1, activeStatus='all', activeMetal='all';

function getAllRows() {
    return Array.from(document.querySelectorAll('.purchase-row'));
}

function filterAndPaginate() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const perPage = parseInt(document.getElementById('perPageSelect').value);
    const allRows = getAllRows();

    const filtered = allRows.filter(row => {
        const matchSearch = !search || row.dataset.search.includes(search);
        const matchStatus = activeStatus==='all' || row.dataset.status===activeStatus;
        // Multi-metal: data-metal is comma-joined e.g. "gold,silver"
        const matchMetal  = activeMetal==='all' || row.dataset.metal.split(',').includes(activeMetal);
        return matchSearch && matchStatus && matchMetal;
    });

    allRows.forEach(row => row.style.display='none');
    const total      = filtered.length;
    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage-1) * perPage;
    const end   = Math.min(start + perPage, total);
    filtered.forEach((row, i) => row.style.display = (i>=start && i<end) ? '' : 'none');

    const nd = document.getElementById('noDataRow');
    if (nd) nd.style.display = total===0 ? '' : 'none';
    document.getElementById('showFrom').textContent  = total===0 ? 0 : start+1;
    document.getElementById('showTo').textContent    = end;
    document.getElementById('totalRows').textContent = total;
    renderPagination(totalPages);
}

function renderPagination(totalPages) {
    const ul = document.getElementById('paginationLinks');
    ul.innerHTML = '';
    const prev = document.createElement('li');
    prev.className = `page-item ${currentPage===1?'disabled':''}`;
    prev.innerHTML = `<a class="page-link" href="javascript:void(0);">«</a>`;
    prev.addEventListener('click', () => { if(currentPage>1){currentPage--;filterAndPaginate();} });
    ul.appendChild(prev);
    for (let i=1; i<=totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i===currentPage?'active':''}`;
        li.innerHTML = `<a class="page-link" href="javascript:void(0);">${i}</a>`;
        li.addEventListener('click', () => { currentPage=i; filterAndPaginate(); });
        ul.appendChild(li);
    }
    const next = document.createElement('li');
    next.className = `page-item ${currentPage===totalPages?'disabled':''}`;
    next.innerHTML = `<a class="page-link" href="javascript:void(0);">»</a>`;
    next.addEventListener('click', () => { if(currentPage<totalPages){currentPage++;filterAndPaginate();} });
    ul.appendChild(next);
}

// Filter buttons
document.querySelectorAll('.filter-status').forEach(el => el.addEventListener('click', function() {
    document.querySelectorAll('.filter-status').forEach(x => x.classList.remove('active-filter'));
    this.classList.add('active-filter');
    activeStatus = this.dataset.status;
    currentPage = 1;
    filterAndPaginate();
}));

document.querySelectorAll('.filter-metal').forEach(el => el.addEventListener('click', function() {
    document.querySelectorAll('.filter-metal').forEach(x => x.classList.remove('active-filter'));
    this.classList.add('active-filter');
    activeMetal = this.dataset.metal;
    currentPage = 1;
    filterAndPaginate();
}));

document.getElementById('searchInput').addEventListener('input', () => { currentPage=1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage=1; filterAndPaginate(); });

function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display!=='none');
    let csv = 'Purchase No,Invoice No,Supplier,Date,Metals,Total Weight(g),Remaining(g),Grand Total,Status\n';
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        csv += [
            cells[2]?.querySelector('a')?.textContent.trim() ?? '',
            cells[2]?.querySelector('.fs-11')?.textContent.replace('Inv:','').trim() ?? '',
            cells[3]?.textContent.trim(),
            cells[4]?.textContent.trim(),
            row.dataset.metal,
            cells[6]?.textContent.trim(),
            cells[7]?.querySelector('span')?.textContent.trim() ?? '',
            cells[8]?.textContent.trim(),
            cells[9]?.textContent.trim(),
        ].map(v => `"${v}"`).join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
    a.download = 'purchases.csv';
    a.click();
}

document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush