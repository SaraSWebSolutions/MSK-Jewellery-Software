{{-- resources/views/reports/day_report.blade.php --}}
@extends('layouts.app')
@section('title', 'Day Report — ' . $reportDate->format('d M Y'))

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{
    --P:#1e3a5f;--PD:#162d4a;--PL:#eff6ff;--PM:#93c5fd;
    --G:#10b981;--AM:#d97706;--R:#ef4444;--V:#7c3aed;
    --bg:#f0f4f8;--card:#fff;--txt:#0f172a;--sub:#475569;--bdr:#e2e8f0;
    --rad:14px;--sh:0 2px 20px rgba(30,58,95,.08);
}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

/* ── Day Header ── */
.day-head{
    background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 50%,#1e40af 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:20px;
    box-shadow:0 8px 32px rgba(30,58,95,.25);
    display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;
}
.day-head-left h2{font-size:26px;font-weight:900;color:#fff;margin:0 0 4px;}
.day-head-left p{font-size:13px;color:var(--PM);margin:0;}
.day-head-right{display:flex;align-items:center;gap:10px;}
.date-nav{display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);
    border-radius:10px;padding:6px 10px;}
.date-nav a{color:rgba(255,255,255,.7);text-decoration:none;font-size:18px;font-weight:700;
    width:32px;height:32px;display:flex;align-items:center;justify-content:center;
    border-radius:8px;transition:all .15s;}
.date-nav a:hover{background:rgba(255,255,255,.2);color:#fff;}
.date-inp{background:transparent;border:none;color:#fff;font-size:15px;font-weight:700;
    font-family:'Outfit',sans-serif;outline:none;cursor:pointer;
    width:140px;text-align:center;}
.date-inp::-webkit-calendar-picker-indicator{filter:invert(1);cursor:pointer;}
.btn-print{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.3);
    border-radius:9px;padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:all .15s;}
