{{-- resources/views/pos/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Recent Transactions')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Recent Transactions</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">POS</li>
            <li class="breadcrumb-item">Transactions</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('pos.create') }}" class="btn btn-primary">
            <i class="feather-plus me-2"></i> New Sale
        </a>
    </div>
</div>

<div class="main-content">

    {{-- ── Summary Cards ── --}}
    <div class="row mb-4">
        <div class="col-lg-3 col-6 mb-3">
            <div class="card text-center p-3">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Today Sales</p>
                <h4 class="fw-bold mb-0 text-success">
                    ₹{{ number_format($sales->where('sale_date', today()->toDateString())->sum('total_amount'), 2) }}
                </h4>
                <small class="text-muted">{{ $sales->where('sale_date', today()->toDateString())->count() }} bills</small>
            </div>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <div class="card text-center p-3">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Sales</p>
                <h4 class="fw-bold mb-0 text-primary">
                    ₹{{ number_format($sales->where('status','completed')->sum('total_amount'), 2) }}
                </h4>
                <small class="text-muted">{{ $sales->where('status','completed')->count() }} bills</small>
            </div>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <div class="card text-center p-3">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Cash Sales</p>
                <h4 class="fw-bold mb-0 text-warning">
                    ₹{{ number_format($sales->where('payment_type','cash')->sum('total_amount'), 2) }}
                </h4>
                <small class="text-muted">{{ $sales->where('payment_type','cash')->count() }} bills</small>
            </div>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <div class="card text-center p-3">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Credit Sales</p>
                <h4 class="fw-bold mb-0 text-danger">
                    ₹{{ number_format($sales->where('payment_type','credit')->sum('total_amount'), 2) }}
                </h4>
                <small class="text-muted">{{ $sales->where('payment_type','credit')->count() }} bills</small>
            </div>
        </div>
    </div>

    {{-- ── Transactions Table ── --}}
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
                    <div class="d-flex align-items-center gap-2">
                        {{-- Payment filter --}}
                        <select id="paymentFilter" class="form-select form-select-sm" style="width:140px;" onchange="filterAndPaginate()">
                            <option value="all">All Payments</option>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="gpay">GPay</option>
                            <option value="multiple">Multiple</option>
                            <option value="credit">Credit</option>
                        </select>
                        {{-- Status filter --}}
                        <select id="statusFilter" class="form-select form-select-sm" style="width:130px;" onchange="filterAndPaginate()">
                            <option value="all">All Status</option>
                            <option value="completed">Completed</option>
                            <option value="suspended">Suspended</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <div class="input-group" style="max-width:260px;">
                            <span class="input-group-text"><i class="feather-search"></i></span>
                            <input type="text" id="searchInput" class="form-control form-control-sm"
                                   placeholder="Invoice no, customer...">
                        </div>
                        {{-- Export --}}
                        <a href="javascript:void(0);" class="btn btn-icon btn-light-brand" onclick="exportCSV()" title="Export CSV">
                            <i class="feather-download"></i>
                        </a>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="wd-30">
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input" id="checkAll">
                                            <label class="custom-control-label" for="checkAll"></label>
                                        </div>
                                    </th>
                                    <th>#</th>
                                    <th>Invoice No</th>
                                    <th>Customer</th>
                                    <th>Date & Time</th>
                                    <th>Items</th>
                                    <th>Payment</th>
                                    <th>Discount</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="transactionTableBody">
                                @forelse($sales as $i => $sale)
                                <tr class="txn-row"
                                    data-payment="{{ $sale->payment_type }}"
                                    data-status="{{ $sale->status }}"
                                    data-search="{{ strtolower($sale->invoice_no . ' ' . ($sale->customer->name ?? 'walk-in')) }}">
                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="chk_{{ $sale->id }}">
                                            <label class="custom-control-label" for="chk_{{ $sale->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                    <td>
                                        <a href="{{ route('pos.show', $sale) }}" class="fw-bold text-primary">
                                            {{ $sale->invoice_no }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold fs-13">
                                            {{ $sale->customer->name ?? 'Walk-In Customer' }}
                                        </div>
                                        @if($sale->customer?->phone)
                                            <small class="text-muted fs-11">{{ $sale->customer->phone }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fs-13">{{ $sale->sale_date->format('d M Y') }}</div>
                                        <small class="text-muted fs-11">{{ $sale->sale_time }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-secondary text-secondary">
                                            {{ $sale->items->count() }} item{{ $sale->items->count() !== 1 ? 's' : '' }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $pc = match($sale->payment_type) {
                                                'cash'     => ['bg-soft-success','text-success','Cash'],
                                                'card'     => ['bg-soft-dark','text-dark','Card'],
                                                'gpay'     => ['bg-soft-primary','text-primary','GPay'],
                                                'multiple' => ['bg-soft-info','text-info','Multiple'],
                                                'credit'   => ['bg-soft-danger','text-danger','Credit'],
                                                default    => ['bg-soft-secondary','text-secondary','—'],
                                            };
                                        @endphp
                                        <span class="badge {{ $pc[0] }} {{ $pc[1] }}">{{ $pc[2] }}</span>
                                    </td>
                                    <td class="text-muted fs-13">
                                        {{ $sale->discount_amount > 0 ? '₹'.number_format($sale->discount_amount,2) : '—' }}
                                    </td>
                                    <td class="fw-bold text-success fs-14">
                                        ₹{{ number_format($sale->total_amount, 2) }}
                                    </td>
                                    <td>
                                        @php
                                            $sc = match($sale->status) {
                                                'completed'  => ['bg-soft-success','text-success','Completed'],
                                                'suspended'  => ['bg-soft-warning','text-warning','Suspended'],
                                                'cancelled'  => ['bg-soft-danger','text-danger','Cancelled'],
                                                default      => ['bg-soft-secondary','text-secondary','—'],
                                            };
                                        @endphp
                                        <span class="badge {{ $sc[0] }} {{ $sc[1] }}">{{ $sc[2] }}</span>
                                    </td>
                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('pos.show', $sale) }}"
                                               class="avatar-text avatar-md" title="View Invoice">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            <a href="{{ route('pos.show', $sale) }}" target="_blank"
                                               class="avatar-text avatar-md text-info" title="Print Invoice">
                                                <i class="feather feather-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="feather-shopping-cart fs-30 d-block mb-2"></i>
                                        No transactions yet.
                                        <br>
                                        <a href="{{ route('pos.create') }}" class="btn btn-sm btn-primary mt-2">
                                            <i class="feather-plus me-1"></i> Start New Sale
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
                        of <span id="totalRows">{{ $sales->count() }}</span> entries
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
</style>
@endpush

@push('scripts')
<script>
let toastTimer=null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

document.getElementById('checkAll').addEventListener('change',function(){document.querySelectorAll('.checkbox').forEach(cb=>cb.checked=this.checked);});

let currentPage=1;
function getAllRows(){return Array.from(document.querySelectorAll('.txn-row'));}

function filterAndPaginate(){
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const payment = document.getElementById('paymentFilter').value;
    const status  = document.getElementById('statusFilter').value;
    const perPage = parseInt(document.getElementById('perPageSelect').value);

    const allRows = getAllRows();
    const filtered = allRows.filter(row => {
        const matchSearch  = !search  || row.dataset.search.includes(search);
        const matchPayment = payment === 'all' || row.dataset.payment === payment;
        const matchStatus  = status  === 'all' || row.dataset.status  === status;
        return matchSearch && matchPayment && matchStatus;
    });

    allRows.forEach(r => r.style.display = 'none');
    const total = filtered.length;
    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;
    const start = (currentPage - 1) * perPage;
    const end   = Math.min(start + perPage, total);
    filtered.forEach((r, i) => r.style.display = (i >= start && i < end) ? '' : 'none');

    document.getElementById('showFrom').textContent = total === 0 ? 0 : start + 1;
    document.getElementById('showTo').textContent   = end;
    document.getElementById('totalRows').textContent= total;
    renderPagination(totalPages);
}

function renderPagination(totalPages){
    const ul=document.getElementById('paginationLinks');ul.innerHTML='';
    const prev=document.createElement('li');prev.className=`page-item ${currentPage===1?'disabled':''}`;prev.innerHTML=`<a class="page-link" href="javascript:void(0)">«</a>`;prev.addEventListener('click',()=>{if(currentPage>1){currentPage--;filterAndPaginate();}});ul.appendChild(prev);
    for(let i=1;i<=totalPages;i++){const li=document.createElement('li');li.className=`page-item ${i===currentPage?'active':''}`;li.innerHTML=`<a class="page-link" href="javascript:void(0)">${i}</a>`;li.addEventListener('click',()=>{currentPage=i;filterAndPaginate();});ul.appendChild(li);}
    const next=document.createElement('li');next.className=`page-item ${currentPage===totalPages?'disabled':''}`;next.innerHTML=`<a class="page-link" href="javascript:void(0)">»</a>`;next.addEventListener('click',()=>{if(currentPage<totalPages){currentPage++;filterAndPaginate();}});ul.appendChild(next);
}

document.getElementById('searchInput').addEventListener('input',()=>{currentPage=1;filterAndPaginate();});
document.getElementById('perPageSelect').addEventListener('change',()=>{currentPage=1;filterAndPaginate();});

function exportCSV(){
    const rows=getAllRows().filter(r=>r.style.display!=='none');
    let csv='Invoice No,Customer,Date,Items,Payment,Discount,Total,Status\n';
    rows.forEach(row=>{
        const cells=row.querySelectorAll('td');
        csv+=[cells[2]?.textContent.trim(),cells[3]?.textContent.trim(),cells[4]?.textContent.trim(),cells[5]?.textContent.trim(),cells[6]?.textContent.trim(),cells[7]?.textContent.trim(),cells[8]?.textContent.trim(),cells[9]?.textContent.trim()]
            .map(v=>`"${v}"`).join(',')+'\n';
    });
    const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='transactions.csv';a.click();
}

document.addEventListener('DOMContentLoaded',()=>filterAndPaginate());
</script>
@endpush