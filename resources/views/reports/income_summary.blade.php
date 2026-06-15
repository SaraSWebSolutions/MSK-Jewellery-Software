{{-- resources/views/reports/income_summary.blade.php --}}
@extends('layouts.app')
@section('title', 'Income Summary Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{
    --P:#905cc1;--PD:#6d3fa0;--PL:#f4eefb;--PM:#c4a0e8;
    --G:#f59e0b;--GN:#10b981;--B:#3b82f6;--R:#f87171;
    --SA:#0ea5e9;--SC:#8b5cf6;--AD:#f97316;
    --bg:#f4f2f9;--card:#fff;--txt:#1c1830;--sub:#6b5f8a;--bdr:#e8e1f5;
    --rad:14px;--sh:0 2px 16px rgba(144,92,193,.08);
}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

/* ── Header ── */
.rp-head{background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 55%,#312e81 100%);
    border-radius:var(--rad);padding:26px 30px;margin-bottom:18px;
    border:1px solid rgba(99,102,241,.3);box-shadow:0 6px 32px rgba(99,102,241,.2);}
.rp-head-title{font-size:23px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:#a5b4fc;}

/* ── Filter Bar ── */
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(144,92,193,.12);}
.ppills{display:flex;flex-wrap:wrap;gap:5px;}
.pp{padding:6px 14px;border-radius:30px;font-size:12px;font-weight:600;
    border:1.5px solid var(--bdr);background:var(--bg);color:var(--sub);
    cursor:pointer;transition:all .15s;white-space:nowrap;}
.pp:hover{background:var(--PL);border-color:var(--PM);color:var(--PD);}
.pp.on{background:var(--P);border-color:var(--P);color:#fff;}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;
    padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;}
.btn-f:hover{background:var(--PD);}
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;
    padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}
.crow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;}
.d-inp{border:1.5px solid var(--bdr);border-radius:9px;padding:6px 11px;
    font-size:13px;background:var(--bg);color:var(--txt);max-width:148px;}

/* ── Source Filter Tabs ── */
.src-tabs{display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;}
.src-tab{padding:9px 22px;border-radius:30px;font-size:13px;font-weight:700;
    border:2px solid var(--bdr);background:var(--card);color:var(--sub);
    cursor:pointer;transition:all .18s;display:flex;align-items:center;gap:7px;text-decoration:none;}