.btn-print:hover{background:rgba(255,255,255,.25);color:#fff;}
.today-badge{background:rgba(16,185,129,.2);border:1px solid rgba(16,185,129,.4);
    color:#6ee7b7;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;}

/* ── Today vs Yesterday ── */
.comp-bar{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);
    border-radius:10px;padding:12px 18px;margin-top:12px;display:flex;gap:20px;flex-wrap:wrap;}
.comp-item{text-align:center;}
.comp-lbl{font-size:10px;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.5px;}
.comp-val{font-size:16px;font-weight:800;color:#fff;}
.comp-chg{font-size:11px;font-weight:700;padding:2px 8px;border-radius:10px;}
.chg-up{background:rgba(16,185,129,.2);color:#6ee7b7;}
.chg-dn{background:rgba(239,68,68,.2);color:#fca5a5;}
.chg-eq{background:rgba(255,255,255,.1);color:rgba(255,255,255,.5);}

/* ── Section headers ── */
.sec-head{display:flex;align-items:center;gap:8px;margin-bottom:14px;}
.sec-head h3{font-size:14px;font-weight:700;color:var(--sub);text-transform:uppercase;
    letter-spacing:.6px;margin:0;}
.sec-head-line{flex:1;height:1px;background:var(--bdr);}

/* ── Stock cards ── */
.stock-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;}
@media(max-width:700px){.stock-grid{grid-template-columns:1fr;}}
.stock-card{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);
    border:1px solid var(--bdr);overflow:hidden;}
.stock-card-head{padding:14px 18px;border-bottom:1px solid var(--bdr);
    display:flex;align-items:center;justify-content:space-between;}
.stock-card-title{font-size:14px;font-weight:700;color:var(--txt);
    display:flex;align-items:center;gap:8px;}
.stock-card-body{display:grid;grid-template-columns:1fr 1fr;gap:0;}
.stock-col{padding:16px 18px;text-align:center;}
.stock-col:first-child{border-right:1px solid var(--bdr);}
.stock-col-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:var(--sub);margin-bottom:8px;}
.stock-wt{font-size:28px;font-weight:900;line-height:1;margin-bottom:3px;}
.stock-unit{font-size:12px;font-weight:600;opacity:.7;}
.stock-pcs{font-size:12px;color:var(--sub);margin-top:4px;}
.stock-val{font-size:11px;color:var(--sub);margin-top:2px;}
.open-color{color:#1e3a5f;}
.close-color{color:#059669;}
.diff-tag{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:700;
    padding:3px 8px;border-radius:10px;margin-top:6px;}
.diff-minus{background:#fee2e2;color:#dc2626;}
.diff-plus{background:#d1fae5;color:#059669;}
.diff-zero{background:#f1f5f9;color:#64748b;}

/* ── KPI cards (small) ── */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px;}
@media(max-width:900px){.kpi-grid{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--card);border-radius:var(--rad);padding:16px 18px;
    box-shadow:var(--sh);border:1px solid var(--bdr);position:relative;overflow:hidden;}
.kpi::after{content:'';position:absolute;right:-12px;top:-12px;
    width:60px;height:60px;border-radius:50%;opacity:.08;}
.kpi-bl::after{background:#2563eb;}
.kpi-gn::after{background:#10b981;}
.kpi-am::after{background:#d97706;}
.kpi-vl::after{background:#7c3aed;}
.kpi-ico{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;
    justify-content:center;font-size:14px;margin-bottom:10px;}
.kpi-bl .kpi-ico{background:#dbeafe;color:#2563eb;}
.kpi-gn .kpi-ico{background:#d1fae5;color:#059669;}
.kpi-am .kpi-ico{background:#fef3c7;color:#d97706;}
.kpi-vl .kpi-ico{background:#ede9fe;color:#7c3aed;}
.kpi-lbl{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--sub);margin-bottom:3px;}
.kpi-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.kpi-sub{font-size:11px;color:var(--sub);margin-top:3px;}

/* ── Payment bar ── */
.pay-row{display:flex;align-items:center;gap:10px;padding:10px 0;
    border-bottom:1px solid var(--bdr);}
.pay-row:last-child{border:none;}
.pay-emoji{font-size:18px;width:28px;text-align:center;flex-shrink:0;}
.pay-label{font-size:13px;font-weight:600;color:var(--txt);min-width:90px;}
.pay-bar-track{flex:1;height:8px;background:#f1f5f9;border-radius:6px;overflow:hidden;}
.pay-bar-fill{height:100%;border-radius:6px;transition:width .5s ease;}
.pay-pct{font-size:11px;color:var(--sub);min-width:36px;text-align:right;}
.pay-amt{font-size:14px;font-weight:800;min-width:90px;text-align:right;}

/* ── Movement table ── */
.mv-table{width:100%;border-collapse:separate;border-spacing:0;}
.mv-table th{background:#f8fafc;font-size:10px;font-weight:700;text-transform:uppercase;
    letter-spacing:.5px;color:var(--sub);padding:10px 14px;border-bottom:1px solid var(--bdr);}
.mv-table td{padding:12px 14px;font-size:13px;border-bottom:1px solid var(--bdr);vertical-align:middle;}
.mv-table tr:last-child td{border-bottom:none;}
.mv-table tbody tr:hover{background:#f8fafc;}
.metal-chip{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700;}
.mc-gold{background:#fef9c3;color:#854d0e;}
.mc-silver{background:#f1f5f9;color:#475569;}
.mc-other{background:#ede9fe;color:#5b21b6;}

/* ── Sales list ── */
.sale-row{display:flex;justify-content:space-between;align-items:center;
    padding:10px 18px;border-bottom:1px solid var(--bdr);}
.sale-row:last-child{border:none;}
.sale-row:hover{background:#f8fafc;}
.sale-inv{font-weight:700;color:var(--P);font-size:13px;}
.sale-cust{font-size:12px;color:var(--sub);}
.pay-pill{display:inline-flex;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;}
.pp-cash{background:#d1fae5;color:#065f46;}
.pp-card{background:#dbeafe;color:#1e40af;}
.pp-gpay{background:#ede9fe;color:#5b21b6;}
.pp-credit{background:#fee2e2;color:#991b1b;}
.pp-multiple{background:#fef3c7;color:#92400e;}

/* ── Rate card ── */
.rate-card{background:linear-gradient(135deg,#1c1205,#78350f);
    border-radius:var(--rad);padding:18px 22px;color:#fff;
    display:flex;align-items:center;justify-content:space-between;gap:20px;}
.rate-item{text-align:center;}
.rate-lbl{font-size:10px;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;}
.rate-val{font-size:24px;font-weight:900;color:#fde68a;}
.rate-unit{font-size:11px;color:rgba(255,255,255,.5);margin-top:2px;}

/* ── OJ summary ── */
.oj-row{display:flex;justify-content:space-between;align-items:center;
    padding:10px 18px;border-bottom:1px solid var(--bdr);}
.oj-row:last-child{border:none;}

/* ── Card base ── */
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);
    border:1px solid var(--bdr);overflow:hidden;margin-bottom:20px;}
.dh{display:flex;justify-content:space-between;align-items:center;
    padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;
    justify-content:center;font-size:13px;}
.di-bl{background:#dbeafe;color:#2563eb;}
.di-gn{background:#d1fae5;color:#059669;}
.di-am{background:#fef3c7;color:#d97706;}
.di-vl{background:#ede9fe;color:#7c3aed;}
.di-rd{background:#fee2e2;color:#dc2626;}

.empty-day{padding:32px;text-align:center;color:var(--sub);}

/* ── Hourly chart ── */
.hourly-bar{display:flex;align-items:flex-end;gap:4px;height:80px;padding:0 18px 12px;}
.hbar-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;}
.hbar-fill{width:100%;border-radius:4px 4px 0 0;background:linear-gradient(180deg,#1e40af,#3b82f6);
    min-height:4px;transition:height .4s ease;}
.hbar-lbl{font-size:9px;color:var(--sub);white-space:nowrap;}

@media print{
    .d-print-none{display:none!important;}
    .day-head{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
    body{background:#fff!important;}
    .main-content{background:#fff!important;}
    .dc{box-shadow:none!important;border:1px solid #e2e8f0!important;}
}
</style>
@endpush

@section('content')
<div class="page-header d-print-none">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Day Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Day Header ── --}}
<div class="day-head">
    <div class="day-head-left">
        <h2>📅 Day Report</h2>
        <p>{{ $reportDate->format('l, d F Y') }}
            @if($reportDate->isToday())
            &nbsp;<span class="today-badge">Today</span>
            @endif
        </p>

        {{-- Yesterday comparison --}}
        @if($prevRevenue > 0 || $totalRevenue > 0)
        <div class="comp-bar">
            <div class="comp-item">
                <div class="comp-lbl">Today Revenue</div>
                <div class="comp-val">₹{{ number_format($totalRevenue, 0) }}</div>
            </div>
            <div style="color:rgba(255,255,255,.3);font-size:20px;">|</div>
            <div class="comp-item">
                <div class="comp-lbl">Yesterday</div>
                <div class="comp-val">₹{{ number_format($prevRevenue, 0) }}</div>
            </div>
            @if($revenueChange !== null)
            <div class="comp-item">
                <div class="comp-lbl">Change</div>
                <span class="comp-chg {{ $revenueChange > 0 ? 'chg-up' : ($revenueChange < 0 ? 'chg-dn' : 'chg-eq') }}">
                    {{ $revenueChange > 0 ? '▲' : ($revenueChange < 0 ? '▼' : '→') }}
                    {{ abs($revenueChange) }}%
                </span>
            </div>
            @endif
            <div class="comp-item">
                <div class="comp-lbl">Today Bills</div>
                <div class="comp-val">{{ $totalSales }}</div>
            </div>
            <div class="comp-item">
                <div class="comp-lbl">Pieces Sold</div>
                <div class="comp-val">{{ $totalPieces }}</div>
            </div>
        </div>
        @endif
    </div>

    <div class="day-head-right">
        {{-- Date navigation --}}
        <div class="date-nav">
            <a href="{{ route('reports.day_report', ['date' => $reportDate->copy()->subDay()->toDateString()]) }}"
               title="Previous Day">‹</a>
            <form method="GET" action="{{ route('reports.day_report') }}" id="dateForm">
                <input type="date" class="date-inp" name="date" value="{{ $date }}"
                       onchange="this.form.submit()">
            </form>
            <a href="{{ route('reports.day_report', ['date' => $reportDate->copy()->addDay()->toDateString()]) }}"
               title="Next Day">›</a>
        </div>
        <a href="javascript:window.print()" class="btn-print d-print-none">
            <i class="feather-printer"></i> Print
        </a>
        <a href="{{ route('reports.day_report', ['date' => today()->toDateString()]) }}"
           class="btn-print d-print-none">Today</a>
    </div>
</div>

{{-- ── Daily Rates ── --}}
@if($goldRate || $silverRate)
<div class="rate-card mb-4">
    <div style="font-size:13px;font-weight:700;color:rgba(255,255,255,.7);text-transform:uppercase;letter-spacing:.5px;">
        📈 Daily Metal Rates
    </div>
    @if($goldRate)
    <div class="rate-item">
        <div class="rate-lbl">Gold Rate</div>
        <div class="rate-val">₹{{ number_format($goldRate->rate, 2) }}</div>
        <div class="rate-unit">per gram &nbsp;·&nbsp; {{ $goldRate->effective_date->format('d M Y') }}</div>
    </div>
    @endif
    @if($silverRate)
    <div class="rate-item">
        <div class="rate-lbl">Silver Rate</div>
        <div class="rate-val" style="color:#e2e8f0;">₹{{ number_format($silverRate->rate, 2) }}</div>
        <div class="rate-unit">per gram &nbsp;·&nbsp; {{ $silverRate->effective_date->format('d M Y') }}</div>
    </div>
    @endif
    @if($goldRate && $closeGold > 0)
    <div class="rate-item">
        <div class="rate-lbl">Closing Gold Value</div>
        <div class="rate-val" style="color:#6ee7b7;">₹{{ number_format($closeGold * $goldRate->rate, 0) }}</div>
        <div class="rate-unit">{{ number_format($closeGold, 3) }}g × ₹{{ number_format($goldRate->rate, 0) }}</div>
    </div>
    @endif
</div>
@endif

{{-- ══════════════════════════════════════════════
     STOCK SNAPSHOT — Opening vs Closing
══════════════════════════════════════════════ --}}
<div class="sec-head">
    <h3>📦 Stock Snapshot</h3>
    <div class="sec-head-line"></div>
    <span style="font-size:11px;color:var(--sub);white-space:nowrap;">
        Opening = Closing + Sold Today
    </span>
</div>

<div class="stock-grid">

    {{-- Gold --}}
    <div class="stock-card">
        <div class="stock-card-head">
            <div class="stock-card-title">
                <span style="background:#fef9c3;color:#854d0e;padding:3px 10px;border-radius:8px;font-size:12px;font-weight:700;">GOLD</span>
                @php $goldDiff = round($closeGold - $openGold, 3); @endphp
                <span class="diff-tag {{ $goldDiff < 0 ? 'diff-minus' : ($goldDiff > 0 ? 'diff-plus' : 'diff-zero') }}">
                    {{ $goldDiff > 0 ? '+' : '' }}{{ number_format($goldDiff, 3) }}g
                    @if($goldDiff != 0) sold @endif
                </span>
            </div>
            @if($goldRate)
            <span style="font-size:11px;color:var(--sub);">₹{{ number_format($goldRate->rate, 0) }}/g</span>
            @endif
        </div>
        <div class="stock-card-body">
            <div class="stock-col">
                <div class="stock-col-label">🌅 Opening Stock</div>
                <div class="stock-wt open-color">{{ number_format($openGold, 3) }}</div>
                <div class="stock-unit" style="color:#1e3a5f;">grams</div>
                <div class="stock-pcs">{{ $openGoldPcs }} pieces</div>
                @if($goldRate)
                <div class="stock-val">≈ ₹{{ number_format($openGold * $goldRate->rate, 0) }}</div>
                @endif
            </div>
            <div class="stock-col">
                <div class="stock-col-label">🌇 Closing Stock</div>
                <div class="stock-wt close-color">{{ number_format($closeGold, 3) }}</div>
                <div class="stock-unit" style="color:#059669;">grams</div>
                <div class="stock-pcs">{{ $closeGoldPcs }} pieces</div>
                @if($goldRate)
                <div class="stock-val">≈ ₹{{ number_format($closeGold * $goldRate->rate, 0) }}</div>
                @endif
            </div>
        </div>
        @if($todayGoldSold > 0)
        <div style="background:#fffbeb;border-top:1px solid #fde68a;padding:10px 18px;
                    display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:12px;color:#92400e;font-weight:600;">🛒 Gold Sold Today</span>
            <span style="font-size:14px;font-weight:800;color:#d97706;">{{ number_format($todayGoldSold, 3) }}g</span>
        </div>
        @endif
    </div>

    {{-- Silver --}}
    <div class="stock-card">
        <div class="stock-card-head">
            <div class="stock-card-title">
                <span style="background:#f1f5f9;color:#475569;padding:3px 10px;border-radius:8px;font-size:12px;font-weight:700;">SILVER</span>
                @php $silverDiff = round($closeSilver - $openSilver, 3); @endphp
                <span class="diff-tag {{ $silverDiff < 0 ? 'diff-minus' : ($silverDiff > 0 ? 'diff-plus' : 'diff-zero') }}">
                    {{ $silverDiff > 0 ? '+' : '' }}{{ number_format($silverDiff, 3) }}g
                    @if($silverDiff != 0) sold @endif
                </span>
            </div>
            @if($silverRate)
            <span style="font-size:11px;color:var(--sub);">₹{{ number_format($silverRate->rate, 0) }}/g</span>
            @endif
        </div>
        <div class="stock-card-body">
            <div class="stock-col">
                <div class="stock-col-label">🌅 Opening Stock</div>
                <div class="stock-wt open-color">{{ number_format($openSilver, 3) }}</div>
                <div class="stock-unit" style="color:#1e3a5f;">grams</div>
                <div class="stock-pcs">{{ $openSilverPcs }} pieces</div>
                @if($silverRate)
                <div class="stock-val">≈ ₹{{ number_format($openSilver * $silverRate->rate, 0) }}</div>
                @endif
            </div>
            <div class="stock-col">
                <div class="stock-col-label">🌇 Closing Stock</div>
                <div class="stock-wt close-color">{{ number_format($closeSilver, 3) }}</div>
                <div class="stock-unit" style="color:#059669;">grams</div>
                <div class="stock-pcs">{{ $closeSilverPcs }} pieces</div>
                @if($silverRate)
                <div class="stock-val">≈ ₹{{ number_format($closeSilver * $silverRate->rate, 0) }}</div>
                @endif
            </div>
        </div>
        @if($todaySilverSold > 0)
        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:10px 18px;
                    display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:12px;color:#475569;font-weight:600;">🛒 Silver Sold Today</span>
            <span style="font-size:14px;font-weight:800;color:#475569;">{{ number_format($todaySilverSold, 3) }}g</span>
        </div>
        @endif
    </div>
</div>

{{-- Stock Movement Table --}}
@if($stockMovement->isNotEmpty())
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di di-bl"><i class="feather-layers"></i></div>Stock Movement Summary</div>
        <span style="font-size:11px;color:var(--sub);">Opening → Sold → Closing</span>
    </div>
    <div class="table-responsive">
        <table class="mv-table w-100">
            <thead>
                <tr>
                    <th>Metal</th>
                    <th class="text-center">Opening Pcs</th>
                    <th class="text-center">Opening Wt (g)</th>
                    <th class="text-center" style="color:#dc2626;">Sold Today Pcs</th>
                    <th class="text-center" style="color:#dc2626;">Sold Wt (g)</th>
                    <th class="text-center" style="color:#059669;">Closing Pcs</th>
                    <th class="text-center" style="color:#059669;">Closing Wt (g)</th>
                    <th class="text-end">Opening Value</th>
                    <th class="text-end">Closing Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stockMovement as $row)
                @php
                    $mCls = match($row['metal']) {
                        'gold'   => 'mc-gold',
                        'silver' => 'mc-silver',
                        default  => 'mc-other',
                    };
                @endphp
                <tr>
                    <td><span class="metal-chip {{ $mCls }}">{{ ucfirst($row['metal']) }}</span></td>
                    <td class="text-center font-weight-600">{{ $row['open_pcs'] }}</td>
                    <td class="text-center" style="font-weight:700;color:#1e3a5f;">{{ number_format($row['open_wt'], 3) }}</td>
                    <td class="text-center" style="font-weight:700;color:#dc2626;">
                        {{ $row['sold_pcs'] > 0 ? $row['sold_pcs'] : '—' }}
                    </td>
                    <td class="text-center" style="font-weight:700;color:#dc2626;">
                        {{ $row['sold_wt'] > 0 ? number_format($row['sold_wt'], 3) : '—' }}
                    </td>
                    <td class="text-center" style="font-weight:700;color:#059669;">{{ $row['close_pcs'] }}</td>
                    <td class="text-center" style="font-weight:800;color:#059669;">{{ number_format($row['close_wt'], 3) }}</td>
                    <td class="text-end" style="color:var(--sub);">₹{{ number_format($row['open_val'], 0) }}</td>
                    <td class="text-end" style="font-weight:700;">₹{{ number_format($row['close_val'], 0) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#f0f4f8;">
                    <td style="font-weight:700;padding:10px 14px;">TOTAL</td>
                    <td class="text-center" style="font-weight:800;padding:10px 14px;">{{ $openStockPcs }}</td>
                    <td class="text-center" style="font-weight:800;color:#1e3a5f;padding:10px 14px;">
                        {{ number_format($openGold + $openSilver, 3) }}g
                    </td>
                    <td class="text-center" style="font-weight:800;color:#dc2626;padding:10px 14px;">{{ $totalPieces }}</td>
                    <td class="text-center" style="font-weight:800;color:#dc2626;padding:10px 14px;">
                        {{ number_format($todayGoldSold + $todaySilverSold, 3) }}g
                    </td>
                    <td class="text-center" style="font-weight:800;color:#059669;padding:10px 14px;">{{ $closeStockPcs }}</td>
                    <td class="text-center" style="font-weight:800;color:#059669;padding:10px 14px;">
                        {{ number_format($closeGold + $closeSilver, 3) }}g
                    </td>
                    <td class="text-end" style="font-weight:800;padding:10px 14px;">₹{{ number_format($openStockValue, 0) }}</td>
                    <td class="text-end" style="font-weight:900;color:#059669;padding:10px 14px;">₹{{ number_format($closeStockValue, 0) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════
     SALES SUMMARY
══════════════════════════════════════════════ --}}
<div class="sec-head">
    <h3>🛒 Sales Summary</h3>
    <div class="sec-head-line"></div>
</div>

{{-- KPI Cards --}}
<div class="kpi-grid">
    <div class="kpi kpi-bl">
        <div class="kpi-ico"><i class="feather-shopping-bag"></i></div>
        <div class="kpi-lbl">Total Revenue</div>
        <div class="kpi-val">₹{{ number_format($totalRevenue, 2) }}</div>
        <div class="kpi-sub">{{ $totalSales }} bills · {{ $totalPieces }} pcs</div>
    </div>
    <div class="kpi kpi-gn">
        <div class="kpi-ico"><i class="feather-disc"></i></div>
        <div class="kpi-lbl">Gold Sold</div>
        <div class="kpi-val">{{ number_format($todayGoldSold, 3) }}g</div>
        <div class="kpi-sub">Silver: {{ number_format($todaySilverSold, 3) }}g</div>
    </div>
    <div class="kpi kpi-am">
        <div class="kpi-ico"><i class="feather-tag"></i></div>
        <div class="kpi-lbl">Discount Given</div>
        <div class="kpi-val">₹{{ number_format($totalDiscount, 2) }}</div>
        <div class="kpi-sub">Tax collected: ₹{{ number_format($totalTax, 2) }}</div>
    </div>
    <div class="kpi kpi-vl">
        <div class="kpi-ico"><i class="feather-credit-card"></i></div>
        <div class="kpi-lbl">Advance Used</div>
        <div class="kpi-val">₹{{ number_format($advanceUsedToday, 2) }}</div>
        <div class="kpi-sub">{{ $advanceCount }} bill(s) used advance</div>
    </div>
</div>

{{-- Payment Method Breakdown --}}
@if($totalSales > 0)
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di di-gn"><i class="feather-credit-card"></i></div>Payment Collection</div>
        <span style="font-size:18px;font-weight:900;color:#059669;">₹{{ number_format($totalRevenue, 2) }}</span>
    </div>
    <div style="padding:14px 18px;">
        @php
            $payMethods = [
                ['💵','Cash',     $totalCash,   '#059669','pay-bar-fill'],
                ['💳','Card',     $totalCard,   '#2563eb','pay-bar-fill'],
                ['📱','GPay/UPI', $totalGpay,   '#7c3aed','pay-bar-fill'],
                ['📋','Credit',   $totalCredit, '#dc2626','pay-bar-fill'],
            ];
        @endphp
        @foreach($payMethods as [$emo, $lbl, $amt, $clr, $cls])
        @if($amt > 0 || true)
        @php $pct = $totalRevenue > 0 ? min(100, round(($amt / $totalRevenue) * 100, 1)) : 0; @endphp
        <div class="pay-row">
            <span class="pay-emoji">{{ $emo }}</span>
            <span class="pay-label">{{ $lbl }}</span>
            <div class="pay-bar-track">
                <div class="{{ $cls }}" style="width:{{ $pct }}%;background:{{ $clr }};"></div>
            </div>
            <span class="pay-pct">{{ $pct }}%</span>
            <span class="pay-amt" style="color:{{ $clr }};">₹{{ number_format($amt, 2) }}</span>
        </div>
        @endif
        @endforeach
    </div>
</div>
@endif

{{-- Hourly breakdown --}}
@if($hourlyBreak->isNotEmpty())
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di di-bl"><i class="feather-clock"></i></div>Hourly Sales Activity</div>
        <span style="font-size:11px;color:var(--sub);">Peak hours for today</span>
    </div>
    @php $maxHourlyAmt = $hourlyBreak->max('total') ?: 1; @endphp
    <div class="hourly-bar">
        @foreach($hourlyBreak as $h)
        @php $barH = max(4, round(($h['total'] / $maxHourlyAmt) * 70)); @endphp
        <div class="hbar-col" title="{{ $h['label'] }}: {{ $h['count'] }} bills · ₹{{ number_format($h['total'],0) }}">
            <div class="hbar-fill" style="height:{{ $barH }}px;"></div>
            <div class="hbar-lbl">{{ $h['label'] }}</div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Old Jewellery Received Today --}}
@if($ojToday->count() > 0)
<div class="sec-head">
    <h3>♻️ Old Jewellery Received</h3>
    <div class="sec-head-line"></div>
</div>
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di di-am">♻</div>OJ Exchange Today</div>
        <span style="font-size:16px;font-weight:800;color:#d97706;">₹{{ number_format($ojValue, 2) }}</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0;">
        <div style="padding:16px 18px;text-align:center;border-right:1px solid var(--bdr);">
            <div style="font-size:10px;color:var(--sub);font-weight:700;text-transform:uppercase;margin-bottom:6px;">Items</div>
            <div style="font-size:24px;font-weight:900;color:var(--txt);">{{ $ojToday->count() }}</div>
        </div>
        <div style="padding:16px 18px;text-align:center;border-right:1px solid var(--bdr);">
            <div style="font-size:10px;color:var(--sub);font-weight:700;text-transform:uppercase;margin-bottom:6px;">Gold Net Wt</div>
            <div style="font-size:24px;font-weight:900;color:#d97706;">{{ number_format($ojGoldWt, 3) }}g</div>
        </div>
        <div style="padding:16px 18px;text-align:center;">
            <div style="font-size:10px;color:var(--sub);font-weight:700;text-transform:uppercase;margin-bottom:6px;">Silver Net Wt</div>
            <div style="font-size:24px;font-weight:900;color:#475569;">{{ number_format($ojSilverWt, 3) }}g</div>
        </div>
    </div>
</div>
@endif

{{-- Today's Bills List --}}
<div class="sec-head">
    <h3>🧾 Today's Bills</h3>
    <div class="sec-head-line"></div>
    <span style="font-size:11px;color:var(--sub);white-space:nowrap;">{{ $totalSales }} transactions</span>
</div>

<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di di-bl"><i class="feather-list"></i></div>All Bills ({{ $totalSales }})</div>
        <span style="font-size:13px;font-weight:800;color:#059669;">Total: ₹{{ number_format($totalRevenue, 2) }}</span>
    </div>
    @if($todaySales->isEmpty())
    <div class="empty-day">
        <i class="feather-shopping-cart" style="font-size:32px;display:block;margin-bottom:8px;opacity:.3;"></i>
        No sales recorded for {{ $reportDate->format('d M Y') }}
    </div>
    @else
    @foreach($todaySales as $sale)
    @php
        $ppCls = match($sale->payment_type) {
            'cash'     => 'pp-cash',
            'card'     => 'pp-card',
            'gpay'     => 'pp-gpay',
            'credit'   => 'pp-credit',
            'multiple' => 'pp-multiple',
            default    => 'pp-cash',
        };
        $ppEmo = match($sale->payment_type) {
            'cash'     => '💵',
            'card'     => '💳',
            'gpay'     => '📱',
            'credit'   => '📋',
            'multiple' => '🔀',
            default    => '💰',
        };
        $saleMetals = $sale->items->pluck('metal_type')->filter()->unique()->map('strtoupper')->join('+');
        $saleGw     = round($sale->items->sum('gross_weight'), 3);
    @endphp
    <div class="sale-row">
        <div style="flex:1;">
            <a href="{{ route('sales.show', $sale) }}" class="sale-inv">{{ $sale->invoice_no }}</a>
            <span class="pay-pill {{ $ppCls }}" style="margin-left:6px;">{{ $ppEmo }} {{ ucfirst($sale->payment_type) }}</span>
            <div class="sale-cust">
                {{ $sale->customer?->name ?? 'Walk-in' }}
                @if($sale->customer?->phone) · {{ $sale->customer->phone }} @endif
                @if($sale->sale_time) · {{ \Carbon\Carbon::parse($sale->sale_time)->format('h:i A') }} @endif
            </div>
        </div>
        <div style="text-align:center;min-width:80px;">
            <div style="font-size:11px;color:var(--sub);">{{ $saleMetals ?: '—' }}</div>
            <div style="font-size:12px;font-weight:700;color:#1e3a5f;">{{ $saleGw }}g</div>
            <div style="font-size:11px;color:var(--sub);">{{ $sale->items->count() }} pcs</div>
        </div>
        <div style="text-align:right;min-width:100px;">
            <div style="font-size:16px;font-weight:900;color:#059669;">₹{{ number_format($sale->total_amount, 2) }}</div>
            @if(($sale->discount_amount ?? 0) > 0)
            <div style="font-size:11px;color:#dc2626;">-₹{{ number_format($sale->discount_amount, 2) }} disc</div>
            @endif
        </div>
    </div>
    @endforeach

    {{-- Footer total --}}
    <div style="background:#f0f4f8;border-top:2px solid #1e3a5f;padding:12px 18px;
                display:flex;justify-content:space-between;align-items:center;">
        <span style="font-weight:700;color:#1e3a5f;">{{ $totalSales }} bills · {{ $totalPieces }} pieces</span>
        <div style="text-align:right;">
            @if($totalDiscount > 0)
            <div style="font-size:12px;color:#dc2626;">Discount: -₹{{ number_format($totalDiscount, 2) }}</div>
            @endif
            <div style="font-size:18px;font-weight:900;color:#059669;">₹{{ number_format($totalRevenue, 2) }}</div>
        </div>
    </div>
    @endif
</div>

</div>{{-- .main-content --}}
@endsection

@push('scripts')
<script>
// Date already auto-submits via onchange
// Navigate with arrow keys
document.addEventListener('keydown', function(e) {
    if (e.target.tagName === 'INPUT') return;
    const d = '{{ $date }}';
    if (e.key === 'ArrowLeft') {
        window.location.href = '{{ route("reports.day_report") }}?date=' +
            new Date(new Date(d).getTime() - 86400000).toISOString().slice(0,10);
    }
    if (e.key === 'ArrowRight') {
        const next = new Date(new Date(d).getTime() + 86400000).toISOString().slice(0,10);
        if (next <= '{{ today()->toDateString() }}') {
            window.location.href = '{{ route("reports.day_report") }}?date=' + next;
        }
    }
});
</script>
@endpush