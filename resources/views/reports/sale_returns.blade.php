{{-- resources/views/reports/sale_returns.blade.php --}}
@extends('layouts.app')
@section('title', 'Sale Returns Report')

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
.rp-head{background:linear-gradient(135deg,#1c0a0a 0%,#3b0f0f 60%,#5c1a1a 100%);border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;border:1px solid rgba(248,113,113,.3);box-shadow:0 6px 32px rgba(248,113,113,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:#fca5a5;}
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

/* KPI grid */
.sgrid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1200px){.sgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-r{background:linear-gradient(135deg,#fff1f2,#fee2e2);border-color:#fecaca;}.sc-r::after{background:var(--R);}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-o{background:linear-gradient(135deg,#fff7ed,#fef3c7);border-color:#fde68a;}.sc-o::after{background:#f97316;}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-r .sc-ico{background:rgba(248,113,113,.15);color:#dc2626;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-o .sc-ico{background:rgba(249,115,22,.15);color:#ea580c;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}

/* Refund method cards */
.pay-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1100px){.pay-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:640px){.pay-grid{grid-template-columns:repeat(2,1fr)}}
.pay-card{background:var(--card);border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);border:1.5px solid var(--bdr);position:relative;overflow:hidden;}
.pay-card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;}
.pay-emoji{font-size:22px;}
.pay-badge{font-size:10px;font-weight:700;padding:3px 9px;border-radius:20px;letter-spacing:.4px;}
.pay-amount{font-size:22px;font-weight:900;color:var(--txt);margin-bottom:4px;line-height:1;}
.pay-label{font-size:11px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;}
.pay-bar-wrap{height:5px;background:#f0f0f0;border-radius:4px;overflow:hidden;margin-bottom:8px;}
.pay-bar-fill{height:100%;border-radius:4px;transition:width .4s ease;}
.pay-meta{font-size:11px;color:var(--sub);display:flex;flex-direction:column;gap:2px;}
.pay-meta-row{display:flex;justify-content:space-between;}

/* Cards / sections */
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-r{background:#fee2e2;color:#dc2626;}.i-p{background:var(--PL);color:var(--P);}
.i-g{background:#fef3c7;color:#d97706;}.i-n{background:#d1fae5;color:#059669;}

/* Table */
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}

/* Badges */
.pb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.pb-ca{background:#d1fae5;color:#065f46}
.pb-cd{background:#dbeafe;color:#1e40af}
.pb-gp{background:var(--PL);color:var(--PD)}
.pb-ex{background:#ede9fe;color:#6d28d9}
.pb-bk{background:#f1f5f9;color:#475569}

/* Metal pills */
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e}.mp-s{background:#f1f5f9;color:#475569}.mp-o{background:var(--PL);color:var(--PD)}

/* Reason breakdown */
.reason-row{display:flex;justify-content:space-between;align-items:center;padding:9px 18px;border-bottom:1px solid var(--bdr);}
.reason-row:last-child{border:none;}

/* Type pills */
.type-full{background:#fee2e2;color:#991b1b;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;}
.type-part{background:#fff7ed;color:#c2410c;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;}
.type-exch{background:#ede9fe;color:#6d28d9;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* Summary stat bar */
.stat-bar{display:flex;gap:20px;flex-wrap:wrap;padding:14px 18px;border-bottom:1px solid var(--bdr);background:#faf8ff;}
.stat-item{display:flex;flex-direction:column;gap:2px;}
.stat-lbl{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--sub);}
.stat-val{font-size:15px;font-weight:900;color:var(--txt);}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Returns Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Report Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">↩ Sale Returns Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalReturns }} return(s)
                &nbsp;·&nbsp; Net Refunded ₹{{ number_format($totalRefundAmount, 0) }}
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.sale-returns') }}" id="returnsForm">
        <div class="ppills mb-3">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month','this_year'=>'This Year','last_year'=>'Last Year','custom'=>'📅 Custom'] as $k=>$l)
            <button type="button" class="pp {{ $period===$k?'on':'' }}" onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">
        <div id="crow" class="{{ $period==='custom'?'':'d-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom??$from }}" onchange="this.form.submit()">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to"   class="d-inp" value="{{ $dateTo??$to }}"   onchange="this.form.submit()">
        </div>
        <div class="frow">
            <div>
                <div class="flabel">Metal</div>
                <select name="metal" class="f-sel" onchange="this.form.submit()">
                    <option value="all"    {{ $metal==='all'    ?'selected':'' }}>All Metals</option>
                    <option value="gold"   {{ $metal==='gold'   ?'selected':'' }}>Gold</option>
                    <option value="silver" {{ $metal==='silver' ?'selected':'' }}>Silver</option>
                </select>
            </div>
            <div>
                <div class="flabel">Refund Method</div>
                <select name="refund" class="f-sel" onchange="this.form.submit()">
                    <option value="all"           {{ $refund==='all'           ?'selected':'' }}>All Methods</option>
                    <option value="cash"          {{ $refund==='cash'          ?'selected':'' }}>Cash</option>
                    <option value="card"          {{ $refund==='card'          ?'selected':'' }}>Card</option>
                    <option value="gpay"          {{ $refund==='gpay'          ?'selected':'' }}>GPay / UPI</option>
                    <option value="exchange"      {{ $refund==='exchange'      ?'selected':'' }}>Exchange</option>
                    <option value="bank_transfer" {{ $refund==='bank_transfer' ?'selected':'' }}>Bank Transfer</option>
                </select>
            </div>
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-rno"      class="{{ $searchBy==='return_no' ?'on':'' }}" onclick="setSearchBy('return_no')">Return No</button>
                    <button type="button" id="btn-invoice"  class="{{ $searchBy==='invoice'   ?'on':'' }}" onclick="setSearchBy('invoice')">Invoice</button>
                    <button type="button" id="btn-customer" class="{{ $searchBy==='customer'  ?'on':'' }}" onclick="setSearchBy('customer')">Customer</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>
            <div class="flex-grow-1">
                <div class="flabel" id="searchLabel">
                    @if($searchBy==='customer') Customer Name / Phone
                    @elseif($searchBy==='invoice') Original Invoice No
                    @else Return No @endif
                </div>
                <input type="text" name="search" class="f-inp w-100"
                    placeholder="Search…"
                    value="{{ $search }}">
            </div>
            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── Summary KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-r">
        <div class="sc-ico"><i class="feather-rotate-ccw"></i></div>
        <div class="sc-lbl">Net Refunded</div>
        <div class="sc-val" style="color:#dc2626;">₹{{ number_format($totalRefundAmount, 2) }}</div>
        <div class="sc-sub">{{ $totalReturns }} return(s) total</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-tag"></i></div>
        <div class="sc-lbl">Gross Refund</div>
        <div class="sc-val">₹{{ number_format($totalGrossRefund, 2) }}</div>
        <div class="sc-sub">Before restocking fee</div>
    </div>
    <div class="sc sc-o">
        <div class="sc-ico"><i class="feather-alert-circle"></i></div>
        <div class="sc-lbl">Restocking Fees</div>
        <div class="sc-val" style="color:#ea580c;">₹{{ number_format($totalRestockFee, 2) }}</div>
        <div class="sc-sub">Deducted from refunds</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-disc"></i></div>
        <div class="sc-lbl">Gross Weight</div>
        <div class="sc-val">{{ number_format($totalGrossWt, 3) }} g</div>
        <div class="sc-sub">Net: {{ number_format($totalNetWt, 3) }} g &nbsp;·&nbsp; {{ $totalPieces }} pcs</div>
    </div>
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-refresh-cw"></i></div>
        <div class="sc-lbl">Full / Partial</div>
        <div class="sc-val">{{ $fullReturnCount }} / {{ $partialReturnCount }}</div>
        <div class="sc-sub">Full · Partial returns</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-trending-down"></i></div>
        <div class="sc-lbl">Avg Refund</div>
        <div class="sc-val">₹{{ number_format($avgRefund, 0) }}</div>
        <div class="sc-sub">Per return</div>
    </div>
</div>

{{-- ── Refund Method Breakdown Cards ── --}}
@php
$refundColors = [
    'cash'          => ['#059669','#d1fae5','#065f46'],
    'card'          => ['#2563eb','#dbeafe','#1e40af'],
    'gpay'          => ['#7c3aed','#ede9fe','#4c1d95'],
    'exchange'      => ['#d97706','#fef3c7','#92400e'],
    'bank_transfer' => ['#475569','#f1f5f9','#1e293b'],
];
@endphp
<div style="margin-bottom:10px;">
    <div style="font-size:13px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;">
        💳 Refund Method Breakdown <span style="font-size:11px;font-weight:400;text-transform:none;letter-spacing:0;">(actual cash returned to customers)</span>
    </div>
</div>
<div class="pay-grid">
    @foreach($refundBreak as $rb)
    @php
        [$barColor,$bgColor,$textColor] = $refundColors[$rb['key']] ?? ['#6b7280','#f3f4f6','#374151'];
        $pct = $totalRefundAmount > 0 ? min(100, round(($rb['amount'] / $totalRefundAmount) * 100, 1)) : 0;
    @endphp
    <div class="pay-card" style="border-color:{{ $bgColor }};">
        <div class="pay-card-header">
            <span class="pay-emoji">{{ $rb['emoji'] }}</span>
            <span class="pay-badge" style="background:{{ $bgColor }};color:{{ $textColor }};">{{ $pct }}%</span>
        </div>
        <div class="pay-label">{{ $rb['label'] }}</div>
        <div class="pay-amount" style="color:{{ $barColor }};">₹{{ number_format($rb['amount'], 2) }}</div>
        <div class="pay-bar-wrap">
            <div class="pay-bar-fill" style="width:{{ $pct }}%;background:{{ $barColor }};"></div>
        </div>
        <div class="pay-meta">
            <div class="pay-meta-row"><span>Returns</span><span style="font-weight:700;">{{ $rb['pure_count'] }}</span></div>
            <div class="pay-meta-row"><span>% of total refund</span><span style="font-weight:700;">{{ $pct }}%</span></div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Metal Breakdown ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di i-g"><i class="feather-zap"></i></div>Metal Breakdown</div>
        <div style="font-size:11px;color:var(--sub);">By returned items</div>
    </div>
    @forelse($metalBreak as $m)
    @php $mc = match($m['metal']) { 'gold' => 'mp-g', 'silver' => 'mp-s', default => 'mp-o' }; @endphp
    <div class="br">
        <div>
            <span class="br-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
            <span style="font-size:11px;color:var(--sub);margin-left:6px;">
                {{ $m['pieces'] }} pcs &nbsp;·&nbsp; {{ $m['gross_wt'] }}g gross &nbsp;·&nbsp; {{ $m['net_wt'] }}g net
            </span>
        </div>
        <span style="font-weight:800;color:#dc2626;">−₹{{ number_format($m['refund_val'], 2) }}</span>
    </div>
    @empty
    <div class="empty-state">No data</div>
    @endforelse
</div>

{{-- ── Reason Breakdown ── --}}
@if($reasonBreak->count() > 0)
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di i-r"><i class="feather-alert-triangle"></i></div>Return Reasons</div>
        <div style="font-size:11px;color:var(--sub);">Top reasons this period</div>
    </div>
    @foreach($reasonBreak as $rb)
    @php $pct = $totalReturns > 0 ? round(($rb['count'] / $totalReturns) * 100) : 0; @endphp
    <div class="reason-row">
        <div style="display:flex;align-items:center;gap:10px;flex:1;">
            <div style="font-size:13px;font-weight:600;color:var(--txt);min-width:160px;">{{ $rb['reason'] }}</div>
            <div style="flex:1;height:6px;background:#f0eef8;border-radius:4px;overflow:hidden;">
                <div style="height:100%;border-radius:4px;background:#f87171;width:{{ $pct }}%;transition:width .4s;"></div>
            </div>
            <div style="font-size:11px;font-weight:700;color:var(--sub);min-width:40px;text-align:right;">{{ $pct }}%</div>
        </div>
        <div style="text-align:right;margin-left:18px;">
            <div style="font-weight:800;color:#dc2626;font-size:13px;">₹{{ number_format($rb['amount'], 2) }}</div>
            <div style="font-size:11px;color:var(--sub);">{{ $rb['count'] }} return(s)</div>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- ── Restock Summary ── --}}
<div class="dc" style="margin-bottom:18px;">
    <div class="dh">
        <div class="dt"><div class="di i-n"><i class="feather-package"></i></div>Restock Summary</div>
    </div>
    <div class="stat-bar">
        <div class="stat-item">
            <div class="stat-lbl">Total Items Returned</div>
            <div class="stat-val">{{ $totalPieces }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-lbl" style="color:#059669;">Restocked to Inventory</div>
            <div class="stat-val" style="color:#059669;">{{ $restockedItems }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-lbl" style="color:#dc2626;">Not Restocked</div>
            <div class="stat-val" style="color:#dc2626;">{{ $notRestockedItems }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-lbl">Full Returns</div>
            <div class="stat-val">{{ $fullReturnCount }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-lbl">Partial Returns</div>
            <div class="stat-val">{{ $partialReturnCount }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-lbl">Total Gross Weight</div>
            <div class="stat-val">{{ number_format($totalGrossWt, 3) }} g</div>
        </div>
        <div class="stat-item">
            <div class="stat-lbl">Total Net Weight</div>
            <div class="stat-val">{{ number_format($totalNetWt, 3) }} g</div>
        </div>
    </div>
</div>

{{-- ── All Returns Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-r"><i class="feather-list"></i></div>
            All Returns ({{ $totalReturns }})
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($returns->isEmpty())
    <div class="empty-state">
        <i class="feather-rotate-ccw" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No returns found for this period
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Return No</th>
                    <th>Date</th>
                    <th>Original Invoice</th>
                    <th>Customer</th>
                    <th class="text-center">Items</th>
                    <th>Metal(s)</th>
                    <th class="text-center">Gross Wt</th>
                    <th class="text-center">Type</th>
                    <th>Refund Method</th>
                    <th class="text-end">Gross Refund</th>
                    <th class="text-end">Restocking</th>
                    <th class="text-end">Net Refund</th>
                    <th>Reason</th>
                    <th class="text-center">Restock</th>
                </tr>
            </thead>
            <tbody>
                @foreach($returns as $i => $r)
                @php
                    $origItemCount     = $r->sale ? $r->sale->items->count() : 0;
                    $returnedItemCount = $r->items->count();
                    $isFullReturn      = $origItemCount > 0 && $returnedItemCount >= $origItemCount;
                    $isExchange        = $r->refund_method === 'exchange';

                    $metals  = $r->items->pluck('metal_type')->filter()->unique()->map('strtoupper')->join(', ');
                    $grossWt = round($r->items->sum('gross_weight'), 3);

                    $refundBadge = match($r->refund_method) {
                        'cash'          => ['💵', 'pb-ca', 'Cash'],
                        'card'          => ['💳', 'pb-cd', 'Card'],
                        'gpay'          => ['📱', 'pb-gp', 'GPay'],
                        'exchange'      => ['🔄', 'pb-ex', 'Exchange'],
                        'bank_transfer' => ['🏦', 'pb-bk', 'Bank'],
                        default         => ['💰', 'pb-ca', ucfirst($r->refund_method ?? '—')],
                    };
                    [$rEmo, $rCls, $rLbl] = $refundBadge;

                    $customer = $r->customer ?? $r->sale?->customer;
                    $restockedCount = $r->items->where('restock', true)->count();
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px;">{{ $i + 1 }}</td>

                    <td>
                        <a href="{{ route('sale-returns.show', $r) }}"
                           style="font-weight:700;color:#dc2626;">{{ $r->return_no }}</a>
                        @if($r->return_time)
                        <div style="font-size:10px;color:var(--sub);">{{ \Carbon\Carbon::parse($r->return_time)->format('h:i A') }}</div>
                        @endif
                    </td>

                    <td style="color:var(--sub);">{{ $r->return_date->format('d M Y') }}</td>

                    <td>
                        @if($r->sale)
                        <a href="{{ route('sales.show', $r->sale) }}"
                           style="font-weight:700;color:var(--P);">{{ $r->sale->invoice_no }}</a>
                        <div style="font-size:10px;color:var(--sub);">{{ \Carbon\Carbon::parse($r->sale->sale_date)->format('d M Y') }}</div>
                        @else
                        <span style="color:var(--sub);">—</span>
                        @endif
                    </td>

                    <td>
                        <div style="font-weight:600;">{{ $customer?->name ?? 'Walk-in' }}</div>
                        @if($customer?->phone)
                        <div style="font-size:11px;color:var(--sub);">{{ $customer->phone }}</div>
                        @endif
                    </td>

                    <td class="text-center" style="font-weight:700;">{{ $r->items->count() }}</td>

                    <td style="font-size:12px;">{{ $metals ?: '—' }}</td>

                    <td class="text-center" style="font-size:12px;">{{ $grossWt }}g</td>

                    <td class="text-center">
                        @if($isExchange)
                            <span class="type-exch">🔄 Exchange</span>
                        @elseif($isFullReturn)
                            <span class="type-full">↩ Full</span>
                        @else
                            <span class="type-part">↩ Partial</span>
                        @endif
                    </td>

                    <td>
                        <span class="pb {{ $rCls }}">{{ $rEmo }} {{ $rLbl }}</span>
                    </td>

                    <td class="text-end" style="font-size:12px;color:var(--sub);">
                        ₹{{ number_format($r->total_refund_amount, 2) }}
                    </td>

                    <td class="text-end" style="font-size:12px;color:#ea580c;">
                        {{ ($r->restocking_fee ?? 0) > 0 ? '−₹'.number_format($r->restocking_fee, 2) : '—' }}
                    </td>

                    <td class="text-end" style="font-weight:900;color:#dc2626;font-size:14px;">
                        ₹{{ number_format($r->net_refund_amount, 2) }}
                    </td>

                    <td style="font-size:12px;color:var(--sub);max-width:140px;">
                        {{ $r->reason ? \Illuminate\Support\Str::limit($r->reason, 40) : '—' }}
                    </td>

                    <td class="text-center">
                        @if($restockedCount > 0)
                            <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;background:#d1fae5;color:#065f46;">
                                ✓ {{ $restockedCount }} restocked
                            </span>
                        @else
                            <span style="font-size:11px;color:#94a3b8;">—</span>
                        @endif
                    </td>
                </tr>

                {{-- ── Expanded items sub-row ── --}}
                @if($r->items->count() > 0)
                <tr style="background:#fdf8ff;">
                    <td></td>
                    <td colspan="14" style="padding:6px 14px 10px;">
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            @foreach($r->items as $item)
                            <div style="background:#fff;border:1px solid var(--bdr);border-radius:8px;padding:5px 10px;font-size:11px;display:flex;gap:8px;align-items:center;">
                                <span style="font-weight:700;color:var(--txt);">{{ $item->product_name ?? $item->tag_no ?? '—' }}</span>
                                @if($item->metal_type)
                                <span style="color:var(--sub);">{{ strtoupper($item->metal_type) }}</span>
                                @endif
                                @if($item->gross_weight)
                                <span style="color:var(--sub);">{{ $item->gross_weight }}g</span>
                                @endif
                                <span style="font-weight:700;color:#dc2626;">₹{{ number_format($item->total, 2) }}</span>
                                @if($item->restock)
                                <span style="background:#d1fae5;color:#065f46;font-weight:700;padding:1px 5px;border-radius:6px;font-size:10px;">✓</span>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endif

                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="6" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD);">
                        TOTAL ({{ $totalReturns }} returns)
                    </td>
                    <td style="padding:12px 14px;"></td>
                    <td class="text-center" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--txt);">
                        {{ number_format($totalGrossWt, 3) }}g
                    </td>
                    <td style="padding:12px 14px;"></td>
                    <td style="padding:12px 14px;"></td>
                    <td class="text-end" style="font-size:13px;color:var(--sub);padding:12px 14px;">
                        ₹{{ number_format($totalGrossRefund, 2) }}
                    </td>
                    <td class="text-end" style="color:#ea580c;font-size:13px;padding:12px 14px;">
                        @if($totalRestockFee > 0) −₹{{ number_format($totalRestockFee, 2) }} @else — @endif
                    </td>
                    <td class="text-end" style="font-weight:900;color:#dc2626;font-size:15px;padding:12px 14px;">
                        ₹{{ number_format($totalRefundAmount, 2) }}
                    </td>
                    <td colspan="2" style="padding:12px 14px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>

</div>
@endsection

@push('scripts')
<script>
function setPeriod(k) {
    document.getElementById('periodInput').value = k;
    document.getElementById('crow').classList.toggle('d-none', k !== 'custom');
    document.querySelectorAll('.pp').forEach(b => b.classList.remove('on'));
    event.target.classList.add('on');
    if (k !== 'custom') document.getElementById('returnsForm').submit();
}
function setSearchBy(v) {
    document.getElementById('searchByInput').value = v;
    document.getElementById('btn-rno').classList.toggle('on',      v === 'return_no');
    document.getElementById('btn-invoice').classList.toggle('on',  v === 'invoice');
    document.getElementById('btn-customer').classList.toggle('on', v === 'customer');
    const labels = { return_no: 'Return No', invoice: 'Original Invoice No', customer: 'Customer Name / Phone' };
    document.getElementById('searchLabel').textContent = labels[v] || 'Search';
    document.getElementById('returnsForm').submit();
}
</script>
@endpush