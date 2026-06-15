{{-- resources/views/product-items/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Stock Report')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">&#x2715;</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Stock Report</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Stock Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

    {{-- TOP METAL BANNER --}}
    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="metal-banner-card gold-card">
                <div class="metal-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M8 12l2.5 2.5L16 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="metal-info">
                    <div class="metal-label">Gold Jewellery Stock</div>
                    <div class="metal-value">{{ number_format($metalSummary['gold_net_wt'], 3) }}g</div>
                    <div class="metal-sub">Net wt &middot; In Stock</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="metal-banner-card silver-card">
                <div class="metal-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <path d="M12 3L14.5 8.5H20L15.5 12L17.5 18L12 14.5L6.5 18L8.5 12L4 8.5H9.5L12 3Z"
                              stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="metal-info">
                    <div class="metal-label">Silver Jewellery Stock</div>
                    <div class="metal-value">{{ number_format($metalSummary['silver_net_wt'], 3) }}g</div>
                    <div class="metal-sub">Net wt &middot; In Stock</div>
                </div>
            </div>
        </div>

        {{-- Ornament Pool Summary banner --}}
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="metal-banner-card pool-banner-card">
                <div class="metal-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <path d="M12 2L2 7l10 5 10-5-10-5z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M2 17l10 5 10-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M2 12l10 5 10-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="metal-info">
                    <div class="metal-label">Ornament Pool Available</div>
                    <div class="metal-value">{{ number_format($poolSummary['available_weight_all'], 3) }}g</div>
                    <div class="metal-sub">{{ $poolSummary['active_pools'] }} active pool{{ $poolSummary['active_pools'] != 1 ? 's' : '' }}</div>
                    <div class="d-flex gap-2 mt-2 flex-wrap">
                        <span class="oj-mini-badge oj-mini-blue">Total {{ number_format($poolSummary['total_weight_all'],3) }}g</span>
                        @if($poolSummary['exhausted_pools'] > 0)
                        <span class="oj-mini-badge oj-mini-orange">{{ $poolSummary['exhausted_pools'] }} exhausted</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="metal-banner-card old-card">
                <div class="metal-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <path d="M21 7L13 15L9 11L3 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M17 7h4v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="metal-info" style="flex:1;min-width:0">
                    <div class="metal-label">Old Jewellery Stock</div>
                    <div class="metal-value">{{ number_format($metalSummary['oj_balance_wt'], 3) }}g</div>
                    <div class="metal-sub">Net wt &middot; Physically in shop</div>
                    <div class="d-flex gap-2 mt-2 flex-wrap">
                        @if($metalSummary['oj_received_count'] > 0)
                            <span class="oj-mini-badge oj-mini-orange">{{ $metalSummary['oj_received_count'] }} unbagged &middot; {{ number_format($metalSummary['oj_received_wt'], 3) }}g</span>
                        @endif
                        @if($metalSummary['oj_in_bag_count'] > 0)
                            <span class="oj-mini-badge oj-mini-blue">{{ $metalSummary['oj_in_bag_count'] }} in bags &middot; {{ number_format($metalSummary['oj_in_bag_wt'], 3) }}g</span>
                        @endif
                        @if($metalSummary['oj_balance_wt'] == 0)
                            <span class="oj-mini-badge oj-mini-green">&#x2713; All processed</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- FILTER BAR --}}
    <div class="card border-0 shadow-sm mb-4" style="background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);">
        <div class="card-body py-3 px-4">
            <div class="row g-2 align-items-end flex-wrap">
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">Filter By Date</label>
                    <select id="dateFilterType" class="form-select form-select-sm filter-select" onchange="applyFilters()">
                        <option value="created">Stock Entry Date</option>
                        <option value="split">Split Date</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">From</label>
                    <input type="date" id="dateFrom" class="form-control form-control-sm filter-input" onchange="applyFilters()">
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">To</label>
                    <input type="date" id="dateTo" class="form-control form-control-sm filter-input" onchange="applyFilters()">
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">Status</label>
                    <select id="statusFilter" class="form-select form-select-sm filter-select" onchange="applyFilters()">
                        <option value="all">All Status</option>
                        <option value="in_stock">In Stock</option>
                        <option value="sold">Sold</option>
                        <option value="returned">Returned</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">Category</label>
                    <select id="categoryFilter" class="form-select form-select-sm filter-select" onchange="applyFilters()">
                        <option value="">All Categories</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">Product Type</label>
                    <select id="typeFilter" class="form-select form-select-sm filter-select" onchange="applyFilters()">
                        <option value="">All Types</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">Sub Type</label>
                    <select id="subTypeFilter" class="form-select form-select-sm filter-select" onchange="applyFilters()">
                        <option value="">All Sub Types</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="fs-11 fw-semibold text-white opacity-75 d-block mb-1">Search</label>
                    <div class="input-group input-group-sm" style="width:200px">
                        <span class="input-group-text filter-input-addon">
                            <i class="feather-search text-white fs-12"></i>
                        </span>
                        <input type="text" id="globalSearch" class="form-control filter-input" placeholder="Tag / HUID / Name..." oninput="applyFilters()">
                    </div>
                </div>
                <div class="col-auto ms-auto d-flex gap-2 align-items-end flex-wrap">
                    <button type="button" class="btn btn-sm filter-quick-btn" onclick="setQuickDate('today')">Today</button>
                    <button type="button" class="btn btn-sm filter-quick-btn" onclick="setQuickDate('week')">This Week</button>
                    <button type="button" class="btn btn-sm filter-quick-btn" onclick="setQuickDate('month')">This Month</button>
                    <button type="button" class="btn btn-sm filter-quick-btn" onclick="clearFilters()">
                        <i class="feather-x me-1"></i>Clear
                    </button>
                </div>

               <div id="exportBtnGroup" class="d-none" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    {{-- Summary Excel (existing) --}}
    <button type="button" class="btn btn-sm export-btn-excel" onclick="doExport('excel')" title="Download Summary Excel">
        <i class="feather-download me-1"></i>Summary Excel
    </button>
    <button type="button" class="btn btn-sm export-btn-pdf" onclick="doExport('pdf')" title="Print / Save as PDF">
        <i class="feather-printer me-1"></i>PDF
    </button>
    {{-- Tag-wise Excel --}}
    <div class="d-flex align-items-center gap-1">
        <select id="tagExportMetal" class="form-select form-select-sm filter-select" style="width:110px">
            <option value="gold">Gold</option>
            <option value="silver">Silver</option>
            <option value="all">All Metals</option>
        </select>
        <button type="button" class="btn btn-sm export-btn-tagwise" onclick="doTagExport()" title="Tag-wise Excel by Metal">
            <i class="feather-tag me-1"></i>Tag-wise Excel
        </button>
    </div>
</div>
       
            </div>
        </div>
    </div>

    {{-- OPENING / CLOSING STOCK STRIP --}}
    <div id="openCloseStrip" class="oc-strip mb-4 d-none">
        <div class="oc-title"><i class="feather-activity me-1"></i>Stock Movement<span id="ocDateRange" class="oc-range"></span></div>
        <div class="oc-cards">
            <div class="oc-card oc-open"><div class="oc-label">Opening Stock</div><div class="oc-pcs" id="ocOpenPcs">-</div><div class="oc-wt" id="ocOpenWt">-</div><div class="oc-sub">Before period</div></div>
            <div class="oc-arrow">&#8594;</div>
            <div class="oc-card oc-added"><div class="oc-label">Added In Period</div><div class="oc-pcs" id="ocAddedPcs">-</div><div class="oc-wt" id="ocAddedWt">-</div><div class="oc-sub">New stock entries</div></div>
            <div class="oc-arrow">&#8722;</div>
            <div class="oc-card oc-sold"><div class="oc-label">Sold In Period</div><div class="oc-pcs" id="ocSoldPcs">-</div><div class="oc-wt" id="ocSoldWt">-</div><div class="oc-sub">Status = sold</div></div>
            <div class="oc-arrow">&#8594;</div>
            <div class="oc-card oc-close"><div class="oc-label">Closing Stock</div><div class="oc-pcs" id="ocClosePcs">-</div><div class="oc-wt" id="ocCloseWt">-</div><div class="oc-sub">Estimated balance</div></div>
        </div>
    </div>

    {{-- TABS --}}
    <div class="card border-0 shadow-sm">

        <div class="card-header p-0 border-bottom" style="background:#fff">
            <div class="d-flex align-items-center overflow-auto" style="gap:0">
                <button class="stock-tab-btn active" data-tab="master" onclick="switchTab('master',this)">
                    <i class="feather-star me-1" style="font-size:13px"></i>By Product
                    <span class="tab-badge" id="tc_master">-</span>
                </button>
                <button class="stock-tab-btn" data-tab="category" onclick="switchTab('category',this)">
                    <i class="feather-grid me-1" style="font-size:13px"></i>By Category
                    <span class="tab-badge" id="tc_category">-</span>
                </button>
                <button class="stock-tab-btn" data-tab="type" onclick="switchTab('type',this)">
                    <i class="feather-layers me-1" style="font-size:13px"></i>By Product Type
                    <span class="tab-badge" id="tc_type">-</span>
                </button>
                <button class="stock-tab-btn" data-tab="subtype" onclick="switchTab('subtype',this)">
                    <i class="feather-tag me-1" style="font-size:13px"></i>By Sub Type
                    <span class="tab-badge" id="tc_subtype">-</span>
                </button>
                {{-- ORNAMENT POOL TAB --}}
                <button class="stock-tab-btn" data-tab="pool" onclick="switchTab('pool',this)">
                    <i class="feather-layers me-1" style="font-size:13px"></i>Ornament Pool
                    <span class="tab-badge tab-badge-pool" id="tc_pool">{{ count($allOrnamentPools) }}</span>
                </button>
            </div>
        </div>

        <div class="card-body p-0">

            {{-- TAB: PRODUCT MASTER --}}
            <div id="tab_master" class="tab-pane-stock">
                <div id="summary_master" class="summary-strip px-3 pt-3 pb-2 border-bottom"></div>
                  <button class="btn btn-sm export-btn-excel ms-3" onclick="doTabExport('master')" title="Export this tab to Excel">
            <i class="feather-download me-1"></i>Export Excel
        </button>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                       <thead class="table-light"><tr>
    <th class="ps-3" style="width:40px">#</th>
    <th>Product Name</th><th>Category</th><th>Metal / Purity</th>
    <th class="text-center">Total Pcs</th>
    <th class="text-center">In Stock</th>
    <th class="text-center">Sold</th>
    <th>Total Wt</th>
    <th class="text-danger">Sold Wt</th>
    <th class="text-success">Balance Wt</th>
    <th class="text-end pe-3">Action</th>
</tr></thead>
                        <tbody id="tbody_master"></tbody>
                        <tfoot id="tfoot_master" class="table-warning fw-bold fs-12"></tfoot>
                    </table>
                </div>
            </div>

            {{-- TAB: CATEGORY --}}
            <div id="tab_category" class="tab-pane-stock d-none">
                <div id="summary_category" class="summary-strip px-3 pt-3 pb-2 border-bottom"></div>
                 <button class="btn btn-sm export-btn-excel ms-3" onclick="doTabExport('category')" title="Export this tab to Excel">
            <i class="feather-download me-1"></i>Export Excel
        </button>
                <div id="ojWeightStrip" class="oj-strip mx-3 my-3 d-none"></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                     <thead class="table-light"><tr>
    <th class="ps-3" style="width:40px">#</th>
    <th>Category</th>
    <th class="text-center">Total Pcs</th>
    <th class="text-center">In Stock</th>
    <th class="text-center">Sold</th>
    <th>Total Wt</th>
    <th class="text-danger">Sold Wt</th>
    <th class="text-success">Balance Wt</th>
    <th class="text-end pe-3">Action</th>
</tr></thead>
                        <tbody id="tbody_category"></tbody>
                        <tfoot id="tfoot_category" class="table-warning fw-bold fs-12"></tfoot>
                    </table>
                </div>
            </div>

            {{-- TAB: PRODUCT TYPE --}}
            <div id="tab_type" class="tab-pane-stock d-none">
                <div id="summary_type" class="summary-strip px-3 pt-3 pb-2 border-bottom"></div>
                 <button class="btn btn-sm export-btn-excel ms-3" onclick="doTabExport('type')" title="Export this tab to Excel">
            <i class="feather-download me-1"></i>Export Excel
        </button>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                       <thead class="table-light"><tr>
    <th class="ps-3" style="width:40px">#</th>
    <th>Product Type</th><th>Category</th>
    <th class="text-center">Total Pcs</th>
    <th class="text-center">In Stock</th>
    <th class="text-center">Sold</th>
    <th>Total Wt</th>
    <th class="text-danger">Sold Wt</th>
    <th class="text-success">Balance Wt</th>
    <th class="text-end pe-3">Action</th>
</tr></thead>
                        <tbody id="tbody_type"></tbody>
                        <tfoot id="tfoot_type" class="table-warning fw-bold fs-12"></tfoot>
                    </table>
                </div>
            </div>

            {{-- TAB: SUB TYPE --}}
            <div id="tab_subtype" class="tab-pane-stock d-none">
                <div id="summary_subtype" class="summary-strip px-3 pt-3 pb-2 border-bottom"></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                       <thead class="table-light"><tr>
    <th class="ps-3" style="width:40px">#</th>
    <th>Sub Type</th><th>Product Type</th><th>Category</th>
    <th class="text-center">Total Pcs</th>
    <th class="text-center">In Stock</th>
    <th class="text-center">Sold</th>
    <th>Total Wt</th>
    <th class="text-danger">Sold Wt</th>
    <th class="text-success">Balance Wt</th>
    <th class="text-end pe-3">Action</th>
</tr></thead>
                        <tbody id="tbody_subtype"></tbody>
                        <tfoot id="tfoot_subtype" class="table-warning fw-bold fs-12"></tfoot>
                    </table>
                </div>
            </div>

            {{-- TAB: ORNAMENT POOL --}}
            <div id="tab_pool" class="tab-pane-stock d-none">

                {{-- Pool summary chips --}}
                <div class="pool-summary-bar px-4 py-3 border-bottom">
                    <div class="d-flex gap-3 flex-wrap align-items-center">
                        <div class="pool-stat-chip chip-blue">
                            <span class="chip-label">Total Pools</span>
                            <span class="chip-val">{{ $poolSummary['total_pools'] }}</span>
                        </div>
                        <div class="pool-stat-chip chip-green">
                            <span class="chip-label">Active</span>
                            <span class="chip-val">{{ $poolSummary['active_pools'] }}</span>
                        </div>
                        <div class="pool-stat-chip chip-red">
                            <span class="chip-label">Exhausted</span>
                            <span class="chip-val">{{ $poolSummary['exhausted_pools'] }}</span>
                        </div>
                        <div class="vr mx-1 d-none d-sm-block" style="opacity:.15"></div>
                        <div class="pool-stat-chip chip-amber">
                            <span class="chip-label">Total Added</span>
                            <span class="chip-val">{{ number_format($poolSummary['total_weight_all'], 3) }}g</span>
                        </div>
                        <div class="pool-stat-chip chip-purple">
                            <span class="chip-label">Total Used</span>
                            <span class="chip-val">{{ number_format($poolSummary['used_weight_all'], 3) }}g</span>
                        </div>
                        <div class="pool-stat-chip chip-teal">
                            <span class="chip-label">Available</span>
                            <span class="chip-val">{{ number_format($poolSummary['available_weight_all'], 3) }}g</span>
                        </div>
                    </div>
                </div>

                @if(count($allOrnamentPools) === 0)
                <div class="text-center py-5 text-muted">
                    <i class="feather-layers d-block mb-3" style="font-size:40px;opacity:.2"></i>
                    <p class="fw-semibold mb-1">No Ornament Pools Found</p>
                    <p class="fs-12">Create a pool by adding a bulk purchase with ornament metal.</p>
                </div>
                @else
                <div class="px-4 py-4">
                    <div class="row g-3">
                        @foreach($allOrnamentPools as $pool)
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="pool-card-item" style="--pool-color:{{ $pool['color'] }}">

                                {{-- Header --}}
                                <div class="pool-card-header">
                                    <div class="pool-card-icon">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                            <path d="M12 2L2 7l10 5 10-5-10-5z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                            <path d="M2 17l10 5 10-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                            <path d="M2 12l10 5 10-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                    <div style="flex:1;min-width:0">
                                        <div class="pool-card-title">{{ $pool['label'] }}</div>
                                        <div class="pool-card-sub">{{ $pool['entry_count'] }} entr{{ $pool['entry_count'] == 1 ? 'y' : 'ies' }} &middot; {{ $pool['usage_count'] }} usage{{ $pool['usage_count'] != 1 ? 's' : '' }}</div>
                                    </div>
                                    <span class="pool-status-badge {{ $pool['status'] === 'active' ? 'badge-active' : 'badge-exhausted' }}">
                                        {{ ucfirst($pool['status']) }}
                                    </span>
                                </div>

                                {{-- Progress bar --}}
                                @php
                                    $pct = $pool['total_weight'] > 0
                                        ? min(100, round(($pool['used_weight'] / $pool['total_weight']) * 100, 1))
                                        : 0;
                                @endphp
                                <div class="pool-progress-wrap">
                                    <div class="pool-progress-bar">
                                        <div class="pool-progress-fill" style="width:{{ $pct }}%"></div>
                                    </div>
                                    <div class="pool-progress-label">
                                        <span>{{ $pct }}% used</span>
                                        <span>{{ number_format($pool['available_weight'], 3) }}g available</span>
                                    </div>
                                </div>

                                {{-- Weight stats --}}
                                <div class="pool-weights">
                                    <div class="pool-weight-item">
                                        <div class="pwi-label">Total Added</div>
                                        <div class="pwi-val">{{ number_format($pool['total_weight'], 3) }}g</div>
                                    </div>
                                    <div class="pool-weight-divider"></div>
                                    <div class="pool-weight-item">
                                        <div class="pwi-label">Used</div>
                                        <div class="pwi-val pwi-used">{{ number_format($pool['used_weight'], 3) }}g</div>
                                    </div>
                                    <div class="pool-weight-divider"></div>
                                    <div class="pool-weight-item">
                                        <div class="pwi-label">Available</div>
                                        <div class="pwi-val pwi-available">{{ number_format($pool['available_weight'], 3) }}g</div>
                                    </div>
                                </div>

                                {{-- Recent Entries --}}
                                @if(count($pool['entries']) > 0)
                                <div class="pool-section">
                                    <div class="pool-section-title">
                                        <i class="feather-plus-circle me-1"></i>Recent Entries
                                    </div>
                                    <div class="pool-entries-list">
                                        @foreach($pool['entries'] as $entry)
                                        <div class="pool-entry-row">
                                            <div class="per-date">{{ $entry['entry_date'] ?? '-' }}</div>
                                            <div class="per-weight">+{{ number_format($entry['weight'], 3) }}g</div>
                                            @if($entry['purchase_no'])
                                            <div class="per-ref"><span class="per-ref-badge">{{ $entry['purchase_no'] }}</span></div>
                                            @endif
                                            @if($entry['rate_per_gram'] > 0)
                                            <div class="per-rate">&#8377;{{ number_format($entry['rate_per_gram'], 0) }}/g</div>
                                            @endif
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                {{-- Recent Usages --}}
                                @if(count($pool['usages']) > 0)
                                <div class="pool-section">
                                    <div class="pool-section-title pool-section-usage">
                                        <i class="feather-minus-circle me-1"></i>Recent Usages
                                    </div>
                                    <div class="pool-entries-list">
                                        @foreach($pool['usages'] as $usage)
                                        <div class="pool-entry-row pool-usage-row">
                                            <div class="per-date">{{ $usage['usage_date'] ?? '-' }}</div>
                                            <div class="per-weight per-weight-used">-{{ number_format($usage['weight_used'], 3) }}g</div>
                                            @if($usage['supplier_name'])
                                            <div class="per-ref"><span class="per-ref-badge per-ref-supplier">{{ $usage['supplier_name'] }}</span></div>
                                            @endif
                                            @if($usage['rate_per_gram'] > 0)
                                            <div class="per-rate">&#8377;{{ number_format($usage['rate_per_gram'], 0) }}/g</div>
                                            @endif
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                @if($pool['notes'])
                                <div class="pool-notes">
                                    <i class="feather-info me-1" style="font-size:11px"></i>{{ $pool['notes'] }}
                                </div>
                                @endif

                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>
            {{-- END ORNAMENT POOL TAB --}}

        </div>
    </div>
</div>

{{-- DETAIL OFFCANVAS --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="detailOffcanvas" data-bs-backdrop="true" style="width:min(1020px,100vw)">
    <div class="offcanvas-header border-bottom py-3" style="background:linear-gradient(135deg,#1a3558,#25527e)">
        <div>
            <h6 class="offcanvas-title text-white fw-bold mb-0" id="offTitle">Stock Detail</h6>
            <div class="fs-11 text-white opacity-60 mt-1" id="offSub">-</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="px-3 py-2 border-bottom d-flex align-items-center gap-2 flex-wrap" style="background:#f8fafc">
        <select id="offStatusFilter" class="form-select form-select-sm" style="width:130px" onchange="filterOff()">
            <option value="all">All Status</option>
            <option value="in_stock">In Stock</option>
            <option value="sold">Sold</option>
            <option value="returned">Returned</option>
        </select>
        <div class="input-group input-group-sm ms-auto" style="max-width:220px">
            <span class="input-group-text"><i class="feather-search fs-12"></i></span>
            <input type="text" id="offSearch" class="form-control" placeholder="Tag, HUID..." oninput="filterOff()">
        </div>
        <span class="fs-12 text-muted" id="offVisible"></span>
    </div>
    <div class="offcanvas-body p-0">
        <div id="offBody">
            <div class="text-center py-5"><div class="spinner-border text-primary"></div></div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
/* Metal Cards */
.metal-banner-card{border-radius:16px;padding:20px 22px;display:flex;align-items:flex-start;gap:16px;box-shadow:0 2px 12px rgba(0,0,0,.07);transition:transform .2s,box-shadow .2s;height:100%}
.metal-banner-card:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.12)}
.gold-card{background:linear-gradient(135deg,#fffbeb,#fef3c7);border:1px solid #fde68a}
.silver-card{background:linear-gradient(135deg,#f8fafc,#e2e8f0);border:1px solid #cbd5e1}
.old-card{background:linear-gradient(135deg,#fff7ed,#ffedd5);border:1px solid #fed7aa}
.pool-banner-card{background:linear-gradient(135deg,#f0f9ff,#e0f2fe);border:1px solid #bae6fd}
.metal-icon{flex-shrink:0;width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-top:2px}
.gold-card .metal-icon{background:#fef9c3;color:#b45309}
.silver-card .metal-icon{background:#f1f5f9;color:#475569}
.old-card .metal-icon{background:#ffedd5;color:#c2410c}
.pool-banner-card .metal-icon{background:#e0f2fe;color:#0369a1}
.metal-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;opacity:.6;margin-bottom:4px}
.gold-card .metal-label,.gold-card .metal-sub{color:#78350f}
.silver-card .metal-label,.silver-card .metal-sub{color:#334155}
.old-card .metal-label,.old-card .metal-sub{color:#9a3412}
.pool-banner-card .metal-label,.pool-banner-card .metal-sub{color:#0c4a6e}
.metal-value{font-size:26px;font-weight:800;line-height:1.1}
.gold-card .metal-value{color:#92400e}
.silver-card .metal-value{color:#1e293b}
.old-card .metal-value{color:#c2410c}
.pool-banner-card .metal-value{color:#0369a1}
.metal-sub{font-size:11px;margin-top:3px;opacity:.55}
.oj-mini-badge{border-radius:6px;padding:2px 8px;font-size:10px;font-weight:700;white-space:nowrap}
.oj-mini-orange{background:#fff7ed;border:1px solid #fed7aa;color:#c2410c}
.oj-mini-blue{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8}
.oj-mini-green{background:#f0fdf4;border:1px solid #bbf7d0;color:#059669}
/* Filter */
.filter-select,.filter-input{background:rgba(255,255,255,0.15)!important;border:1px solid rgba(255,255,255,0.3)!important;color:#fff!important;min-height:34px}
.filter-select option{color:#111;background:#fff}
.filter-input::placeholder{color:rgba(255,255,255,.5)!important}
.filter-input::-webkit-calendar-picker-indicator{filter:invert(1);opacity:.7}
.filter-input-addon{background:rgba(255,255,255,0.15)!important;border:1px solid rgba(255,255,255,0.3)!important;border-right:none!important}
.filter-quick-btn{background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.3);color:#fff;font-size:12px;font-weight:600;padding:5px 12px}
.filter-quick-btn:hover{background:rgba(255,255,255,0.25);color:#fff}
/* OC Strip */
.oc-strip{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px 20px;box-shadow:0 2px 8px rgba(0,0,0,.05)}
.oc-title{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:14px;display:flex;align-items:center;gap:6px}
.oc-range{background:#eff6ff;color:#1d4ed8;border-radius:20px;padding:2px 10px;font-size:11px;font-weight:600;text-transform:none;letter-spacing:0}
.oc-cards{display:flex;align-items:flex-start;gap:8px;flex-wrap:wrap}
.oc-card{flex:1;min-width:130px;border-radius:10px;padding:12px 16px;text-align:center}
.oc-open{background:#eff6ff;border:1px solid #bfdbfe}
.oc-added{background:#f0fdf4;border:1px solid #bbf7d0}
.oc-sold{background:#fef2f2;border:1px solid #fecaca}
.oc-close{background:#f5f3ff;border:1px solid #ddd6fe}
.oc-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;opacity:.6;margin-bottom:5px}
.oc-open .oc-label{color:#1d4ed8}.oc-added .oc-label{color:#059669}.oc-sold .oc-label{color:#dc2626}.oc-close .oc-label{color:#7c3aed}
.oc-pcs{font-size:22px;font-weight:800;line-height:1}
.oc-open .oc-pcs{color:#1d4ed8}.oc-added .oc-pcs{color:#059669}.oc-sold .oc-pcs{color:#dc2626}.oc-close .oc-pcs{color:#7c3aed}
.oc-wt{font-size:12px;font-weight:600;margin-top:3px}
.oc-open .oc-wt{color:#1d4ed8}.oc-added .oc-wt{color:#059669}.oc-sold .oc-wt{color:#dc2626}.oc-close .oc-wt{color:#7c3aed}
.oc-sub{font-size:10px;opacity:.5;margin-top:2px}
.oc-arrow{font-size:18px;color:#94a3b8;flex-shrink:0;padding-top:22px;font-weight:700}
/* OJ strip */
.oj-strip{display:flex;gap:10px;flex-wrap:wrap;align-items:stretch;background:linear-gradient(135deg,#fff7ed,#fffbeb);border:1px solid #fde68a;border-radius:12px;padding:14px 18px}
.oj-strip-title{width:100%;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#92400e;margin-bottom:6px;display:flex;align-items:center;gap:6px}
.oj-card{flex:1;min-width:110px;text-align:center;background:rgba(255,255,255,.7);border-radius:8px;padding:10px 14px;border:1px solid rgba(251,191,36,.3)}
.oj-card-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#92400e;opacity:.7;margin-bottom:4px}
.oj-card-val{font-size:20px;font-weight:800;color:#92400e}
.oj-card-sub{font-size:11px;color:#b45309;opacity:.6;margin-top:2px}
/* Tabs */
.stock-tab-btn{display:inline-flex;align-items:center;gap:6px;padding:13px 22px;font-size:13px;font-weight:600;color:#64748b;background:transparent;border:none;border-bottom:3px solid transparent;cursor:pointer;transition:all .2s;white-space:nowrap}
.stock-tab-btn:hover{color:#1a3558;background:#f8fafc}
.stock-tab-btn.active{color:#1a3558;border-bottom-color:#1a3558;background:#f0f7ff}
.tab-badge{background:#e2e8f0;color:#64748b;border-radius:20px;padding:2px 8px;font-size:11px;font-weight:700}
.stock-tab-btn.active .tab-badge{background:#1a3558;color:#fff}
.tab-badge-pool{background:#e0f2fe;color:#0369a1}
.stock-tab-btn.active .tab-badge-pool{background:#0369a1;color:#fff}
/* Summary strip */
.summary-strip{display:flex;flex-wrap:wrap;gap:10px;background:#fafbfc}
.s-card{border-radius:10px;padding:10px 18px;text-align:center;flex:1;min-width:100px}
.s-card .s-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;opacity:.65;margin-bottom:5px}
.s-card .s-val{font-size:22px;font-weight:800;line-height:1.1}
/* Table */
.table thead th{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#94a3b8;padding:10px 12px;white-space:nowrap}
.table tbody td{font-size:13px;padding:11px 12px;vertical-align:middle}
.tab-pane-stock.d-none{display:none!important}
.detail-row.d-none{display:none!important}
.tag-pill{background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:6px;padding:2px 9px;font-size:11px;font-weight:700;font-family:monospace;white-space:nowrap}
.s-instock{background:#d1fae5;color:#065f46}
.s-sold{background:#fee2e2;color:#991b1b}
.s-returned{background:#fef3c7;color:#92400e}
.status-pill{border-radius:20px;padding:3px 10px;font-size:11px;font-weight:600}
.view-btn{font-size:12px;padding:5px 12px;border:1px solid #e5e7eb;border-radius:7px;background:#fff;color:#374151;cursor:pointer;display:inline-flex;align-items:center;gap:4px;transition:all .15s}
.view-btn:hover{background:#f1f5f9;border-color:#d1d5db}
.empty-row td{padding:48px 0!important;color:#94a3b8;text-align:center}

/* ===== ORNAMENT POOL ===== */
.pool-summary-bar{background:#f8fafc}
.pool-stat-chip{display:inline-flex;flex-direction:column;align-items:center;border-radius:10px;padding:8px 16px;min-width:80px;gap:2px}
.chip-blue{background:#eff6ff;border:1px solid #bfdbfe}
.chip-green{background:#f0fdf4;border:1px solid #bbf7d0}
.chip-red{background:#fef2f2;border:1px solid #fecaca}
.chip-amber{background:#fffbeb;border:1px solid #fde68a}
.chip-purple{background:#f5f3ff;border:1px solid #ddd6fe}
.chip-teal{background:#f0fdfa;border:1px solid #99f6e4}
.chip-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;opacity:.65}
.chip-blue .chip-label{color:#1d4ed8}.chip-green .chip-label{color:#059669}.chip-red .chip-label{color:#dc2626}.chip-amber .chip-label{color:#b45309}.chip-purple .chip-label{color:#7c3aed}.chip-teal .chip-label{color:#0d9488}
.chip-val{font-size:18px;font-weight:800;line-height:1.1}
.chip-blue .chip-val{color:#1d4ed8}.chip-green .chip-val{color:#059669}.chip-red .chip-val{color:#dc2626}.chip-amber .chip-val{color:#b45309}.chip-purple .chip-val{color:#7c3aed}.chip-teal .chip-val{color:#0d9488}
/* Pool card */
.pool-card-item{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;transition:box-shadow .2s,transform .2s;border-top:3px solid var(--pool-color)}
.pool-card-item:hover{box-shadow:0 8px 24px rgba(0,0,0,.09);transform:translateY(-2px)}
.pool-card-header{display:flex;align-items:center;gap:12px;padding:16px 18px 12px;border-bottom:1px solid #f1f5f9}
.pool-card-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:color-mix(in srgb,var(--pool-color) 12%,#fff);color:var(--pool-color)}
.pool-card-title{font-size:14px;font-weight:700;color:#1e293b;line-height:1.2}
.pool-card-sub{font-size:11px;color:#94a3b8;margin-top:2px}
.pool-status-badge{border-radius:20px;padding:3px 10px;font-size:11px;font-weight:700;flex-shrink:0}
.badge-active{background:#f0fdf4;border:1px solid #86efac;color:#15803d}
.badge-exhausted{background:#fef2f2;border:1px solid #fca5a5;color:#dc2626}
.pool-progress-wrap{padding:12px 18px 8px}
.pool-progress-bar{height:8px;background:#f1f5f9;border-radius:99px;overflow:hidden}
.pool-progress-fill{height:100%;border-radius:99px;background:var(--pool-color);transition:width .4s ease}
.pool-progress-label{display:flex;justify-content:space-between;margin-top:5px;font-size:11px;color:#64748b;font-weight:600}
.pool-weights{display:flex;align-items:stretch;border-top:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9}
.pool-weight-item{flex:1;text-align:center;padding:10px 8px}
.pool-weight-divider{width:1px;background:#f1f5f9;flex-shrink:0}
.pwi-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#94a3b8;margin-bottom:4px}
.pwi-val{font-size:16px;font-weight:800;color:#1e293b}
.pwi-used{color:#dc2626}
.pwi-available{color:var(--pool-color)}
.pool-section{padding:10px 18px 4px}
.pool-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#059669;margin-bottom:8px;display:flex;align-items:center}
.pool-section-usage{color:#dc2626}
.pool-entries-list{display:flex;flex-direction:column;gap:4px}
.pool-entry-row{display:flex;align-items:center;gap:6px;font-size:12px;background:#f8fafc;border-radius:7px;padding:5px 9px}
.pool-usage-row{background:#fff5f5}
.per-date{color:#64748b;font-weight:500;min-width:80px;flex-shrink:0}
.per-weight{font-weight:700;color:#059669;white-space:nowrap}
.per-weight-used{color:#dc2626}
.per-rate{color:#94a3b8;font-size:11px;margin-left:auto;white-space:nowrap}
.per-ref{flex:1;min-width:0}
.per-ref-badge{background:#eff6ff;color:#1d4ed8;border-radius:5px;padding:1px 7px;font-size:10px;font-weight:700;white-space:nowrap;font-family:monospace}
.per-ref-supplier{background:#f5f3ff;color:#7c3aed}
.pool-notes{margin:8px 18px 14px;font-size:11px;color:#64748b;background:#f8fafc;border-radius:7px;padding:7px 11px;border-left:3px solid #e2e8f0;display:flex;align-items:flex-start;gap:4px}

.export-btn-excel {
    background: #16a34a; border: 1px solid #15803d; color: #fff;
    font-size: 12px; font-weight: 600; padding: 5px 14px; border-radius: 6px;
    display: inline-flex; align-items: center;
}
.export-btn-excel:hover { background: #15803d; color: #fff; }
 
.export-btn-pdf {
    background: #7c3aed; border: 1px solid #6d28d9; color: #fff;
    font-size: 12px; font-weight: 600; padding: 5px 14px; border-radius: 6px;
    display: inline-flex; align-items: center;
}
.export-btn-pdf:hover { background: #6d28d9; color: #fff; }
 
</style>
@endpush

@push('scripts')
<script>
const ALL_ITEMS    = @json($allStockItems);
const ALL_OJ_ITEMS = @json($oldJewelleryItems);
const ALL_OJ_BAGS  = @json($oldJewelleryBags);
const ALL_POOLS    = @json($allOrnamentPools);

let currentTab = 'master';

let _tt = null;
function showToast(m, t='success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent    = t==='success' ? '&#x2705;' : '&#x274C;';
    el.className = 'ajax-toast show toast-'+(t==='success'?'success':'error');
    clearTimeout(_tt); _tt = setTimeout(()=>el.classList.remove('show'),4000);
}
function hideToast(){ document.getElementById('ajaxToast').classList.remove('show'); }
function fmtWt(n){ return parseFloat(n||0).toFixed(3)+'g'; }

function buildFilterDropdowns() {
    const cats=new Map(), types=new Map(), subs=new Map();
    ALL_ITEMS.forEach(i=>{
        if(i.category_id     && i.category_name)     cats.set(i.category_id,    i.category_name);
        if(i.product_type_id && i.product_type_name) types.set(i.product_type_id,i.product_type_name);
        if(i.sub_type_id     && i.sub_type_name)     subs.set(i.sub_type_id,    i.sub_type_name);
    });
    const fill=(id,map)=>{
        const sel=document.getElementById(id);
        [...map.entries()].sort((a,b)=>a[1].localeCompare(b[1])).forEach(([k,v])=>{
            const o=document.createElement('option'); o.value=k; o.textContent=v; sel.appendChild(o);
        });
    };
    fill('categoryFilter',cats); fill('typeFilter',types); fill('subTypeFilter',subs);
}

function getFiltered() {
    const dateType  = document.getElementById('dateFilterType').value;
    const from      = document.getElementById('dateFrom').value;
    const to        = document.getElementById('dateTo').value;
    const status    = document.getElementById('statusFilter').value;
    const catId     = document.getElementById('categoryFilter').value;
    const typeId    = document.getElementById('typeFilter').value;
    const subTypeId = document.getElementById('subTypeFilter').value;
    const q         = document.getElementById('globalSearch').value.toLowerCase().trim();
    return ALL_ITEMS.filter(item => {
        if (from || to) {
            const d = (dateType==='split') ? (item.split_date_raw||'') : (item.created_date_raw||'');
            if (!d) return false;
            if (from && d < from) return false;
            if (to   && d > to)   return false;
        }
        if (status !== 'all' && item.status !== status) return false;
        if (catId     && String(item.category_id)      !== String(catId))     return false;
        if (typeId    && String(item.product_type_id)  !== String(typeId))    return false;
        if (subTypeId && String(item.sub_type_id)      !== String(subTypeId)) return false;
        if (q) {
            const hay=[item.tag_no,item.huid_number,item.product_name,item.product_master_name,item.category_name,item.product_type_name,item.sub_type_name,item.metal_type,item.purity].filter(Boolean).join(' ').toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
}

function setQuickDate(range) {
    const now=new Date(), pad=n=>String(n).padStart(2,'0');
    const iso=d=>`${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
    const today=iso(now);
    if(range==='today'){ document.getElementById('dateFrom').value=today; document.getElementById('dateTo').value=today; }
    else if(range==='week'){ const mon=new Date(now); mon.setDate(now.getDate()-now.getDay()+1); document.getElementById('dateFrom').value=iso(mon); document.getElementById('dateTo').value=today; }
    else if(range==='month'){ document.getElementById('dateFrom').value=`${now.getFullYear()}-${pad(now.getMonth()+1)}-01`; document.getElementById('dateTo').value=today; }
    applyFilters();
}
function clearFilters(){
    ['dateFrom','dateTo'].forEach(id=>document.getElementById(id).value='');
    document.getElementById('statusFilter').value='all';
    document.getElementById('globalSearch').value='';
    document.getElementById('dateFilterType').value='created';
    document.getElementById('categoryFilter').value='';
    document.getElementById('typeFilter').value='';
    document.getElementById('subTypeFilter').value='';
    applyFilters();
    toggleExportBtns(); // ← ADD THIS LINE
}

function switchTab(tab,btn){
    currentTab=tab;
    document.querySelectorAll('.stock-tab-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.tab-pane-stock').forEach(p=>p.classList.add('d-none'));
    document.getElementById('tab_'+tab).classList.remove('d-none');
    if (tab !== 'pool') renderCurrentTab();
}

function applyFilters(){
    if (currentTab !== 'pool') renderCurrentTab();
    updateAllBadges();
    renderOpeningClosing();
    toggleExportBtns();
}



function renderCurrentTab(){
    const items=getFiltered();
    if (currentTab === 'pool') return;
    document.getElementById('summary_'+currentTab).innerHTML=buildSummaryHtml(items);
    if(currentTab==='master')        renderMaster(items);
    else if(currentTab==='category') renderCategory(items);
    else if(currentTab==='type')     renderType(items);
    else if(currentTab==='subtype')  renderSubType(items);
}

function updateAllBadges(){
    const items=getFiltered();
    const keyFn={master:'product_master_id',category:'category_id',type:'product_type_id',subtype:'sub_type_id'};
    ['master','category','type','subtype'].forEach(tab=>{
        const keys=new Set(items.map(i=>i[keyFn[tab]]??'__none__'));
        document.getElementById('tc_'+tab).textContent=keys.size;
    });
    document.getElementById('tc_pool').textContent=ALL_POOLS.length;
}

function renderOpeningClosing(){
    const from=document.getElementById('dateFrom').value, to=document.getElementById('dateTo').value;
    const strip=document.getElementById('openCloseStrip');
    if(!from&&!to){ strip.classList.add('d-none'); return; }
    strip.classList.remove('d-none');
    const dateType=document.getElementById('dateFilterType').value;
    const getD=item=>(dateType==='split')?(item.split_date_raw||''):(item.created_date_raw||'');
    document.getElementById('ocDateRange').textContent=(from&&to)?`${from} - ${to}`:from?`From ${from}`:`Up to ${to}`;
    const openingInStock=from?ALL_ITEMS.filter(i=>{ const d=getD(i); return d&&d<from&&i.status==='in_stock'; }):[];
    const openingPcs=openingInStock.length, openingWt=openingInStock.reduce((a,i)=>a+(i.net_weight||0),0);
    const addedItems=ALL_ITEMS.filter(i=>{ const d=getD(i); if(!d)return false; if(from&&d<from)return false; if(to&&d>to)return false; return true; });
    const soldInPeriod=addedItems.filter(i=>i.status==='sold');
    document.getElementById('ocOpenPcs').textContent=openingPcs;
    document.getElementById('ocOpenWt').textContent=fmtWt(openingWt);
    document.getElementById('ocAddedPcs').textContent=addedItems.length;
    document.getElementById('ocAddedWt').textContent=fmtWt(addedItems.reduce((a,i)=>a+(i.net_weight||0),0));
    document.getElementById('ocSoldPcs').textContent=soldInPeriod.length;
    document.getElementById('ocSoldWt').textContent=fmtWt(soldInPeriod.reduce((a,i)=>a+(i.net_weight||0),0));
    const cp=Math.max(0,openingPcs+addedItems.length-soldInPeriod.length);
    const cw=Math.max(0,openingWt+addedItems.reduce((a,i)=>a+(i.net_weight||0),0)-soldInPeriod.reduce((a,i)=>a+(i.net_weight||0),0));
    document.getElementById('ocClosePcs').textContent=cp;
    document.getElementById('ocCloseWt').textContent=fmtWt(cw);
}

function buildSummaryHtml(items){
    const inStock=items.filter(i=>i.status==='in_stock');
    const sold=items.filter(i=>i.status==='sold');
    const tNet   = items.reduce((a,i)=>a+(i.net_weight||0),0);
    const soldWt = sold.reduce((a,i)=>a+(i.net_weight||0),0);
    const balWt  = inStock.reduce((a,i)=>a+(i.net_weight||0),0);
    const card=(bg,border,lc,label,val)=>`<div class="s-card" style="background:${bg};border:1px solid ${border}"><div class="s-label" style="color:${lc}">${label}</div><div class="s-val" style="color:${lc}">${val}</div></div>`;
    return card('#eff6ff','#bfdbfe','#1d4ed8','Total Pcs',items.length)
        +card('#f0fdf4','#bbf7d0','#059669','In Stock',inStock.length)
        +card('#fef2f2','#fecaca','#dc2626','Sold',sold.length)
        +card('#eff6ff','#bfdbfe','#2563eb','Total Wt',fmtWt(tNet))
        +card('#fef2f2','#fecaca','#dc2626','Sold Wt',fmtWt(soldWt))
        +card('#f0fdf4','#bbf7d0','#059669','Balance Wt',fmtWt(balWt));
}

function groupItems(items,keyFn,labelFn){
    const map={};
    items.forEach(item=>{ const k=keyFn(item)??'__none__'; if(!map[k])map[k]={label:labelFn(item)||'Unknown',items:[],meta:item}; map[k].items.push(item); });
    return Object.values(map).sort((a,b)=>a.label.localeCompare(b.label));
}
function agg(arr){
    const i=arr.filter(x=>x.status==='in_stock');
    const s=arr.filter(x=>x.status==='sold');
    const total_wt = arr.reduce((a,x)=>a+(x.net_weight||0),0);
    const sold_wt  = s.reduce((a,x)=>a+(x.net_weight||0),0);
    const bal_wt   = i.reduce((a,x)=>a+(x.net_weight||0),0);
    return{total:arr.length,in_stock:i.length,sold:s.length,total_wt,sold_wt,bal_wt};
}



function footRow(lead,p,i,s,tWt,sWt,bWt,trail){
    return `<tr><td colspan="${lead}" class="ps-3 fw-bold"><i class="feather-layers me-1"></i>Total</td><td class="text-center fw-bold">${p}</td><td class="text-center fw-bold text-success">${i}</td><td class="text-center fw-bold text-danger">${s}</td><td class="fw-bold">${fmtWt(tWt)}</td><td class="fw-bold text-danger">${fmtWt(sWt)}</td><td class="fw-bold text-success">${fmtWt(bWt)}</td><td colspan="${trail}"></td></tr>`;
}


function emptyRow(cols){ return `<tr class="empty-row"><td colspan="${cols}"><i class="feather-inbox d-block mb-2" style="font-size:32px;opacity:.2"></i>No data for selected filters</td></tr>`; }
function viewBtn(items,label){ const esc=encodeURIComponent(JSON.stringify(items)); return `<button class="view-btn" onclick="openDetail(decodeURIComponent('${esc}'),'${label.replace(/'/g,"\\'")}')"><i class="feather-eye fs-12"></i> View</button>`; }

function renderMaster(items){
    const groups=groupItems(items,i=>i.product_master_id??('pt_'+i.product_type_id),i=>i.product_master_name||i.product_name||i.product_type_name||'Unnamed');
    document.getElementById('tc_master').textContent=groups.length;
    let rows='',tot={p:0,i:0,s:0,tWt:0,sWt:0,bWt:0};
    groups.forEach((g,idx)=>{ const a=agg(g.items); tot.p+=a.total;tot.i+=a.in_stock;tot.s+=a.sold;tot.tWt+=a.total_wt;tot.sWt+=a.sold_wt;tot.bWt+=a.bal_wt; const m=g.meta;
        const mb=m.metal_type?`<span class="badge bg-soft-warning text-warning" style="font-size:10px">${m.metal_type}${m.purity?' · '+m.purity:''}</span>`:'';
        const sb=m.sub_type_name?`<span class="badge mt-1" style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:9px">${m.sub_type_name}</span>`:'';
        rows+=`<tr><td class="ps-3 text-muted fs-12">${idx+1}</td><td><div class="fw-semibold fs-13">${g.label}</div><div class="d-flex gap-1 flex-wrap mt-1">${sb}</div></td><td><span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:10px">${m.category_name||'Uncategorized'}</span><div class="fs-11 text-muted mt-1">${m.product_type_name||''}</div></td><td>${mb}</td><td class="text-center fw-bold fs-14">${a.total}</td><td class="text-center"><span class="fw-bold text-success fs-14">${a.in_stock}</span></td><td class="text-center"><span class="fw-bold text-danger fs-14">${a.sold}</span></td><td class="fw-semibold fs-13">${fmtWt(a.total_wt)}</td><td class="fw-semibold fs-13 text-danger">${fmtWt(a.sold_wt)}</td><td class="fw-semibold fs-13 text-success">${fmtWt(a.bal_wt)}</td><td class="text-end pe-3">${viewBtn(g.items,g.label)}</td></tr>`;
    });
    document.getElementById('tbody_master').innerHTML=rows||emptyRow(11);
    document.getElementById('tfoot_master').innerHTML=rows?footRow(4,tot.p,tot.i,tot.s,tot.tWt,tot.sWt,tot.bWt,1):'';
}


function renderCategory(items){
    const groups=groupItems(items,i=>i.category_id??'__none__',i=>i.category_name||'Uncategorized');
    document.getElementById('tc_category').textContent=groups.length;
    renderOjWeightStrip();
    let rows='',tot={p:0,i:0,s:0,tWt:0,sWt:0,bWt:0};
    groups.forEach((g,idx)=>{ const a=agg(g.items); tot.p+=a.total;tot.i+=a.in_stock;tot.s+=a.sold;tot.tWt+=a.total_wt;tot.sWt+=a.sold_wt;tot.bWt+=a.bal_wt;
        const metals=[...new Set(g.items.map(i=>i.metal_type).filter(Boolean))];
        const mbs=metals.map(m=>`<span class="badge bg-soft-warning text-warning" style="font-size:10px">${m}</span>`).join(' ');
        rows+=`<tr><td class="ps-3 text-muted fs-12">${idx+1}</td><td><div class="fw-semibold fs-13">${g.label}</div><div class="mt-1 d-flex gap-1 flex-wrap">${mbs}</div></td><td class="text-center fw-bold fs-14">${a.total}</td><td class="text-center"><span class="fw-bold text-success fs-14">${a.in_stock}</span></td><td class="text-center"><span class="fw-bold text-danger fs-14">${a.sold}</span></td><td class="fw-semibold fs-13">${fmtWt(a.total_wt)}</td><td class="fw-semibold fs-13 text-danger">${fmtWt(a.sold_wt)}</td><td class="fw-semibold fs-13 text-success">${fmtWt(a.bal_wt)}</td><td class="text-end pe-3">${viewBtn(g.items,g.label)}</td></tr>`;
    });
    document.getElementById('tbody_category').innerHTML=rows||emptyRow(9);
    document.getElementById('tfoot_category').innerHTML=rows?footRow(2,tot.p,tot.i,tot.s,tot.tWt,tot.sWt,tot.bWt,1):'';
}


function renderType(items){
    const groups=groupItems(items,i=>i.product_type_id??'__none__',i=>i.product_type_name||'Unknown Type');
    document.getElementById('tc_type').textContent=groups.length;
    let rows='',tot={p:0,i:0,s:0,tWt:0,sWt:0,bWt:0};
    groups.forEach((g,idx)=>{ const a=agg(g.items); tot.p+=a.total;tot.i+=a.in_stock;tot.s+=a.sold;tot.tWt+=a.total_wt;tot.sWt+=a.sold_wt;tot.bWt+=a.bal_wt;
        rows+=`<tr><td class="ps-3 text-muted fs-12">${idx+1}</td><td><div class="fw-semibold fs-13">${g.label}</div></td><td><span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:10px">${g.meta.category_name||'Uncategorized'}</span></td><td class="text-center fw-bold fs-14">${a.total}</td><td class="text-center"><span class="fw-bold text-success fs-14">${a.in_stock}</span></td><td class="text-center"><span class="fw-bold text-danger fs-14">${a.sold}</span></td><td class="fw-semibold fs-13">${fmtWt(a.total_wt)}</td><td class="fw-semibold fs-13 text-danger">${fmtWt(a.sold_wt)}</td><td class="fw-semibold fs-13 text-success">${fmtWt(a.bal_wt)}</td><td class="text-end pe-3">${viewBtn(g.items,g.label)}</td></tr>`;
    });
    document.getElementById('tbody_type').innerHTML=rows||emptyRow(10);
    document.getElementById('tfoot_type').innerHTML=rows?footRow(3,tot.p,tot.i,tot.s,tot.tWt,tot.sWt,tot.bWt,1):'';
}


function renderSubType(items){
    const groups=groupItems(items,i=>i.sub_type_id??'__none__',i=>i.sub_type_name||'No Sub Type');
    document.getElementById('tc_subtype').textContent=groups.length;
    let rows='',tot={p:0,i:0,s:0,tWt:0,sWt:0,bWt:0};
    groups.forEach((g,idx)=>{ const a=agg(g.items); tot.p+=a.total;tot.i+=a.in_stock;tot.s+=a.sold;tot.tWt+=a.total_wt;tot.sWt+=a.sold_wt;tot.bWt+=a.bal_wt;
        rows+=`<tr><td class="ps-3 text-muted fs-12">${idx+1}</td><td><span class="badge" style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:11px;padding:4px 10px">${g.label}</span></td><td class="fs-12 text-muted">${g.meta.product_type_name||'-'}</td><td><span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:10px">${g.meta.category_name||'Uncategorized'}</span></td><td class="text-center fw-bold fs-14">${a.total}</td><td class="text-center"><span class="fw-bold text-success fs-14">${a.in_stock}</span></td><td class="text-center"><span class="fw-bold text-danger fs-14">${a.sold}</span></td><td class="fw-semibold fs-13">${fmtWt(a.total_wt)}</td><td class="fw-semibold fs-13 text-danger">${fmtWt(a.sold_wt)}</td><td class="fw-semibold fs-13 text-success">${fmtWt(a.bal_wt)}</td><td class="text-end pe-3">${viewBtn(g.items,g.label)}</td></tr>`;
    });
    document.getElementById('tbody_subtype').innerHTML=rows||emptyRow(11);
    document.getElementById('tfoot_subtype').innerHTML=rows?footRow(4,tot.p,tot.i,tot.s,tot.tWt,tot.sWt,tot.bWt,1):'';
}

function renderOjWeightStrip(){
    const from=document.getElementById('dateFrom').value, to=document.getElementById('dateTo').value;
    const strip=document.getElementById('ojWeightStrip');
    const passDate=item=>{ if(!from&&!to)return true; const d=item.created_date_raw||''; if(!d)return false; if(from&&d<from)return false; if(to&&d>to)return false; return true; };
    const bagsInShop=new Set(ALL_OJ_BAGS.filter(b=>b.status==='open'||b.status==='sealed').map(b=>b.id));
    const receivedItems=ALL_OJ_ITEMS.filter(i=>i.status==='received'&&passDate(i));
    const inBagItems=ALL_OJ_ITEMS.filter(i=>i.status==='in_bag'&&i.old_jewellery_bag_id!=null&&bagsInShop.has(i.old_jewellery_bag_id)&&passDate(i));
    const allActive=[...receivedItems,...inBagItems];
    const anyOj=ALL_OJ_ITEMS.filter(passDate).length>0;
    strip.classList.toggle('d-none',!anyOj);
    if(!anyOj)return;
    const rw=receivedItems.reduce((a,i)=>a+(i.net_weight||0),0), ibw=inBagItems.reduce((a,i)=>a+(i.net_weight||0),0), tw=rw+ibw;
    const bc=tw>0?`<div class="oj-card" style="border-color:#60a5fa;background:#eff6ff;flex:1.2"><div class="oj-card-label" style="color:#1d4ed8">OJ Balance</div><div class="oj-card-val" style="color:#1d4ed8">${fmtWt(tw)}</div><div class="oj-card-sub" style="color:#1d4ed8">${allActive.length} item(s)</div></div>`:`<div class="oj-card" style="border-color:#bbf7d0;background:#f0fdf4;flex:1.2"><div class="oj-card-label" style="color:#059669">OJ Balance</div><div class="oj-card-val" style="color:#059669">0.000g</div><div class="oj-card-sub" style="color:#059669">All processed</div></div>`;
    const uc=rw>0?`<div class="oj-card"><div class="oj-card-label">Unbagged</div><div class="oj-card-val">${fmtWt(rw)}</div><div class="oj-card-sub">${receivedItems.length} item(s)</div></div>`:'';
    const ic=ibw>0?`<div class="oj-card"><div class="oj-card-label">In Bags</div><div class="oj-card-val">${fmtWt(ibw)}</div><div class="oj-card-sub">${inBagItems.length} item(s)</div></div>`:'';
    strip.innerHTML=`<div class="oj-strip-title"><i class="feather-refresh-cw" style="font-size:11px"></i>Old Jewellery Balance${(from||to)?' (filtered)':''}</div>${bc}${uc}${ic}`;
}

function openDetail(itemsJson,groupName){
    const items=JSON.parse(itemsJson);
    document.getElementById('offTitle').textContent=groupName;
    document.getElementById('offSub').textContent=`${items.length} items`;
    document.getElementById('offSearch').value='';
    document.getElementById('offStatusFilter').value='all';
    const inStock=items.filter(i=>i.status==='in_stock'), sold=items.filter(i=>i.status==='sold');
    const statsHtml=`<div class="d-flex gap-2 p-3 border-bottom flex-wrap" style="background:#f8fafc">${[['#eff6ff','#bfdbfe','#1d4ed8','Total',items.length],['#f0fdf4','#bbf7d0','#059669','In Stock',inStock.length],['#fef2f2','#fecaca','#dc2626','Sold',sold.length],['#eff6ff','#bfdbfe','#2563eb','Net Wt',fmtWt(items.reduce((a,i)=>a+(i.net_weight||0),0))]].map(([bg,bc,c,lbl,v])=>`<div class="rounded px-3 py-2 text-center flex-fill" style="background:${bg};border:1px solid ${bc};min-width:90px"><div class="fs-10 fw-semibold text-uppercase mb-1" style="color:${c};opacity:.7">${lbl}</div><div class="fw-bold fs-18" style="color:${c}">${v}</div></div>`).join('')}</div>`;
    let rows='';
    items.forEach((item,i)=>{
        const sCls=item.status==='in_stock'?'s-instock':item.status==='sold'?'s-sold':'s-returned';
        const sLbl=item.status==='in_stock'?'In Stock':item.status==='sold'?'Sold':(item.status||'-');
        const srch=[item.tag_no,item.huid_number,item.product_name,item.product_master_name].filter(Boolean).join(' ').toLowerCase();
        rows+=`<tr class="detail-row" data-status="${item.status}" data-search="${srch}"><td class="ps-3 text-muted fs-12">${i+1}</td><td><span class="tag-pill">${item.tag_no||'-'}</span></td><td><div class="fw-semibold fs-12">${item.product_master_name||item.product_name||'-'}</div>${item.sub_type_name?`<span class="badge mt-1" style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:9px">${item.sub_type_name}</span>`:''}</td><td>${item.metal_type?`<span class="badge bg-soft-warning text-warning" style="font-size:10px">${item.metal_type}${item.purity?' · '+item.purity:''}</span>`:'--'}</td><td class="fw-bold text-primary fs-12">${fmtWt(item.net_weight)}</td><td class="fs-11 text-muted" style="font-family:monospace">${item.huid_number||'-'}</td><td><span class="status-pill ${sCls}">${sLbl}</span></td><td class="text-muted fs-11">${item.purchase_no||'-'}</td><td class="text-muted fs-11 pe-3">${item.split_date||'-'}</td></tr>`;
    });
    const tableHtml=`<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th class="ps-3">#</th><th>Tag No</th><th>Product</th><th>Metal</th><th>Net Wt</th><th>HUID</th><th>Status</th><th>Purchase No</th><th class="pe-3">Split Date</th></tr></thead><tbody id="offTbody">${rows||'<tr><td colspan="9" class="text-center py-4 text-muted">No items</td></tr>'}</tbody></table></div>`;
    document.getElementById('offBody').innerHTML=statsHtml+tableHtml;
    document.getElementById('offVisible').textContent=`${items.length} items`;
    new bootstrap.Offcanvas(document.getElementById('detailOffcanvas')).show();
    filterOff();
}

function filterOff(){
    const q=(document.getElementById('offSearch')?.value||'').toLowerCase();
    const status=document.getElementById('offStatusFilter')?.value||'all';
    let visible=0;
    document.querySelectorAll('.detail-row').forEach(row=>{
        const match=(status==='all'||row.dataset.status===status)&&(!q||(row.dataset.search||'').includes(q));
        row.classList.toggle('d-none',!match);
        if(match)visible++;
    });
    const el=document.getElementById('offVisible');
    if(el) el.textContent=`${visible} item${visible!==1?'s':''}`;
}

document.addEventListener('DOMContentLoaded',()=>{
    buildFilterDropdowns();
    renderCurrentTab();
    updateAllBadges();
    toggleExportBtns(); // ← ADD THIS LINE
});

function openPrintReport(){
    const from = document.getElementById('dateFrom').value;
    const to   = document.getElementById('dateTo').value;
    let url = '{{ route("product-items.print-report") }}';
    const params = new URLSearchParams();
    if(from) params.set('from', from);
    if(to)   params.set('to', to);
    if(params.toString()) url += '?' + params.toString();
    window.open(url, '_blank');
}

function toggleExportBtns() {
    const from  = document.getElementById('dateFrom').value;
    const to    = document.getElementById('dateTo').value;
    const group = document.getElementById('exportBtnGroup');
    if (from || to) {
        group.classList.remove('d-none');
        group.style.display = 'flex';
    } else {
        group.classList.add('d-none');
        group.style.display = 'none';
    }
}
 
// Open export in new tab
function doExport(type) {
    const from = document.getElementById('dateFrom').value;
    const to   = document.getElementById('dateTo').value;
    const params = new URLSearchParams();
    if (from) params.set('from', from);
    if (to)   params.set('to',   to);
 
    const routes = {
        excel: '{{ route("product-items.export-excel") }}',
        pdf:   '{{ route("product-items.export-pdf") }}',
    };
    const url = params.toString()
        ? routes[type] + '?' + params.toString()
        : routes[type];
 
    window.open(url, '_blank');
}
 
 function doTagExport() {
    const from  = document.getElementById('dateFrom').value;
    const to    = document.getElementById('dateTo').value;
    const metal = document.getElementById('tagExportMetal').value;

    const params = new URLSearchParams();
    if (from)  params.set('from',  from);
    if (to)    params.set('to',    to);
    if (metal) params.set('metal', metal);

    const url = '{{ route("product-items.export-tagwise-excel") }}'
        + (params.toString() ? '?' + params.toString() : '');

    window.open(url, '_blank');
}


function doTabExport(tab) {
    const from     = document.getElementById('dateFrom').value;
    const to       = document.getElementById('dateTo').value;
    const status   = document.getElementById('statusFilter').value;
    const dateType = document.getElementById('dateFilterType').value; // ADD THIS

    const params = new URLSearchParams({ tab });
    if (from)     params.set('from',      from);
    if (to)       params.set('to',        to);
    if (dateType) params.set('date_type', dateType); // ADD THIS
    if (status && status !== 'all') params.set('status', status);

    window.open('{{ route("product-items.export-tab-excel") }}?' + params.toString(), '_blank');
}
</script>
@endpush