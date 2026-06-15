{{-- resources/views/reports/sales.blade.php --}}
@extends('layouts.app')
@section('title', 'Sales Report')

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
.sgrid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1200px){.sgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-r{background:linear-gradient(135deg,#fff1f2,#fee2e2);border-color:#fecaca;}.sc-r::after{background:var(--R);}
.sc-cr{background:linear-gradient(135deg,#fff7ed,#fef3c7);border-color:#fde68a;}.sc-cr::after{background:#d97706;}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-r .sc-ico{background:rgba(248,113,113,.15);color:#dc2626;}
.sc-cr .sc-ico{background:rgba(217,119,6,.15);color:#d97706;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}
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
.pay-split-tag{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:600;padding:2px 7px;border-radius:10px;background:#fef3c7;color:#92400e;margin-top:4px;}
.multi-card{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.multi-header{background:linear-gradient(135deg,#fffbeb,#fef9ec);padding:14px 18px;border-bottom:1px solid #fde68a;display:flex;align-items:center;justify-content:space-between;}
.multi-row{display:flex;justify-content:space-between;align-items:center;padding:12px 18px;border-bottom:1px solid var(--bdr);}
.multi-row:last-child{border-bottom:none;}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-p{background:var(--PL);color:var(--P)}.i-g{background:#fef3c7;color:#d97706}
.i-n{background:#d1fae5;color:#059669}.i-b{background:#dbeafe;color:#2563eb}
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}
.rt tbody tr.row-returned{background:#fff5f5!important;opacity:.75;}
.pb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.pb-ca{background:#d1fae5;color:#065f46}.pb-cd{background:#dbeafe;color:#1e40af}
.pb-gp{background:var(--PL);color:var(--PD)}.pb-cr{background:#fee2e2;color:#991b1b}.pb-mu{background:#fef3c7;color:#92400e}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e}.mp-s{background:#f1f5f9;color:#475569}.mp-o{background:var(--PL);color:var(--PD)}
.ret-bar{background:#fff1f2;border:1px solid #fecdd3;border-radius:var(--rad);padding:12px 18px;margin-bottom:18px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* ── Credit section styles ── */
.cred-summary-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:14px;}
@media(max-width:900px){.cred-summary-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.cred-summary-grid{grid-template-columns:1fr 1fr}}
.cred-kpi{border-radius:12px;padding:16px 18px;border:1.5px solid transparent;position:relative;overflow:hidden;}
.cred-kpi::after{content:'';position:absolute;right:-14px;top:-14px;width:60px;height:60px;border-radius:50%;opacity:.12;}
.cred-kpi-given{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.cred-kpi-given::after{background:#905cc1;}
.cred-kpi-coll{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.cred-kpi-coll::after{background:#10b981;}
.cred-kpi-bal{background:linear-gradient(135deg,#fff1f2,#fee2e2);border-color:#fecaca;}.cred-kpi-bal::after{background:#f87171;}
.cred-kpi-rate{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.cred-kpi-rate::after{background:#3b82f6;}
.cred-kpi-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:4px;}
.cred-kpi-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.cred-kpi-sub{font-size:11px;color:var(--sub);margin-top:4px;}
.cred-status-pills{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;}
.cred-pill{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:700;border:1.5px solid;}
.cp-open{background:#dbeafe;color:#1e40af;border-color:#bfdbfe;}
.cp-partial{background:#fef3c7;color:#92400e;border-color:#fde68a;}
.cp-paid{background:#d1fae5;color:#065f46;border-color:#a7f3d0;}
.cp-overdue{background:#fee2e2;color:#991b1b;border-color:#fecaca;}
.cred-prog-wrap{height:6px;background:#ede8f5;border-radius:4px;overflow:hidden;margin:5px 0;}
.cred-prog-fill{height:100%;border-radius:4px;transition:width .4s;}
.cred-sb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:10px;font-weight:700;}
.csb-open{background:#dbeafe;color:#1e40af;}
.csb-partial{background:#fef3c7;color:#92400e;}
.csb-overdue{background:#fee2e2;color:#991b1b;}
.csb-paid{background:#d1fae5;color:#065f46;}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Sales Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Report Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">📊 Sales Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalSales }} sales &nbsp;·&nbsp; Net ₹{{ number_format($totalRevenue, 0) }}
                @if($fullReturnedSaleIds->count() > 0)
                &nbsp;·&nbsp; <span style="color:#fca5a5;">{{ $fullReturnedSaleIds->count() }} fully returned excluded</span>
                @endif
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Returns Alert Bar ── --}}
@if($returnsForTheseSales > 0)
<div class="ret-bar">
    <div style="width:36px;height:36px;border-radius:9px;background:#fee2e2;display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:15px;flex-shrink:0;">
        <i class="feather-rotate-ccw"></i>
    </div>
    <div class="flex-grow-1">
        <div style="font-weight:700;color:#991b1b;font-size:13px;">
            ⚠️ {{ $totalReturnCount }} Return(s) — {{ $fullReturnedSaleIds->count() }} full · {{ $partReturnedSaleIds->count() }} partial
        </div>
        <div style="font-size:12px;color:#f87171;">
            Gross ₹{{ number_format($grossRevenue, 2) }} &minus; Returns ₹{{ number_format($returnsForTheseSales, 2) }} = Net ₹{{ number_format($totalRevenue, 2) }}
            &nbsp;·&nbsp; Fully returned rows are greyed out below
        </div>
    </div>
    <a href="{{ route('sale-returns.index') }}" style="font-size:12px;font-weight:700;color:#dc2626;border:1.5px solid #fca5a5;border-radius:20px;padding:5px 14px;text-decoration:none;background:#fff;white-space:nowrap;">
        View Returns →
    </a>
</div>
@endif

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.sales') }}" id="salesForm">
        <div class="ppills mb-3">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month','this_year'=>'This Year','last_year'=>'Last Year','custom'=>'📅 Custom'] as $k=>$l)
            <button type="button" class="pp {{ $period===$k?'on':'' }}" onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">
        <div id="crow" class="{{ $period==='custom'?'':'d-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom??$from }}" onchange="this.form.submit()">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to"   class="d-inp" value="{{ $dateTo??$to }}"     onchange="this.form.submit()">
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
                <div class="flabel">Payment</div>
                <select name="payment" class="f-sel" onchange="this.form.submit()">
                    <option value="all"      {{ $payment==='all'      ?'selected':'' }}>All</option>
                    <option value="cash"     {{ $payment==='cash'     ?'selected':'' }}>Cash</option>
                    <option value="card"     {{ $payment==='card'     ?'selected':'' }}>Card</option>
                    <option value="gpay"     {{ $payment==='gpay'     ?'selected':'' }}>GPay</option>
                    <option value="credit"   {{ $payment==='credit'   ?'selected':'' }}>Credit</option>
                    <option value="multiple" {{ $payment==='multiple' ?'selected':'' }}>Multiple</option>
                </select>
            </div>
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-invoice"  class="{{ $searchBy==='invoice' ?'on':'' }}" onclick="setSearchBy('invoice')">Invoice No</button>
                    <button type="button" id="btn-customer" class="{{ $searchBy==='customer'?'on':'' }}" onclick="setSearchBy('customer')">Customer</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>
            <div class="flex-grow-1">
                <div class="flabel" id="searchLabel">{{ $searchBy==='customer'?'Customer Name / Phone':'Invoice No' }}</div>
                <input type="text" name="search" class="f-inp w-100"
                    placeholder="{{ $searchBy==='customer'?'Search customer name or phone…':'Search invoice no…' }}"
                    value="{{ $search }}">
            </div>
            <button type="submit" class="btn-f"><i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search</button>
        </div>
    </form>
</div>

{{-- ── Summary KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Net Revenue</div>
        <div class="sc-val">₹{{ number_format($totalRevenue, 2) }}</div>
        <div class="sc-sub">Gross − Returns (period)</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-shopping-bag"></i></div>
        <div class="sc-lbl">Gross Revenue</div>
        <div class="sc-val">₹{{ number_format($grossRevenue, 2) }}</div>
        <div class="sc-sub">Avg ₹{{ number_format($avgOrder, 0) }} / sale</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-disc"></i></div>
        <div class="sc-lbl">Gross Weight</div>
        <div class="sc-val">{{ number_format($totalGrossWt, 3) }} g</div>
        <div class="sc-sub">Net: {{ number_format($totalNetWt, 3) }} g</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-tag"></i></div>
        <div class="sc-lbl">Total Discount</div>
        <div class="sc-val">₹{{ number_format($totalDiscount, 2) }}</div>
        <div class="sc-sub">Tax: ₹{{ number_format($totalTax, 2) }}</div>
    </div>
    <div class="sc sc-r">
        <div class="sc-ico"><i class="feather-rotate-ccw"></i></div>
        <div class="sc-lbl">Returns</div>
        <div class="sc-val">{{ $totalReturnCount }}</div>
        <div class="sc-sub">₹{{ number_format($returnsForTheseSales, 2) }} refunded</div>
    </div>
    <div class="sc sc-cr">
        <div class="sc-ico"><i class="feather-credit-card"></i></div>
        <div class="sc-lbl">Credit Sales</div>
        <div class="sc-val" style="color:#d97706;">₹{{ number_format($totalCredit, 2) }}</div>
        <div class="sc-sub">{{ $salesCredit->count() }} unpaid bill(s)</div>
    </div>
</div>

{{-- ── Payment Method Breakdown Cards ── --}}
@php
$payColors=[
    'cash'     =>['#059669','#d1fae5','#065f46'],
    'card'     =>['#2563eb','#dbeafe','#1e40af'],
    'gpay'     =>['#7c3aed','#ede9fe','#4c1d95'],
    'credit'   =>['#dc2626','#fee2e2','#991b1b'],
    'multiple' =>['#d97706','#fef3c7','#92400e'],
];
@endphp
<div style="margin-bottom:10px;">
    <div style="font-size:13px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;">
        💳 Payment Method Breakdown <span style="font-size:11px;font-weight:400;text-transform:none;letter-spacing:0;">(actual cash received — fully returned sales excluded)</span>
    </div>
</div>
<div class="pay-grid">
    @foreach($paymentBreak as $pay)
    @php [$barColor,$bgColor,$textColor]=$payColors[$pay['key']]??['#6b7280','#f3f4f6','#374151'];
    $pct=$grossRevenue>0?min(100,round(($pay['amount']/$grossRevenue)*100,1)):0; @endphp
    <div class="pay-card" style="border-color:{{ $bgColor }};">
        <div class="pay-card-header">
            <span class="pay-emoji">{{ $pay['emoji'] }}</span>
            <span class="pay-badge" style="background:{{ $bgColor }};color:{{ $textColor }};">{{ $pct }}%</span>
        </div>
        <div class="pay-label">{{ $pay['label'] }}</div>
        <div class="pay-amount" style="color:{{ $barColor }};">₹{{ number_format($pay['amount'],2) }}</div>
        <div class="pay-bar-wrap"><div class="pay-bar-fill" style="width:{{ $pct }}%;background:{{ $barColor }};"></div></div>
        <div class="pay-meta">
            <div class="pay-meta-row"><span>Pure {{ $pay['label'] }} bills</span><span style="font-weight:700;">{{ $pay['pure_count'] }}</span></div>
            <div class="pay-meta-row"><span>Pure amount</span><span style="font-weight:700;">₹{{ number_format($pay['pure_amt'],0) }}</span></div>
        </div>
        @if($pay['key']==='multiple')<div class="pay-split-tag">🔀 Split across Cash + Card + GPay</div>@endif
        @if($pay['key']==='credit'&&$salesCredit->count()>0)<div class="pay-split-tag" style="background:#fee2e2;color:#991b1b;">⚠️ Unpaid / Outstanding</div>@endif
    </div>
    @endforeach
</div>

{{-- ── Multiple / Split Payment Details ── --}}
@if($salesMultiple->count()>0)
<div class="multi-card">
    <div class="multi-header">
        <div style="font-size:13px;font-weight:700;color:#92400e;">
            🔀 Multiple / Split Payment Details
            <span style="font-size:11px;font-weight:600;background:#fde68a;color:#78350f;padding:2px 8px;border-radius:10px;margin-left:6px;">{{ $salesMultiple->count() }} bills</span>
        </div>
        <div style="font-size:13px;font-weight:800;color:#d97706;">Total: ₹{{ number_format($multipleSalesAmt,2) }}</div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);">
        <div class="multi-row" style="border-right:1px solid var(--bdr);">
            <div>
                <div style="font-size:11px;color:var(--sub);font-weight:600;margin-bottom:3px;">💵 CASH PORTION</div>
                <div style="font-size:20px;font-weight:900;color:#059669;">₹{{ number_format($cashFromMultiple,2) }}</div>
            </div>
            @if($multipleSalesAmt>0)<div style="font-size:14px;font-weight:800;color:#059669;background:#d1fae5;padding:4px 10px;border-radius:8px;">{{ round(($cashFromMultiple/$multipleSalesAmt)*100,1) }}%</div>@endif
        </div>
        <div class="multi-row" style="border-right:1px solid var(--bdr);">
            <div>
                <div style="font-size:11px;color:var(--sub);font-weight:600;margin-bottom:3px;">💳 CARD PORTION</div>
                <div style="font-size:20px;font-weight:900;color:#2563eb;">₹{{ number_format($cardFromMultiple,2) }}</div>
            </div>
            @if($multipleSalesAmt>0)<div style="font-size:14px;font-weight:800;color:#2563eb;background:#dbeafe;padding:4px 10px;border-radius:8px;">{{ round(($cardFromMultiple/$multipleSalesAmt)*100,1) }}%</div>@endif
        </div>
        <div class="multi-row">
            <div>
                <div style="font-size:11px;color:var(--sub);font-weight:600;margin-bottom:3px;">📱 GPAY PORTION</div>
                <div style="font-size:20px;font-weight:900;color:#7c3aed;">₹{{ number_format($gpayFromMultiple,2) }}</div>
            </div>
            @if($multipleSalesAmt>0)<div style="font-size:14px;font-weight:800;color:#7c3aed;background:#ede9fe;padding:4px 10px;border-radius:8px;">{{ round(($gpayFromMultiple/$multipleSalesAmt)*100,1) }}%</div>@endif
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════════
     CREDIT COLLECTION SECTION — shows only when credit sales exist
     ══════════════════════════════════════════════════════════════ --}}
@if($salesCredit->count() > 0)
<div class="multi-card" style="border:1.5px solid #fde68a;">

    {{-- Header --}}
    <div class="multi-header" style="background:linear-gradient(135deg,#fffbeb,#fef9ec);border-bottom:1px solid #fde68a;flex-wrap:wrap;gap:8px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <div style="font-size:13px;font-weight:700;color:#92400e;">
                📋 Credit Sales — Collection Status
            </div>
            <span style="font-size:11px;font-weight:600;background:#fde68a;color:#78350f;padding:2px 8px;border-radius:10px;">
                {{ $salesCredit->count() }} bill(s)
            </span>
            @if($creditOverdueCount > 0)
            <span style="font-size:11px;font-weight:700;background:#fee2e2;color:#991b1b;padding:2px 10px;border-radius:10px;">
                ⚠️ {{ $creditOverdueCount }} overdue
            </span>
            @endif
        </div>
        <div style="font-size:13px;font-weight:800;color:#d97706;">
            Outstanding: ₹{{ number_format($creditTotalBalance, 2) }}
        </div>
    </div>

    <div style="padding:18px 20px;">

        {{-- 4 KPI mini-cards --}}
        <div class="cred-summary-grid">
            <div class="cred-kpi cred-kpi-given">
                <div class="cred-kpi-lbl">Credit Given</div>
                <div class="cred-kpi-val">₹{{ number_format($creditTotalGiven, 0) }}</div>
                <div class="cred-kpi-sub">{{ $salesCredit->count() }} bill(s) this period</div>
            </div>
            <div class="cred-kpi cred-kpi-coll">
                <div class="cred-kpi-lbl">Collected</div>
                <div class="cred-kpi-val" style="color:#059669;">₹{{ number_format($creditTotalCollected, 0) }}</div>
                <div class="cred-kpi-sub">{{ $creditPaidCount }} fully cleared</div>
            </div>
            <div class="cred-kpi cred-kpi-bal">
                <div class="cred-kpi-lbl">Still Outstanding</div>
                <div class="cred-kpi-val" style="color:#dc2626;">₹{{ number_format($creditTotalBalance, 0) }}</div>
                <div class="cred-kpi-sub">{{ $creditOpenCount + $creditPartialCount }} unpaid</div>
            </div>
            <div class="cred-kpi cred-kpi-rate">
                <div class="cred-kpi-lbl">Collection Rate</div>
                <div class="cred-kpi-val" style="color:#2563eb;">{{ $creditCollectionRate }}%</div>
                <div style="margin-top:6px;">
                    <div class="cred-prog-wrap">
                        <div class="cred-prog-fill" style="width:{{ $creditCollectionRate }}%;background:#3b82f6;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Status pills --}}
        <div class="cred-status-pills">
            @if($creditOpenCount > 0)
            <span class="cred-pill cp-open">🔵 Open &nbsp;<strong>{{ $creditOpenCount }}</strong></span>
            @endif
            @if($creditPartialCount > 0)
            <span class="cred-pill cp-partial">🟡 Partial &nbsp;<strong>{{ $creditPartialCount }}</strong></span>
            @endif
            @if($creditPaidCount > 0)
            <span class="cred-pill cp-paid">🟢 Paid &nbsp;<strong>{{ $creditPaidCount }}</strong></span>
            @endif
            @if($creditOverdueCount > 0)
            <span class="cred-pill cp-overdue">🔴 Overdue &nbsp;<strong>{{ $creditOverdueCount }}</strong> — ₹{{ number_format($creditOverdueAmount, 2) }}</span>
            @endif
        </div>

        {{-- Per-bill table --}}
        <div class="table-responsive" style="border:1px solid var(--bdr);border-radius:10px;overflow:hidden;">
            <table class="table mb-0 rt">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice</th>
                        <th>Credit No</th>
                        <th>Customer</th>
                        <th>Due Date</th>
                        <th class="text-end">Bill Amt</th>
                        <th class="text-end">Collected</th>
                        <th class="text-end">Balance</th>
                        <th class="text-center">Progress</th>
                        <th class="text-center">Status</th>
                        <th>Last Payment</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($salesCredit as $i => $s)
                    @php
                        $cr     = $creditMap[$s->id] ?? null;
                        $crAmt  = $cr ? $cr['credit_amount']  : (float)$s->total_amount;
                        $crPaid = $cr ? $cr['paid_amount']    : 0.0;
                        $crBal  = $cr ? $cr['balance_amount'] : $crAmt;
                        $crSt   = $cr ? $cr['status']         : 'open';
                        $crNo   = $cr ? $cr['credit_no']      : '—';
                        $crDue  = $cr ? $cr['due_date']       : null;
                        $pct    = $crAmt > 0 ? min(100, round(($crPaid / $crAmt) * 100, 1)) : 0;

                        $barColor = match($crSt) {
                            'paid'    => '#10b981',
                            'partial' => '#f59e0b',
                            'overdue' => '#f87171',
                            default   => '#3b82f6',
                        };

                        $daysLeft  = $crDue ? now()->diffInDays($crDue, false) : null;
                        $dueLabel  = $crDue ? $crDue->format('d M Y') : '—';
                        $dueExtra  = '';
                        $dueStyle  = 'color:var(--sub);';
                        if ($daysLeft !== null) {
                            if ($daysLeft < 0) {
                                $dueExtra = ' <span style="color:#dc2626;font-weight:700;">('.abs((int)$daysLeft).'d overdue)</span>';
                                $dueStyle = 'color:#dc2626;font-weight:600;';
                            } elseif ($daysLeft <= 7) {
                                $dueExtra = ' <span style="color:#d97706;font-weight:700;">('.(int)$daysLeft.'d left)</span>';
                                $dueStyle = 'color:#d97706;font-weight:600;';
                            }
                        }

                        $lastPay     = $cr ? $cr['payments']->sortByDesc('payment_date')->first() : null;
                        $lastPayText = $lastPay
                            ? '₹'.number_format($lastPay->amount_paid, 0).' · '.$lastPay->payment_date->format('d M Y')
                            : '—';

                        $sbMap = [
                            'open'        => ['csb-open',    '🔵 Open'],
                            'partial'     => ['csb-partial', '🟡 Partial'],
                            'overdue'     => ['csb-overdue', '🔴 Overdue'],
                            'paid'        => ['csb-paid',    '🟢 Paid'],
                        ];
                        [$sbClass, $sbLabel] = $sbMap[$crSt] ?? ['csb-open', ucfirst($crSt)];
                        $rowBg = $crSt === 'overdue' ? 'background:#fff5f5;' : '';
                    @endphp
                    <tr style="{{ $rowBg }}">
                        <td style="color:var(--sub);font-size:12px;">{{ $i + 1 }}</td>

                        <td>
                            <a href="{{ route('sales.show', $s) }}" style="font-weight:700;color:var(--P);">{{ $s->invoice_no }}</a>
                            <div style="font-size:11px;color:var(--sub);">{{ \Carbon\Carbon::parse($s->sale_date)->format('d M Y') }}</div>
                        </td>

                        <td>
                            @if($cr && $cr['credit_id'])
                            <a href="{{ route('credits.show', $cr['credit_id']) }}"
                               style="font-size:12px;font-weight:700;color:#d97706;">{{ $crNo }}</a>
                            @else
                            <span style="font-size:12px;color:var(--sub);">{{ $crNo }}</span>
                            @endif
                        </td>

                        <td>
                            <div style="font-weight:600;">{{ $s->customer?->name ?? 'Walk-in' }}</div>
                            @if($s->customer?->phone)
                            <div style="font-size:11px;color:var(--sub);">{{ $s->customer->phone }}</div>
                            @endif
                        </td>

                        <td style="{{ $dueStyle }}font-size:12px;">{!! $dueLabel . $dueExtra !!}</td>

                        <td class="text-end" style="font-weight:700;font-size:13px;">
                            ₹{{ number_format($crAmt, 2) }}
                        </td>

                        <td class="text-end" style="color:#059669;font-weight:700;font-size:13px;">
                            {{ $crPaid > 0 ? '₹'.number_format($crPaid, 2) : '—' }}
                        </td>

                        <td class="text-end">
                            @if($crSt === 'paid')
                                <span style="font-weight:800;color:#059669;font-size:13px;">₹0.00</span>
                            @else
                                <span style="font-weight:900;color:#dc2626;font-size:14px;">₹{{ number_format($crBal, 2) }}</span>
                            @endif
                        </td>

                        <td class="text-center" style="min-width:90px;">
                            <div style="font-size:11px;font-weight:700;color:var(--txt);margin-bottom:3px;">{{ $pct }}%</div>
                            <div class="cred-prog-wrap">
                                <div class="cred-prog-fill" style="width:{{ $pct }}%;background:{{ $barColor }};"></div>
                            </div>
                        </td>

                        <td class="text-center">
                            <span class="cred-sb {{ $sbClass }}">{{ $sbLabel }}</span>
                        </td>

                        <td style="font-size:11px;color:var(--sub);">{{ $lastPayText }}</td>

                        <td class="text-center">
                            @if($cr && in_array($crSt, ['open','partial','overdue']))
                            <a href="{{ route('credits.payment', $cr['credit_id']) }}"
                               style="font-size:11px;font-weight:700;padding:4px 12px;border-radius:8px;background:var(--P);color:#fff;text-decoration:none;display:inline-flex;align-items:center;gap:3px;">
                                <i class="feather-dollar-sign" style="font-size:10px;"></i> Collect
                            </a>
                            @elseif($crSt === 'paid')
                            <span style="font-size:11px;color:#10b981;font-weight:700;">✓ Cleared</span>
                            @else
                            <span style="font-size:11px;color:var(--sub);">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:var(--PL);">
                        <td colspan="5" style="font-weight:700;font-size:13px;padding:11px 14px;color:var(--PD);">
                            CREDIT TOTALS ({{ $salesCredit->count() }} bills)
                        </td>
                        <td class="text-end" style="font-weight:900;color:var(--P);font-size:14px;padding:11px 14px;">
                            ₹{{ number_format($creditTotalGiven, 2) }}
                        </td>
                        <td class="text-end" style="font-weight:900;color:#059669;font-size:14px;padding:11px 14px;">
                            ₹{{ number_format($creditTotalCollected, 2) }}
                        </td>
                        <td class="text-end" style="font-weight:900;color:#dc2626;font-size:14px;padding:11px 14px;">
                            ₹{{ number_format($creditTotalBalance, 2) }}
                        </td>
                        <td colspan="4" style="padding:11px 14px;"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

    </div>
</div>
@endif
{{-- ── End Credit Section ── --}}

{{-- ── Metal Breakdown ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di i-g"><i class="feather-zap"></i></div>Metal Breakdown</div>
        <div style="font-size:11px;color:var(--sub);">Returned items excluded</div>
    </div>
    @forelse($metalBreak as $m)
    @php $mc=match($m['metal']){'gold'=>'mp-g','silver'=>'mp-s',default=>'mp-o'}; @endphp
    <div class="br">
        <div>
            <span class="br-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
            <span style="font-size:11px;color:var(--sub);margin-left:6px;">{{ $m['pieces'] }} pcs &nbsp;·&nbsp; {{ $m['gross_wt'] }}g gross &nbsp;·&nbsp; {{ $m['net_wt'] }}g net</span>
        </div>
        <span style="font-weight:800;color:var(--txt);">₹{{ number_format($m['revenue'],2) }}</span>
    </div>
    @empty
    <div class="empty-state">No data</div>
    @endforelse
</div>

{{-- ── All Transactions Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-p"><i class="feather-list"></i></div>
            All Transactions ({{ $totalSales }})
            @if($fullReturnedSaleIds->count()>0)
            <span style="font-size:11px;font-weight:600;background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:10px;margin-left:4px;">
                {{ $fullReturnedSaleIds->count() }} fully returned (excluded from totals)
            </span>
            @endif
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($sales->isEmpty())
    <div class="empty-state">
        <i class="feather-shopping-cart" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No sales found
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th><th>Invoice</th><th>Date</th><th>Customer</th>
                    <th class="text-center">Items</th><th>Metal(s)</th>
                    <th class="text-center">Gross Wt</th><th>Payment</th>
                    <th class="text-end">Cash</th><th class="text-end">Card</th><th class="text-end">GPay</th>
                    <th class="text-end">Discount</th><th class="text-end">Tax</th>
                    <th class="text-end">Bill Total</th><th class="text-center">Return</th><th class="text-end">Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $i => $s)
                @php
                    $isFullyReturned = $fullReturnedSaleIds->contains($s->id);
                    $isPartReturned  = $partReturnedSaleIds->contains($s->id);
                    $isExchange = ($s->old_jewellery_exchange??0)>0 && str_contains($s->notes??'','Exchange —');
                    $pm=['cash'=>['💵','pb-ca'],'card'=>['💳','pb-cd'],'gpay'=>['📱','pb-gp'],'credit'=>['📋','pb-cr'],'multiple'=>['🔀','pb-mu']];
                    [$emo,$cls]=$pm[$s->payment_type]??['💰','pb-ca'];
                    $metals=$s->items->pluck('metal_type')->filter()->unique()->map('strtoupper')->join(', ');
                    $gwt=round($s->items->sum('gross_weight'),3);
                    $tax=($s->cgst_amount??0)+($s->sgst_amount??0);
                    $retInfo=$returnMap[$s->id]??null;
                    $balance=$retInfo?round($s->total_amount-$retInfo['total_refunded'],2):$s->total_amount;
                    if($isExchange){
                        $rowCash=(float)($s->cash_amount??0);
                        $rowCard=(float)($s->card_amount??0);
                        $rowGpay=(float)($s->gpay_amount??0);
                    } else {
                        $rowCash=match($s->payment_type){'cash'=>(float)($s->paid_amount??$s->total_amount),'multiple','credit'=>(float)($s->cash_amount??0),default=>0};
                        $rowCard=match($s->payment_type){'card'=>(float)($s->paid_amount??$s->total_amount),'multiple','credit'=>(float)($s->card_amount??0),default=>0};
                        $rowGpay=match($s->payment_type){'gpay'=>(float)($s->paid_amount??$s->total_amount),'multiple','credit'=>(float)($s->gpay_amount??0),default=>0};
                    }
                @endphp
                <tr class="{{ $isFullyReturned?'row-returned':'' }}">
                    <td style="color:var(--sub);font-size:12px;">{{ $i+1 }}</td>
                    <td>
                        <a href="{{ route('sales.show',$s) }}" style="font-weight:700;color:{{ $isFullyReturned?'#f87171':'var(--P)' }};">{{ $s->invoice_no }}</a>
                        @if($isFullyReturned)<div style="font-size:10px;color:#dc2626;font-weight:700;margin-top:2px;">FULLY RETURNED</div>
                        @elseif($isExchange)<div style="font-size:10px;color:#7c3aed;font-weight:700;margin-top:2px;">EXCHANGE SALE</div>@endif
                    </td>
                    <td style="color:var(--sub);">{{ \Carbon\Carbon::parse($s->sale_date)->format('d M Y') }}</td>
                    <td>
                        <div style="font-weight:600;{{ $isFullyReturned?'text-decoration:line-through;color:var(--sub);':'' }}">{{ $s->customer?->name??'Walk-in' }}</div>
                        @if($s->customer?->phone)<div style="font-size:11px;color:var(--sub);">{{ $s->customer->phone }}</div>@endif
                    </td>
                    <td class="text-center" style="font-weight:700;">{{ $s->items->count() }}</td>
                    <td style="font-size:12px;">{{ $metals?:'—' }}</td>
                    <td class="text-center" style="font-size:12px;">{{ $gwt }}g</td>
                    <td><span class="pb {{ $cls }}">{{ $emo }} {{ ucfirst($s->payment_type) }}</span></td>
                    <td class="text-end" style="font-size:12px;color:#059669;font-weight:{{ $rowCash>0?'700':'400' }};">{{ $rowCash>0?'₹'.number_format($rowCash,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:#2563eb;font-weight:{{ $rowCard>0?'700':'400' }};">{{ $rowCard>0?'₹'.number_format($rowCard,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:#7c3aed;font-weight:{{ $rowGpay>0?'700':'400' }};">{{ $rowGpay>0?'₹'.number_format($rowGpay,2):'—' }}</td>
                    <td class="text-end" style="color:var(--R);font-size:12px;">{{ ($s->discount_amount??0)>0?'-₹'.number_format($s->discount_amount,2):'—' }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);">₹{{ number_format($tax,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:{{ $isFullyReturned?'#f87171':'var(--GN)' }};{{ $isFullyReturned?'text-decoration:line-through;':'' }}">₹{{ number_format($s->total_amount,2) }}</td>
                    <td class="text-center">
                        @if($retInfo)
                            @if($retInfo['is_full']&&!$retInfo['is_exchange'])
                                <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;background:#fee2e2;color:#991b1b;white-space:nowrap;display:inline-block;">↩ Full Return</span>
                            @elseif($retInfo['is_exchange'])
                                <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;background:#ede9fe;color:#6d28d9;white-space:nowrap;display:inline-block;">🔄 Exchange</span>
                                <div style="font-size:10px;color:#f87171;margin-top:2px;">−₹{{ number_format($retInfo['total_refunded'],2) }}</div>
                            @else
                                <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;background:#fff7ed;color:#c2410c;white-space:nowrap;display:inline-block;">↩ Part Return</span>
                                <div style="font-size:10px;color:#f87171;margin-top:2px;">−₹{{ number_format($retInfo['total_refunded'],2) }}</div>
                            @endif
                        @else
                            <span style="font-size:11px;color:#94a3b8;">—</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($isFullyReturned)
                            <span style="font-size:11px;font-weight:700;color:#dc2626;">₹0.00</span>
                        @elseif($retInfo&&$retInfo['is_exchange'])
                            <span style="font-weight:800;color:{{ $balance>=0?'#059669':'#dc2626' }};">₹{{ number_format(max(0,$balance),2) }}</span>
                        @elseif($retInfo&&!$retInfo['is_full'])
                            <span style="font-weight:800;color:{{ $balance>0?'#059669':'#dc2626' }};">₹{{ number_format($balance,2) }}</span>
                        @elseif($s->payment_type==='credit')
                            <span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:10px;background:#fef3c7;color:#92400e;display:inline-block;">Unpaid</span>
                        @else
                            <span style="font-weight:800;color:#059669;">₹{{ number_format($s->total_amount,2) }}</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="7" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD);">
                        TOTAL ({{ $totalSales }} sales@if($fullReturnedSaleIds->count()>0) · {{ $fullReturnedSaleIds->count() }} fully returned excluded@endif)
                    </td>
                    <td style="padding:12px 14px;"></td>
                    <td class="text-end" style="font-weight:800;color:#059669;font-size:13px;padding:12px 14px;">₹{{ number_format($totalCash,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#2563eb;font-size:13px;padding:12px 14px;">₹{{ number_format($totalCard,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#7c3aed;font-size:13px;padding:12px 14px;">₹{{ number_format($totalGpay,2) }}</td>
                    <td class="text-end" style="color:var(--R);font-size:12px;padding:12px 14px;">−₹{{ number_format($totalDiscount,2) }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);padding:12px 14px;">₹{{ number_format($totalTax,2) }}</td>
                    <td class="text-end" style="font-weight:900;color:var(--P);font-size:15px;padding:12px 14px;">₹{{ number_format($grossRevenue,2) }}</td>
                    <td class="text-center" style="padding:12px 14px;">
                        @if($returnsForTheseSales>0)
                            <span style="font-size:10px;font-weight:700;background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:10px;display:inline-block;">{{ $totalReturnCount }} return(s)</span>
                            <div style="font-size:11px;color:#f87171;margin-top:2px;">−₹{{ number_format($returnsForTheseSales,2) }}</div>
                        @else
                            <span style="color:#94a3b8;font-size:12px;">—</span>
                        @endif
                    </td>
                    <td class="text-end" style="font-weight:900;color:var(--GN);font-size:15px;padding:12px 14px;">₹{{ number_format($totalRevenue,2) }}</td>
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
function setPeriod(k){
    document.getElementById('periodInput').value=k;
    document.getElementById('crow').classList.toggle('d-none',k!=='custom');
    document.querySelectorAll('.pp').forEach(b=>b.classList.remove('on'));
    event.target.classList.add('on');
    if(k!=='custom')document.getElementById('salesForm').submit();
}
function setSearchBy(v){
    document.getElementById('searchByInput').value=v;
    document.getElementById('btn-invoice').classList.toggle('on',v==='invoice');
    document.getElementById('btn-customer').classList.toggle('on',v==='customer');
    document.getElementById('searchLabel').textContent=v==='customer'?'Customer Name / Phone':'Invoice No';
    document.getElementById('salesForm').submit();
}
</script>
@endpush