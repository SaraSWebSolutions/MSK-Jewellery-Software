{{-- resources/views/reports/items_report.blade.php --}}
@extends('layouts.app')
@section('title', 'Items Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{
    --P:#905cc1;--PD:#6d3fa0;--PL:#f4eefb;--PM:#c4a0e8;
    --G:#f59e0b;--GN:#10b981;--B:#3b82f6;--R:#f87171;
    --bg:#f4f2f9;--card:#fff;--txt:#1c1830;--sub:#6b5f8a;--bdr:#e8e1f5;
    --rad:14px;--sh:0 2px 16px rgba(144,92,193,.08);
}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

.rp-head{background:linear-gradient(135deg,#1c1830 0%,#2e1a52 60%,#3d2070 100%);border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;border:1px solid rgba(144,92,193,.3);box-shadow:0 6px 32px rgba(144,92,193,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:var(--PM);}

.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(144,92,193,.12);}
.ppills{display:flex;flex-wrap:wrap;gap:5px;}
.pp{padding:6px 14px;border-radius:30px;font-size:12px;font-weight:600;border:1.5px solid var(--bdr);background:var(--bg);color:var(--sub);cursor:pointer;transition:all .15s;white-space:nowrap;}
.pp:hover{background:var(--PL);border-color:var(--PM);color:var(--PD);}
.pp.on{background:var(--P);border-color:var(--P);color:#fff;}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;}
.btn-f:hover{background:var(--PD);}
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}
.crow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;}
.d-inp{border:1.5px solid var(--bdr);border-radius:9px;padding:6px 11px;font-size:13px;background:var(--bg);color:var(--txt);max-width:148px;}
.stoggle{display:flex;border:1.5px solid var(--bdr);border-radius:9px;overflow:hidden;background:var(--bg);}
.stoggle button{padding:7px 14px;font-size:12px;font-weight:600;border:none;background:transparent;color:var(--sub);cursor:pointer;transition:all .15s;}
.stoggle button.on{background:var(--P);color:#fff;}

/* KPI */
.sgrid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1200px){.sgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:16px 18px;box-shadow:var(--sh);border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-r{background:linear-gradient(135deg,#fff1f2,#fee2e2);border-color:#fecaca;}.sc-r::after{background:var(--R);}
.sc-d{background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-color:#bbf7d0;}.sc-d::after{background:#22c55e;}
.sc-ico{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:14px;margin-bottom:10px;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-r .sc-ico{background:rgba(248,113,113,.15);color:#dc2626;}
.sc-d .sc-ico{background:rgba(34,197,94,.15);color:#16a34a;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:18px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:3px;}

/* Breakdowns */
.mgrid2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;}
@media(max-width:768px){.mgrid2{grid-template-columns:1fr}}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-p{background:var(--PL);color:var(--P);}
.i-g{background:#fef3c7;color:#d97706;}
.i-n{background:#d1fae5;color:#059669;}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none;}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e;}
.mp-s{background:#f1f5f9;color:#475569;}
.mp-o{background:var(--PL);color:var(--PD);}
.mini-bar-wrap{flex:1;height:4px;background:#f0f0f0;border-radius:4px;overflow:hidden;margin:0 10px;}
.mini-bar-fill{height:100%;border-radius:4px;}

/* ── Product Master Summary Cards ── */
.pm-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px;}
@media(max-width:1000px){.pm-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px) {.pm-grid{grid-template-columns:1fr}}
.pm-card{
    background:var(--card);border-radius:var(--rad);padding:16px 18px;
    box-shadow:var(--sh);border:1.5px solid var(--bdr);cursor:pointer;
    transition:border-color .15s,box-shadow .15s;
}
.pm-card:hover{border-color:var(--PM);box-shadow:0 4px 20px rgba(144,92,193,.15);}
.pm-card.active-filter{border-color:var(--P);background:var(--PL);}
.pm-card-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;}
.pm-code{font-size:10px;font-weight:700;color:var(--sub);letter-spacing:.5px;text-transform:uppercase;}
.pm-metal{font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;}
.pm-gold  {background:#fef3c7;color:#92400e;}
.pm-silver{background:#f1f5f9;color:#475569;}
.pm-other {background:var(--PL);color:var(--PD);}
.pm-name{font-size:14px;font-weight:800;color:var(--txt);margin-bottom:2px;line-height:1.2;}
.pm-type{font-size:11px;color:var(--sub);margin-bottom:10px;}
.pm-stats{display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;margin-bottom:10px;}
.pm-stat{text-align:center;padding:6px 4px;border-radius:8px;}
.pm-stat-total{background:#f4f2f9;}
.pm-stat-sold {background:#d1fae5;}
.pm-stat-stock{background:#dbeafe;}
.pm-stat-num{font-size:16px;font-weight:900;line-height:1;}
.pm-stat-lbl{font-size:9px;font-weight:600;letter-spacing:.3px;text-transform:uppercase;margin-top:2px;}
.pm-total-num{color:var(--txt);}
.pm-sold-num {color:#065f46;}
.pm-stock-num{color:#1e40af;}
.pm-total-lbl{color:var(--sub);}
.pm-sold-lbl {color:#059669;}
.pm-stock-lbl{color:#2563eb;}
.pm-financials{display:flex;justify-content:space-between;align-items:center;padding-top:8px;border-top:1px solid var(--bdr);}
.pm-fin-item{text-align:center;}
.pm-fin-val{font-size:13px;font-weight:800;}
.pm-fin-lbl{font-size:9px;font-weight:600;color:var(--sub);text-transform:uppercase;letter-spacing:.3px;}
.pm-profit-pos{color:#059669;}
.pm-profit-neg{color:#dc2626;}
.pm-wt-bar{height:3px;border-radius:3px;background:#f0f0f0;margin-top:8px;overflow:hidden;}
.pm-wt-fill{height:100%;border-radius:3px;background:var(--P);}

/* ── Table ── */
.tbl-wrap{overflow-x:auto;}
.th-section{font-size:9px;font-weight:800;letter-spacing:1px;text-transform:uppercase;padding:5px 12px 4px;border-bottom:2px solid;white-space:nowrap;text-align:center;}
.th-item    {background:#f4eefb;color:var(--PD);border-color:var(--PM);}
.th-purchase{background:#fef3c7;color:#92400e;border-color:#fde68a;}
.th-sale    {background:#d1fae5;color:#065f46;border-color:#a7f3d0;}
.rt td,.rt th{padding:9px 11px;font-size:12px;vertical-align:middle;border-color:var(--bdr);}
.rt thead tr.col-headers th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);white-space:nowrap;}
.rt tbody tr:hover td{background:#faf8ff;}

/* product master row separator in table */
.pm-separator td{background:linear-gradient(90deg,var(--PL),#fff)!important;padding:6px 12px!important;border-top:2px solid var(--PM)!important;}
.pm-separator-cell{display:flex;align-items:center;gap:8px;font-weight:800;font-size:12px;color:var(--PD);}

.td-purchase-div{border-left:2px solid #fde68a!important;}
.td-sale-div    {border-left:2px solid #a7f3d0!important;}

.st-sold {background:#d1fae5;color:#065f46;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:700;}
.st-stock{background:#dbeafe;color:#1e40af;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:700;}
.mb-gold  {background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;}
.mb-silver{background:#f1f5f9;color:#475569;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;}
.mb-other {background:var(--PL);color:var(--PD);padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;}
.pb{display:inline-flex;align-items:center;gap:3px;padding:3px 8px;border-radius:20px;font-size:11px;font-weight:600;}
.pb-ca{background:#d1fae5;color:#065f46;}.pb-cd{background:#dbeafe;color:#1e40af;}
.pb-gp{background:var(--PL);color:var(--PD);}.pb-cr{background:#fee2e2;color:#991b1b;}
.pb-mu{background:#fef3c7;color:#92400e;}
.ns{color:#cbd5e1;font-style:italic;font-size:11px;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* View toggle */
.vtoggle{display:flex;border:1.5px solid var(--bdr);border-radius:9px;overflow:hidden;background:var(--bg);}
.vtoggle button{padding:7px 16px;font-size:12px;font-weight:600;border:none;background:transparent;color:var(--sub);cursor:pointer;transition:all .15s;display:flex;align-items:center;gap:5px;}
.vtoggle button.on{background:var(--P);color:#fff;}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Items Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">📦 Items Report — Product Master Wise</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalItems }} items
                &nbsp;·&nbsp; <span style="color:#a7f3d0;">{{ $soldItems->count() }} sold</span>
                &nbsp;·&nbsp; <span style="color:#bfdbfe;">{{ $inStockItems->count() }} in stock</span>
                &nbsp;·&nbsp; {{ $productMasterBreak->count() }} products
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Filter bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.items') }}" id="itemsForm">
        <div class="ppills mb-3">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week',
                      'last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month',
                      'this_year'=>'This Year','last_year'=>'Last Year','custom'=>'📅 Custom'] as $k=>$l)
            <button type="button" class="pp {{ $period === $k ? 'on' : '' }}" onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">

        <div id="crow" class="{{ $period === 'custom' ? '' : 'd-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom ?? $from }}" onchange="this.form.submit()">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to"   class="d-inp" value="{{ $dateTo ?? $to }}" onchange="this.form.submit()">
        </div>

        <div class="frow">
            {{-- Date toggle --}}
            <div>
                <div class="flabel">Date Applies To</div>
                <div class="stoggle">
                    <button type="button" id="btn-df-sale"     class="{{ $dateFilter === 'sale'     ? 'on' : '' }}" onclick="setDateFilter('sale')">Sale Date</button>
                    <button type="button" id="btn-df-purchase" class="{{ $dateFilter === 'purchase' ? 'on' : '' }}" onclick="setDateFilter('purchase')">Purchase Date</button>
                </div>
                <input type="hidden" name="date_filter" id="dateFilterInput" value="{{ $dateFilter }}">
            </div>

            {{-- Product Master ── KEY FILTER ── --}}
            <div style="min-width:220px;">
                <div class="flabel">Product Master</div>
                <select name="product_master_id" class="f-sel w-100" onchange="this.form.submit()">
                    <option value="all" {{ $productMaster === 'all' ? 'selected' : '' }}>All Products</option>
                    @foreach($productMasterOptions as $pm)
                    <option value="{{ $pm->id }}" {{ $productMaster == $pm->id ? 'selected' : '' }}>
                        [{{ $pm->product_code }}] {{ $pm->product_name }}
                        ({{ strtoupper($pm->metal_type) }}{{ $pm->purity ? ' · '.$pm->purity : '' }})
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Metal --}}
            <div>
                <div class="flabel">Metal</div>
                <select name="metal" class="f-sel" onchange="this.form.submit()">
                    <option value="all" {{ $metal === 'all' ? 'selected' : '' }}>All</option>
                    @foreach($metalOptions as $m)
                    <option value="{{ $m }}" {{ $metal === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Status --}}
            <div>
                <div class="flabel">Status</div>
                <select name="status" class="f-sel" onchange="this.form.submit()">
                    <option value="all"      {{ $status === 'all'      ? 'selected' : '' }}>All</option>
                    <option value="sold"     {{ $status === 'sold'     ? 'selected' : '' }}>Sold</option>
                    <option value="in_stock" {{ $status === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                </select>
            </div>

            {{-- Payment --}}
            <div>
                <div class="flabel">Payment</div>
                <select name="payment" class="f-sel" onchange="this.form.submit()">
                    <option value="all"      {{ $payment === 'all'      ? 'selected' : '' }}>All</option>
                    <option value="cash"     {{ $payment === 'cash'     ? 'selected' : '' }}>Cash</option>
                    <option value="card"     {{ $payment === 'card'     ? 'selected' : '' }}>Card</option>
                    <option value="gpay"     {{ $payment === 'gpay'     ? 'selected' : '' }}>GPay</option>
                    <option value="credit"   {{ $payment === 'credit'   ? 'selected' : '' }}>Credit</option>
                    <option value="multiple" {{ $payment === 'multiple' ? 'selected' : '' }}>Multiple</option>
                </select>
            </div>

            {{-- Search by --}}
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-tag"      class="{{ $searchBy === 'tag'      ? 'on' : '' }}" onclick="setSearchBy('tag')">Tag</button>
                    <button type="button" id="btn-product"  class="{{ $searchBy === 'product'  ? 'on' : '' }}" onclick="setSearchBy('product')">Product</button>
                    <button type="button" id="btn-purchase" class="{{ $searchBy === 'purchase' ? 'on' : '' }}" onclick="setSearchBy('purchase')">Purchase</button>
                    <button type="button" id="btn-invoice"  class="{{ $searchBy === 'invoice'  ? 'on' : '' }}" onclick="setSearchBy('invoice')">Invoice</button>
                    <button type="button" id="btn-customer" class="{{ $searchBy === 'customer' ? 'on' : '' }}" onclick="setSearchBy('customer')">Customer</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>

            <div class="flex-grow-1">
                <div class="flabel" id="searchLabel">
                    @if($searchBy === 'invoice') Invoice No
                    @elseif($searchBy === 'customer') Customer Name / Phone
                    @elseif($searchBy === 'purchase') Purchase No
                    @elseif($searchBy === 'product') Product Name / Code
                    @else Tag No / HUID
                    @endif
                </div>
                <input type="text" name="search" class="f-inp w-100" placeholder="Search…" value="{{ $search }}">
            </div>

            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:4px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-box"></i></div>
        <div class="sc-lbl">Total Items</div>
        <div class="sc-val">{{ $totalItems }}</div>
        <div class="sc-sub">{{ $productMasterBreak->count() }} products</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-check-circle"></i></div>
        <div class="sc-lbl">Sold</div>
        <div class="sc-val">{{ $soldItems->count() }}</div>
        <div class="sc-sub">Avg ₹{{ number_format($avgSalePrice, 0) }}</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-archive"></i></div>
        <div class="sc-lbl">In Stock</div>
        <div class="sc-val">{{ $inStockItems->count() }}</div>
        <div class="sc-sub">{{ number_format($inStockItems->sum('gross_weight'), 2) }}g remaining</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-disc"></i></div>
        <div class="sc-lbl">Gross Weight</div>
        <div class="sc-val">{{ number_format($totalGrossWt, 3) }}g</div>
        <div class="sc-sub">Net: {{ number_format($totalNetWt, 3) }}g</div>
    </div>
    {{-- <div class="sc sc-r">
        <div class="sc-ico"><i class="feather-shopping-bag"></i></div>
        <div class="sc-lbl">Cost Value</div>
        <div class="sc-val">₹{{ number_format($totalCostVal, 0) }}</div>
        <div class="sc-sub">Purchase cost</div>
    </div> --}}
    {{-- <div class="sc sc-d">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Profit</div>
        <div class="sc-val" style="color:{{ $totalProfit >= 0 ? '#059669' : '#dc2626' }};">
            {{ $totalProfit >= 0 ? '+' : '' }}₹{{ number_format($totalProfit, 0) }}
        </div>
        <div class="sc-sub">Sale ₹{{ number_format($totalSaleVal, 0) }}</div>
    </div> --}}
</div>

{{-- ── Product Master Summary Cards ── --}}
{{-- <div style="margin-bottom:10px;">
    <div style="font-size:13px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
        <span>🏷️ Product Master Summary</span>
        <span style="font-size:11px;background:var(--PL);color:var(--PD);padding:2px 9px;border-radius:20px;font-weight:600;">{{ $productMasterBreak->count() }} products</span>
        <span style="font-size:11px;color:var(--sub);font-weight:400;margin-left:4px;">Click a card to filter by that product</span>
    </div>
</div> --}}
{{-- <div class="pm-grid">
    @forelse($productMasterBreak as $pm)
    @php
        $metalKey = strtolower($pm['metal']);
        $metalCls = match($metalKey) { 'gold' => 'pm-gold', 'silver' => 'pm-silver', default => 'pm-other' };
        $barC     = match($metalKey) { 'gold' => '#d97706', 'silver' => '#64748b', default => '#905cc1' };
        $maxWt    = $productMasterBreak->max('gross_wt');
        $wPct     = $maxWt > 0 ? round(($pm['gross_wt'] / $maxWt) * 100) : 0;
        $isActive = $productMaster == $pm['id'];
    @endphp
    <div class="pm-card {{ $isActive ? 'active-filter' : '' }}"
         onclick="filterByProduct({{ $pm['id'] }})">
        <div class="pm-card-top">
            <div class="pm-code">{{ $pm['code'] }}</div>
            <span class="pm-metal {{ $metalCls }}">{{ $pm['metal'] }}{{ $pm['purity'] ? ' · '.$pm['purity'] : '' }}</span>
        </div>
        <div class="pm-name">{{ $pm['name'] }}</div>
        <div class="pm-type">{{ $pm['type'] }}</div>
        <div class="pm-stats">
            <div class="pm-stat pm-stat-total">
                <div class="pm-stat-num pm-total-num">{{ $pm['total'] }}</div>
                <div class="pm-stat-lbl pm-total-lbl">Total</div>
            </div>
            <div class="pm-stat pm-stat-sold">
                <div class="pm-stat-num pm-sold-num">{{ $pm['sold'] }}</div>
                <div class="pm-stat-lbl pm-sold-lbl">Sold</div>
            </div>
            <div class="pm-stat pm-stat-stock">
                <div class="pm-stat-num pm-stock-num">{{ $pm['in_stock'] }}</div>
                <div class="pm-stat-lbl pm-stock-lbl">Stock</div>
            </div>
        </div>
        <div class="pm-financials">
            <div class="pm-fin-item">
                <div class="pm-fin-val" style="color:#d97706;">₹{{ number_format($pm['cost_val'], 0) }}</div>
                <div class="pm-fin-lbl">Cost</div>
            </div>
            <div class="pm-fin-item">
                <div class="pm-fin-val" style="color:var(--GN);">₹{{ number_format($pm['sale_val'], 0) }}</div>
                <div class="pm-fin-lbl">Sale</div>
            </div>
            <div class="pm-fin-item">
                <div class="pm-fin-val {{ $pm['profit'] >= 0 ? 'pm-profit-pos' : 'pm-profit-neg' }}">
                    {{ $pm['profit'] >= 0 ? '+' : '' }}₹{{ number_format($pm['profit'], 0) }}
                </div>
                <div class="pm-fin-lbl">Profit</div>
            </div>
        </div>
        <div class="pm-wt-bar"><div class="pm-wt-fill" style="width:{{ $wPct }}%;background:{{ $barC }};"></div></div>
        <div style="font-size:10px;color:var(--sub);margin-top:4px;text-align:right;">{{ $pm['gross_wt'] }}g gross</div>
    </div>
    @empty
    <div style="grid-column:1/-1;padding:30px;text-align:center;color:var(--sub);">No products found</div>
    @endforelse
</div> --}}

{{-- Metal breakdown --}}
{{-- <div class="dc">
    <div class="dh">
        <div class="dt"><div class="di i-g"><i class="feather-zap"></i></div>Metal Breakdown</div>
    </div>
    @forelse($metalBreak as $m)
    @php
        $mc   = match(strtolower($m['metal'])) { 'gold' => 'mp-g', 'silver' => 'mp-s', default => 'mp-o' };
        $pct  = $totalItems > 0 ? round(($m['total'] / $totalItems) * 100, 1) : 0;
        $barC = match(strtolower($m['metal'])) { 'gold' => '#d97706', 'silver' => '#64748b', default => '#905cc1' };
    @endphp
    <div class="br">
        <div style="min-width:90px;">
            <span class="br-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
            <div style="font-size:11px;color:var(--sub);margin-top:3px;">
                {{ $m['total'] }} items &nbsp;·&nbsp;
                <span style="color:#059669;">{{ $m['sold'] }} sold</span> &nbsp;·&nbsp;
                <span style="color:#2563eb;">{{ $m['in_stock'] }} stock</span>
            </div>
        </div>
        <div class="mini-bar-wrap"><div class="mini-bar-fill" style="width:{{ $pct }}%;background:{{ $barC }};"></div></div>
        <div style="text-align:right;min-width:130px;">
            <div style="font-weight:800;font-size:13px;">{{ $m['gross_wt'] }}g</div>
            <div style="font-size:11px;color:#d97706;">Cost ₹{{ number_format($m['cost_val'],0) }}</div>
            <div style="font-size:11px;color:#059669;">Sale ₹{{ number_format($m['sale_val'],0) }}</div>
        </div>
    </div>
    @empty
    <div class="empty-state" style="padding:20px;">No data</div>
    @endforelse
</div> --}}

{{-- ── Item Detail Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-p"><i class="feather-list"></i></div>
            Item Details ({{ $totalItems }})
            <span style="font-size:11px;font-weight:600;background:#d1fae5;color:#065f46;padding:2px 9px;border-radius:20px;margin-left:4px;">{{ $soldItems->count() }} sold</span>
            <span style="font-size:11px;font-weight:600;background:#dbeafe;color:#1e40af;padding:2px 9px;border-radius:20px;margin-left:4px;">{{ $inStockItems->count() }} stock</span>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($stockItems->isEmpty())
    <div class="empty-state">
        <i class="feather-package" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No items found
    </div>
    @else
    <div class="tbl-wrap">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th colspan="7" class="th-section th-item">🏷️ Item Details</th>
                    <th colspan="5" class="th-section th-purchase">📥 Purchase Info</th>
                    <th colspan="7" class="th-section th-sale">💰 Sale Info</th>
                </tr>
                <tr class="col-headers">
                    <th>#</th>
                    <th>Product</th>
                    <th>Tag No</th>
                    <th>Metal</th>
                    <th>Purity</th>
                    <th class="text-end">Gross Wt</th>
                  
                    {{-- Purchase --}}
                    <th class="td-purchase-div">Purchase No</th>
                    <th>Purchase Date</th>
                    <th>Supplier</th>
                    <th class="text-end">Rate/g</th>
                    <th class="text-end">Making</th>
                    {{-- Sale --}}
                    <th class="td-sale-div">Status</th>
                    <th>Invoice No</th>
                    <th>Sale Date</th>
                    <th>Customer</th>
                    <th>Payment</th>
                    <th class="text-end">Sale Total</th>
                    <th class="text-end">Profit</th>
                </tr>
            </thead>
            <tbody>
                {{-- Group rows by product master --}}
                @php $lastPmId = null; $rowNum = 0; @endphp
                @foreach($stockItems as $item)
                @php
                    $pm       = $item->productMaster;
                    $split    = $item->purchaseSplit;
                    $purchase = $split?->bulkPurchase;
                    $bpItem   = $split?->bulkPurchaseItem;
                    $si       = $item->saleItem;
                    $txn      = $si?->salesTransaction;
                    $customer = $txn?->customer;
                    $isSold   = $item->status === 'sold';
                    $profit   = $isSold && $si ? round(($si->total ?? 0) - ($item->cost_price ?? 0), 2) : null;
                    $profitColor = $profit !== null ? ($profit >= 0 ? '#059669' : '#dc2626') : '';
                    $metalKey = strtolower($item->metal_type ?? '');
                    $metalCls = match($metalKey) { 'gold' => 'mb-gold', 'silver' => 'mb-silver', default => 'mb-other' };
                    $pm2 = ['cash'=>['💵','pb-ca'],'card'=>['💳','pb-cd'],'gpay'=>['📱','pb-gp'],'credit'=>['📋','pb-cr'],'multiple'=>['🔀','pb-mu']];
                    [$emo, $cls] = $pm2[$txn?->payment_type ?? ''] ?? ['—',''];
                    $currentPmId = $item->product_master_id;
                    $rowNum++;
                @endphp

                {{-- Product Master separator row --}}
                @if($currentPmId !== $lastPmId)
                @php $lastPmId = $currentPmId; @endphp
                <tr class="pm-separator">
                    <td colspan="19">
                        <div class="pm-separator-cell">
                            @php
                                $metalSepKey = strtolower($pm?->metal_type ?? '');
                                $sepColor = match($metalSepKey) { 'gold' => '#d97706', 'silver' => '#64748b', default => '#905cc1' };
                            @endphp
                            <span style="width:8px;height:8px;border-radius:50%;background:{{ $sepColor }};display:inline-block;"></span>
                            <span style="color:var(--PD);">{{ $pm?->product_code ?? '—' }}</span>
                            <span>{{ $pm?->product_name ?? $item->product_name ?? 'Unknown Product' }}</span>
                            @if($pm?->purity)
                            <span style="font-size:10px;background:var(--bdr);color:var(--sub);padding:1px 7px;border-radius:8px;font-weight:600;">{{ $pm->purity }}</span>
                            @endif
                            @if($pm?->productType?->name)
                            <span style="font-size:10px;color:var(--sub);font-weight:600;">· {{ $pm->productType->name }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @endif

                <tr>
                    <td style="color:var(--sub);font-size:11px;">{{ $rowNum }}</td>
                    <td>
                        @if($pm)
                        <div style="font-size:11px;color:var(--PD);font-weight:700;">{{ $pm->product_code }}</div>
                        <div style="font-size:11px;color:var(--sub);max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $pm->product_name }}</div>
                        @else
                        <span class="ns">No master</span>
                        @endif
                    </td>
                    <td style="font-weight:700;color:var(--PD);font-size:12px;">{{ $item->tag_no }}</td>
                    <td><span class="{{ $metalCls }}">{{ strtoupper($item->metal_type ?? '—') }}</span></td>
                    <td style="font-size:11px;color:var(--sub);">{{ $item->purity ?? '—' }}</td>
                    <td class="text-end" style="font-size:12px;font-weight:600;">
                        {{ number_format($item->gross_weight ?? 0, 3) }}g
                        @if(($item->net_weight ?? 0) > 0)
                        <div style="font-size:10px;color:var(--sub);">net {{ number_format($item->net_weight,3) }}g</div>
                        @endif
                    </td>
                   

                    {{-- Purchase --}}
                    <td class="td-purchase-div">
                        @if($purchase)
                        <a href="" style="font-weight:700;color:#d97706;font-size:12px;">
                            {{ $purchase->purchase_no }}
                        </a>
                        @else
                        <span class="ns">—</span>
                        @endif
                    </td>
                    <td style="font-size:12px;color:var(--sub);white-space:nowrap;">
                        {{ $purchase?->purchase_date?->format('d M Y') ?? '—' }}
                    </td>
                    <td style="font-size:12px;">{{ $purchase?->supplier?->name ?? '—' }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);">
                        {{ ($bpItem?->rate_per_gram ?? 0) > 0 ? '₹'.number_format($bpItem->rate_per_gram, 0) : '—' }}
                    </td>
                    <td class="text-end" style="font-size:12px;color:#7c3aed;">
                        {{ ($item->making_charge_amt ?? 0) > 0 ? '₹'.number_format($item->making_charge_amt, 2) : '—' }}
                    </td>

                    {{-- Sale --}}
                    <td class="td-sale-div">
                        @if($isSold)
                        <span class="st-sold">✓ Sold</span>
                        @else
                        <span class="st-stock">In Stock</span>
                        @endif
                    </td>
                    <td>
                        @if($txn)
                        <a href="{{ route('sales.show', $txn) }}" style="font-weight:700;color:var(--P);font-size:12px;">
                            {{ $txn->invoice_no }}
                        </a>
                        @else
                        <span class="ns">Not sold</span>
                        @endif
                    </td>
                    <td style="font-size:12px;color:var(--sub);white-space:nowrap;">
                        {{ $txn?->sale_date ? \Carbon\Carbon::parse($txn->sale_date)->format('d M Y') : '—' }}
                    </td>
                    <td style="font-size:12px;">
                        <div style="font-weight:600;">{{ $customer?->name ?? ($txn ? 'Walk-in' : '—') }}</div>
                        @if($customer?->phone)
                        <div style="font-size:10px;color:var(--sub);">{{ $customer->phone }}</div>
                        @endif
                    </td>
                    <td>
                        @if($txn)
                        <span class="pb {{ $cls }}">{{ $emo }} {{ ucfirst($txn->payment_type) }}</span>
                        @else
                        <span class="ns">—</span>
                        @endif
                    </td>
                    <td class="text-end" style="font-weight:800;font-size:13px;color:var(--GN);">
                        @if($si) ₹{{ number_format($si->total ?? 0, 2) }}
                        @else <span class="ns">—</span>
                        @endif
                    </td>
                    <td class="text-end" style="font-weight:700;font-size:12px;">
                        @if($profit !== null)
                        <span style="color:{{ $profitColor }};">{{ $profit >= 0 ? '+' : '' }}₹{{ number_format($profit, 2) }}</span>
                        @else <span class="ns">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="5" style="font-weight:700;font-size:13px;color:var(--PD);padding:11px 12px;">TOTAL ({{ $totalItems }})</td>
                    <td class="text-end" style="font-weight:800;padding:11px 12px;">{{ number_format($totalGrossWt,3) }}g</td>
                    <td class="td-purchase-div" colspan="4" style="padding:11px 12px;"></td>
                    <td style="padding:11px 12px;"></td>
                    <td class="td-sale-div" colspan="5" style="padding:11px 12px;"></td>
                    <td class="text-end" style="font-weight:900;color:var(--P);font-size:15px;padding:11px 12px;">₹{{ number_format($totalSaleVal,2) }}</td>
                    <td class="text-end" style="font-weight:800;padding:11px 12px;">
                        <span style="color:{{ $totalProfit >= 0 ? '#059669' : '#dc2626' }};">
                            {{ $totalProfit >= 0 ? '+' : '' }}₹{{ number_format($totalProfit,2) }}
                        </span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>

</div>
@endsection
€
@push('scripts')
<script>
function setPeriod(k) {
    document.getElementById('periodInput').value = k;
    document.getElementById('crow').classList.toggle('d-none', k !== 'custom');
    document.querySelectorAll('.pp').forEach(b => b.classList.remove('on'));
    event.target.classList.add('on');
    if (k !== 'custom') document.getElementById('itemsForm').submit();
}
function setDateFilter(v) {
    document.getElementById('dateFilterInput').value = v;
    document.getElementById('btn-df-sale').classList.toggle('on', v === 'sale');
    document.getElementById('btn-df-purchase').classList.toggle('on', v === 'purchase');
    document.getElementById('itemsForm').submit();
}
function setSearchBy(v) {
    document.getElementById('searchByInput').value = v;
    ['tag','product','purchase','invoice','customer'].forEach(id => {
        document.getElementById('btn-'+id)?.classList.toggle('on', v === id);
    });
    const labels = {
        tag: 'Tag No / HUID', product: 'Product Name / Code',
        purchase: 'Purchase No', invoice: 'Invoice No', customer: 'Customer Name / Phone',
    };
    document.getElementById('searchLabel').textContent = labels[v] || 'Search';
    document.getElementById('itemsForm').submit();
}
function filterByProduct(pmId) {
    const sel = document.querySelector('select[name="product_master_id"]');
    if (sel) {
        // toggle — click active card to deselect
        sel.value = (sel.value == pmId) ? 'all' : pmId;
        document.getElementById('itemsForm').submit();
    }
}
</script>
@endpush