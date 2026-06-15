{{-- resources/views/sales/returns/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Sales Returns')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Sales Returns</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Sales</a></li>
            <li class="breadcrumb-item">Returns</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2 flex-wrap">

            {{-- DATE RANGE --}}
            <div class="dropdown" id="dateDropdownWrap">
                <button type="button"
                        class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 px-3"
                        id="dateRangeBtn"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        style="height:34px;border-radius:8px;font-size:13px;min-width:190px;">
                    <i class="feather-calendar fs-13 text-primary"></i>
                    <span id="dateRangeLabel">This Year</span>
                    <i class="feather-chevron-down fs-11 ms-auto opacity-50"></i>
                </button>

                <div class="dropdown-menu dropdown-menu-end p-0"
                     style="width:460px;border-radius:12px;overflow:hidden;box-shadow:0 12px 40px rgba(0,0,0,.15);"
                     id="dateDropdownMenu">
                    <div class="d-flex" style="min-height:260px;">
                        <div style="width:155px;flex-shrink:0;background:#f8fafc;border-right:1px solid #e5e7eb;padding:6px 0;">
                            <div class="px-3 pt-1 pb-1">
                                <span class="fs-10 text-muted text-uppercase fw-semibold" style="letter-spacing:.5px;">Quick Select</span>
                            </div>
                            <a class="drp" data-p="today">Today</a>
                            <a class="drp" data-p="yesterday">Yesterday</a>
                            <a class="drp" data-p="this_week">This Week</a>
                            <a class="drp" data-p="last_week">Last Week</a>
                            <a class="drp" data-p="this_month">This Month</a>
                            <a class="drp" data-p="last_month">Last Month</a>
                            <a class="drp" data-p="last_3months">Last 3 Months</a>
                            <a class="drp active-drp" data-p="this_year">This Year</a>
                            <a class="drp" data-p="last_year">Last Year</a>
                            <hr style="margin:4px 12px;">
                            <a class="drp" data-p="custom">✏️ Custom Range</a>
                        </div>
                        <div class="flex-grow-1 p-3 d-flex flex-column gap-2">
                            <div class="rounded p-2 text-center" style="background:#eff6ff;border:1px solid #bfdbfe;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold mb-1">Selected Period</div>
                                <div class="fw-bold text-primary fs-13" id="rangeDisplay">—</div>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:#fef2f2;border:1px solid #fecaca;">
                                        <div class="fs-10 text-muted text-uppercase fw-semibold">Returns</div>
                                        <div class="fw-bold text-danger fs-14" id="statReturns">0</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:#fefce8;border:1px solid #fef08a;">
                                        <div class="fs-10 text-muted text-uppercase fw-semibold">Refunded</div>
                                        <div class="fw-bold text-warning fs-12" id="statRefunded">₹0</div>
                                    </div>
                                </div>
                            </div>
                            <div id="customDateWrap" style="display:none;">
                                <div class="mb-2">
                                    <label class="fs-11 text-muted fw-semibold mb-1 d-block">From</label>
                                    <input type="date" id="customFrom" class="form-control form-control-sm">
                                </div>
                                <div class="mb-2">
                                    <label class="fs-11 text-muted fw-semibold mb-1 d-block">To</label>
                                    <input type="date" id="customTo" class="form-control form-control-sm">
                                </div>
                                <button type="button" class="btn btn-primary btn-sm w-100"
                                        onclick="applyCustomDate()" style="border-radius:8px;">
                                    <i class="feather-check me-1"></i> Apply
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top" style="background:#f8fafc;">
                        <span class="fs-11 text-muted" id="drpFooter">Showing: This Year</span>
                        <button type="button" class="btn btn-primary btn-sm px-3" style="border-radius:8px;" onclick="closeDateDrop()">Done</button>
                    </div>
                </div>
            </div>

            {{-- REFUND METHOD FILTER --}}
            <div class="dropdown">
                <a class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                   data-bs-toggle="dropdown" data-bs-auto-close="outside"
                   style="height:34px;border-radius:8px;font-size:13px;">
                    <i class="feather-filter fs-13"></i> Filter
                </a>
                <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:200px;border-radius:10px;">
                    <p class="fs-11 text-muted text-uppercase fw-semibold px-2 mb-1">Status</p>
                    <a class="dropdown-item rounded filter-status active-filter" data-status="all">All Status</a>
                    <a class="dropdown-item rounded filter-status" data-status="completed">
                        <span class="wd-7 ht-7 bg-success rounded-circle d-inline-block me-2"></span>Completed
                    </a>
                    <a class="dropdown-item rounded filter-status" data-status="cancelled">
                        <span class="wd-7 ht-7 bg-danger rounded-circle d-inline-block me-2"></span>Cancelled
                    </a>
                    <div class="dropdown-divider"></div>
                    <p class="fs-11 text-muted text-uppercase fw-semibold px-2 mb-1">Refund Method</p>
                    <a class="dropdown-item rounded filter-refund active-filter-refund" data-refund="all">All Methods</a>
                    <a class="dropdown-item rounded filter-refund" data-refund="cash">💵 Cash</a>
                    <a class="dropdown-item rounded filter-refund" data-refund="card">💳 Card</a>
                    <a class="dropdown-item rounded filter-refund" data-refund="gpay">📱 GPay</a>
                    <a class="dropdown-item rounded filter-refund" data-refund="store_credit">🎫 Store Credit</a>
                    <a class="dropdown-item rounded filter-refund" data-refund="exchange">🔄 Exchange</a>
                </div>
            </div>

            {{-- EXPORT --}}
            <div class="dropdown">
                <a class="btn btn-sm btn-outline-secondary d-flex align-items-center px-3"
                   data-bs-toggle="dropdown" style="height:34px;border-radius:8px;font-size:13px;">
                    <i class="feather-download fs-13"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="border-radius:10px;">
                    <a class="dropdown-item" onclick="exportCSV()"><i class="feather-file-text me-2"></i>Export CSV</a>
                    <a class="dropdown-item" onclick="window.print()"><i class="feather-printer me-2"></i>Print</a>
                </div>
            </div>

            <a href="{{ route('sales.index') }}"
               class="btn btn-light btn-sm d-flex align-items-center gap-1 px-3"
               style="height:34px;border-radius:8px;font-size:13px;">
                <i class="feather-shopping-cart fs-13"></i> All Sales
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- Summary Cards --}}
    <div class="row mb-4">
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Returns</p>
                <h4 class="fw-bold mb-0 text-danger">{{ $totalReturns }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Today Returns</p>
                <h4 class="fw-bold mb-0 text-warning">{{ $todayReturns }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Today Refunded</p>
                <h4 class="fw-bold mb-0 text-primary" style="font-size:14px;">₹{{ number_format($todayRefunded, 0) }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Refunded</p>
                <h4 class="fw-bold mb-0 text-success" style="font-size:14px;">₹{{ number_format($totalRefunded, 0) }}</h4>
            </div>
        </div>
    </div>

    {{-- Active Filter Badges --}}
    <div id="activeBadges" class="mb-3 d-flex flex-wrap align-items-center gap-2" style="display:none!important;"></div>

    {{-- Main Table --}}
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
                               placeholder="Search return no, invoice, customer...">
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
                                    <th>Return No</th>
                                    <th>Original Invoice</th>
                                    <th>Customer</th>
                                    <th>Return Date</th>
                                    <th class="text-center">Items</th>
                                    <th class="text-center">Refund Method</th>
                                    <th class="text-end">Restocking Fee</th>
                                    <th class="text-end">Net Refund (₹)</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="returnTableBody">
                                @forelse($returns as $i => $ret)
                                <tr class="return-row"
                                    data-status="{{ $ret->status }}"
                                    data-refund="{{ $ret->refund_method }}"
                                    data-date="{{ $ret->return_date->format('Y-m-d') }}"
                                    data-total="{{ (int) $ret->net_refund_amount }}"
                                    data-search="{{ strtolower($ret->return_no.' '.$ret->sale->invoice_no.' '.($ret->customer->name ?? 'walk-in').' '.($ret->customer->phone ?? '')) }}">

                                    <td class="ps-3">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input checkbox" id="chk_{{ $ret->id }}">
                                            <label class="custom-control-label" for="chk_{{ $ret->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                    <td>
                                        <a href="{{ route('sale-returns.show', $ret) }}" class="fw-bold text-danger">
                                            {{ $ret->return_no }}
                                        </a>
                                    </td>
                                    <td>
                                        <a href="{{ route('sales.show', $ret->sale) }}" class="text-primary fw-semibold fs-13">
                                            {{ $ret->sale->invoice_no }}
                                        </a>
                                        <div class="fs-11 text-muted">{{ $ret->sale->sale_date->format('d M Y') }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $ret->customer->name ?? '—' }}</div>
                                        @if($ret->customer?->phone)
                                        <div class="fs-11 text-muted">{{ $ret->customer->phone }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fs-13">{{ $ret->return_date->format('d M Y') }}</div>
                                        @if($ret->return_time)
                                        <div class="fs-11 text-muted">{{ \Carbon\Carbon::parse($ret->return_time)->format('h:i A') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-soft-danger text-danger">{{ $ret->items->count() }} pcs</span>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $refundIcon = match($ret->refund_method) {
                                                'cash'         => ['💵', 'bg-soft-success',   'text-success'],
                                                'card'         => ['💳', 'bg-soft-info',      'text-info'],
                                                'gpay'         => ['📱', 'bg-soft-primary',   'text-primary'],
                                                'store_credit' => ['🎫', 'bg-soft-warning',   'text-warning'],
                                                'exchange'     => ['🔄', 'bg-soft-secondary', 'text-secondary'],
                                                default        => ['—',  'bg-soft-secondary', 'text-secondary'],
                                            };
                                        @endphp
                                        <span class="badge {{ $refundIcon[1] }} {{ $refundIcon[2] }}">
                                            {{ $refundIcon[0] }} {{ ucwords(str_replace('_', ' ', $ret->refund_method)) }}
                                        </span>
                                    </td>
                                    <td class="text-end text-warning fs-12">
                                        @if($ret->restocking_fee > 0)
                                            ₹{{ number_format($ret->restocking_fee, 2) }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-danger">₹{{ number_format($ret->net_refund_amount, 2) }}</td>
                                    <td class="text-center">
                                        @php
                                            $sm = match($ret->status) {
                                                'completed' => ['bg-soft-success', 'text-success', 'Completed'],
                                                'cancelled' => ['bg-soft-danger',  'text-danger',  'Cancelled'],
                                                default     => ['bg-soft-secondary','text-secondary','—'],
                                            };
                                        @endphp
                                        <span class="badge {{ $sm[0] }} {{ $sm[1] }}">{{ $sm[2] }}</span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="hstack gap-1 justify-content-end">
                                            {{-- <a href="{{ route('sale-returns.show', $ret) }}"
                                               class="avatar-text avatar-md" title="View">
                                                <i class="feather feather-eye"></i>
                                            </a> --}}
                                            <a href="{{ route('sale-returns.invoice', $ret) }}"
                                               class="avatar-text avatar-md text-secondary" title="Print" target="_blank">
                                                <i class="feather feather-printer"></i>
                                            </a>
                                            @if($ret->status !== 'cancelled')
                                            <a href="javascript:void(0);"
                                               class="avatar-text avatar-md text-danger"
                                               onclick="cancelReturn({{ $ret->id }})" title="Cancel Return">
                                                <i class="feather feather-x-circle"></i>
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="12" class="text-center py-5 text-muted">
                                        <i class="feather-rotate-ccw d-block mb-2" style="font-size:36px;opacity:.4"></i>
                                        No sales returns found.
                                        <div class="mt-2">
                                            <a href="{{ route('sales.index') }}" class="btn btn-sm btn-primary">
                                                <i class="feather-shopping-cart me-1"></i> Go to Sales
                                            </a>
                                        </div>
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
                        of <span id="totalRows">{{ $returns->count() }}</span> entries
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
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(130%);transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.t-ok{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.t-err{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.drp{display:block;padding:7px 14px;font-size:13px;color:#374151;cursor:pointer;text-decoration:none;transition:all .1s;border-left:3px solid transparent;}
.drp:hover{background:#eff6ff;color:#1d4ed8;}
.drp.active-drp{background:#eff6ff;color:#1d4ed8;font-weight:600;border-left-color:#3b82f6;}
.filter-status.active-filter,.filter-refund.active-filter-refund{background:#eff6ff;color:#1d4ed8;font-weight:600;}
.btn-filter-on{background:#eff6ff!important;border-color:#3b82f6!important;color:#1d4ed8!important;font-weight:600!important;}
.fbadge{display:inline-flex;align-items:center;gap:4px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:500;}
.fbadge button{background:none;border:none;cursor:pointer;color:#1d4ed8;opacity:.7;font-size:12px;padding:0;line-height:1;}
.fbadge button:hover{opacity:1;}
</style>
@endpush

@push('scripts')
<script>
(function () {
'use strict';

var S = {
    dateFrom   : '',
    dateTo     : '',
    datePreset : 'this_year',
    dateLabel  : 'This Year',
    status     : 'all',
    refund     : 'all',
    page       : 1
};

function toYMD(d) { return d.toISOString().slice(0, 10); }

function dispDate(ymd) {
    var p = ymd.split('-');
    var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    return p[2] + ' ' + months[parseInt(p[1])-1] + ' ' + p[0];
}
function dispRange(f, t) { return f === t ? dispDate(f) : dispDate(f) + ' → ' + dispDate(t); }

function getPresetDates(p) {
    var now = new Date(), y = now.getFullYear(), m = now.getMonth(), d = now.getDate();
    var dow = now.getDay(), today = toYMD(now);
    function ymd(yr, mo, da) { return toYMD(new Date(yr, mo, da)); }
    switch (p) {
        case 'today':       return { from: today, to: today, label: 'Today' };
        case 'yesterday':   var yd=new Date(now);yd.setDate(d-1);return{from:toYMD(yd),to:toYMD(yd),label:'Yesterday'};
        case 'this_week':   var diff=(dow===0)?6:dow-1;var mn=new Date(now);mn.setDate(d-diff);return{from:toYMD(mn),to:today,label:'This Week'};
        case 'last_week':   var df2=(dow===0)?6:dow-1;var lm2=new Date(now);lm2.setDate(d-df2-7);var ls2=new Date(lm2);ls2.setDate(lm2.getDate()+6);return{from:toYMD(lm2),to:toYMD(ls2),label:'Last Week'};
        case 'this_month':  return{from:ymd(y,m,1),to:today,label:'This Month'};
        case 'last_month':  return{from:ymd(y,m-1,1),to:ymd(y,m,0),label:'Last Month'};
        case 'last_3months':var l3=new Date(now);l3.setMonth(m-3);return{from:toYMD(l3),to:today,label:'Last 3 Months'};
        case 'this_year':   return{from:ymd(y,0,1),to:today,label:'This Year'};
        case 'last_year':   return{from:ymd(y-1,0,1),to:ymd(y-1,11,31),label:'Last Year'};
        default: return null;
    }
}

function applyPreset(p) {
    var res = getPresetDates(p); if (!res) return;
    S.dateFrom = res.from; S.dateTo = res.to; S.datePreset = p; S.dateLabel = res.label;
    document.getElementById('customFrom').value = res.from;
    document.getElementById('customTo').value   = res.to;
    document.querySelectorAll('.drp').forEach(function(el){ el.classList.toggle('active-drp', el.getAttribute('data-p') === p); });
    document.getElementById('customDateWrap').style.display  = 'none';
    document.getElementById('rangeDisplay').textContent      = dispRange(res.from, res.to);
    document.getElementById('drpFooter').textContent         = res.label + ': ' + dispRange(res.from, res.to);
    document.getElementById('dateRangeLabel').textContent    = res.label;
    document.getElementById('dateRangeBtn').classList.add('btn-filter-on');
    doFilter();
}

window.applyCustomDate = function() {
    var f = document.getElementById('customFrom').value, t = document.getElementById('customTo').value;
    if (!f || !t) { alert('Please select both dates.'); return; }
    if (f > t)    { alert('From must be before To.'); return; }
    S.dateFrom = f; S.dateTo = t; S.datePreset = 'custom'; S.dateLabel = dispRange(f, t);
    document.getElementById('rangeDisplay').textContent   = dispRange(f, t);
    document.getElementById('drpFooter').textContent      = 'Custom: ' + dispRange(f, t);
    document.getElementById('dateRangeLabel').textContent = dispRange(f, t);
    document.getElementById('dateRangeBtn').classList.add('btn-filter-on');
    doFilter();
};

window.closeDateDrop = function() {
    var dd = bootstrap.Dropdown.getInstance(document.getElementById('dateRangeBtn'));
    if (dd) dd.hide();
};

document.querySelectorAll('.drp').forEach(function(el) {
    el.addEventListener('click', function(e) {
        e.preventDefault();
        var p = this.getAttribute('data-p');
        document.querySelectorAll('.drp').forEach(function(x){ x.classList.remove('active-drp'); });
        this.classList.add('active-drp');
        if (p === 'custom') {
            document.getElementById('customDateWrap').style.display = '';
            document.getElementById('rangeDisplay').textContent     = 'Pick dates below';
        } else { applyPreset(p); }
    });
});

['customFrom','customTo'].forEach(function(id) {
    document.getElementById(id).addEventListener('change', function() {
        var f = document.getElementById('customFrom').value, t = document.getElementById('customTo').value;
        if (f && t && f <= t) document.getElementById('rangeDisplay').textContent = dispRange(f, t);
    });
});

function updateStats() {
    var rows = document.querySelectorAll('.return-row'), bills = 0, rev = 0;
    rows.forEach(function(r) {
        var rd = r.getAttribute('data-date') || '';
        var inRange = (!S.dateFrom || rd >= S.dateFrom) && (!S.dateTo || rd <= S.dateTo);
        if (inRange) {
            bills++;
            if (r.getAttribute('data-status') === 'completed')
                rev += parseInt(r.getAttribute('data-total') || '0', 10);
        }
    });
    document.getElementById('statReturns').textContent  = bills;
    document.getElementById('statRefunded').textContent = '₹' + rev.toLocaleString('en-IN');
}

function doFilter() {
    var search  = document.getElementById('searchInput').value.toLowerCase().trim();
    var perPage = parseInt(document.getElementById('perPageSelect').value, 10);
    var allRows = Array.from(document.querySelectorAll('.return-row'));

    var filtered = allRows.filter(function(row) {
        var rd      = row.getAttribute('data-date') || '';
        var okDate  = (!S.dateFrom || rd >= S.dateFrom) && (!S.dateTo || rd <= S.dateTo);
        var okSt    = (S.status === 'all') || (row.getAttribute('data-status') === S.status);
        var okRef   = (S.refund === 'all') || (row.getAttribute('data-refund') === S.refund);
        var okSrch  = !search || (row.getAttribute('data-search') || '').indexOf(search) !== -1;
        return okDate && okSt && okRef && okSrch;
    });

    allRows.forEach(function(r){ r.style.display = 'none'; });

    var total = filtered.length, totalPages = Math.max(1, Math.ceil(total / perPage));
    if (S.page > totalPages) S.page = 1;
    var start = (S.page - 1) * perPage, end = Math.min(start + perPage, total);
    filtered.forEach(function(r, i){ r.style.display = (i >= start && i < end) ? '' : 'none'; });

    var nd = document.getElementById('noDataRow');
    if (nd) nd.style.display = (total === 0) ? '' : 'none';

    document.getElementById('showFrom').textContent  = total === 0 ? '0' : String(start + 1);
    document.getElementById('showTo').textContent    = String(end);
    document.getElementById('totalRows').textContent = String(total);

    renderPages(totalPages);
    renderBadges();
    updateStats();
}

function renderPages(total) {
    var ul = document.getElementById('paginationLinks'); ul.innerHTML = '';
    function li(html, disabled, active, cb) {
        var el = document.createElement('li');
        el.className = 'page-item' + (disabled?' disabled':'') + (active?' active':'');
        el.innerHTML = '<a class="page-link" href="javascript:void(0);">' + html + '</a>';
        if (!disabled && cb) el.querySelector('a').addEventListener('click', cb);
        return el;
    }
    ul.appendChild(li('«', S.page===1, false, function(){ S.page--; doFilter(); }));
    var win=2, s=Math.max(1,S.page-win), e=Math.min(total,S.page+win);
    if (s > 1) ul.appendChild(li('1', false, false, function(){ S.page=1; doFilter(); }));
    if (s > 2) ul.appendChild(li('…', true, false, null));
    for (var i=s; i<=e; i++) {
        (function(pg){ ul.appendChild(li(pg, false, pg===S.page, function(){ S.page=pg; doFilter(); })); })(i);
    }
    if (e < total-1) ul.appendChild(li('…', true, false, null));
    if (e < total)   ul.appendChild(li(total, false, false, function(){ S.page=total; doFilter(); }));
    ul.appendChild(li('»', S.page===total, false, function(){ S.page++; doFilter(); }));
}

function cap(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

function renderBadges() {
    var c = document.getElementById('activeBadges'), arr = [];
    if (S.datePreset !== 'this_year') arr.push({ lbl: '📅 ' + S.dateLabel, key: 'date' });
    if (S.status !== 'all')          arr.push({ lbl: 'Status: ' + cap(S.status), key: 'status' });
    if (S.refund !== 'all')          arr.push({ lbl: '💳 ' + cap(S.refund.replace('_',' ')), key: 'refund' });
    if (arr.length === 0) { c.style.display = 'none'; return; }
    c.style.display = 'flex';
    c.innerHTML = '<span class="text-muted fs-12 fw-semibold">Active filters:</span>' +
        arr.map(function(b){
            return '<span class="fbadge">'+b.lbl+'<button onclick="clearF(\''+b.key+'\')">✕</button></span>';
        }).join('') +
        '<button onclick="clearAll()" style="background:none;border:none;color:#ef4444;font-size:12px;cursor:pointer;text-decoration:underline;padding:0;">Clear all</button>';
}

window.clearF = function(key) {
    if (key === 'date')   { applyPreset('this_year'); return; }
    if (key === 'status') {
        S.status = 'all';
        document.querySelectorAll('.filter-status').forEach(function(x){ x.classList.remove('active-filter'); });
        document.querySelector('.filter-status[data-status="all"]').classList.add('active-filter');
    }
    if (key === 'refund') {
        S.refund = 'all';
        document.querySelectorAll('.filter-refund').forEach(function(x){ x.classList.remove('active-filter-refund'); });
        document.querySelector('.filter-refund[data-refund="all"]').classList.add('active-filter-refund');
    }
    S.page = 1; doFilter();
};
window.clearAll = function() { ['date','status','refund'].forEach(function(k){ clearF(k); }); };

document.querySelectorAll('.filter-status').forEach(function(el) {
    el.addEventListener('click', function() {
        document.querySelectorAll('.filter-status').forEach(function(x){ x.classList.remove('active-filter'); });
        this.classList.add('active-filter');
        S.status = this.getAttribute('data-status'); S.page = 1; doFilter();
    });
});
document.querySelectorAll('.filter-refund').forEach(function(el) {
    el.addEventListener('click', function() {
        document.querySelectorAll('.filter-refund').forEach(function(x){ x.classList.remove('active-filter-refund'); });
        this.classList.add('active-filter-refund');
        S.refund = this.getAttribute('data-refund'); S.page = 1; doFilter();
    });
});

document.getElementById('searchInput').addEventListener('input', function(){ S.page=1; doFilter(); });
document.getElementById('perPageSelect').addEventListener('change', function(){ S.page=1; doFilter(); });

window.cancelReturn = function(id) {
    if (!confirm('Cancel this return? Stock will be re-marked as sold.')) return;
    fetch('/sales-returns/' + id, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
    }).then(function(r){ return r.json(); }).then(function(data) {
        if (data.status === 'success') { showToast(data.message, 'ok'); setTimeout(function(){ location.reload(); }, 1500); }
        else showToast(data.message, 'err');
    }).catch(function(){ showToast('Something went wrong!', 'err'); });
};

document.getElementById('checkAll').addEventListener('change', function() {
    document.querySelectorAll('.checkbox').forEach(function(cb){ cb.checked = this.checked; }.bind(this));
});

var toastT = null;
window.showToast = function(msg, type) {
    var el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    document.getElementById('toastIcon').textContent    = type==='ok' ? '✅' : '❌';
    el.className = 'ajax-toast ' + (type==='ok' ? 't-ok' : 't-err');
    el.classList.add('show');
    clearTimeout(toastT);
    toastT = setTimeout(function(){ el.classList.remove('show'); }, 4000);
};
window.hideToast = function() { document.getElementById('ajaxToast').classList.remove('show'); };

window.exportCSV = function() {
    var visible = Array.from(document.querySelectorAll('.return-row')).filter(function(r){ return r.style.display !== 'none'; });
    var csv = 'Return No,Invoice No,Customer,Phone,Return Date,Items,Refund Method,Restocking Fee,Net Refund,Status\n';
    visible.forEach(function(row) {
        var c = row.querySelectorAll('td');
        csv += [
            c[2]&&c[2].querySelector('a')          ? c[2].querySelector('a').textContent.trim()          : '',
            c[3]&&c[3].querySelector('a')           ? c[3].querySelector('a').textContent.trim()          : '',
            c[4]&&c[4].querySelector('.fw-semibold')? c[4].querySelector('.fw-semibold').textContent.trim(): '',
            c[4]&&c[4].querySelector('.fs-11')      ? c[4].querySelector('.fs-11').textContent.trim()     : '',
            c[5]&&c[5].querySelector('.fs-13')      ? c[5].querySelector('.fs-13').textContent.trim()     : '',
            c[6] ? c[6].textContent.trim() : '',
            c[7] ? c[7].textContent.trim() : '',
            c[8] ? c[8].textContent.trim() : '',
            c[9] ? c[9].textContent.trim() : '',
            c[10]? c[10].textContent.trim(): '',
        ].map(function(v){ return '"'+(v||'').replace(/"/g,'""')+'"'; }).join(',') + '\n';
    });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
    a.download = 'sale_returns_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
};

document.addEventListener('DOMContentLoaded', function() { applyPreset('this_year'); });

})();
</script>
@endpush