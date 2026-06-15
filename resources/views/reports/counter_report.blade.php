{{-- resources/views/reports/counter_report.blade.php --}}
@extends('layouts.app')
@section('title', 'Counter / Rack Wise Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{
    --P:#0f766e;--PD:#0d5f58;--PL:#f0fdfa;--PM:#99f6e4;
    --G:#10b981;--AM:#d97706;--R:#ef4444;--B:#3b82f6;
    --bg:#f0fdf9;--card:#fff;--txt:#0f172a;--sub:#475569;--bdr:#ccfbf1;
    --rad:14px;--sh:0 2px 20px rgba(15,118,110,.08);
}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

/* Header */
.rp-head{background:linear-gradient(135deg,#042f2e 0%,#134e4a 55%,#0f766e 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    border:1px solid rgba(15,118,110,.3);box-shadow:0 6px 32px rgba(15,118,110,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:var(--PM);}

/* Filter bar */
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(15,118,110,.12);}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;
    padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;font-family:'Outfit',sans-serif;}
.btn-f:hover{background:var(--PD);}
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;
    padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}

/* Counter tab pills */
.counter-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;}
.ctab{padding:8px 16px;border-radius:30px;font-size:13px;font-weight:600;
    border:2px solid var(--bdr);background:var(--card);color:var(--sub);
    cursor:pointer;text-decoration:none;transition:all .15s;white-space:nowrap;
    display:inline-flex;align-items:center;gap:8px;}
.ctab:hover{background:var(--PL);border-color:var(--PM);color:var(--PD);}
.ctab.on{background:var(--P);border-color:var(--P);color:#fff;}
.ctab .ctab-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;}
.ctab .ctab-count{font-size:11px;font-weight:700;padding:1px 7px;border-radius:10px;background:rgba(255,255,255,.2);}

