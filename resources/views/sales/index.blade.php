{{-- resources/views/sales/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Sales')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Sales</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Sales</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2 flex-wrap">

            {{-- ✅ DATE RANGE BUTTON --}}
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

                        {{-- LEFT: Presets --}}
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

                        {{-- RIGHT: Info + custom inputs --}}
                        <div class="flex-grow-1 p-3 d-flex flex-column gap-2">

                            {{-- Selected range display --}}
                            <div class="rounded p-2 text-center" style="background:#eff6ff;border:1px solid #bfdbfe;">
                                <div class="fs-10 text-muted text-uppercase fw-semibold mb-1">Selected Period</div>
                                <div class="fw-bold text-primary fs-13" id="rangeDisplay">—</div>
                            </div>

                            {{-- Mini stats --}}
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                                        <div class="fs-10 text-muted text-uppercase fw-semibold">Bills</div>
                                        <div class="fw-bold text-success fs-14" id="statBills">0</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="rounded p-2 text-center" style="background:#fefce8;border:1px solid #fef08a;">
                                        <div class="fs-10 text-muted text-uppercase fw-semibold">Revenue</div>
                                        <div class="fw-bold text-warning fs-12" id="statRevenue">₹0</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Custom inputs (hidden by default) --}}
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

                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top"
                         style="background:#f8fafc;">
                        <span class="fs-11 text-muted" id="drpFooter">Showing: This Year</span>
                        <button type="button" class="btn btn-primary btn-sm px-3"
                                style="border-radius:8px;"
                                onclick="closeDateDrop()">Done</button>
                    </div>
                </div>
            </div>

            {{-- ✅ CUSTOMER FILTER --}}
            <div class="dropdown">
                <button type="button"
                        class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                        id="customerFilterBtn"
                        data-bs-toggle="dropdown"
                        data-bs-auto-close="outside"
                        style="height:34px;border-radius:8px;font-size:13px;white-space:nowrap;">
                    <i class="feather-user fs-13"></i>
                    <span id="customerBtnLabel">All Customers</span>
                    <i class="feather-chevron-down fs-11 ms-1 opacity-50"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0"
                     style="min-width:260px;border-radius:10px;overflow:hidden;box-shadow:0 8px 30px rgba(0,0,0,.12);">
                    <div class="p-2 border-bottom bg-light">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="feather-search" style="font-size:12px;"></i>
                            </span>
                            <input type="text" id="customerSearchInput"
                                   class="form-control border-start-0 ps-1"
                                   placeholder="Search name or mobile..."
                                   autocomplete="off"
                                   style="font-size:13px;">
                        </div>
                    </div>
                    <div id="customerList" style="max-height:300px;overflow-y:auto;">

                        <a class="dropdown-item cust-item active-cust px-3 py-2"
                           data-cid="all" data-name="" data-phone="">
                            <div class="d-flex align-items-center gap-2">
                                <span class="cust-av bg-soft-primary text-primary">
                                    <i class="feather-users" style="font-size:11px;"></i>
                                </span>
                                <span class="fw-semibold fs-13">All Customers</span>
                            </div>
                        </a>

                        <a class="dropdown-item cust-item px-3 py-2"
                           data-cid="walkin" data-name="walk-in" data-phone="">
                            <div class="d-flex align-items-center gap-2">
                                <span class="cust-av bg-soft-warning text-warning">
                                    <i class="feather-user-x" style="font-size:11px;"></i>
                                </span>
                                <div>
                                    <div class="fw-semibold fs-13">Walk-in Customer</div>
                                    <div class="fs-11 text-muted">No contact linked</div>
                                </div>
                            </div>
                        </a>

                        @php $uniqueCustomers = $sales->pluck('customer')->filter()->unique('id')->sortBy('name'); @endphp
                        @if($uniqueCustomers->count() > 0)
                            <div class="dropdown-divider my-0"></div>
                            <div class="px-3 py-1" style="background:#f8fafc;">
                                <span class="fs-10 text-muted text-uppercase fw-semibold">Contacts</span>
                            </div>
                            @foreach($uniqueCustomers as $cust)
                            <a class="dropdown-item cust-item cust-searchable px-3 py-2"
                               data-cid="{{ $cust->id }}"
                               data-name="{{ strtolower($cust->name) }}"
                               data-phone="{{ strtolower($cust->phone ?? '') }}">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="cust-av bg-soft-success text-success fw-bold">
                                        {{ strtoupper(substr($cust->name,0,1)) }}
                                    </span>
                                    <div>
                                        <div class="fw-semibold fs-13">{{ $cust->name }}</div>
                                        @if($cust->phone)
                                        <div class="fs-11 text-muted">📱 {{ $cust->phone }}</div>
                                        @endif
                                    </div>
                                </div>
                            </a>
                            @endforeach
                        @endif

                        <div id="custNoResult" style="display:none;padding:12px;text-align:center;font-size:13px;color:#9ca3af;">
                            No customers found
                        </div>
                    </div>
                </div>
            </div>

            {{-- STATUS / PAYMENT FILTER --}}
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
                    <a class="dropdown-item rounded filter-status" data-status="suspended">
                        <span class="wd-7 ht-7 bg-warning rounded-circle d-inline-block me-2"></span>Suspended
                    </a>
                    <a class="dropdown-item rounded filter-status" data-status="cancelled">
                        <span class="wd-7 ht-7 bg-danger rounded-circle d-inline-block me-2"></span>Cancelled
                    </a>
                    <div class="dropdown-divider"></div>
                    <p class="fs-11 text-muted text-uppercase fw-semibold px-2 mb-1">Payment</p>
                    <a class="dropdown-item rounded filter-payment active-filter-pay" data-pay="all">All Payment</a>
                    <a class="dropdown-item rounded filter-payment" data-pay="cash">💵 Cash</a>
                    <a class="dropdown-item rounded filter-payment" data-pay="card">💳 Card</a>
                    <a class="dropdown-item rounded filter-payment" data-pay="gpay">📱 GPay</a>
                    <a class="dropdown-item rounded filter-payment" data-pay="multiple">🔀 Multiple</a>
                    <a class="dropdown-item rounded filter-payment" data-pay="credit">📋 Credit</a>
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

            <a href="{{ route('sales.create') }}"
               class="btn btn-primary btn-sm d-flex align-items-center gap-1 px-3"
               style="height:34px;border-radius:8px;font-size:13px;white-space:nowrap;">
                <i class="feather-plus fs-13"></i> New Sale
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    {{-- Summary Cards --}}
    <div class="row mb-4">
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Bills</p>
                <h4 class="fw-bold mb-0">{{ $totalSales }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Today Bills</p>
                <h4 class="fw-bold mb-0 text-primary">{{ $todaySales }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Today Revenue</p>
                <h4 class="fw-bold mb-0 text-success" style="font-size:14px;">₹{{ number_format($todayRevenue,0) }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Suspended</p>
                <h4 class="fw-bold mb-0 text-warning">{{ $pendingCount }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Cancelled</p>
                <h4 class="fw-bold mb-0 text-danger">{{ $cancelledCount }}</h4>
            </div>
        </div>
        <div class="col-6 col-lg-2 mb-3">
            <div class="card text-center p-3 h-100">
                <p class="fs-11 text-muted text-uppercase fw-semibold mb-1">Total Revenue</p>
                <h4 class="fw-bold mb-0 text-primary" style="font-size:14px;">₹{{ number_format($totalRevenue,0) }}</h4>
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
                               placeholder="Search invoice, customer...">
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
                                    <th>Invoice No</th>
                                    <th>Customer</th>
                                    <th>Date & Time</th>
                                    <th>Sales Person</th>
                                    <th class="text-center">Items</th>
                                    <th class="text-center">Metal</th>
                                    <th class="text-center">Payment</th>
                                    <th class="text-end">Discount</th>
                                    <th class="text-end">Tax (GST)</th>
                                    <th class="text-end">Total (₹)</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="saleTableBody">
                              @forelse($sales as $i => $sale)
@php
    $tax        = $sale->cgst_amount + $sale->sgst_amount;
    $custId     = $sale->contact_id ? (string)$sale->contact_id : 'walkin';
    $returnInfo = $returnsBySale[$sale->id] ?? null;
    $netAmount  = $returnInfo
                    ? $sale->total_amount - $returnInfo->total_refunded
                    : $sale->total_amount;
    $creditInfo = $creditsBySale[$sale->id] ?? null;

     $metals = $sale->items
                ->pluck('metal_type')
                ->filter()
                ->map(fn($m) => strtolower(trim($m)))
                ->unique()
                ->values();

            $metalStr = $metals->implode(' ');
@endphp
<tr class="sale-row"
    data-status="{{ $sale->status }}"
    data-pay="{{ $sale->payment_type }}"
    data-date="{{ $sale->sale_date->format('Y-m-d') }}"
    data-cid="{{ $custId }}"
    data-total="{{ (int)$sale->total_amount }}"
    data-search="{{ strtolower($sale->invoice_no.' '.($sale->customer->name ?? 'walk-in').' '.($sale->customer->phone ?? '').' '.($sale->salesPerson->name ?? '').' '.$metalStr) }}">

    <td class="ps-3">
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input checkbox" id="chk_{{ $sale->id }}">
            <label class="custom-control-label" for="chk_{{ $sale->id }}"></label>
        </div>
    </td>
    <td class="text-muted fs-12">{{ $i + 1 }}</td>
    <td>
        <a href="{{ route('sales.show', $sale) }}" class="fw-bold text-primary">
            {{ $sale->invoice_no }}
        </a>
        {{-- ✅ Return badge --}}
        @if($returnInfo)
        <div class="mt-1">
            <a href="{{ route('sale-returns.index') }}?sale={{ $sale->id }}"
               class="badge bg-soft-danger text-danger" style="font-size:10px;text-decoration:none;"
               title="{{ $returnInfo->return_count }} return(s) — ₹{{ number_format($returnInfo->total_refunded,2) }} refunded">
                ↩ {{ $returnInfo->return_count }} Return{{ $returnInfo->return_count > 1 ? 's' : '' }}
            </a>
        </div>
        @endif
        {{-- Credit balance badge --}}
@if($creditInfo)
<div class="mt-1">
    <span class="badge"
          style="font-size:10px;background:#fef3c7;color:#92400e;border:1px solid #fde68a;"
          title="Credit balance: ₹{{ number_format($creditInfo->balance_amount,2) }}">
        📋 ₹{{ number_format($creditInfo->balance_amount,0) }} due
        @if($creditInfo->status === 'overdue')
        ⚠
        @endif
    </span>
</div>
@endif
    </td>
 <td>
    <div class="d-flex align-items-center gap-1">
        <div>
            <div class="fw-semibold">{{ $sale->customer->name ?? '—' }}</div>
            @if($sale->customer?->phone)
            <div class="fs-11 text-muted">{{ $sale->customer->phone }}</div>
            @endif
            @if(!$sale->contact_id)
            <div class="fs-10 text-muted opacity-60">Walk-in</div>
            @endif
        </div>

        {{-- ✅ Always show Add Customer button on every row --}}
        <button type="button"
                class="btn btn-sm p-0 ms-1"
                style="line-height:1;background:none;border:none;color:#f59e0b;"
                title="Add / Change Customer"
                onclick="openAddCustomerForSale({{ $sale->id }}, '{{ addslashes($sale->customer->name ?? '') }}', '{{ $sale->customer->phone ?? '' }}')"
                onmouseenter="this.style.color='#d97706';this.style.transform='scale(1.2)'"
                onmouseleave="this.style.color='#f59e0b';this.style.transform='scale(1)'">
            <i class="feather-user-plus" style="font-size:12px;"></i>
        </button>
    </div>
</td>
    <td>
        <div class="fs-13">{{ $sale->sale_date->format('d M Y') }}</div>
        @if($sale->sale_time)
        <div class="fs-11 text-muted">{{ \Carbon\Carbon::parse($sale->sale_time)->format('h:i A') }}</div>
        @endif
    </td>
    <td class="fs-12 text-muted">{{ $sale->salesPerson->name ?? '—' }}</td>
    <td class="text-center">
        <span class="badge bg-soft-primary text-primary">{{ $sale->items->count() }} pcs</span>
    </td>

    <td class="text-center">
                @if($metals->isEmpty())
                    <span class="text-muted fs-12">—</span>
                @else
                    @foreach($metals as $metal)
                        @php
                            [$mbg, $mtc] = match($metal) {
                                'gold'     => ['#fef9c3', '#92400e'],
                                'silver'   => ['#f1f5f9', '#475569'],
                                'platinum' => ['#f0fdf4', '#166534'],
                                'diamond'  => ['#eff6ff', '#1e40af'],
                                default    => ['#f3f4f6', '#374151'],
                            };
                            $micon = match($metal) {
                                'gold'     => '🥇',
                                'silver'   => '🥈',
                                'platinum' => '💎',
                                default    => '⚪',
                            };
                        @endphp
                        <span style="display:inline-flex;align-items:center;gap:3px;
                                     background:{{ $mbg }};color:{{ $mtc }};
                                     border-radius:20px;padding:2px 8px;
                                     font-size:11px;font-weight:600;
                                     white-space:nowrap;margin:1px;">
                            {{ $micon }} {{ ucfirst($metal) }}
                        </span>
                    @endforeach
                @endif
            </td>

    <td class="text-center">
        @php
            $payIcon = match($sale->payment_type) {
                'cash'     => ['💵','bg-soft-success','text-success'],
                'card'     => ['💳','bg-soft-info','text-info'],
                'gpay'     => ['📱','bg-soft-primary','text-primary'],
                'multiple' => ['🔀','bg-soft-warning','text-warning'],
                'credit'   => ['📋','bg-soft-danger','text-danger'],
                default    => ['—','bg-soft-secondary','text-secondary'],
            };
        @endphp
        <span class="badge {{ $payIcon[1] }} {{ $payIcon[2] }}">
            {{ $payIcon[0] }} {{ ucfirst($sale->payment_type) }}
        </span>
    </td>
    <td class="text-end text-danger fs-12">
        @if($sale->discount_amount > 0)
            -₹{{ number_format($sale->discount_amount, 2) }}
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
    <td class="text-end fs-12 text-muted">₹{{ number_format($tax, 2) }}</td>

    {{-- ✅ TOTAL COLUMN — shows sale total + return deduction --}}
    <td class="text-end">
        @if($returnInfo)
            {{-- Strikethrough original, show net below --}}
            <div class="text-muted fs-11" style="text-decoration:line-through;">
                ₹{{ number_format($sale->total_amount, 2) }}
            </div>
            <div class="fw-bold text-danger fs-13">
                ₹{{ number_format(max(0, $netAmount), 2) }}
            </div>
            <div class="fs-10 text-danger opacity-75">
                -₹{{ number_format($returnInfo->total_refunded, 2) }} returned
            </div>
        @else
            <div class="fw-bold text-success">₹{{ number_format($sale->total_amount, 2) }}</div>
        @endif
    </td>

    <td class="text-center">
        @php
            $sm = match($sale->status) {
                'completed' => ['bg-soft-success','text-success','Completed'],
                'suspended' => ['bg-soft-warning','text-warning','Suspended'],
                'cancelled' => ['bg-soft-danger','text-danger','Cancelled'],
                default     => ['bg-soft-secondary','text-secondary','—'],
            };
        @endphp
        <span class="badge {{ $sm[0] }} {{ $sm[1] }}">{{ $sm[2] }}</span>
        {{-- ✅ Partially/fully returned sub-badge --}}
        @if($returnInfo)
            @php
                $totalItems    = $sale->items->count();
                $returnedCount = \App\Models\SaleReturnItem::whereHas('saleReturn', fn($q) =>
                    $q->where('status','completed')->where('sales_transaction_id', $sale->id))
                    ->count();
            @endphp
            @if($returnedCount >= $totalItems)
                <div><span class="badge bg-soft-danger text-danger" style="font-size:10px">Full Return</span></div>
            @else
                <div><span class="badge bg-soft-warning text-warning" style="font-size:10px">Part Return</span></div>
            @endif
        @endif
    </td>

    <td class="text-end pe-3">
        <div class="hstack gap-1 justify-content-end">
            <a href="{{ route('sales.show', $sale) }}" class="avatar-text avatar-md" title="View">
                <i class="feather feather-eye"></i>
            </a>
            <a href="{{ route('sales.invoice', $sale) }}" class="avatar-text avatar-md text-secondary" title="Print" target="_blank">
                <i class="feather feather-printer"></i>
            </a>
            @if($sale->status !== 'cancelled')
            {{-- <a href="{{ route('sales.edit', $sale) }}" class="avatar-text avatar-md text-warning" title="Edit">
                <i class="feather feather-edit-2"></i>
            </a> --}}
            {{-- ✅ Return button — only if unreturned items exist --}}
            @php
                $saleItemIds      = $sale->items->pluck('id')->toArray();
                $allItemsReturned = count($saleItemIds) > 0 &&
                                    count(array_diff($saleItemIds, $returnedItemIds)) === 0;
            @endphp
            @if(!$allItemsReturned && count($saleItemIds) > 0)
            <a href="{{ route('sale-returns.create', $sale) }}"
               class="avatar-text avatar-md text-info" title="Process Return">
                <i class="feather feather-rotate-ccw"></i>
            </a>
            @endif
            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger"
               onclick="cancelSale({{ $sale->id }})" title="Cancel">
                <i class="feather feather-x-circle"></i>
            </a>
            @endif
        </div>
    </td>
</tr>
@empty
{{-- empty state unchanged --}}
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

{{-- ═══ EDIT CUSTOMER OFFCANVAS ═══ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="editCustomerCanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:400px;">
    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#1a3558,#25527e);">
        <div>
            <h6 class="offcanvas-title fw-bold text-white mb-0">
                <i class="feather-user-check me-2 text-warning"></i>Edit Customer
            </h6>
            <div class="fs-11 text-white opacity-60 mt-1" id="editCustSubtitle">
                Update contact details
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-3"
                data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body p-4">

        <div id="editCustAlert" class="d-none mb-3"></div>

        <input type="hidden" id="editCustId">

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">
                Full Name <span class="text-danger">*</span>
            </label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-user"></i></div>
                <input type="text" id="ec_name" class="form-control"
                       placeholder="Customer full name">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Mobile Number</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-phone"></i></div>
                <input type="tel" id="ec_phone" class="form-control"
                       placeholder="10-digit mobile">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">WhatsApp Number</label>
            <div class="input-group">
                <div class="input-group-text"
                     style="background:#25d366;border-color:#25d366;">
                    <i class="feather-message-circle text-white"></i>
                </div>
                <input type="tel" id="ec_whatsapp" class="form-control"
                       placeholder="WhatsApp number">
                <button type="button" class="btn btn-outline-secondary fs-11 px-2"
                        onclick="document.getElementById('ec_whatsapp').value=document.getElementById('ec_phone').value">
                    Copy
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Email</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-mail"></i></div>
                <input type="email" id="ec_email" class="form-control"
                       placeholder="email@example.com">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">City</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-map-pin"></i></div>
                <input type="text" id="ec_city" class="form-control"
                       placeholder="City">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">State</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-map"></i></div>
                <input type="text" id="ec_state" class="form-control"
                       placeholder="State">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">Address</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-home"></i></div>
                <textarea id="ec_address" class="form-control"
                          placeholder="Full address..." rows="2"></textarea>
            </div>
        </div>

        {{-- Last updated info --}}
        <div id="editCustMeta" class="d-none mb-3 rounded p-2"
             style="background:#f8fafc;border:1px solid #e2e8f0;font-size:11px;color:#64748b;">
        </div>

        <div class="d-grid gap-2">
            <button type="button" class="btn btn-primary fw-bold"
                    id="saveEditCustBtn" onclick="saveEditCustomer()"
                    style="height:46px;">
                <span class="spinner-border spinner-border-sm me-2 d-none"
                      id="ecSaveSpinner"></span>
                <i class="feather-save me-2" id="ecSaveIcon"></i>
                <span id="ecSaveTxt">Update Customer</span>
            </button>
            <button type="button" class="btn btn-light"
                    data-bs-dismiss="offcanvas">Cancel</button>
        </div>

    </div>
</div>

{{-- ═══ ADD CUSTOMER FOR WALK-IN SALE ═══ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="addCustForSaleCanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:400px;">
    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#92400e,#d97706);">
        <div>
            <h6 class="offcanvas-title fw-bold text-white mb-0">
                <i class="feather-user-plus me-2"></i>Add Customer
            </h6>
            <div class="fs-11 text-white opacity-70 mt-1">
                Link a contact to this walk-in sale
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-3"
                data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body p-4">

        <div id="addCustSaleAlert" class="d-none mb-3"></div>
        <input type="hidden" id="addCustSaleId">

        <div class="mb-3 rounded p-2"
             style="background:#fef3c7;border:1px solid #fde68a;font-size:12px;color:#92400e;">
            <i class="feather-info me-1"></i>
            This will create a new contact and link it to the walk-in sale.
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">
                Full Name <span class="text-danger">*</span>
            </label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-user"></i></div>
                <input type="text" id="ac_name" class="form-control"
                       placeholder="Customer full name">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Mobile Number</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-phone"></i></div>
                <input type="tel" id="ac_phone" class="form-control"
                       placeholder="10-digit mobile">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">WhatsApp Number</label>
            <div class="input-group">
                <div class="input-group-text"
                     style="background:#25d366;border-color:#25d366;">
                    <i class="feather-message-circle text-white"></i>
                </div>
                <input type="tel" id="ac_whatsapp" class="form-control"
                       placeholder="WhatsApp number">
                <button type="button" class="btn btn-outline-secondary fs-11 px-2"
                        onclick="document.getElementById('ac_whatsapp').value=document.getElementById('ac_phone').value">
                    Copy
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Email</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-mail"></i></div>
                <input type="email" id="ac_email" class="form-control"
                       placeholder="email@example.com">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">City</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-map-pin"></i></div>
                <input type="text" id="ac_city" class="form-control"
                       placeholder="City">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">Address</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-home"></i></div>
                <textarea id="ac_address" class="form-control"
                          placeholder="Full address..." rows="2"></textarea>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="button" class="btn btn-warning fw-bold"
                    id="saveAddCustBtn" onclick="saveAddCustomerForSale()"
                    style="height:46px;color:#fff;">
                <span class="spinner-border spinner-border-sm me-2 d-none"
                      id="acSaveSpinner"></span>
                <i class="feather-user-plus me-2" id="acSaveIcon"></i>
                <span id="acSaveTxt">Save & Link Customer</span>
            </button>
            <button type="button" class="btn btn-light"
                    data-bs-dismiss="offcanvas">Cancel</button>
        </div>

    </div>
</div>

@endsection

@push('styles')
<style>
/* Toast */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(130%);transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.t-ok{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.t-err{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
/* Date presets */
.drp{display:block;padding:7px 14px;font-size:13px;color:#374151;cursor:pointer;text-decoration:none;transition:all .1s;border-left:3px solid transparent;}
.drp:hover{background:#eff6ff;color:#1d4ed8;}
.drp.active-drp{background:#eff6ff;color:#1d4ed8;font-weight:600;border-left-color:#3b82f6;}
/* Customer */
.cust-av{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;}
.cust-item{cursor:pointer;border-left:3px solid transparent;transition:background .1s;}
.cust-item:hover{background:#f8fafc;}
.cust-item.active-cust{background:#eff6ff!important;border-left-color:#3b82f6;}
/* Filter active */
.filter-status.active-filter,.filter-payment.active-filter-pay{background:#eff6ff;color:#1d4ed8;font-weight:600;}
/* Button highlight when filter active */
.btn-filter-on{background:#eff6ff!important;border-color:#3b82f6!important;color:#1d4ed8!important;font-weight:600!important;}
/* Badges */
.fbadge{display:inline-flex;align-items:center;gap:4px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:500;}
.fbadge button{background:none;border:none;cursor:pointer;color:#1d4ed8;opacity:.7;font-size:12px;padding:0;line-height:1;}
.fbadge button:hover{opacity:1;}
</style>
@endpush

@push('scripts')
<script>
(function () {
'use strict';

/* ══════════════════════════
   STATE
══════════════════════════ */
var S = {
    dateFrom    : '',   // YYYY-MM-DD
    dateTo      : '',   // YYYY-MM-DD
    datePreset  : 'this_year',
    dateLabel   : 'This Year',
    customer    : 'all',
    customerLbl : 'All Customers',
    status      : 'all',
    pay         : 'all',
    page        : 1
};

/* ══════════════════════════
   DATE UTILITIES
══════════════════════════ */
function toYMD(d) { return d.toISOString().slice(0, 10); }

function dispDate(ymd) {
    var p = ymd.split('-');
    var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    return p[2] + ' ' + months[parseInt(p[1])-1] + ' ' + p[0];
}

function dispRange(f, t) {
    return f === t ? dispDate(f) : dispDate(f) + ' → ' + dispDate(t);
}

function getPresetDates(p) {
    var now  = new Date();
    var y    = now.getFullYear();
    var m    = now.getMonth();
    var d    = now.getDate();
    var dow  = now.getDay(); // 0=Sun
    var today = toYMD(now);

    function ymd(yr, mo, da) {
        var dt = new Date(yr, mo, da);
        return toYMD(dt);
    }

    switch (p) {
        case 'today':
            return { from: today, to: today, label: 'Today' };
        case 'yesterday':
            var yd = new Date(now); yd.setDate(d - 1);
            var yds = toYMD(yd);
            return { from: yds, to: yds, label: 'Yesterday' };
        case 'this_week':
            var diff = (dow === 0) ? 6 : dow - 1; // Mon=0
            var mon = new Date(now); mon.setDate(d - diff);
            return { from: toYMD(mon), to: today, label: 'This Week' };
        case 'last_week':
            var diff2 = (dow === 0) ? 6 : dow - 1;
            var lm = new Date(now); lm.setDate(d - diff2 - 7);
            var ls = new Date(lm); ls.setDate(lm.getDate() + 6);
            return { from: toYMD(lm), to: toYMD(ls), label: 'Last Week' };
        case 'this_month':
            return { from: ymd(y, m, 1), to: today, label: 'This Month' };
        case 'last_month':
            return { from: ymd(y, m-1, 1), to: ymd(y, m, 0), label: 'Last Month' };
        case 'last_3months':
            var l3 = new Date(now); l3.setMonth(m - 3);
            return { from: toYMD(l3), to: today, label: 'Last 3 Months' };
        case 'this_year':
            return { from: ymd(y, 0, 1), to: today, label: 'This Year' };
        case 'last_year':
            return { from: ymd(y-1, 0, 1), to: ymd(y-1, 11, 31), label: 'Last Year' };
        default:
            return null;
    }
}

/* ══════════════════════════
   APPLY PRESET
══════════════════════════ */
function applyPreset(p) {
    var res = getPresetDates(p);
    if (!res) return;

    S.dateFrom   = res.from;
    S.dateTo     = res.to;
    S.datePreset = p;
    S.dateLabel  = res.label;

    // pre-fill custom inputs
    document.getElementById('customFrom').value = res.from;
    document.getElementById('customTo').value   = res.to;

    // highlight active preset
    document.querySelectorAll('.drp').forEach(function(el) {
        el.classList.toggle('active-drp', el.getAttribute('data-p') === p);
    });

    // hide custom inputs
    document.getElementById('customDateWrap').style.display = 'none';

    // update UI text
    document.getElementById('rangeDisplay').textContent   = dispRange(res.from, res.to);
    document.getElementById('drpFooter').textContent      = res.label + ': ' + dispRange(res.from, res.to);
    document.getElementById('dateRangeLabel').textContent = res.label;
    document.getElementById('dateRangeBtn').classList.add('btn-filter-on');

    doFilter();
}

/* ══════════════════════════
   APPLY CUSTOM DATE
══════════════════════════ */
window.applyCustomDate = function() {
    var f = document.getElementById('customFrom').value;
    var t = document.getElementById('customTo').value;
    if (!f || !t) { alert('Please select both From and To dates.'); return; }
    if (f > t)    { alert('From date must be before To date.'); return; }

    S.dateFrom   = f;
    S.dateTo     = t;
    S.datePreset = 'custom';
    S.dateLabel  = dispRange(f, t);

    document.getElementById('rangeDisplay').textContent   = dispRange(f, t);
    document.getElementById('drpFooter').textContent      = 'Custom: ' + dispRange(f, t);
    document.getElementById('dateRangeLabel').textContent = dispRange(f, t);
    document.getElementById('dateRangeBtn').classList.add('btn-filter-on');

    doFilter();
};

/* ══════════════════════════
   CLOSE DROPDOWN
══════════════════════════ */
window.closeDateDrop = function() {
    var btn = document.getElementById('dateRangeBtn');
    var dd  = bootstrap.Dropdown.getInstance(btn);
    if (dd) dd.hide();
};

/* ══════════════════════════
   PRESET CLICK
══════════════════════════ */
document.querySelectorAll('.drp').forEach(function(el) {
    el.addEventListener('click', function(e) {
        e.preventDefault();
        var p = this.getAttribute('data-p');

        document.querySelectorAll('.drp').forEach(function(x){ x.classList.remove('active-drp'); });
        this.classList.add('active-drp');

        if (p === 'custom') {
            document.getElementById('customDateWrap').style.display = '';
            document.getElementById('rangeDisplay').textContent     = 'Pick dates below';
        } else {
            applyPreset(p);
        }
    });
});

/* ══════════════════════════
   CUSTOM INPUT PREVIEW
══════════════════════════ */
['customFrom','customTo'].forEach(function(id) {
    document.getElementById(id).addEventListener('change', function() {
        var f = document.getElementById('customFrom').value;
        var t = document.getElementById('customTo').value;
        if (f && t && f <= t) {
            document.getElementById('rangeDisplay').textContent = dispRange(f, t);
        }
    });
});

/* ══════════════════════════
   MINI STATS
══════════════════════════ */
function updateStats() {
    var rows = document.querySelectorAll('.sale-row');
    var bills = 0, rev = 0;
    rows.forEach(function(row) {
        var rd = row.getAttribute('data-date') || '';
        var inRange = (!S.dateFrom || rd >= S.dateFrom) && (!S.dateTo || rd <= S.dateTo);
        if (inRange) {
            bills++;
            if (row.getAttribute('data-status') === 'completed') {
                rev += parseInt(row.getAttribute('data-total') || '0', 10);
            }
        }
    });
    document.getElementById('statBills').textContent   = bills;
    document.getElementById('statRevenue').textContent = '₹' + rev.toLocaleString('en-IN');
}

/* ══════════════════════════
   CORE FILTER + PAGINATE
══════════════════════════ */
function doFilter() {
    var search    = document.getElementById('searchInput').value.toLowerCase().trim();
    var perPage   = parseInt(document.getElementById('perPageSelect').value, 10);
    var allRows   = Array.from(document.querySelectorAll('.sale-row'));

    var filtered = allRows.filter(function(row) {
        var rd = row.getAttribute('data-date') || '';

        /* date */
        var okDate = (!S.dateFrom || rd >= S.dateFrom) && (!S.dateTo || rd <= S.dateTo);

        /* status */
        var okStatus = (S.status === 'all') || (row.getAttribute('data-status') === S.status);

        /* payment */
        var okPay = (S.pay === 'all') || (row.getAttribute('data-pay') === S.pay);

        /* customer */
        var cid = row.getAttribute('data-cid') || 'walkin';
        var okCust = true;
        if (S.customer === 'walkin') {
            okCust = (cid === 'walkin');
        } else if (S.customer !== 'all') {
            okCust = (cid === String(S.customer));
        }

        /* search */
        var okSearch = !search || (row.getAttribute('data-search') || '').indexOf(search) !== -1;

        return okDate && okStatus && okPay && okCust && okSearch;
    });

    /* hide all */
    allRows.forEach(function(r) { r.style.display = 'none'; });

    var total      = filtered.length;
    var totalPages = Math.max(1, Math.ceil(total / perPage));
    if (S.page > totalPages) S.page = 1;
    var start = (S.page - 1) * perPage;
    var end   = Math.min(start + perPage, total);

    filtered.forEach(function(r, i) {
        r.style.display = (i >= start && i < end) ? '' : 'none';
    });

    /* noData row */
    var nd = document.getElementById('noDataRow');
    if (nd) nd.style.display = (total === 0) ? '' : 'none';

    document.getElementById('showFrom').textContent  = total === 0 ? '0' : String(start + 1);
    document.getElementById('showTo').textContent    = String(end);
    document.getElementById('totalRows').textContent = String(total);

    renderPages(totalPages);
    renderBadges();
    updateStats();
}

/* ══════════════════════════
   PAGINATION
══════════════════════════ */
function renderPages(total) {
    var ul = document.getElementById('paginationLinks');
    ul.innerHTML = '';

    function li(html, disabled, active, cb) {
        var el = document.createElement('li');
        el.className = 'page-item' + (disabled?' disabled':'') + (active?' active':'');
        el.innerHTML = '<a class="page-link" href="javascript:void(0);">' + html + '</a>';
        if (!disabled && cb) el.querySelector('a').addEventListener('click', cb);
        return el;
    }

    ul.appendChild(li('«', S.page===1, false, function(){ S.page--; doFilter(); }));

    var win = 2, s = Math.max(1, S.page-win), e = Math.min(total, S.page+win);
    if (s > 1) ul.appendChild(li('1', false, false, function(){ S.page=1; doFilter(); }));
    if (s > 2) ul.appendChild(li('…', true, false, null));
    for (var i = s; i <= e; i++) {
        (function(pg){ ul.appendChild(li(pg, false, pg===S.page, function(){ S.page=pg; doFilter(); })); })(i);
    }
    if (e < total-1) ul.appendChild(li('…', true, false, null));
    if (e < total)   ul.appendChild(li(total, false, false, function(){ S.page=total; doFilter(); }));

    ul.appendChild(li('»', S.page===total, false, function(){ S.page++; doFilter(); }));
}

/* ══════════════════════════
   ACTIVE FILTER BADGES
══════════════════════════ */
function renderBadges() {
    var c   = document.getElementById('activeBadges');
    var arr = [];

    if (S.datePreset !== 'this_year') arr.push({ lbl: '📅 ' + S.dateLabel, key: 'date' });
    if (S.status !== 'all')          arr.push({ lbl: 'Status: ' + cap(S.status), key: 'status' });
    if (S.pay    !== 'all')          arr.push({ lbl: '💳 ' + cap(S.pay), key: 'pay' });
    if (S.customer !== 'all')        arr.push({ lbl: '👤 ' + S.customerLbl, key: 'cust' });

    if (arr.length === 0) { c.style.display = 'none'; return; }
    c.style.display = 'flex';
    c.innerHTML = '<span class="text-muted fs-12 fw-semibold">Active filters:</span>' +
        arr.map(function(b) {
            return '<span class="fbadge">' + b.lbl +
                   '<button onclick="clearF(\'' + b.key + '\')">✕</button></span>';
        }).join('') +
        '<button onclick="clearAll()" style="background:none;border:none;color:#ef4444;font-size:12px;cursor:pointer;text-decoration:underline;padding:0;">Clear all</button>';
}

function cap(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

window.clearF = function(key) {
    if (key === 'date')   { applyPreset('this_year'); return; }
    if (key === 'status') {
        S.status = 'all';
        document.querySelectorAll('.filter-status').forEach(function(x){ x.classList.remove('active-filter'); });
        document.querySelector('.filter-status[data-status="all"]').classList.add('active-filter');
    }
    if (key === 'pay') {
        S.pay = 'all';
        document.querySelectorAll('.filter-payment').forEach(function(x){ x.classList.remove('active-filter-pay'); });
        document.querySelector('.filter-payment[data-pay="all"]').classList.add('active-filter-pay');
    }
    if (key === 'cust') {
        S.customer = 'all'; S.customerLbl = 'All Customers';
        document.querySelectorAll('.cust-item').forEach(function(x){ x.classList.remove('active-cust'); });
        document.querySelector('.cust-item[data-cid="all"]').classList.add('active-cust');
        document.getElementById('customerFilterBtn').classList.remove('btn-filter-on');
        document.getElementById('customerBtnLabel').textContent = 'All Customers';
    }
    S.page = 1; doFilter();
};

window.clearAll = function() { ['date','status','pay','cust'].forEach(function(k){ clearF(k); }); };

/* ══════════════════════════
   STATUS / PAYMENT
══════════════════════════ */
document.querySelectorAll('.filter-status').forEach(function(el) {
    el.addEventListener('click', function() {
        document.querySelectorAll('.filter-status').forEach(function(x){ x.classList.remove('active-filter'); });
        this.classList.add('active-filter');
        S.status = this.getAttribute('data-status');
        S.page = 1; doFilter();
    });
});
document.querySelectorAll('.filter-payment').forEach(function(el) {
    el.addEventListener('click', function() {
        document.querySelectorAll('.filter-payment').forEach(function(x){ x.classList.remove('active-filter-pay'); });
        this.classList.add('active-filter-pay');
        S.pay = this.getAttribute('data-pay');
        S.page = 1; doFilter();
    });
});

/* ══════════════════════════
   CUSTOMER
══════════════════════════ */
document.getElementById('customerList').addEventListener('click', function(e) {
    var item = e.target.closest('.cust-item');
    if (!item) return;
    e.preventDefault();

    S.customer    = item.getAttribute('data-cid');
    var nameEl    = item.querySelector('.fw-semibold');
    S.customerLbl = nameEl ? nameEl.textContent.trim() : 'All Customers';

    document.querySelectorAll('.cust-item').forEach(function(x){ x.classList.remove('active-cust'); });
    item.classList.add('active-cust');

    var btn = document.getElementById('customerFilterBtn');
    var lbl = document.getElementById('customerBtnLabel');
    if (S.customer !== 'all') {
        btn.classList.add('btn-filter-on');
        lbl.textContent = S.customerLbl.length > 18 ? S.customerLbl.slice(0,16)+'…' : S.customerLbl;
    } else {
        btn.classList.remove('btn-filter-on');
        lbl.textContent = 'All Customers';
    }

    // close dropdown
    var dd = bootstrap.Dropdown.getInstance(btn);
    if (dd) dd.hide();

    S.page = 1; doFilter();
});

document.getElementById('customerSearchInput').addEventListener('input', function() {
    var q = this.value.toLowerCase().trim();
    var vis = 0;
    document.querySelectorAll('.cust-searchable').forEach(function(el) {
        var match = !q || el.getAttribute('data-name').indexOf(q) !== -1
                       || el.getAttribute('data-phone').indexOf(q) !== -1;
        el.style.display = match ? '' : 'none';
        if (match) vis++;
    });
    document.getElementById('custNoResult').style.display = (vis === 0 && q) ? '' : 'none';
});

/* ══════════════════════════
   SEARCH & PERPAGE
══════════════════════════ */
document.getElementById('searchInput').addEventListener('input', function() { S.page=1; doFilter(); });
document.getElementById('perPageSelect').addEventListener('change', function() { S.page=1; doFilter(); });

/* ══════════════════════════
   CANCEL SALE
══════════════════════════ */
window.cancelSale = function(id) {
    if (!confirm('Cancel this sale? Stock will be restored.')) return;
    fetch('/sales/' + id, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    }).then(function(r){ return r.json(); }).then(function(data) {
        if (data.status === 'success') { showToast(data.message, 'ok'); setTimeout(function(){ location.reload(); }, 1500); }
        else showToast(data.message, 'err');
    }).catch(function(){ showToast('Something went wrong!', 'err'); });
};

/* ══════════════════════════
   CHECK ALL
══════════════════════════ */
document.getElementById('checkAll').addEventListener('change', function() {
    document.querySelectorAll('.checkbox').forEach(function(cb){ cb.checked = this.checked; }.bind(this));
});

/* ══════════════════════════
   TOAST
══════════════════════════ */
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

/* ══════════════════════════
   EXPORT CSV
══════════════════════════ */
window.exportCSV = function() {
    var visible = Array.from(document.querySelectorAll('.sale-row')).filter(function(r){ return r.style.display !== 'none'; });
    var csv = 'Invoice No,Customer,Phone,Date,Sales Person,Items,Payment,Discount,Tax,Total,Status\n';
    visible.forEach(function(row) {
        var c = row.querySelectorAll('td');
        csv += [
            c[2]&&c[2].querySelector('a') ? c[2].querySelector('a').textContent.trim() : '',
            c[3]&&c[3].querySelector('.fw-semibold') ? c[3].querySelector('.fw-semibold').textContent.trim() : '',
            c[3]&&c[3].querySelector('.fs-11') ? c[3].querySelector('.fs-11').textContent.trim() : '',
            c[4]&&c[4].querySelector('.fs-13') ? c[4].querySelector('.fs-13').textContent.trim() : '',
            c[5] ? c[5].textContent.trim() : '',
            c[6] ? c[6].textContent.trim() : '',
            c[7] ? c[7].textContent.trim() : '',
            c[8] ? c[8].textContent.trim() : '',
            c[9] ? c[9].textContent.trim() : '',
            c[10]? c[10].textContent.trim(): '',
            c[11]? c[11].textContent.trim(): '',
        ].map(function(v){ return '"'+(v||'').replace(/"/g,'""')+'"'; }).join(',') + '\n';
    });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
    a.download = 'sales_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
};

/* ══════════════════════════
   INIT — runs after DOM ready
══════════════════════════ */
document.addEventListener('DOMContentLoaded', function() {
    applyPreset('this_year');
});

})(); // end IIFE




</script>


<script>
/* ═══ EDIT CUSTOMER ═══ */
var _ecCanvas = null;

window.openEditCustomer = function(contactId) {

    // reset form
    ['ec_name','ec_phone','ec_whatsapp','ec_email',
     'ec_city','ec_state','ec_address'].forEach(function(id){
        var el = document.getElementById(id);
        if (el) el.value = '';
    });
    document.getElementById('editCustAlert').className = 'd-none mb-3';
    document.getElementById('editCustMeta').classList.add('d-none');
    document.getElementById('editCustSubtitle').textContent = 'Loading…';
    document.getElementById('editCustId').value = contactId;

    // open offcanvas first (feels faster)
    _ecCanvas = new bootstrap.Offcanvas(
        document.getElementById('editCustomerCanvas'),
        { backdrop: false, scroll: true }
    );
    _ecCanvas.show();

    // fetch contact details
    fetch('/contacts/' + contactId + '/json', {
        headers: { 'Accept': 'application/json' }
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
        if (!data || data.status === 'error') {
            showAlert('Could not load customer details.', 'danger');
            return;
        }
        var c = data.contact || data;
        document.getElementById('ec_name').value      = c.name        || '';
        document.getElementById('ec_phone').value     = c.phone       || '';
        document.getElementById('ec_whatsapp').value  = c.whatsapp    || '';
        document.getElementById('ec_email').value     = c.email       || '';
        document.getElementById('ec_city').value      = c.city        || '';
        document.getElementById('ec_state').value     = c.state       || '';
        document.getElementById('ec_address').value   = c.address     || '';

        document.getElementById('editCustSubtitle').textContent =
            'ID #' + c.id + (c.phone ? ' · ' + c.phone : '');

        // meta info
        var meta = document.getElementById('editCustMeta');
        meta.classList.remove('d-none');
        meta.innerHTML =
            '<i class="feather-info me-1"></i>' +
            'Changes will update the contact record and reflect on all linked invoices.';
    })
    .catch(function(){
        showAlert('Network error. Please try again.', 'danger');
    });
};

window.saveEditCustomer = function() {
    var contactId = document.getElementById('editCustId').value;
    var name      = document.getElementById('ec_name').value.trim();
    var phone     = document.getElementById('ec_phone').value.trim();

    if (!name) {
        showAlert('Customer name is required.', 'danger'); return;
    }
    if (phone && !/^\d{10}$/.test(phone)) {
        showAlert('Enter a valid 10-digit mobile number.', 'danger'); return;
    }

    // loading state
    var btn  = document.getElementById('saveEditCustBtn');
    var sp   = document.getElementById('ecSaveSpinner');
    var icon = document.getElementById('ecSaveIcon');
    var txt  = document.getElementById('ecSaveTxt');
    btn.disabled = true;
    sp.classList.remove('d-none');
    icon.classList.add('d-none');
    txt.textContent = 'Saving…';

    fetch('/contacts/' + contactId, {
        method: 'PUT',
        headers: {
            'Content-Type'  : 'application/json',
            'X-CSRF-TOKEN'  : document.querySelector('meta[name="csrf-token"]').content,
            'Accept'        : 'application/json'
        },
        body: JSON.stringify({
            name      : name,
            phone     : phone     || null,
            whatsapp  : document.getElementById('ec_whatsapp').value.trim() || null,
            email     : document.getElementById('ec_email').value.trim()    || null,
            city      : document.getElementById('ec_city').value.trim()     || null,
            state     : document.getElementById('ec_state').value.trim()    || null,
            address   : document.getElementById('ec_address').value.trim()  || null,
            type      : 'customer',
            status    : 'active'
        })
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
        btn.disabled = false;
        sp.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = 'Update Customer';

        if (data.status === 'success') {
            showToast('Customer updated successfully ✅', 'ok');
            // update the name in the table without full reload
            updateRowCustomerName(contactId, name, phone);
            if (_ecCanvas) _ecCanvas.hide();
        } else {
            var msg = data.message ||
                (data.errors ? Object.values(data.errors)[0][0] : 'Update failed.');
            showAlert(msg, 'danger');
        }
    })
    .catch(function() {
        btn.disabled = false;
        sp.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = 'Update Customer';
        showAlert('Network error. Please try again.', 'danger');
    });
};

/* Update customer name live in all matching rows */
function updateRowCustomerName(contactId, name, phone) {
    document.querySelectorAll('.sale-row[data-cid="' + contactId + '"]')
        .forEach(function(row) {
            var nameEl  = row.querySelector('td:nth-child(4) .fw-semibold');
            var phoneEl = row.querySelector('td:nth-child(4) .fs-11');
            if (nameEl)  nameEl.textContent = name;
            if (phoneEl && phone) phoneEl.textContent = phone;
            // also update data-search for live search to work
            var search = row.getAttribute('data-search') || '';
            row.setAttribute('data-search',
                search.replace(/^[^ ]*/,
                    (name + ' ' + (phone||'')).toLowerCase()));
        });
}

function showAlert(msg, type) {
    var el = document.getElementById('editCustAlert');
    el.className = 'alert alert-' + type + ' mb-3 fs-13 py-2';
    el.textContent = '⚠ ' + msg;
}
</script>

<script>
var _acCanvas = null;

window.openAddCustomerForSale = function(saleId, existingName, existingPhone) {
    // reset all fields
    ['ac_name','ac_phone','ac_whatsapp','ac_email','ac_city','ac_address']
        .forEach(function(id){
            var el = document.getElementById(id);
            if (el) el.value = '';
        });

    document.getElementById('addCustSaleAlert').className = 'd-none mb-3';
    document.getElementById('addCustSaleId').value = saleId;

    // Pre-fill if customer already exists
    if (existingName) {
        document.getElementById('ac_name').value  = existingName;
        document.getElementById('ac_phone').value = existingPhone || '';
    }

    _acCanvas = new bootstrap.Offcanvas(
        document.getElementById('addCustForSaleCanvas'),
        { backdrop: false, scroll: true }
    );
    _acCanvas.show();
    setTimeout(function(){ document.getElementById('ac_name').focus(); }, 400);
};

window.saveAddCustomerForSale = function() {
    var saleId = document.getElementById('addCustSaleId').value;
    var name   = document.getElementById('ac_name').value.trim();
    var phone  = document.getElementById('ac_phone').value.trim();

    if (!name) {
        showAcAlert('Customer name is required.', 'danger'); return;
    }
    if (phone && !/^\d{10}$/.test(phone)) {
        showAcAlert('Enter a valid 10-digit mobile number.', 'danger'); return;
    }

    var btn  = document.getElementById('saveAddCustBtn');
    var sp   = document.getElementById('acSaveSpinner');
    var icon = document.getElementById('acSaveIcon');
    var txt  = document.getElementById('acSaveTxt');
    btn.disabled = true;
    sp.classList.remove('d-none');
    icon.classList.add('d-none');
    txt.textContent = 'Saving…';

    // Step 1 — create contact
    fetch('/contacts', {
        method: 'POST',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : document.querySelector('meta[name="csrf-token"]').content,
            'Accept'       : 'application/json'
        },
        body: JSON.stringify({
            name     : name,
            phone    : phone    || null,
            whatsapp : document.getElementById('ac_whatsapp').value.trim() || null,
            email    : document.getElementById('ac_email').value.trim()    || null,
            city     : document.getElementById('ac_city').value.trim()     || null,
            address  : document.getElementById('ac_address').value.trim()  || null,
            type     : 'customer',
            status   : 'active'
        })
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
        if (!data || !(data.status === 'success' || data.id)) {
            throw new Error(data.message || 'Failed to create contact.');
        }
        var contact   = data.contact || data;
        var contactId = contact.id;

        // Step 2 — link contact to sales transaction
        return fetch('/sales/' + saleId + '/link-customer', {
            method: 'POST',
            headers: {
                'Content-Type' : 'application/json',
                'X-CSRF-TOKEN' : document.querySelector('meta[name="csrf-token"]').content,
                'Accept'       : 'application/json'
            },
            body: JSON.stringify({ contact_id: contactId })
        })
        .then(function(r){ return r.json(); })
        .then(function(linkData) {
            if (linkData.status !== 'success') {
                throw new Error(linkData.message || 'Failed to link customer.');
            }
            return { contact: contact };
        });
    })
    .then(function(result) {
        btn.disabled = false;
        sp.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = 'Save & Link Customer';

        showToast('Customer "' + result.contact.name + '" added & linked ✅', 'ok');

        // ✅ Update the row live — no page reload needed
        var row = document.querySelector('.sale-row[data-sale-id="' + saleId + '"]');
        if (row) {
            var cell = row.querySelector('td:nth-child(4)');
            if (cell) {
                cell.innerHTML =
                    '<div class="d-flex align-items-center gap-1">' +
                        '<div>' +
                            '<div class="fw-semibold">' + result.contact.name + '</div>' +
                            (result.contact.phone
                                ? '<div class="fs-11 text-muted">' + result.contact.phone + '</div>'
                                : '') +
                        '</div>' +
                        '<button type="button" class="btn btn-sm p-0 ms-1"' +
                            ' style="line-height:1;background:none;border:none;color:#f59e0b;"' +
                            ' title="Add / Change Customer"' +
                            ' onclick="openAddCustomerForSale(' + saleId + ', \'' + result.contact.name + '\', \'' + (result.contact.phone||'') + '\')"' +
                            ' onmouseenter="this.style.color=\'#d97706\';this.style.transform=\'scale(1.2)\'"' +
                            ' onmouseleave="this.style.color=\'#f59e0b\';this.style.transform=\'scale(1)\'">' +
                            '<i class="feather-user-plus" style="font-size:12px;"></i>' +
                        '</button>' +
                    '</div>';

                // update data-cid for filter to work
                row.setAttribute('data-cid', result.contact.id);
            }
        }

        if (_acCanvas) _acCanvas.hide();
    })
    .catch(function(err) {
        btn.disabled = false;
        sp.classList.add('d-none');
        icon.classList.remove('d-none');
        txt.textContent = 'Save & Link Customer';
        showAcAlert(err.message || 'Something went wrong.', 'danger');
    });
};

function showAcAlert(msg, type) {
    var el = document.getElementById('addCustSaleAlert');
    el.className = 'alert alert-' + type + ' mb-3 fs-13 py-2';
    el.textContent = '⚠ ' + msg;
}
</script>
@endpush