.src-tab:hover{border-color:var(--PM);color:var(--PD);background:var(--PL);}
.src-tab.on-all{background:#1e1b4b;border-color:#312e81;color:#fff;}
.src-tab.on-sales{background:#0369a1;border-color:#0ea5e9;color:#fff;}
.src-tab.on-advance{background:#c2410c;border-color:#f97316;color:#fff;}
.src-tab.on-scheme{background:#6d28d9;border-color:#8b5cf6;color:#fff;}
.src-count{font-size:11px;padding:2px 7px;border-radius:10px;background:rgba(255,255,255,.25);}

/* ── Grand Total Hero ── */
.grand-hero{background:linear-gradient(135deg,#1e1b4b,#312e81,#4338ca);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;
    box-shadow:0 8px 32px rgba(67,56,202,.25);}
.grand-val{font-size:36px;font-weight:900;color:#fff;line-height:1;}
.grand-lbl{font-size:12px;font-weight:700;color:#a5b4fc;text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px;}
.grand-meta{font-size:13px;color:#c7d2fe;margin-top:4px;}
.grand-pills{display:flex;gap:10px;flex-wrap:wrap;}
.grand-pill{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);
    border-radius:10px;padding:10px 16px;text-align:center;}
.grand-pill-val{font-size:18px;font-weight:800;color:#fff;}
.grand-pill-lbl{font-size:10px;color:#a5b4fc;font-weight:600;text-transform:uppercase;letter-spacing:.5px;}

/* ── Source Cards ── */
.src-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:900px){.src-grid{grid-template-columns:1fr}}
.src-card{border-radius:var(--rad);padding:20px 22px;position:relative;overflow:hidden;}
.src-card::before{content:'';position:absolute;right:-20px;top:-20px;width:100px;height:100px;
    border-radius:50%;opacity:.1;}
.src-sales{background:linear-gradient(135deg,#e0f2fe,#bae6fd);border:1.5px solid #7dd3fc;}
.src-sales::before{background:#0ea5e9;}
.src-advance{background:linear-gradient(135deg,#fff7ed,#fed7aa);border:1.5px solid #fdba74;}
.src-advance::before{background:#f97316;}
.src-scheme{background:linear-gradient(135deg,#f5f3ff,#ddd6fe);border:1.5px solid #c4b5fd;}
.src-scheme::before{background:#8b5cf6;}
.src-card-icon{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;
    justify-content:center;font-size:18px;margin-bottom:12px;}
.src-sales .src-card-icon{background:rgba(14,165,233,.15);color:#0369a1;}
.src-advance .src-card-icon{background:rgba(249,115,22,.15);color:#c2410c;}
.src-scheme .src-card-icon{background:rgba(139,92,246,.15);color:#6d28d9;}
.src-card-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--sub);margin-bottom:4px;}
.src-card-amt{font-size:26px;font-weight:900;color:var(--txt);line-height:1.1;margin-bottom:6px;}
.src-card-bar{height:6px;background:rgba(0,0,0,.08);border-radius:4px;overflow:hidden;margin-bottom:10px;}
.src-card-bar-fill{height:100%;border-radius:4px;}
.src-sales .src-card-bar-fill{background:#0ea5e9;}
.src-advance .src-card-bar-fill{background:#f97316;}
.src-scheme .src-card-bar-fill{background:#8b5cf6;}
.src-card-meta{font-size:11px;color:var(--sub);display:flex;flex-direction:column;gap:3px;}
.src-card-row{display:flex;justify-content:space-between;}

/* ── Payment Method Summary ── */
.pm-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:10px;margin-bottom:18px;}
@media(max-width:1100px){.pm-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.pm-grid{grid-template-columns:repeat(2,1fr)}}
.pm-card{background:var(--card);border-radius:12px;padding:14px 16px;
    box-shadow:var(--sh);border:1.5px solid var(--bdr);text-align:center;}
.pm-emoji{font-size:24px;margin-bottom:6px;}
.pm-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--sub);margin-bottom:4px;}
.pm-amt{font-size:17px;font-weight:900;color:var(--txt);}
.pm-pct{font-size:11px;color:var(--sub);margin-top:2px;}

/* ── Day Trend Table ── */
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-p{background:var(--PL);color:var(--P)}.i-b{background:#dbeafe;color:#2563eb}
.i-s{background:#e0f2fe;color:#0369a1}.i-a{background:#fff7ed;color:#c2410c}
.i-sc{background:#f5f3ff;color:#6d28d9}.i-n{background:#d1fae5;color:#059669}

/* ── Tables ── */
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* ── Mini badges ── */
.mb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.mb-cash{background:#d1fae5;color:#065f46}
.mb-card{background:#dbeafe;color:#1e40af}
.mb-gpay,.mb-upi{background:#f5f3ff;color:#6d28d9}
.mb-bank{background:#fef3c7;color:#92400e}
.mb-cheque{background:#f1f5f9;color:#475569}
.mb-credit{background:#fee2e2;color:#991b1b}
.mb-multi{background:#fef3c7;color:#92400e}

/* ── Section header strip ── */
.sec-strip{border-radius:10px;padding:10px 16px;margin-bottom:0;
    display:flex;align-items:center;justify-content:space-between;}
.sec-sales{background:linear-gradient(90deg,#e0f2fe,#f0f9ff);border-left:4px solid #0ea5e9;}
.sec-advance{background:linear-gradient(90deg,#fff7ed,#fffbf5);border-left:4px solid #f97316;}
.sec-scheme{background:linear-gradient(90deg,#f5f3ff,#faf8ff);border-left:4px solid #8b5cf6;}
.sec-title{font-size:14px;font-weight:800;color:var(--txt);}
.sec-sub{font-size:12px;color:var(--sub);margin-top:1px;}
.sec-total{font-size:18px;font-weight:900;}

/* ── Trend bar ── */
.trend-bar-wrap{display:flex;align-items:flex-end;gap:3px;height:40px;}
.trend-bar-seg{border-radius:3px 3px 0 0;min-width:4px;}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Income Summary</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">💰 Income Summary Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; Grand Total ₹{{ number_format($grandTotal, 0) }}
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.income-summary') }}" id="incomeForm">
        <input type="hidden" name="source" value="{{ $source }}">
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
            <input type="date" name="date_to" class="d-inp" value="{{ $dateTo ?? $to }}" onchange="this.form.submit()">
        </div>
        <div class="frow">
            <div>
                <div class="flabel">Payment Method</div>
                <select name="payment" class="f-sel" onchange="this.form.submit()">
                    <option value="all"           {{ $payment==='all'           ?'selected':'' }}>All Methods</option>
                    <option value="cash"          {{ $payment==='cash'          ?'selected':'' }}>💵 Cash</option>
                    <option value="card"          {{ $payment==='card'          ?'selected':'' }}>💳 Card</option>
                    <option value="gpay"          {{ $payment==='gpay'          ?'selected':'' }}>📱 GPay</option>
                    <option value="upi"           {{ $payment==='upi'           ?'selected':'' }}>📱 UPI</option>
                    <option value="bank_transfer" {{ $payment==='bank_transfer' ?'selected':'' }}>🏦 Bank Transfer</option>
                    <option value="cheque"        {{ $payment==='cheque'        ?'selected':'' }}>📄 Cheque</option>
                    <option value="credit"        {{ $payment==='credit'        ?'selected':'' }}>📋 Credit</option>
                </select>
            </div>
            <div class="flex-grow-1">
                <div class="flabel">Search (Invoice / Voucher / Receipt / Customer)</div>
                <input type="text" name="search" class="f-inp w-100"
                       placeholder="Search across all income sources…"
                       value="{{ $search }}">
            </div>
            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── Source Filter Tabs ── --}}
<div class="src-tabs">
    @php
        $tabs = [
            ['key'=>'all',     'label'=>'All Sources',       'icon'=>'💰', 'cls'=>'on-all',     'count'=> $sales->count() + $advancePayments->count() + $schemePayments->count()],
            ['key'=>'sales',   'label'=>'Sales',             'icon'=>'🛒', 'cls'=>'on-sales',   'count'=> $sales->count()],
            ['key'=>'advance', 'label'=>'Customer Advances', 'icon'=>'📦', 'cls'=>'on-advance', 'count'=> $advancePayments->count()],
            ['key'=>'scheme',  'label'=>'Customer Schemes',  'icon'=>'🥇', 'cls'=>'on-scheme',  'count'=> $schemePayments->count()],
        ];
    @endphp
    @foreach($tabs as $tab)
    <a href="{{ request()->fullUrlWithQuery(['source' => $tab['key']]) }}"
       class="src-tab {{ $source === $tab['key'] ? $tab['cls'] : '' }}">
        {{ $tab['icon'] }} {{ $tab['label'] }}
        <span class="src-count">{{ $tab['count'] }}</span>
    </a>
    @endforeach
</div>

{{-- ── Grand Total Hero ── --}}
<div class="grand-hero">
    <div>
        <div class="grand-lbl">Total Income This Period</div>
        <div class="grand-val">₹{{ number_format($grandTotal, 2) }}</div>
        <div class="grand-meta">
            {{ $sales->count() }} sales &nbsp;·&nbsp;
            {{ $advancePayments->count() }} advance payments &nbsp;·&nbsp;
            {{ $schemePayments->count() }} scheme installments
        </div>
    </div>
    <div class="grand-pills">
        <div class="grand-pill">
            <div class="grand-pill-val">₹{{ number_format($grandCash, 0) }}</div>
            <div class="grand-pill-lbl">💵 Cash</div>
        </div>
        <div class="grand-pill">
            <div class="grand-pill-val">₹{{ number_format($grandCard, 0) }}</div>
            <div class="grand-pill-lbl">💳 Card</div>
        </div>
        <div class="grand-pill">
            <div class="grand-pill-val">₹{{ number_format($grandGpayUpi, 0) }}</div>
            <div class="grand-pill-lbl">📱 GPay/UPI</div>
        </div>
        <div class="grand-pill">
            <div class="grand-pill-val">₹{{ number_format($grandBank + $grandCheque, 0) }}</div>
            <div class="grand-pill-lbl">🏦 Bank/Cheque</div>
        </div>
        @if($grandCredit > 0)
        <div class="grand-pill">
            <div class="grand-pill-val">₹{{ number_format($grandCredit, 0) }}</div>
            <div class="grand-pill-lbl">📋 Credit</div>
        </div>
        @endif
    </div>
</div>

{{-- ── Source Cards ── --}}
<div class="src-grid">
    {{-- Sales ──────────────────────────── --}}
    <div class="src-card src-sales">
        <div class="src-card-icon"><i class="feather-shopping-bag"></i></div>
        <div class="src-card-title">Sales Income</div>
        <div class="src-card-amt" style="color:#0369a1;">₹{{ number_format($salesNet, 2) }}</div>
        <div class="src-card-bar">
            <div class="src-card-bar-fill" style="width:{{ $salesShare }}%"></div>
        </div>
        <div class="src-card-meta">
            <div class="src-card-row"><span>Transactions</span><span style="font-weight:700">{{ $sales->count() }}</span></div>
            <div class="src-card-row"><span>Gross</span><span>₹{{ number_format($salesGross, 0) }}</span></div>
            @if($totalReturnAmount > 0)
            <div class="src-card-row" style="color:#dc2626"><span>Returns</span><span>-₹{{ number_format($totalReturnAmount, 0) }}</span></div>
            @endif
            <div class="src-card-row"><span>Discount</span><span>-₹{{ number_format($salesDiscount, 0) }}</span></div>
            <div class="src-card-row"><span>Tax (GST)</span><span>₹{{ number_format($salesTax, 0) }}</span></div>
            <div class="src-card-row" style="margin-top:4px;font-weight:700;color:#0369a1;">
                <span>Share of Total</span><span>{{ $salesShare }}%</span>
            </div>
        </div>
    </div>

    {{-- Advance ───────────────────────── --}}
    <div class="src-card src-advance">
        <div class="src-card-icon"><i class="feather-package"></i></div>
        <div class="src-card-title">Customer Advances</div>
        <div class="src-card-amt" style="color:#c2410c;">₹{{ number_format($advanceTotal, 2) }}</div>
        <div class="src-card-bar">
            <div class="src-card-bar-fill" style="width:{{ $advShare }}%"></div>
        </div>
        <div class="src-card-meta">
            <div class="src-card-row"><span>Payments</span><span style="font-weight:700">{{ $advancePayments->count() }}</span></div>
            <div class="src-card-row"><span>Cash</span><span>₹{{ number_format($advCash, 0) }}</span></div>
            <div class="src-card-row"><span>UPI</span><span>₹{{ number_format($advUpi, 0) }}</span></div>
            <div class="src-card-row"><span>Card</span><span>₹{{ number_format($advCard, 0) }}</span></div>
            <div class="src-card-row"><span>Bank / Cheque</span><span>₹{{ number_format($advBank + $advCheque, 0) }}</span></div>
            <div class="src-card-row" style="margin-top:4px;font-weight:700;color:#c2410c;">
                <span>Share of Total</span><span>{{ $advShare }}%</span>
            </div>
        </div>
    </div>

    {{-- Scheme ────────────────────────── --}}
    <div class="src-card src-scheme">
        <div class="src-card-icon"><i class="feather-award"></i></div>
        <div class="src-card-title">Customer Schemes</div>
        <div class="src-card-amt" style="color:#6d28d9;">₹{{ number_format($schemeTotal, 2) }}</div>
        <div class="src-card-bar">
            <div class="src-card-bar-fill" style="width:{{ $schemeShare }}%"></div>
        </div>
        <div class="src-card-meta">
            <div class="src-card-row"><span>Installments</span><span style="font-weight:700">{{ $schemePayments->count() }}</span></div>
            <div class="src-card-row"><span>Cash</span><span>₹{{ number_format($schemeCash, 0) }}</span></div>
            <div class="src-card-row"><span>UPI</span><span>₹{{ number_format($schemeUpi, 0) }}</span></div>
            <div class="src-card-row"><span>Card</span><span>₹{{ number_format($schemeCard, 0) }}</span></div>
            <div class="src-card-row"><span>Bank / Cheque</span><span>₹{{ number_format($schemeBank + $schemeCheque, 0) }}</span></div>
            @if($schemeLateFees > 0)
            <div class="src-card-row" style="color:#dc2626"><span>Late Fees</span><span>₹{{ number_format($schemeLateFees, 0) }}</span></div>
            @endif
            <div class="src-card-row" style="margin-top:4px;font-weight:700;color:#6d28d9;">
                <span>Share of Total</span><span>{{ $schemeShare }}%</span>
            </div>
        </div>
    </div>
</div>

{{-- ── Payment Method Summary ── --}}
@php
    $pmSummary = [
        ['emoji'=>'💵','label'=>'Cash',         'amt'=>$grandCash,                  'color'=>'#059669'],
        ['emoji'=>'💳','label'=>'Card',         'amt'=>$grandCard,                  'color'=>'#2563eb'],
        ['emoji'=>'📱','label'=>'GPay / UPI',   'amt'=>$grandGpayUpi,               'color'=>'#7c3aed'],
        ['emoji'=>'🏦','label'=>'Bank Transfer','amt'=>$grandBank,                  'color'=>'#d97706'],
        ['emoji'=>'📄','label'=>'Cheque',       'amt'=>$grandCheque,                'color'=>'#475569'],
        ['emoji'=>'📋','label'=>'Credit',       'amt'=>$grandCredit,                'color'=>'#dc2626'],
    ];
@endphp
<div style="margin-bottom:10px;">
    <div style="font-size:13px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;">
        💳 Payment Method Breakdown (All Sources Combined)
    </div>
</div>
<div class="pm-grid">
    @foreach($pmSummary as $pm)
    @php $pct = $grandTotal > 0 ? min(100, round(($pm['amt'] / $grandTotal) * 100, 1)) : 0; @endphp
    <div class="pm-card">
        <div class="pm-emoji">{{ $pm['emoji'] }}</div>
        <div class="pm-label">{{ $pm['label'] }}</div>
        <div class="pm-amt" style="color:{{ $pm['color'] }};">₹{{ number_format($pm['amt'], 0) }}</div>
        <div class="pm-pct">{{ $pct }}% of total</div>
        <div style="height:4px;background:#f0f0f0;border-radius:3px;overflow:hidden;margin-top:6px;">
            <div style="width:{{ $pct }}%;height:100%;background:{{ $pm['color'] }};border-radius:3px;"></div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Day Trend ── --}}
@if($dayTrend->count() <= 31 && $dayTrend->count() > 1)
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di i-b"><i class="feather-bar-chart-2"></i></div> Day-wise Income Trend</div>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="text-end" style="color:#0369a1;">🛒 Sales</th>
                    <th class="text-end" style="color:#c2410c;">📦 Advances</th>
                    <th class="text-end" style="color:#6d28d9;">🥇 Schemes</th>
                    <th class="text-end">Total</th>
                    <th style="width:140px;">Trend</th>
                </tr>
            </thead>
            <tbody>
                @php $maxDay = $dayTrend->max('total'); @endphp
                @foreach($dayTrend as $day)
                @if($day['total'] > 0)
                <tr>
                    <td style="font-weight:600;">{{ $day['label'] }}</td>
                    <td class="text-end" style="color:#0369a1;">
                        {{ $day['sales'] > 0 ? '₹'.number_format($day['sales'],0) : '—' }}
                    </td>
                    <td class="text-end" style="color:#c2410c;">
                        {{ $day['advance'] > 0 ? '₹'.number_format($day['advance'],0) : '—' }}
                    </td>
                    <td class="text-end" style="color:#6d28d9;">
                        {{ $day['scheme'] > 0 ? '₹'.number_format($day['scheme'],0) : '—' }}
                    </td>
                    <td class="text-end" style="font-weight:800;">₹{{ number_format($day['total'],0) }}</td>
                    <td>
                        @if($maxDay > 0)
                        <div class="trend-bar-wrap">
                            @if($day['sales'] > 0)
                            <div class="trend-bar-seg" style="height:{{ max(4, round(($day['sales']/$maxDay)*38)) }}px;width:{{ max(4, floor(110/3)-2) }}px;background:#0ea5e9;"></div>
                            @endif
                            @if($day['advance'] > 0)
                            <div class="trend-bar-seg" style="height:{{ max(4, round(($day['advance']/$maxDay)*38)) }}px;width:{{ max(4, floor(110/3)-2) }}px;background:#f97316;"></div>
                            @endif
                            @if($day['scheme'] > 0)
                            <div class="trend-bar-seg" style="height:{{ max(4, round(($day['scheme']/$maxDay)*38)) }}px;width:{{ max(4, floor(110/3)-2) }}px;background:#8b5cf6;"></div>
                            @endif
                        </div>
                        @endif
                    </td>
                </tr>
                @endif
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td style="font-weight:700;padding:12px 14px;color:var(--PD);">TOTAL</td>
                    <td class="text-end" style="font-weight:800;color:#0369a1;padding:12px 14px;">₹{{ number_format($salesNet,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#c2410c;padding:12px 14px;">₹{{ number_format($advanceTotal,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#6d28d9;padding:12px 14px;">₹{{ number_format($schemeTotal,2) }}</td>
                    <td class="text-end" style="font-weight:900;color:var(--P);font-size:15px;padding:12px 14px;">₹{{ number_format($grandTotal,2) }}</td>
                    <td style="padding:12px 14px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif


{{-- ═══════════════════════════════════════════════════════
     SALES TABLE
═══════════════════════════════════════════════════════ --}}
@if($source === 'all' || $source === 'sales')
<div class="dc">
    <div class="dh">
        <div>
            <div class="sec-strip sec-sales" style="background:transparent;padding:0;border:none;">
                <div>
                    <div class="sec-title" style="color:#0369a1;">🛒 Sales Transactions ({{ $sales->count() }})</div>
                    <div class="sec-sub">Net income after returns</div>
                </div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <span style="font-size:20px;font-weight:900;color:#0369a1;">₹{{ number_format($salesNet,2) }}</span>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel', 'source' => 'sales']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
                <i class="feather-download"></i> Export
            </a>
        </div>
    </div>
    @if($sales->isEmpty())
    <div class="empty-state"><i class="feather-shopping-bag" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>No sales found</div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th><th>Invoice</th><th>Date</th><th>Customer</th>
                    <th>Payment</th><th class="text-end">Cash</th>
                    <th class="text-end">Card</th><th class="text-end">GPay</th>
                    <th class="text-end">Discount</th><th class="text-end">Tax</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $i => $s)
                @php
                    $pmMap = ['cash'=>['💵','mb-cash'],'card'=>['💳','mb-card'],'gpay'=>['📱','mb-gpay'],
                              'credit'=>['📋','mb-credit'],'multiple'=>['🔀','mb-multi']];
                    [$emo,$cls] = $pmMap[$s->payment_type] ?? ['💰','mb-cash'];
                    $rowCash = $s->payment_type==='cash' ? $s->total_amount : ($s->cash_amount ?? 0);
                    $rowCard = $s->payment_type==='card' ? $s->total_amount : ($s->card_amount ?? 0);
                    $rowGpay = $s->payment_type==='gpay' ? $s->total_amount : ($s->gpay_amount ?? 0);
                    $tax = ($s->cgst_amount??0)+($s->sgst_amount??0);
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px;">{{ $i+1 }}</td>
                    <td><a href="{{ route('sales.show',$s) }}" style="font-weight:700;color:#0369a1;">{{ $s->invoice_no }}</a></td>
                    <td style="color:var(--sub);font-size:12px;">{{ \Carbon\Carbon::parse($s->sale_date)->format('d M Y') }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $s->customer?->name ?? 'Walk-in' }}</div>
                        @if($s->customer?->phone)<div style="font-size:11px;color:var(--sub);">{{ $s->customer->phone }}</div>@endif
                    </td>
                    <td><span class="mb {{ $cls }}">{{ $emo }} {{ ucfirst($s->payment_type) }}</span></td>
                    <td class="text-end" style="font-size:12px;color:#059669;font-weight:{{ $rowCash>0?'700':'400' }};">{{ $rowCash>0?'₹'.number_format($rowCash,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:#2563eb;font-weight:{{ $rowCard>0?'700':'400' }};">{{ $rowCard>0?'₹'.number_format($rowCard,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:#7c3aed;font-weight:{{ $rowGpay>0?'700':'400' }};">{{ $rowGpay>0?'₹'.number_format($rowGpay,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--R);">{{ ($s->discount_amount??0)>0?'-₹'.number_format($s->discount_amount,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);">₹{{ number_format($tax,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#059669;">₹{{ number_format($s->total_amount,2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#e0f2fe;">
                    <td colspan="5" style="font-weight:700;font-size:13px;padding:12px 14px;color:#0369a1;">SALES TOTAL ({{ $sales->count() }})</td>
                    <td class="text-end" style="font-weight:800;color:#059669;padding:12px 14px;">₹{{ number_format($salesCash,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#2563eb;padding:12px 14px;">₹{{ number_format($salesCard,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#7c3aed;padding:12px 14px;">₹{{ number_format($salesGpay,2) }}</td>
                    <td class="text-end" style="font-weight:700;color:var(--R);padding:12px 14px;">-₹{{ number_format($salesDiscount,2) }}</td>
                    <td class="text-end" style="font-weight:700;padding:12px 14px;">₹{{ number_format($salesTax,2) }}</td>
                    <td class="text-end" style="font-weight:900;color:#0369a1;font-size:15px;padding:12px 14px;">₹{{ number_format($salesNet,2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>
@endif


{{-- ═══════════════════════════════════════════════════════
     ADVANCE PAYMENTS TABLE
═══════════════════════════════════════════════════════ --}}
@if($source === 'all' || $source === 'advance')
<div class="dc">
    <div class="dh">
        <div>
            <div class="sec-title" style="color:#c2410c;">📦 Customer Advance Payments ({{ $advancePayments->count() }})</div>
            <div class="sec-sub" style="font-size:12px;color:var(--sub);margin-top:2px;">Advance deposits received from customers</div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <span style="font-size:20px;font-weight:900;color:#c2410c;">₹{{ number_format($advanceTotal,2) }}</span>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel', 'source' => 'advance']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;background:#f97316;">
                <i class="feather-download"></i> Export
            </a>
        </div>
    </div>
    @if($advancePayments->isEmpty())
    <div class="empty-state"><i class="feather-package" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>No advance payments found</div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th><th>Date</th><th>Customer</th><th>Voucher No</th>
                    <th>Method</th><th>Reference</th><th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($advancePayments as $i => $p)
                @php
                    $pmCls = match($p->payment_method) {
                        'cash'=>'mb-cash','upi'=>'mb-upi','card'=>'mb-card',
                        'bank_transfer'=>'mb-bank','cheque'=>'mb-cheque',default=>'mb-cash'
                    };
                    $pmEmo = match($p->payment_method) {
                        'cash'=>'💵','upi'=>'📱','card'=>'💳','bank_transfer'=>'🏦','cheque'=>'📄',default=>'💰'
                    };
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px;">{{ $i+1 }}</td>
                    <td style="color:var(--sub);font-size:12px;">{{ $p->payment_date->format('d M Y') }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $p->advance?->contact?->name ?? '—' }}</div>
                        @if($p->advance?->contact?->phone)<div style="font-size:11px;color:var(--sub);">{{ $p->advance->contact->phone }}</div>@endif
                    </td>
                    <td style="font-weight:700;color:#c2410c;">{{ $p->advance?->voucher_no ?? '—' }}</td>
                    <td><span class="mb {{ $pmCls }}">{{ $pmEmo }} {{ $p->payment_method_label }}</span></td>
                    <td style="font-size:12px;color:var(--sub);">{{ $p->reference_no ?? '—' }}</td>
                    <td class="text-end" style="font-weight:800;color:#059669;">₹{{ number_format($p->amount,2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#fff7ed;">
                    <td colspan="6" style="font-weight:700;font-size:13px;padding:12px 14px;color:#c2410c;">ADVANCE TOTAL ({{ $advancePayments->count() }})</td>
                    <td class="text-end" style="font-weight:900;color:#c2410c;font-size:15px;padding:12px 14px;">₹{{ number_format($advanceTotal,2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>
@endif


{{-- ═══════════════════════════════════════════════════════
     SCHEME PAYMENTS TABLE
═══════════════════════════════════════════════════════ --}}
@if($source === 'all' || $source === 'scheme')
<div class="dc">
    <div class="dh">
        <div>
            <div class="sec-title" style="color:#6d28d9;">🥇 Customer Scheme Payments ({{ $schemePayments->count() }})</div>
            <div class="sec-sub" style="font-size:12px;color:var(--sub);margin-top:2px;">Monthly installments collected</div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <span style="font-size:20px;font-weight:900;color:#6d28d9;">₹{{ number_format($schemeTotal,2) }}</span>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel', 'source' => 'scheme']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;background:#8b5cf6;">
                <i class="feather-download"></i> Export
            </a>
        </div>
    </div>
    @if($schemePayments->isEmpty())
    <div class="empty-state"><i class="feather-award" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>No scheme payments found</div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th><th>Receipt No</th><th>Date</th><th>Customer</th>
                    <th>Enrollment</th><th>Installment #</th>
                    <th>Method</th><th class="text-end">Late Fee</th><th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($schemePayments as $i => $p)
                @php
                    $pmCls = match($p->payment_method) {
                        'cash'=>'mb-cash','upi'=>'mb-upi','card'=>'mb-card',
                        'bank_transfer'=>'mb-bank','cheque'=>'mb-cheque',default=>'mb-cash'
                    };
                    $pmEmo = match($p->payment_method) {
                        'cash'=>'💵','upi'=>'📱','card'=>'💳','bank_transfer'=>'🏦','cheque'=>'📄',default=>'💰'
                    };
                @endphp
                <tr style="{{ $p->is_late ? 'background:#fff7ed;' : '' }}">
                    <td style="color:var(--sub);font-size:12px;">{{ $i+1 }}</td>
                    <td style="font-weight:700;color:#6d28d9;">{{ $p->receipt_no }}</td>
                    <td style="color:var(--sub);font-size:12px;">{{ $p->payment_date->format('d M Y') }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $p->customer?->name ?? '—' }}</div>
                        @if($p->customer?->phone)<div style="font-size:11px;color:var(--sub);">{{ $p->customer->phone }}</div>@endif
                    </td>
                    <td style="font-size:12px;color:var(--sub);">{{ $p->customerScheme?->enrollment_no ?? '—' }}</td>
                    <td class="text-center" style="font-weight:700;">
                        #{{ $p->installment_no }}
                        @if($p->is_late)<span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;background:#fee2e2;color:#991b1b;margin-left:4px;">{{ $p->late_days }}d late</span>@endif
                    </td>
                    <td><span class="mb {{ $pmCls }}">{{ $pmEmo }} {{ $p->payment_method_label }}</span></td>
                    <td class="text-end" style="font-size:12px;color:var(--R);">{{ ($p->late_fee??0)>0?'₹'.number_format($p->late_fee,2):'—' }}</td>
                    <td class="text-end" style="font-weight:800;color:#059669;">₹{{ number_format($p->amount_paid,2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#f5f3ff;">
                    <td colspan="7" style="font-weight:700;font-size:13px;padding:12px 14px;color:#6d28d9;">SCHEME TOTAL ({{ $schemePayments->count() }})</td>
                    <td class="text-end" style="font-weight:700;color:var(--R);padding:12px 14px;">₹{{ number_format($schemeLateFees,2) }}</td>
                    <td class="text-end" style="font-weight:900;color:#6d28d9;font-size:15px;padding:12px 14px;">₹{{ number_format($schemeTotal,2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>
@endif

</div>
@endsection

@push('scripts')
<script>
function setPeriod(k) {
    document.getElementById('periodInput').value = k;
    document.getElementById('crow').classList.toggle('d-none', k !== 'custom');
    document.querySelectorAll('.pp').forEach(b => b.classList.remove('on'));
    event.target.classList.add('on');
    if (k !== 'custom') document.getElementById('incomeForm').submit();
}
</script>
@endpush