/* KPI grid */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
@media(max-width:900px){.kpi-grid{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--card);border-radius:var(--rad);padding:18px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);position:relative;overflow:hidden;}
.kpi::after{content:'';position:absolute;right:-12px;top:-12px;width:60px;height:60px;border-radius:50%;opacity:.08;}
.kpi-tl::after{background:#0f766e;} .kpi-gn::after{background:#10b981;}
.kpi-am::after{background:#d97706;} .kpi-bl::after{background:#3b82f6;}
.kpi-ico{width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:14px;margin-bottom:10px;}
.kpi-tl .kpi-ico{background:#ccfbf1;color:#0f766e;}
.kpi-gn .kpi-ico{background:#d1fae5;color:#059669;}
.kpi-am .kpi-ico{background:#fef3c7;color:#d97706;}
.kpi-bl .kpi-ico{background:#dbeafe;color:#2563eb;}
.kpi-lbl{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--sub);margin-bottom:3px;}
.kpi-val{font-size:22px;font-weight:900;color:var(--txt);line-height:1.1;}
.kpi-sub{font-size:11px;color:var(--sub);margin-top:3px;}

/* Counter cards grid */
.counter-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;margin-bottom:20px;}
.counter-card{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);
    border:1px solid var(--bdr);overflow:hidden;transition:box-shadow .2s;}
.counter-card:hover{box-shadow:0 4px 24px rgba(15,118,110,.15);}
.cc-header{padding:14px 18px;display:flex;align-items:center;gap:12px;border-bottom:1px solid var(--bdr);}
.cc-avatar{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;
    justify-content:center;color:#fff;font-size:15px;font-weight:800;flex-shrink:0;}
.cc-name{font-size:15px;font-weight:700;color:var(--txt);}
.cc-meta{font-size:11px;color:var(--sub);margin-top:1px;}
.cc-body{padding:14px 18px;}
.cc-stats{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:12px;}
.cc-stat{text-align:center;padding:10px 8px;border-radius:8px;}
.cc-stat-lbl{font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--sub);margin-bottom:4px;}
.cc-stat-val{font-size:18px;font-weight:900;line-height:1;}
/* Progress bar */
.cc-progress{margin-top:8px;}
.cc-progress-lbl{display:flex;justify-content:space-between;font-size:11px;color:var(--sub);margin-bottom:4px;}
.cc-progress-bar{height:6px;background:#e5e7eb;border-radius:4px;overflow:hidden;}
.cc-progress-fill{height:100%;border-radius:4px;background:linear-gradient(90deg,#0f766e,#10b981);}
/* Metal chips in card */
.cc-metals{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;}
.cc-metal-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;
    border-radius:12px;font-size:11px;font-weight:600;}
.cmc-gold{background:#fef9c3;color:#854d0e;}
.cmc-silver{background:#f1f5f9;color:#475569;}
.cmc-other{background:#ede9fe;color:#5b21b6;}
.cc-view-btn{display:block;text-align:center;padding:8px;margin-top:10px;
    border-top:1px solid var(--bdr);font-size:12px;font-weight:700;color:var(--P);
    text-decoration:none;transition:background .15s;}
.cc-view-btn:hover{background:var(--PL);color:var(--PD);}

/* Table */
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.di-tl{background:#ccfbf1;color:#0f766e;}.di-gn{background:#d1fae5;color:#059669;}
.di-am{background:#fef3c7;color:#d97706;}.di-bl{background:#dbeafe;color:#2563eb;}
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#f0fdfa;}
.metal-chip{display:inline-block;padding:2px 9px;border-radius:12px;font-size:11px;font-weight:600;}
.mc-gold{background:#fef9c3;color:#854d0e;}
.mc-silver{background:#f1f5f9;color:#475569;}
.mc-other{background:#ede9fe;color:#5b21b6;}
.status-pill{display:inline-flex;padding:2px 9px;border-radius:12px;font-size:11px;font-weight:600;}
.sp-in{background:#d1fae5;color:#065f46;}
.sp-sold{background:#fee2e2;color:#991b1b;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* Metal summary breakdown */
.metal-break{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px;}
@media(max-width:700px){.metal-break{grid-template-columns:1fr;}}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none;}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Counter / Rack Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">🏪 Counter / Rack Wise Report</div>
            <div class="rp-head-sub">
                @if($selectedCounter)
                    {{ $selectedCounter->counter_name }}
                    @if($selectedCounter->incharge_name) · {{ $selectedCounter->incharge_name }} @endif
                @else
                    All Counters
                @endif
                &nbsp;·&nbsp; {{ $grandTotalPcs }} items &nbsp;·&nbsp;
                In Stock: {{ $grandInStockPcs }} &nbsp;·&nbsp;
                Value: ₹{{ number_format($grandInStockVal, 0) }}
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.counter_report') }}" id="crForm">
        <div class="frow">

            {{-- Metal --}}
            <div>
                <div class="flabel">Metal</div>
                <select name="metal" class="f-sel" onchange="this.form.submit()">
                    <option value="all"      {{ $metal === 'all'      ? 'selected' : '' }}>All Metals</option>
                    <option value="gold"     {{ $metal === 'gold'     ? 'selected' : '' }}>Gold</option>
                    <option value="silver"   {{ $metal === 'silver'   ? 'selected' : '' }}>Silver</option>
                    <option value="platinum" {{ $metal === 'platinum' ? 'selected' : '' }}>Platinum</option>
                </select>
            </div>

            {{-- Status --}}
            <div>
                <div class="flabel">Item Status</div>
                <select name="status" class="f-sel" onchange="this.form.submit()">
                    <option value="all"      {{ $status === 'all'      ? 'selected' : '' }}>All Items</option>
                    <option value="in_stock" {{ $status === 'in_stock' ? 'selected' : '' }}>In Stock Only</option>
                    <option value="sold"     {{ $status === 'sold'     ? 'selected' : '' }}>Sold Only</option>
                </select>
            </div>

            {{-- Keep counter_id in form --}}
            <input type="hidden" name="counter_id" value="{{ $counterId }}">

            {{-- Search --}}
            <div class="flex-grow-1">
                <div class="flabel">Search (Tag No / Product)</div>
                <input type="text" name="search" class="f-inp w-100"
                       placeholder="Search tag no, product name, HUID..."
                       value="{{ $search }}">
            </div>

            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── Counter Tab Pills ── --}}
<div class="counter-tabs">
    <a href="{{ request()->fullUrlWithQuery(['counter_id' => 'all']) }}"
       class="ctab {{ $counterId === 'all' ? 'on' : '' }}">
        <span class="ctab-dot" style="background:#6b7280;"></span>
        All Counters
        <span class="ctab-count">{{ $grandInStockPcs }}</span>
    </a>
    @foreach($counters as $c)
    @php
        $cGrp = $counterGroups->firstWhere('counter_id', $c->id);
        $cInStock = $cGrp ? $cGrp['in_stock_pcs'] : 0;
    @endphp
    <a href="{{ request()->fullUrlWithQuery(['counter_id' => $c->id]) }}"
       class="ctab {{ $counterId == $c->id ? 'on' : '' }}">
        <span class="ctab-dot" style="background:{{ $c->avatar_color }};"></span>
        {{ $c->counter_name }}
        @if($c->counter_code) <span style="font-size:10px;opacity:.7;">({{ $c->counter_code }})</span> @endif
        <span class="ctab-count">{{ $cInStock }}</span>
    </a>
    @endforeach
</div>

{{-- ── KPI Cards ── --}}
<div class="kpi-grid">
    <div class="kpi kpi-tl">
        <div class="kpi-ico"><i class="feather-grid"></i></div>
        <div class="kpi-lbl">Total Items</div>
        <div class="kpi-val">{{ number_format($grandTotalPcs) }}</div>
        <div class="kpi-sub">Across {{ $counterGroups->count() }} counter(s)</div>
    </div>
    <div class="kpi kpi-gn">
        <div class="kpi-ico"><i class="feather-check-circle"></i></div>
        <div class="kpi-lbl">In Stock</div>
        <div class="kpi-val" style="color:#059669;">{{ number_format($grandInStockPcs) }}</div>
        <div class="kpi-sub">{{ number_format($grandInStockWt, 3) }}g &nbsp;·&nbsp; ₹{{ number_format($grandInStockVal, 0) }}</div>
    </div>
    <div class="kpi kpi-am">
        <div class="kpi-ico"><i class="feather-shopping-bag"></i></div>
        <div class="kpi-lbl">Sold</div>
        <div class="kpi-val" style="color:#d97706;">{{ number_format($grandSoldPcs) }}</div>
        <div class="kpi-sub">{{ round(($grandTotalPcs > 0 ? ($grandSoldPcs / $grandTotalPcs) * 100 : 0), 1) }}% sell-through</div>
    </div>
    <div class="kpi kpi-bl">
        <div class="kpi-ico"><i class="feather-trending-up"></i></div>
        <div class="kpi-lbl">Total Sale Value</div>
        <div class="kpi-val" style="font-size:17px;">₹{{ number_format($grandSaleVal, 0) }}</div>
        <div class="kpi-sub">Cost: ₹{{ number_format($grandCostVal, 0) }}</div>
    </div>
</div>

{{-- ── All Counters Overview (shown when no specific counter selected) ── --}}
@if($counterId === 'all' && $counterGroups->isNotEmpty())

    {{-- Metal summary --}}
    <div class="metal-break">
        <div class="dc" style="margin-bottom:0;">
            <div class="dh">
                <div class="dt"><div class="di di-am">⚡</div>Metal Breakdown</div>
            </div>
            @forelse($metalSummary as $m)
            @php
                $mCls = match($m['metal']) { 'gold' => 'mc-gold', 'silver' => 'mc-silver', default => 'mc-other' };
            @endphp
            <div class="br">
                <div>
                    <span class="metal-chip {{ $mCls }}">{{ ucfirst($m['metal']) }}</span>
                    <span style="font-size:11px;color:var(--sub);margin-left:8px;">
                        {{ $m['total_pcs'] }} total &nbsp;·&nbsp;
                        <span style="color:#059669;font-weight:700;">{{ $m['in_stock_pcs'] }} in stock</span> &nbsp;·&nbsp;
                        {{ number_format($m['in_stock_wt'], 3) }}g
                    </span>
                </div>
                <div style="text-align:right;">
                    <div style="font-weight:800;color:var(--txt);">₹{{ number_format($m['sale_val'], 0) }}</div>
                </div>
            </div>
            @empty
            <div class="empty-state">No data</div>
            @endforelse
        </div>

        <div class="dc" style="margin-bottom:0;">
            <div class="dh">
                <div class="dt"><div class="di di-tl"><i class="feather-layers"></i></div>Counter Summary</div>
            </div>
            @foreach($counterGroups as $cg)
            @php $sellThrough = $cg['total_pcs'] > 0 ? round(($cg['sold_pcs'] / $cg['total_pcs']) * 100, 0) : 0; @endphp
            <div class="br">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:10px;height:10px;border-radius:50%;background:{{ $cg['color'] }};flex-shrink:0;"></div>
                    <div>
                        <div style="font-weight:600;font-size:13px;">{{ $cg['counter_name'] }}</div>
                        <div style="font-size:11px;color:var(--sub);">
                            <span style="color:#059669;font-weight:700;">{{ $cg['in_stock_pcs'] }} in stock</span>
                            &nbsp;·&nbsp; {{ $cg['sold_pcs'] }} sold
                            &nbsp;·&nbsp; {{ $sellThrough }}% sell-through
                        </div>
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-weight:800;color:var(--txt);">₹{{ number_format($cg['in_stock_val'], 0) }}</div>
                    <div style="font-size:10px;color:var(--sub);">{{ number_format($cg['in_stock_wt'], 3) }}g</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Counter Cards ── --}}
    <div class="counter-cards">
        @foreach($counterGroups as $cg)
        @php
            $sellThrough = $cg['total_pcs'] > 0 ? round(($cg['sold_pcs'] / $cg['total_pcs']) * 100, 1) : 0;
        @endphp
        <div class="counter-card">
            <div class="cc-header">
                <div class="cc-avatar" style="background:{{ $cg['color'] }};">
                    {{ strtoupper(substr($cg['counter_name'], 0, 2)) }}
                </div>
                <div style="flex:1;">
                    <div class="cc-name">{{ $cg['counter_name'] }}</div>
                    <div class="cc-meta">
                        @if($cg['counter_code']) Code: {{ $cg['counter_code'] }} &nbsp;·&nbsp; @endif
                        @if($cg['incharge']) 👤 {{ $cg['incharge'] }} @endif
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:16px;font-weight:900;color:#059669;">₹{{ number_format($cg['in_stock_val'], 0) }}</div>
                    <div style="font-size:10px;color:var(--sub);">in-stock value</div>
                </div>
            </div>
            <div class="cc-body">
                <div class="cc-stats">
                    <div class="cc-stat" style="background:#f0fdfa;">
                        <div class="cc-stat-lbl">Total</div>
                        <div class="cc-stat-val" style="color:#0f766e;">{{ $cg['total_pcs'] }}</div>
                        <div style="font-size:10px;color:var(--sub);">{{ $cg['total_wt'] }}g</div>
                    </div>
                    <div class="cc-stat" style="background:#f0fdf4;">
                        <div class="cc-stat-lbl">In Stock</div>
                        <div class="cc-stat-val" style="color:#059669;">{{ $cg['in_stock_pcs'] }}</div>
                        <div style="font-size:10px;color:var(--sub);">{{ $cg['in_stock_wt'] }}g</div>
                    </div>
                    <div class="cc-stat" style="background:#fff7ed;">
                        <div class="cc-stat-lbl">Sold</div>
                        <div class="cc-stat-val" style="color:#d97706;">{{ $cg['sold_pcs'] }}</div>
                        <div style="font-size:10px;color:var(--sub);">{{ $sellThrough }}%</div>
                    </div>
                </div>

                {{-- Sell-through bar --}}
                <div class="cc-progress">
                    <div class="cc-progress-lbl">
                        <span>Sell-through</span>
                        <span style="font-weight:700;color:#0f766e;">{{ $sellThrough }}%</span>
                    </div>
                    <div class="cc-progress-bar">
                        <div class="cc-progress-fill" style="width:{{ $sellThrough }}%;"></div>
                    </div>
                </div>

                {{-- Metal chips --}}
                <div class="cc-metals">
                    @foreach($cg['metals'] as $m)
                    @php $mCls = match($m['metal']) { 'gold' => 'cmc-gold', 'silver' => 'cmc-silver', default => 'cmc-other' }; @endphp
                    <span class="cc-metal-chip {{ $mCls }}">
                        {{ ucfirst($m['metal']) }}
                        <span style="opacity:.8;">{{ $m['in_stock_pcs'] }}/{{ $m['total_pcs'] }} pcs</span>
                    </span>
                    @endforeach
                </div>
            </div>
            <a href="{{ request()->fullUrlWithQuery(['counter_id' => $cg['counter_id']]) }}"
               class="cc-view-btn">
                View Items →
            </a>
        </div>
        @endforeach
    </div>

@endif

{{-- ── Item Detail Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di di-tl"><i class="feather-list"></i></div>
            @if($selectedCounter)
                {{ $selectedCounter->counter_name }} — Items ({{ $grandTotalPcs }})
            @else
                All Counter Items ({{ $grandTotalPcs }})
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:12px;color:var(--sub);">
                In Stock: <strong style="color:#059669;">{{ $grandInStockPcs }}</strong>
                &nbsp;·&nbsp; Sold: <strong style="color:#d97706;">{{ $grandSoldPcs }}</strong>
            </span>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
                <i class="feather-download"></i> Export
            </a>
        </div>
    </div>

    @if($splits->isEmpty())
    <div class="empty-state">
        <i class="feather-grid" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3;"></i>
        No items found for selected filters.
    </div>
    @else

    {{-- Group by counter in table --}}
    @foreach($counterGroups as $cg)
    <div style="background:#f0fdfa;padding:10px 18px;border-bottom:2px solid #99f6e4;
                display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:12px;height:12px;border-radius:3px;background:{{ $cg['color'] }};"></div>
            <span style="font-weight:700;font-size:14px;color:#0f766e;">{{ $cg['counter_name'] }}</span>
            @if($cg['counter_code'])
            <span style="font-size:11px;color:var(--sub);">({{ $cg['counter_code'] }})</span>
            @endif
            @if($cg['incharge'])
            <span style="font-size:11px;color:var(--sub);">· 👤 {{ $cg['incharge'] }}</span>
            @endif
        </div>
        <div style="font-size:12px;color:var(--sub);">
            <span style="color:#059669;font-weight:700;">{{ $cg['in_stock_pcs'] }} in stock</span>
            &nbsp;·&nbsp; {{ $cg['total_pcs'] }} total
            &nbsp;·&nbsp; <strong>₹{{ number_format($cg['in_stock_val'], 0) }}</strong>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tag No</th>
                    <th>Product</th>
                    <th>Metal / Purity</th>
                    <th class="text-center">Weight (g)</th>
                    <th class="text-center">Net Wt (g)</th>
                    <th>HUID</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Cost</th>
                    <th class="text-end">Sale Price</th>
                    <th>Purchase</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cg['splits'] as $idx => $s)
                @php
                    $metal   = strtolower($s->bulkPurchaseItem?->metal_type ?? '');
                    $mCls    = match($metal) { 'gold' => 'mc-gold', 'silver' => 'mc-silver', default => 'mc-other' };
                    $siStatus= $s->stockItem?->status ?? 'in_stock';
                    $stCls   = $siStatus === 'in_stock' ? 'sp-in' : 'sp-sold';
                    $stLbl   = $siStatus === 'in_stock' ? '✓ In Stock' : '✗ Sold';
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px;">{{ $idx + 1 }}</td>
                    <td style="font-weight:700;color:#0f766e;font-family:monospace;font-size:12px;">
                        {{ $s->tag_no }}
                    </td>
                    <td>
                        <div style="font-weight:600;">{{ $s->product_name ?: ($s->productType?->name ?? '—') }}</div>
                        @if($s->productType && $s->product_name)
                        <div style="font-size:11px;color:var(--sub);">{{ $s->productType?->name }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="metal-chip {{ $mCls }}">{{ strtoupper($metal ?: '—') }}</span>
                        @if($s->bulkPurchaseItem?->purity)
                        <div style="font-size:10px;color:var(--sub);margin-top:2px;">{{ $s->bulkPurchaseItem->purity }}</div>
                        @endif
                    </td>
                    <td class="text-center" style="font-weight:700;">{{ number_format($s->weight ?? 0, 3) }}</td>
                    <td class="text-center" style="color:#059669;font-weight:700;">{{ number_format($s->net_weight ?? 0, 3) }}</td>
                    <td style="font-size:11px;color:var(--sub);font-family:monospace;">
                        {{ $s->stockItem?->huid_number ?? '—' }}
                    </td>
                    <td class="text-center">
                        <span class="status-pill {{ $stCls }}">{{ $stLbl }}</span>
                    </td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);">
                        ₹{{ number_format($s->cost_price ?? 0, 2) }}
                    </td>
                    <td class="text-end" style="font-weight:800;color:#0f766e;">
                        ₹{{ number_format($s->sale_price ?? 0, 2) }}
                    </td>
                    <td style="font-size:11px;">
                        @if($s->bulkPurchase)
                        <div style="font-weight:600;color:#3b82f6;">{{ $s->bulkPurchase->purchase_no }}</div>
                        <div style="color:var(--sub);">{{ $s->bulkPurchase->supplier?->name ?? '' }}</div>
                        @else
                        <span style="color:var(--sub);">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#f0fdfa;">
                    <td colspan="4" style="font-weight:700;font-size:12px;padding:10px 14px;color:#0f766e;">
                        {{ $cg['counter_name'] }} TOTAL
                    </td>
                    <td class="text-center" style="font-weight:800;padding:10px 14px;color:#0f766e;">
                        {{ number_format($cg['total_wt'], 3) }}g
                    </td>
                    <td class="text-center" style="font-weight:800;padding:10px 14px;color:#059669;">
                        {{ number_format($cg['splits']->sum('net_weight'), 3) }}g
                    </td>
                    <td colspan="2" style="padding:10px 14px;"></td>
                    <td class="text-end" style="font-weight:800;padding:10px 14px;color:var(--sub);">
                        ₹{{ number_format($cg['total_cost_val'], 0) }}
                    </td>
                    <td class="text-end" style="font-weight:900;color:#0f766e;padding:10px 14px;font-size:14px;">
                        ₹{{ number_format($cg['total_sale_val'], 0) }}
                    </td>
                    <td style="padding:10px 14px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endforeach

    {{-- Grand total footer --}}
    @if($counterGroups->count() > 1)
    <div style="background:#0f766e;padding:12px 18px;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-weight:700;color:#fff;font-size:13px;">
            GRAND TOTAL — {{ $grandTotalPcs }} items across {{ $counterGroups->count() }} counters
        </span>
        <div style="text-align:right;">
            <span style="font-size:11px;color:#99f6e4;">In Stock: {{ $grandInStockPcs }} pcs · {{ number_format($grandInStockWt, 3) }}g</span>
            <div style="font-size:17px;font-weight:900;color:#fff;">₹{{ number_format($grandSaleVal, 0) }}</div>
        </div>
    </div>
    @endif

    @endif
</div>

</div>{{-- .main-content --}}
@endsection

@push('scripts')
<script>
// No JS needed — all filters auto-submit via onchange
// Search submits on Enter naturally
</script>
@endpush