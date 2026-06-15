{{-- resources/views/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', 'Dashboard')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{
    --brand:#905cc1;--brand-dark:#6d3fa0;--brand-light:#f3edfb;
    --brand-mid:#c4a0e8;--brand-glow:rgba(144,92,193,0.18);
    --gold:#f59e0b;--gold-light:#fffbeb;--green:#10b981;--blue:#3b82f6;
    --red:#ef4444;--orange:#f97316;--bg:#f5f3fa;--card:#fff;
    --text:#1e1b2e;--muted:#7c6f9a;--border:#ede8f5;
    --r:14px;--shadow:0 2px 20px rgba(144,92,193,0.09);
    --shadow-lg:0 8px 40px rgba(144,92,193,0.18);
}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg);}

/* ══ TICKER ══ */
.ticker{display:flex;align-items:stretch;background:linear-gradient(135deg,#1e1b2e 0%,#2d1f4e 60%,#3d2466 100%);border-radius:var(--r);overflow:hidden;box-shadow:var(--shadow-lg);margin-bottom:20px;border:1px solid rgba(144,92,193,.28);}
.ticker-badge{background:var(--brand);padding:0 22px;display:flex;align-items:center;gap:8px;font-size:10px;font-weight:800;letter-spacing:2px;color:#fff;white-space:nowrap;flex-shrink:0;}
.tblink{width:7px;height:7px;border-radius:50%;background:#fff;animation:tblink 1.4s infinite;}
@keyframes tblink{0%,100%{opacity:1}50%{opacity:.15}}
.ticker-items{display:flex;flex-wrap:wrap;flex:1}
.t-item{display:flex;align-items:center;gap:14px;padding:14px 24px;border-right:1px solid rgba(255,255,255,.06);}
.t-metal{font-size:10px;font-weight:700;letter-spacing:1.5px;color:var(--brand-mid);text-transform:uppercase}
.t-val{font-size:16px;font-weight:900;color:#fff}
.t-per{font-size:10px;color:rgba(255,255,255,.35);margin-left:-8px}
.no-rates{padding:14px 20px;font-size:13px;color:rgba(255,255,255,.4)}

/* ══ PERIOD BAR ══ */
.pbar{background:var(--card);border-radius:var(--r);padding:16px 20px;box-shadow:var(--shadow);margin-bottom:20px;border:1px solid var(--border)}
.ppills{display:flex;flex-wrap:wrap;gap:6px}
.pp{padding:6px 15px;border-radius:30px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid var(--border);background:var(--bg);color:var(--muted);transition:all .15s;white-space:nowrap}
.pp:hover{background:var(--brand-light);border-color:var(--brand-mid);color:var(--brand-dark)}
.pp.active{background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 4px 14px rgba(144,92,193,.32)}
.pinfo{font-size:12px;color:var(--muted);margin-top:10px;display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.pinfo strong{color:var(--brand)}
.crow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px}
.dinput{font-size:13px;border-radius:9px;border:1.5px solid var(--border);padding:6px 11px;background:var(--bg);color:var(--text);max-width:155px}
.dinput:focus{border-color:var(--brand);outline:none;box-shadow:0 0 0 3px rgba(144,92,193,.12)}
.btn-ap{background:var(--brand);color:#fff;border:none;border-radius:9px;padding:7px 18px;font-size:13px;font-weight:600;cursor:pointer}
.btn-ap:hover{background:var(--brand-dark)}

/* ══ REVENUE SPLIT KPI (replaces old 4-card grid) ══ */
.rev-split-card{background:linear-gradient(135deg,#1e1b2e 0%,#2d1f4e 100%);border-radius:var(--r);padding:24px;box-shadow:var(--shadow-lg);border:1px solid rgba(144,92,193,.28);margin-bottom:20px;color:#fff;}
.rev-split-title{font-size:10px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase;color:var(--brand-mid);margin-bottom:16px;display:flex;align-items:center;gap:8px;}
.rev-split-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border:1px solid rgba(255,255,255,.1);border-radius:10px;overflow:hidden;}
@media(max-width:700px){.rev-split-grid{grid-template-columns:1fr;}}
.rev-col{padding:20px 22px;position:relative;}
.rev-col + .rev-col{border-left:1px solid rgba(255,255,255,.08);}
@media(max-width:700px){.rev-col + .rev-col{border-left:none;border-top:1px solid rgba(255,255,255,.08);}}
.rev-col-label{font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;margin-bottom:6px;}
.rev-col-val{font-size:28px;font-weight:900;line-height:1;margin-bottom:6px;}
.rev-col-sub{font-size:11px;opacity:.55;}
.rev-col-pill{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;margin-top:6px;}
/* billed col */
.rc-billed .rev-col-label{color:rgba(196,160,232,.7)}
.rc-billed .rev-col-val{color:#e9daf5}
/* received col */
.rc-received{background:rgba(16,185,129,.06);}
.rc-received .rev-col-label{color:rgba(52,211,153,.7)}
.rc-received .rev-col-val{color:#34d399}
/* credit col */
.rc-credit{background:rgba(239,68,68,.05);}
.rc-credit .rev-col-label{color:rgba(252,165,165,.7)}
.rc-credit .rev-col-val{color:#fca5a5}
.rev-equation{display:flex;align-items:center;gap:8px;margin-top:14px;flex-wrap:wrap;padding-top:14px;border-top:1px solid rgba(255,255,255,.08);}
.rev-eq-item{font-size:12px;color:rgba(255,255,255,.5)}
.rev-eq-item strong{color:#fff;font-size:13px}
.rev-eq-op{font-size:18px;opacity:.3}

/* ══ KPI SMALL GRID (3 cards: sales count, weight, customers) ══ */
.kgrid3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
@media(max-width:900px){.kgrid3{grid-template-columns:repeat(2,1fr)}}
@media(max-width:560px){.kgrid3{grid-template-columns:1fr}}
.kpi{border-radius:var(--r);padding:20px;box-shadow:var(--shadow);border:1px solid transparent;transition:transform .18s,box-shadow .18s;position:relative;overflow:hidden}
.kpi:hover{transform:translateY(-3px);box-shadow:var(--shadow-lg)}
.kpi::after{content:'';position:absolute;top:-25px;right:-25px;width:90px;height:90px;border-radius:50%;opacity:.1}
.kg{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a}.kg::after{background:var(--gold)}
.kgr{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0}.kgr::after{background:var(--green)}
.kb{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe}.kb::after{background:var(--blue)}
.kico{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:18px;margin-bottom:12px}
.kg .kico{background:rgba(245,158,11,.15);color:#d97706}
.kgr .kico{background:rgba(16,185,129,.15);color:#059669}
.kb .kico{background:rgba(59,130,246,.15);color:#2563eb}
.klbl{font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--muted);margin-bottom:4px}
.kval{font-size:26px;font-weight:900;color:var(--text);line-height:1.1;margin-bottom:5px}
.ksub{font-size:12px;color:var(--muted)}
.gtag{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:700;padding:2px 8px;border-radius:20px}
.gup{background:#d1fae5;color:#065f46}.gdn{background:#fee2e2;color:#991b1b}

/* ══ PAYMENT BREAKDOWN (4 cards) ══ */
.pgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
@media(max-width:900px){.pgrid{grid-template-columns:repeat(2,1fr)}}
.pcard{background:var(--card);border-radius:var(--r);padding:18px;box-shadow:var(--shadow);border:1px solid var(--border);border-top:4px solid transparent;transition:transform .18s}
.pcard:hover{transform:translateY(-2px)}
.pca{border-top-color:var(--green)}.pcc{border-top-color:var(--blue)}
.pcg{border-top-color:var(--brand)}.pcr{border-top-color:#f87171}
.phead{display:flex;justify-content:space-between;align-items:center;margin-bottom:9px}
.pemoji{font-size:22px}
.ppct{font-size:11px;font-weight:800;padding:3px 8px;border-radius:20px;color:#fff}
.pca .ppct{background:var(--green)}.pcc .ppct{background:var(--blue)}
.pcg .ppct{background:var(--brand)}.pcr .ppct{background:#f87171}
.plbl{font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--muted);margin-bottom:3px}
.pamt{font-size:20px;font-weight:800;color:var(--text);margin-bottom:4px}
.psub{font-size:11px;color:var(--muted);margin-bottom:8px}
.ptrack{height:5px;background:#f1f5f9;border-radius:4px;overflow:hidden}
.pfill{height:5px;border-radius:4px;transition:width .9s ease}
.pca .pfill{background:var(--green)}.pcc .pfill{background:var(--blue)}
.pcg .pfill{background:var(--brand)}.pcr .pfill{background:#f87171}

/* ══ METAL CARDS ══ */
.mgrid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px}
@media(max-width:680px){.mgrid{grid-template-columns:1fr}}
.mcard{border-radius:var(--r);padding:26px;box-shadow:var(--shadow-lg);position:relative;overflow:hidden}
.mgold{background:linear-gradient(135deg,#1a1608 0%,#2a1e08 50%,#1e1b2e 100%);border:1px solid rgba(245,158,11,.3)}
.msilver{background:linear-gradient(135deg,#0f1620 0%,#192030 50%,#1e1b2e 100%);border:1px solid rgba(148,163,184,.25)}
.mcard::before{content:'';position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;opacity:.05}
.mgold::before{background:radial-gradient(circle,#f59e0b,transparent)}
.msilver::before{background:radial-gradient(circle,#94a3b8,transparent)}
.mhead{display:flex;justify-content:space-between;align-items:center;margin-bottom:4px}
.mbadge{padding:5px 14px;border-radius:30px;font-size:10px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase}
.mgold .mbadge{background:rgba(245,158,11,.18);color:#fbbf24;border:1px solid rgba(245,158,11,.3)}
.msilver .mbadge{background:rgba(148,163,184,.18);color:#cbd5e1;border:1px solid rgba(148,163,184,.3)}
.mstats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.ms{background:rgba(255,255,255,.04);border-radius:8px;padding:10px 8px;text-align:center;border:1px solid rgba(255,255,255,.05)}
.ms-val{font-size:14px;font-weight:800;margin-bottom:2px}
.ms-lbl{font-size:9px;font-weight:700;letter-spacing:.8px;text-transform:uppercase}

/* ══ INFO CARDS ══ */
.info-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px}
@media(max-width:1200px){.info-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:800px){.info-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:500px){.info-grid{grid-template-columns:1fr}}
.info-card{background:var(--card);border-radius:var(--r);padding:20px;box-shadow:var(--shadow);border:1px solid var(--border);position:relative;overflow:hidden;transition:transform .18s}
.info-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-lg)}
.info-card-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.info-card-ico{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:18px}
.info-card-badge{font-size:10px;font-weight:700;padding:3px 9px;border-radius:20px}
.info-card-title{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--muted);margin-bottom:5px}
.info-card-val{font-size:24px;font-weight:900;color:var(--text);line-height:1.1;margin-bottom:4px}
.info-card-sub{font-size:11px;color:var(--muted);margin-bottom:12px}
.info-card-rows{border-top:1px solid var(--border);padding-top:10px;display:flex;flex-direction:column;gap:5px}
.info-row{display:flex;justify-content:space-between;font-size:12px}
.info-row-lbl{color:var(--muted)}.info-row-val{font-weight:700;color:var(--text)}
.ic-scheme .info-card-ico{background:rgba(139,92,246,.12);color:#7c3aed}.ic-scheme .info-card-badge{background:#ede9fe;color:#6d28d9}
.ic-advance .info-card-ico{background:rgba(249,115,22,.12);color:#c2410c}.ic-advance .info-card-badge{background:#fff7ed;color:#c2410c}
.ic-credit .info-card-ico{background:rgba(239,68,68,.12);color:#dc2626}.ic-credit .info-card-badge{background:#fee2e2;color:#991b1b}
.ic-oldjew .info-card-ico{background:rgba(245,158,11,.12);color:#d97706}.ic-oldjew .info-card-badge{background:#fef3c7;color:#92400e}
.ic-cust .info-card-ico{background:rgba(59,130,246,.12);color:#2563eb}.ic-cust .info-card-badge{background:#dbeafe;color:#1e40af}

/* ══ ALERTS ══ */
.overdue-strip{background:linear-gradient(135deg,#fff7ed,#ffedd5);border:1px solid #fed7aa;border-radius:var(--r);padding:12px 18px;margin-bottom:20px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.overdue-strip-ico{width:36px;height:36px;border-radius:9px;background:#fed7aa;display:flex;align-items:center;justify-content:center;color:#c2410c;font-size:15px;flex-shrink:0}
.overdue-strip-txt{font-size:13px;font-weight:700;color:#c2410c}
.overdue-strip-sub{font-size:11px;color:#ea580c}

/* ══ BAR CHART ══ */
.dcard{background:var(--card);border-radius:var(--r);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden;margin-bottom:20px}
.dhead{display:flex;justify-content:space-between;align-items:center;padding:15px 20px;border-bottom:1px solid var(--border)}
.dtitle{display:flex;align-items:center;gap:9px;font-size:14px;font-weight:700;color:var(--text)}
.dico{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px}
.di-p{background:var(--brand-light);color:var(--brand)}.di-g{background:#fef3c7;color:#d97706}
.di-gr{background:#d1fae5;color:#059669}.di-b{background:#dbeafe;color:#2563eb}
.cfpills{display:flex;gap:5px}
.cfp{padding:4px 12px;border-radius:20px;font-size:11px;font-weight:600;cursor:pointer;border:1.5px solid var(--border);background:var(--bg);color:var(--muted);transition:all .15s}
.cfp:hover{border-color:var(--brand-mid);color:var(--brand)}
.cfp.active{background:var(--brand);border-color:var(--brand);color:#fff}

/* ══ RETURN BANNER ══ */
.ret-banner{background:linear-gradient(135deg,#fff1f2,#ffe4e6);border:1px solid #fecdd3;border-radius:var(--r);padding:14px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.ret-banner-left{display:flex;align-items:center;gap:12px}
.ret-ico{width:38px;height:38px;border-radius:10px;background:#fee2e2;display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:16px}
.ret-title{font-size:13px;font-weight:700;color:#991b1b}
.ret-sub{font-size:11px;color:#f87171}
.ret-right{display:flex;gap:20px}
.ret-stat{text-align:center}
.ret-stat-val{font-size:18px;font-weight:900;color:#dc2626}
.ret-stat-lbl{font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:#f87171}

/* Table */
.rt td,.rt th{padding:10px 15px;font-size:13px;vertical-align:middle;border-color:var(--border)}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--muted)}
.pbg{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600}
.pb-cash{background:#d1fae5;color:#065f46}.pb-card{background:#dbeafe;color:#1e40af}
.pb-gpay{background:var(--brand-light);color:var(--brand-dark)}.pb-credit{background:#fee2e2;color:#991b1b}
.pb-multiple{background:#fef3c7;color:#92400e}
.qgrid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;padding:16px 20px}
.qbox{border-radius:10px;padding:13px;text-align:center;border:2px solid}
.qnum{font-size:26px;font-weight:900;line-height:1;margin-bottom:2px}
.qlbl{font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--muted)}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Dashboard</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Dashboard</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ══ LIVE RATE TICKER ══ --}}
<div class="ticker">
    <div class="ticker-badge"><div class="tblink"></div>LIVE&nbsp;RATES</div>
    <div class="ticker-items">
        @forelse($dailyRates as $rate)
        <div class="t-item">
            <span class="t-metal">
                @if(strtolower($rate->metal)==='gold')🪙
                @elseif(strtolower($rate->metal)==='silver')🔘
                @else⬡@endif
                {{ strtoupper($rate->metal) }}@if($rate->purity) · {{ $rate->purity }}@endif
            </span>
            <span class="t-val">₹{{ number_format($rate->rate,0) }}</span>
            <span class="t-per">/{{ $rate->rate_per }}</span>
        </div>
        @empty
        <div class="no-rates">No daily rates configured</div>
        @endforelse
    </div>
</div>

{{-- ══ PERIOD FILTER ══ --}}
<div class="pbar">
    <div class="ppills">
        @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week',
                  'last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month',
                  'this_year'=>'This Year','last_year'=>'Last Year','custom'=>'📅 Custom'] as $k=>$l)
        <button class="pp {{ $period===$k?'active':'' }}" onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
        @endforeach
    </div>
    <div id="crow" class="{{ $period==='custom'?'':'d-none' }} crow">
        <input type="date" id="cFrom" class="dinput" value="{{ $dateFrom??$from }}">
        <span style="color:var(--muted)">→</span>
        <input type="date" id="cTo" class="dinput" value="{{ $dateTo??$to }}">
        <button class="btn-ap" onclick="applyCustom()">Apply</button>
    </div>
    <div class="pinfo">
        <i class="feather-calendar" style="color:var(--brand)"></i>
        <strong>{{ \Carbon\Carbon::parse($from)->format('d M Y') }}</strong>
        @if($from!==$to)<span>→</span><strong>{{ \Carbon\Carbon::parse($to)->format('d M Y') }}</strong>@endif
        <span>·</span>
        <span><strong style="color:var(--brand)">{{ $totalSales }}</strong> sales</span>
        <span>·</span>
        <span>Billed <strong style="color:var(--brand)">₹{{ number_format($grossBilledRevenue,0) }}</strong></span>
        <span>·</span>
        <span>Received <strong style="color:#10b981">₹{{ number_format($totalActuallyReceived,0) }}</strong></span>
        @if($totalCreditBalance > 0)
        <span>·</span>
        <span style="color:#dc2626;font-weight:600">📋 ₹{{ number_format($totalCreditBalance,0) }} credit pending</span>
        @endif
        @if($totalReturnCount > 0)
        <span>·</span>
        <span style="color:#dc2626;font-weight:600">↩ {{ $totalReturnCount }} return{{ $totalReturnCount>1?'s':'' }} (−₹{{ number_format($totalReturnAmount,0) }})</span>
        @endif
    </div>
</div>

{{-- ══ RETURNS BANNER ══ --}}
{{-- @if($totalReturnCount > 0)
<div class="ret-banner">
    <div class="ret-banner-left">
        <div class="ret-ico"><i class="feather-rotate-ccw"></i></div>
        <div>
            <div class="ret-title">⚠️ Returns Processed This Period</div>
            <div class="ret-sub">Net revenue figures below already exclude return amounts</div>
        </div>
    </div>
    <div class="ret-right">
        <div class="ret-stat"><div class="ret-stat-val">{{ $totalReturnCount }}</div><div class="ret-stat-lbl">Returns</div></div>
        <div class="ret-stat"><div class="ret-stat-val">₹{{ number_format($totalReturnAmount,0) }}</div><div class="ret-stat-lbl">Refunded</div></div>
        <div class="ret-stat"><div class="ret-stat-val">₹{{ number_format($grossBilledRevenue,0) }}</div><div class="ret-stat-lbl">Gross Sales</div></div>
        <div style="align-self:center">
            <a href="{{ route('sale-returns.index') }}" style="font-size:12px;font-weight:700;color:#dc2626;text-decoration:none;padding:6px 14px;border:1.5px solid #fca5a5;border-radius:20px;background:#fff1f2;white-space:nowrap">View Returns →</a>
        </div>
    </div>
</div>
@endif --}}

{{-- ══ ALERTS ══ --}}
@if($schemeOverdueCount > 0)
<div class="overdue-strip">
    <div class="overdue-strip-ico"><i class="feather-alert-triangle"></i></div>
    <div class="flex-grow-1">
        <div class="overdue-strip-txt">⚠️ {{ $schemeOverdueCount }} Customer Scheme{{ $schemeOverdueCount>1?'s':'' }} Overdue</div>
        <div class="overdue-strip-sub">Active enrollments have missed their next payment due date</div>
    </div>
    <a href="{{ route('reports.customer-schemes') }}" style="font-size:12px;font-weight:700;color:#c2410c;text-decoration:none;padding:6px 14px;border:1.5px solid #fed7aa;border-radius:20px;background:#fff7ed;white-space:nowrap">View Schemes →</a>
</div>
@endif

@if($creditOverdueCount > 0)
<div class="overdue-strip" style="background:linear-gradient(135deg,#fff1f2,#ffe4e6);border-color:#fecdd3;">
    <div class="overdue-strip-ico" style="background:#fee2e2;color:#dc2626;"><i class="feather-alert-circle"></i></div>
    <div class="flex-grow-1">
        <div class="overdue-strip-txt" style="color:#dc2626;">⚠️ {{ $creditOverdueCount }} Credit Bill{{ $creditOverdueCount>1?'s':'' }} Overdue — ₹{{ number_format($creditOverdueTotal,0) }} pending</div>
        <div class="overdue-strip-sub" style="color:#ef4444;">Customers have not paid beyond their due date — immediate collection recommended</div>
    </div>
    <a href="{{ route('sales.index') }}" style="font-size:12px;font-weight:700;color:#dc2626;text-decoration:none;padding:6px 14px;border:1.5px solid #fca5a5;border-radius:20px;background:#fff1f2;white-space:nowrap">View Credits →</a>
</div>
@endif

{{-- ══ REVENUE SPLIT CARD (replaces 4 KPI cards) ══ --}}
<div class="rev-split-card">
    <div class="rev-split-title">
        <i class="feather-trending-up"></i>
        Revenue Summary — {{ \Carbon\Carbon::parse($from)->format('d M') }}
        @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @else {{ \Carbon\Carbon::parse($from)->format('Y') }} @endif
        <span style="font-size:9px;background:rgba(144,92,193,.25);color:var(--brand-mid);padding:2px 8px;border-radius:10px;margin-left:4px;">
            {{ $totalSales }} SALE{{ $totalSales != 1 ? 'S' : '' }}
        </span>
        @if($revenueGrowth !== null)
        <span class="gtag {{ $revenueGrowth >= 0 ? 'gup' : 'gdn' }}" style="margin-left:auto;">
            {{ $revenueGrowth >= 0 ? '▲' : '▼' }} {{ abs($revenueGrowth) }}% vs prev period
        </span>
        @endif
    </div>

    <div class="rev-split-grid">
        {{-- Col 1: Total Billed --}}
        <div class="rev-col rc-billed">
            <div class="rev-col-label">Total Billed to Customers</div>
            <div class="rev-col-val">₹{{ number_format($totalRevenue, 0) }}</div>
            <div class="rev-col-sub">
                {{ $totalSales }} sales · {{ $totalItemsSold }} items
                @if($totalReturnCount > 0)
                <span style="display:block;margin-top:3px;color:#fca5a5;">↩ −₹{{ number_format($totalReturnAmount,0) }} returned</span>
                @endif
                @if($oldJewelleryExchValue > 0)
                <span style="display:block;margin-top:3px;color:#fbbf24;">♻ −₹{{ number_format($oldJewelleryExchValue,0) }} OJ exchange</span>
                @endif
            </div>
        </div>

        {{-- Col 2: Actually Received --}}
        <div class="rev-col rc-received">
            <div class="rev-col-label">💰 Cash Actually Received</div>
            <div class="rev-col-val">₹{{ number_format($totalActuallyReceived, 0) }}</div>
            <div class="rev-col-sub" style="display:flex;flex-direction:column;gap:3px;margin-top:6px;">
                <span>💵 Cash: <strong style="color:#34d399">₹{{ number_format($totalCash,0) }}</strong></span>
                <span>💳 Card: <strong style="color:#34d399">₹{{ number_format($totalCard,0) }}</strong></span>
                <span>📱 GPay: <strong style="color:#34d399">₹{{ number_format($totalGpay,0) }}</strong></span>
                @if($creditCollectedThisPeriod > 0)
                <span style="border-top:1px solid rgba(52,211,153,.2);padding-top:3px;margin-top:2px;">
                    🔄 Credit collected: <strong style="color:#34d399">₹{{ number_format($creditCollectedThisPeriod,0) }}</strong>
                </span>
                @endif
            </div>
        </div>

        {{-- Col 3: Credit Pending --}}
        <div class="rev-col rc-credit">
            <div class="rev-col-label">📋 Credit Pending (Not Collected)</div>
            <div class="rev-col-val">₹{{ number_format($totalCreditBalance, 0) }}</div>
            <div class="rev-col-sub" style="display:flex;flex-direction:column;gap:3px;margin-top:6px;">
                <span>From {{ $creditNewThisPeriod }} credit bill{{ $creditNewThisPeriod != 1 ? 's' : '' }} this period</span>
                @if($creditOverdueTotal > 0)
                <span style="color:#fca5a5;font-weight:700;">⚠ ₹{{ number_format($creditOverdueTotal,0) }} overdue (all time)</span>
                @endif
                @if($totalCreditBalance > 0)
                <span style="margin-top:3px;">
                    <span style="background:rgba(252,165,165,.15);border:1px solid rgba(252,165,165,.3);border-radius:6px;padding:2px 7px;font-size:10px;font-weight:700;">
                        {{ round(($totalCreditBalance / max($totalRevenue,1)) * 100, 1) }}% of billed not collected
                    </span>
                </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Equation row --}}
    <div class="rev-equation">
        <div class="rev-eq-item">Billed <strong>₹{{ number_format($totalRevenue,0) }}</strong></div>
        <div class="rev-eq-op">=</div>
        <div class="rev-eq-item">Received <strong style="color:#34d399">₹{{ number_format($totalActuallyReceived,0) }}</strong></div>
        <div class="rev-eq-op">+</div>
        <div class="rev-eq-item">Credit Pending <strong style="color:#fca5a5">₹{{ number_format($totalCreditBalance,0) }}</strong></div>
        @if($totalReturnCount > 0)
        <div class="rev-eq-op">+</div>
        <div class="rev-eq-item">Refunded <strong style="color:#f87171">₹{{ number_format($totalReturnAmount,0) }}</strong></div>
        @endif
    </div>
</div>

{{-- ══ 3 KPI CARDS: Sales Count, Weight, Customers ══ --}}
<div class="kgrid3">
    <div class="kpi kg">
        <div class="kico"><i class="feather-shopping-bag"></i></div>
        <div class="klbl">Total Sales</div>
        <div class="kval">{{ number_format($totalSales) }}</div>
        <div class="ksub">{{ $totalItemsSold }} items · Avg ₹{{ number_format($avgOrderValue,0) }}</div>
    </div>
    <div class="kpi kgr">
        <div class="kico"><i class="feather-disc"></i></div>
        <div class="klbl">Weight Sold</div>
        <div class="kval">{{ number_format($totalGrossWeight,2) }}<span style="font-size:14px;font-weight:600"> g</span></div>
        <div class="ksub">Net: {{ number_format($totalNetWeight,2) }} g</div>
    </div>
    <div class="kpi kb">
        <div class="kico"><i class="feather-users"></i></div>
        <div class="klbl">Customers</div>
        <div class="kval">{{ number_format($totalCustomers) }}</div>
        <div class="ksub">+{{ $newCustomers }} new · {{ $returningCustomers }} returning</div>
    </div>
</div>

{{-- ══ PAYMENT BREAKDOWN ══ --}}
<div class="pgrid">
    <div class="pcard pca">
        <div class="phead"><span class="pemoji">💵</span><span class="ppct">{{ $paymentSplit['cash'] }}%</span></div>
        <div class="plbl">Cash</div>
        <div class="pamt">₹{{ number_format($totalCash,2) }}</div>
        <div class="psub">
            At sale: ₹{{ number_format($cashAtSale,0) }}
            @if($cashFromCreditCollections > 0) · Credit collected: ₹{{ number_format($cashFromCreditCollections,0) }} @endif
        </div>
        <div class="ptrack"><div class="pfill" style="width:{{ $paymentSplit['cash'] }}%"></div></div>
    </div>
    <div class="pcard pcc">
        <div class="phead"><span class="pemoji">💳</span><span class="ppct">{{ $paymentSplit['card'] }}%</span></div>
        <div class="plbl">Card / Swipe</div>
        <div class="pamt">₹{{ number_format($totalCard,2) }}</div>
        <div class="psub">
            At sale: ₹{{ number_format($cardAtSale,0) }}
            @if($cardFromCreditCollections > 0) · Credit collected: ₹{{ number_format($cardFromCreditCollections,0) }} @endif
        </div>
        <div class="ptrack"><div class="pfill" style="width:{{ $paymentSplit['card'] }}%"></div></div>
    </div>
    <div class="pcard pcg">
        <div class="phead"><span class="pemoji">📱</span><span class="ppct">{{ $paymentSplit['gpay'] }}%</span></div>
        <div class="plbl">GPay / UPI</div>
        <div class="pamt">₹{{ number_format($totalGpay,2) }}</div>
        <div class="psub">
            At sale: ₹{{ number_format($gpayAtSale,0) }}
            @if($gpayFromCreditCollections > 0) · Credit collected: ₹{{ number_format($gpayFromCreditCollections,0) }} @endif
        </div>
        <div class="ptrack"><div class="pfill" style="width:{{ $paymentSplit['gpay'] }}%"></div></div>
    </div>
    <div class="pcard pcr">
        <div class="phead"><span class="pemoji">📋</span><span class="ppct">{{ $paymentSplit['credit'] }}%</span></div>
        <div class="plbl">Credit (Pending)</div>
        <div class="pamt">₹{{ number_format($totalCredit,2) }}</div>
        <div class="psub">
            Balance owed · {{ $creditOpenCount + $creditPartialCount }} open bill{{ ($creditOpenCount + $creditPartialCount) != 1 ? 's' : '' }}
            @if($creditOverdueCount > 0)<span style="color:#ef4444"> · {{ $creditOverdueCount }} overdue</span>@endif
        </div>
        <div class="ptrack"><div class="pfill" style="width:{{ $paymentSplit['credit'] }}%"></div></div>
    </div>
</div>

{{-- ══ GOLD & SILVER CARDS ══ --}}
@php
    $goldD   = $metalBreakdown->first(fn($m)=>strtolower($m->metal_type)==='gold');
    $silverD = $metalBreakdown->first(fn($m)=>strtolower($m->metal_type)==='silver');
@endphp
<div class="mgrid">

    {{-- ── GOLD ── --}}
    <div class="mcard mgold">
        <div class="mhead">
            <span class="mbadge">🪙 Gold Sales</span>
            <span style="font-size:24px;opacity:.4">◈</span>
        </div>

       
        <div style="font-size:9px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:rgba(251,191,36,.5);margin-top:14px;margin-bottom:5px;">
            NET GOLD REVENUE
        </div>
        <div style="font-size:34px;font-weight:900;line-height:1;color:#fbbf24;margin-bottom:12px;">
            ₹{{ number_format($goldNetCash, 0) }}
        </div>

        {{-- Breakdown: item total → deductions → net --}}
        @if($oldJewGoldExch > 0 || $goldNetCash < $goldBilledRev)
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;
                    padding:9px 12px;border-radius:8px;
                    background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.12);font-size:11px;">
            <span style="color:rgba(251,191,36,.6);">Items Total</span>
            <span style="color:rgba(251,191,36,.9);font-weight:700;">₹{{ number_format($goldBilledRev,0) }}</span>
            @if($oldJewGoldExch > 0)
            <span style="color:rgba(251,191,36,.3);">−</span>
            <span style="background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.2);
                         border-radius:5px;padding:2px 7px;font-size:10px;font-weight:700;">
                ♻ OJ ₹{{ number_format($oldJewGoldExch,0) }}
            </span>
            @endif
            @php $goldOtherDeduct = $goldBilledRev - $goldNetCash - $oldJewGoldExch; @endphp
            @if($goldOtherDeduct > 1)
            <span style="color:rgba(251,191,36,.3);">−</span>
            <span style="background:rgba(139,92,246,.15);color:#c4b5fd;border:1px solid rgba(139,92,246,.2);
                         border-radius:5px;padding:2px 7px;font-size:10px;font-weight:700;">
                Adv/Sch ₹{{ number_format($goldOtherDeduct,0) }}
            </span>
            @endif
        </div>
        @else
        <div style="margin-bottom:14px;"></div>
        @endif

        <div class="mstats">
            <div class="ms"><div class="ms-val" style="color:#fbbf24">{{ $goldD?->pieces??0 }}</div><div class="ms-lbl" style="color:rgba(251,191,36,.4)">Pieces</div></div>
            <div class="ms"><div class="ms-val" style="color:#fbbf24">{{ number_format($goldD?->gross_wt??0,2) }}g</div><div class="ms-lbl" style="color:rgba(251,191,36,.4)">Gross Wt</div></div>
            <div class="ms"><div class="ms-val" style="color:#fbbf24">{{ number_format($goldD?->net_wt??0,2) }}g</div><div class="ms-lbl" style="color:rgba(251,191,36,.4)">Net Wt</div></div>
        </div>
    </div>

    {{-- ── SILVER ── --}}
    <div class="mcard msilver">
        <div class="mhead">
            <span class="mbadge">🔘 Silver Sales</span>
            <span style="font-size:24px;opacity:.4">◯</span>
        </div>

        <div style="font-size:9px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:rgba(226,232,240,.35);margin-top:14px;margin-bottom:5px;">
            NET SILVER REVENUE
        </div>
        <div style="font-size:34px;font-weight:900;line-height:1;color:#e2e8f0;margin-bottom:12px;">
            ₹{{ number_format($silverNetCash, 0) }}
        </div>

        @if($oldJewSilverExch > 0 || $silverNetCash < $silverBilledRev)
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;
                    padding:9px 12px;border-radius:8px;
                    background:rgba(148,163,184,.06);border:1px solid rgba(148,163,184,.12);font-size:11px;">
            <span style="color:rgba(226,232,240,.5);">Items Total</span>
            <span style="color:rgba(226,232,240,.85);font-weight:700;">₹{{ number_format($silverBilledRev,0) }}</span>
            @if($oldJewSilverExch > 0)
            <span style="color:rgba(226,232,240,.25);">−</span>
            <span style="background:rgba(148,163,184,.15);color:#cbd5e1;border:1px solid rgba(148,163,184,.2);
                         border-radius:5px;padding:2px 7px;font-size:10px;font-weight:700;">
                ♻ OJ ₹{{ number_format($oldJewSilverExch,0) }}
            </span>
            @endif
            @php $silverOtherDeduct = $silverBilledRev - $silverNetCash - $oldJewSilverExch; @endphp
            @if($silverOtherDeduct > 1)
            <span style="color:rgba(226,232,240,.25);">−</span>
            <span style="background:rgba(139,92,246,.15);color:#c4b5fd;border:1px solid rgba(139,92,246,.2);
                         border-radius:5px;padding:2px 7px;font-size:10px;font-weight:700;">
                Adv/Sch ₹{{ number_format($silverOtherDeduct,0) }}
            </span>
            @endif
        </div>
        @else
        <div style="margin-bottom:14px;"></div>
        @endif

        <div class="mstats">
            <div class="ms"><div class="ms-val" style="color:#e2e8f0">{{ $silverD?->pieces??0 }}</div><div class="ms-lbl" style="color:rgba(226,232,240,.35)">Pieces</div></div>
            <div class="ms"><div class="ms-val" style="color:#e2e8f0">{{ number_format($silverD?->gross_wt??0,2) }}g</div><div class="ms-lbl" style="color:rgba(226,232,240,.35)">Gross Wt</div></div>
            <div class="ms"><div class="ms-val" style="color:#e2e8f0">{{ number_format($silverD?->net_wt??0,2) }}g</div><div class="ms-lbl" style="color:rgba(226,232,240,.35)">Net Wt</div></div>
        </div>
    </div>

</div>

{{-- ══ INFO CARDS ══ --}}
<div class="info-grid">
    <div class="info-card ic-scheme">
        <div class="info-card-top">
            <div class="info-card-ico"><i class="feather-award"></i></div>
            @if($schemeOverdueCount > 0)
            <span class="info-card-badge" style="background:#fee2e2;color:#991b1b;">⚠️ {{ $schemeOverdueCount }} Overdue</span>
            @else
            <span class="info-card-badge">{{ $schemeActiveCount }} Active</span>
            @endif
        </div>
        <div class="info-card-title">Customer Schemes</div>
        <div class="info-card-val" style="color:#7c3aed;">₹{{ number_format($schemePaymentsThisPeriod,0) }}</div>
        <div class="info-card-sub">{{ $schemePaymentCountThisPeriod }} payments collected this period</div>
        <div class="info-card-rows">
            <div class="info-row"><span class="info-row-lbl">Active</span><span class="info-row-val" style="color:#7c3aed;">{{ $schemeActiveCount }}</span></div>
            <div class="info-row"><span class="info-row-lbl">New This Period</span><span class="info-row-val">{{ $schemeNewThisPeriod }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Completed</span><span class="info-row-val" style="color:#059669;">{{ $schemeCompletedCount }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Gold Accumulated</span><span class="info-row-val" style="color:#d97706;">{{ number_format($schemeTotalGoldGm,3) }}g</span></div>
        </div>
    </div>

    <div class="info-card ic-advance">
        <div class="info-card-top">
            <div class="info-card-ico"><i class="feather-package"></i></div>
            <span class="info-card-badge">{{ $advancePendingCount }} Pending</span>
        </div>
        <div class="info-card-title">Customer Advances</div>
        <div class="info-card-val" style="color:#c2410c;">₹{{ number_format($advanceReceivedThisPeriod,0) }}</div>
        <div class="info-card-sub">{{ $advancePaymentCountThisPeriod }} deposits received this period</div>
        <div class="info-card-rows">
            <div class="info-row"><span class="info-row-lbl">Outstanding Balance</span><span class="info-row-val" style="color:#c2410c;">₹{{ number_format($advanceOutstandingBalance,0) }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Pending Vouchers</span><span class="info-row-val">{{ $advancePendingCount }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Received This Period</span><span class="info-row-val" style="color:#059669;">₹{{ number_format($advanceReceivedThisPeriod,0) }}</span></div>
        </div>
    </div>

    <div class="info-card ic-credit">
        <div class="info-card-top">
            <div class="info-card-ico"><i class="feather-credit-card"></i></div>
            @if($creditOverdueCount > 0)
            <span class="info-card-badge">⚠️ {{ $creditOverdueCount }} Overdue</span>
            @else
            <span class="info-card-badge">{{ $creditOpenCount + $creditPartialCount }} Open</span>
            @endif
        </div>
        <div class="info-card-title">Credit Outstanding</div>
        <div class="info-card-val" style="color:#dc2626;">₹{{ number_format($creditOutstandingTotal,0) }}</div>
        <div class="info-card-sub">Total balance due from all customers</div>
        <div class="info-card-rows">
            @if($creditOverdueTotal > 0)
            <div class="info-row" style="background:#fff5f5;border-radius:6px;padding:4px 8px;margin:0 -4px;">
                <span class="info-row-lbl" style="color:#dc2626;font-weight:700;">⚠ Overdue</span>
                <span class="info-row-val" style="color:#dc2626;">₹{{ number_format($creditOverdueTotal,0) }}</span>
            </div>
            @endif
            <div class="info-row"><span class="info-row-lbl">New Bills This Period</span><span class="info-row-val">{{ $creditNewThisPeriod }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Collected This Period</span><span class="info-row-val" style="color:#059669;">₹{{ number_format($creditCollectedThisPeriod,0) }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Open / Partial</span><span class="info-row-val">{{ $creditOpenCount }} / {{ $creditPartialCount }}</span></div>
        </div>
    </div>

    <div class="info-card ic-oldjew">
        <div class="info-card-top">
            <div class="info-card-ico"><i class="feather-refresh-cw"></i></div>
            @if($oldJewelleryPendingMelt > 0)
            <span class="info-card-badge" style="background:#fef3c7;color:#d97706;">{{ $oldJewelleryPendingMelt }} To Melt</span>
            @else
            <span class="info-card-badge">{{ $oldJewelleryCount }} Items</span>
            @endif
        </div>
        <div class="info-card-title">Old Jewellery Received</div>
        <div class="info-card-val" style="color:#d97706;">₹{{ number_format($oldJewelleryExchValue,0) }}</div>
        <div class="info-card-sub">{{ $oldJewelleryCount }} items · {{ $oldJewelleryNetWt }}g net wt</div>
        <div class="info-card-rows">
            <div class="info-row"><span class="info-row-lbl">Exchange Value</span><span class="info-row-val" style="color:#d97706;">₹{{ number_format($oldJewelleryExchValue,2) }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Gross Weight</span><span class="info-row-val">{{ $oldJewelleryGrossWt }}g</span></div>
            <div class="info-row"><span class="info-row-lbl">Net Weight</span><span class="info-row-val">{{ $oldJewelleryNetWt }}g</span></div>
            @if($oldJewelleryPendingMelt > 0)
            <div class="info-row"><span class="info-row-lbl" style="color:#c2410c;">Pending Melt</span><span class="info-row-val" style="color:#c2410c;">{{ $oldJewelleryPendingMelt }} items</span></div>
            @endif
        </div>
    </div>

    <div class="info-card ic-cust">
        <div class="info-card-top">
            <div class="info-card-ico"><i class="feather-user-check"></i></div>
            <span class="info-card-badge">{{ $totalCustomers }} Total</span>
        </div>
        <div class="info-card-title">Customer Activity</div>
        <div class="info-card-val" style="color:#2563eb;">{{ $newCustomers + $returningCustomers }}</div>
        <div class="info-card-sub">Active customers this period</div>
        <div class="info-card-rows">
            <div class="info-row"><span class="info-row-lbl">New Customers</span><span class="info-row-val" style="color:#059669;">+{{ $newCustomers }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Returning</span><span class="info-row-val" style="color:#2563eb;">{{ $returningCustomers }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Walk-in Sales</span><span class="info-row-val">{{ $walkInSales }}</span></div>
            <div class="info-row"><span class="info-row-lbl">Total Registered</span><span class="info-row-val">{{ number_format($totalCustomers) }}</span></div>
        </div>
    </div>
</div>

{{-- ══ BAR CHART ══ --}}
<div class="dcard">
    <div class="dhead">
        <div class="dtitle">
            <div class="dico di-p"><i class="feather-bar-chart-2"></i></div>
            Sales Growth · Day Wise
        </div>
        <div class="cfpills">
            <button class="cfp active" onclick="swChart('revenue',this)">₹ Revenue</button>
            <button class="cfp" onclick="swChart('count',this)">Sales Count</button>
            <button class="cfp" onclick="swChart('cash',this)">Cash</button>
            <button class="cfp" onclick="swChart('card',this)">Card</button>
            <button class="cfp" onclick="swChart('gpay',this)">GPay</button>
        </div>
    </div>
    <div style="padding:20px 20px 16px;position:relative;height:320px;">
        <canvas id="barChart"></canvas>
    </div>
</div>

{{-- ══ RECENT SALES ══ --}}
<div class="dcard">
    <div class="dhead">
        <div class="dtitle"><div class="dico di-gr"><i class="feather-clock"></i></div>Recent Sales</div>
        <a href="{{ route('sales.index') }}" style="font-size:12px;color:var(--brand);text-decoration:none;font-weight:600">View all →</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Items</th><th>Payment</th><th class="text-end">Total</th><th class="text-end">Credit Due</th></tr>
            </thead>
            <tbody>
                @forelse($recentSales as $s)
                @php
                    $pm=['cash'=>['💵','pb-cash'],'card'=>['💳','pb-card'],'gpay'=>['📱','pb-gpay'],'credit'=>['📋','pb-credit'],'multiple'=>['🔀','pb-multiple']];
                    $p=$pm[$s->payment_type]??['💰','pb-cash'];
                    $sCredit=\App\Models\CustomerCredit::where('sales_transaction_id',$s->id)->whereIn('status',['open','partial','overdue'])->first();
                @endphp
                <tr>
                    <td><a href="{{ route('sales.show',$s) }}" style="font-weight:700;color:var(--brand)">{{ $s->invoice_no }}</a></td>
                    <td>{{ $s->customer?->name??'Walk-in' }}</td>
                    <td style="color:var(--muted)">{{ \Carbon\Carbon::parse($s->sale_date)->format('d M Y') }}</td>
                    <td style="text-align:center;font-weight:700">{{ $s->items->count() }}</td>
                    <td><span class="pbg {{ $p[1] }}">{{ $p[0] }} {{ ucfirst($s->payment_type) }}</span></td>
                    <td style="text-align:right;font-weight:800;color:var(--green)">₹{{ number_format($s->total_amount,2) }}</td>
                    <td style="text-align:right;">
                        @if($sCredit)
                        <span style="font-size:12px;font-weight:700;color:#dc2626;background:#fef2f2;padding:2px 8px;border-radius:10px;border:1px solid #fca5a5;">
                            📋 ₹{{ number_format($sCredit->balance_amount,0) }}@if($sCredit->status==='overdue') ⚠ @endif
                        </span>
                        @else
                        <span style="color:#94a3b8;font-size:12px;">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">No sales this period</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ══ QUOTATIONS ══ --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px;margin-top:20px">
    <div class="dcard" style="margin-bottom:0">
        <div class="dhead">
            <div class="dtitle"><div class="dico di-b"><i class="feather-file-text"></i></div>Quotations</div>
            <a href="{{ route('quotations.index') }}" style="font-size:12px;color:var(--brand);text-decoration:none;font-weight:600">View all →</a>
        </div>
        <div class="qgrid">
            <div class="qbox" style="border-color:#e2e8f0"><div class="qnum" style="color:var(--muted)">{{ $quotDraftCount }}</div><div class="qlbl">Draft</div></div>
            <div class="qbox" style="border-color:#bfdbfe"><div class="qnum" style="color:var(--blue)">{{ $quotSentCount }}</div><div class="qlbl">Sent</div></div>
            <div class="qbox" style="border-color:#a7f3d0"><div class="qnum" style="color:var(--green)">{{ $quotConvertedCount }}</div><div class="qlbl">Converted</div></div>
            <div class="qbox" style="border-color:var(--brand-mid)"><div class="qnum" style="color:var(--brand)">{{ $conversionRate }}%</div><div class="qlbl">Conv. Rate</div></div>
        </div>
        <div style="padding:0 20px 16px">
            <div style="background:var(--brand-light);border:1px solid var(--border);border-radius:10px;padding:14px;text-align:center">
                <div style="font-size:10px;color:var(--muted);font-weight:700;letter-spacing:.5px;text-transform:uppercase;margin-bottom:4px">Converted Value</div>
                <div style="font-size:24px;font-weight:900;color:var(--brand)">₹{{ number_format($quotConvertedValue,0) }}</div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
function setPeriod(p){if(p==='custom'){document.getElementById('crow').classList.remove('d-none');document.querySelectorAll('.pp').forEach(b=>b.classList.toggle('active',b.textContent.includes('Custom')));return;}window.location.href='{{ route("dashboard") }}?period='+p;}
function applyCustom(){var f=document.getElementById('cFrom').value,t=document.getElementById('cTo').value;if(!f||!t){alert('Select both dates');return;}window.location.href='{{ route("dashboard") }}?period=custom&date_from='+f+'&date_to='+t;}
const LABELS=@json($chartLabels),REV=@json($chartRevenue),CASH=@json($chartCash),CARD=@json($chartCard),GPAY=@json($chartGpay),CNT=@json($chartCount);
document.addEventListener('DOMContentLoaded',function(){
    const canvas=document.getElementById('barChart');if(!canvas)return;
    const ex=Chart.getChart(canvas);if(ex)ex.destroy();
    const ctx=canvas.getContext('2d');
    function makeGrad(hex,alpha){try{const g=ctx.createLinearGradient(0,0,0,400);g.addColorStop(0,hex);g.addColorStop(1,`rgba(${hexToRgb(hex)},${alpha})`);return g;}catch(e){return hex;}}
    function hexToRgb(hex){const r=parseInt(hex.slice(1,3),16),g=parseInt(hex.slice(3,5),16),b=parseInt(hex.slice(5,7),16);return `${r},${g},${b}`;}
    const SETS={
        revenue:[{label:'Net Revenue ₹',data:REV,backgroundColor:makeGrad('#905cc1',0.3),borderColor:'#905cc1',borderWidth:0,borderRadius:6,borderSkipped:false}],
        count:[{label:'Sales Count',data:CNT,backgroundColor:makeGrad('#f59e0b',0.3),borderColor:'#f59e0b',borderWidth:0,borderRadius:6,borderSkipped:false}],
        cash:[{label:'Cash ₹',data:CASH,backgroundColor:makeGrad('#10b981',0.3),borderColor:'#10b981',borderWidth:0,borderRadius:6,borderSkipped:false}],
        card:[{label:'Card ₹',data:CARD,backgroundColor:makeGrad('#3b82f6',0.3),borderColor:'#3b82f6',borderWidth:0,borderRadius:6,borderSkipped:false}],
        gpay:[{label:'GPay ₹',data:GPAY,backgroundColor:makeGrad('#905cc1',0.3),borderColor:'#905cc1',borderWidth:0,borderRadius:6,borderSkipped:false}],
    };
    window.BAR=new Chart(ctx,{type:'bar',data:{labels:LABELS,datasets:SETS.revenue},options:{responsive:true,maintainAspectRatio:false,animation:{duration:600},interaction:{mode:'index',intersect:false},plugins:{legend:{display:false},tooltip:{backgroundColor:'#1e1b2e',titleColor:'#e9daf5',bodyColor:'#c4a0e8',padding:13,cornerRadius:10,callbacks:{label:function(c){const v=c.parsed.y;if(c.dataset.label.includes('₹'))return ' '+c.dataset.label+': ₹'+v.toLocaleString('en-IN');return ' '+c.dataset.label+': '+v;}}}},scales:{x:{grid:{display:false},ticks:{font:{size:11,family:'Outfit'},color:'#7c6f9a',maxRotation:45,maxTicksLimit:20}},y:{beginAtZero:true,grid:{color:'rgba(144,92,193,.07)'},ticks:{font:{size:11,family:'Outfit'},color:'#7c6f9a',callback:function(v){if(v>=10000000)return '₹'+(v/10000000).toFixed(1)+'Cr';if(v>=100000)return '₹'+(v/100000).toFixed(1)+'L';if(v>=1000)return '₹'+(v/1000).toFixed(0)+'K';return v;}}}}}});
    window.CHART_SETS=SETS;
});
function swChart(type,btn){document.querySelectorAll('.cfp').forEach(b=>b.classList.remove('active'));btn.classList.add('active');if(window.BAR&&window.CHART_SETS){window.BAR.data.datasets=window.CHART_SETS[type];window.BAR.update('active');}}
</script>
@endpush