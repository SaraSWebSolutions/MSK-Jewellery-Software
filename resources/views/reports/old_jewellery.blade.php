{{-- resources/views/reports/old_jewellery.blade.php --}}
@extends('layouts.app')
@section('title', 'Old Jewellery Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
:root{--P:#d97706;--PD:#b45309;--PL:#fffbeb;--PM:#fde68a;
     --G:#10b981;--B:#3b82f6;--R:#f87171;--V:#7c3aed;
     --bg:#fdf8f0;--card:#fff;--txt:#1c1830;--sub:#78520a;--bdr:#fde68a;
     --rad:14px;--sh:0 2px 16px rgba(217,119,6,.08);}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

/* Header */
.rp-head{background:linear-gradient(135deg,#1c1205 0%,#3b1f00 60%,#78350f 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    border:1px solid rgba(217,119,6,.3);box-shadow:0 6px 32px rgba(217,119,6,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:var(--PM);}

/* Filter bar */
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(217,119,6,.12);}
.ppills{display:flex;flex-wrap:wrap;gap:5px;}
.pp{padding:6px 14px;border-radius:30px;font-size:12px;font-weight:600;
    border:1.5px solid var(--bdr);background:var(--bg);color:var(--sub);
    cursor:pointer;transition:all .15s;white-space:nowrap;font-family:'Outfit',sans-serif;}
.pp:hover{background:var(--PL);border-color:var(--PM);color:var(--PD);}
.pp.on{background:var(--P);border-color:var(--P);color:#fff;}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;
    padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;font-family:'Outfit',sans-serif;}
.btn-f:hover{background:var(--PD);}
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;
    padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}
.crow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;}
.d-inp{border:1.5px solid var(--bdr);border-radius:9px;padding:6px 11px;
    font-size:13px;background:var(--bg);color:var(--txt);max-width:148px;}

/* KPI cards */
.sgrid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1100px){.sgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);
    border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-am{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-am::after{background:#d97706;}
.sc-gn{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-gn::after{background:#10b981;}
.sc-bl{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-bl::after{background:#3b82f6;}
.sc-vl{background:linear-gradient(135deg,#f5f3ff,#ede9fe);border-color:#ddd6fe;}.sc-vl::after{background:#7c3aed;}
.sc-gy{background:linear-gradient(135deg,#f9fafb,#f3f4f6);border-color:#e5e7eb;}.sc-gy::after{background:#6b7280;}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-am .sc-ico{background:rgba(217,119,6,.15);color:#d97706;}
.sc-gn .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-bl .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-vl .sc-ico{background:rgba(124,58,237,.15);color:#7c3aed;}
.sc-gy .sc-ico{background:rgba(107,114,128,.15);color:#4b5563;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}

/* Breakdown cards */
.mgrid2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;}
@media(max-width:768px){.mgrid2{grid-template-columns:1fr}}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-am{background:#fef3c7;color:#d97706}.i-gn{background:#d1fae5;color:#059669}
.i-bl{background:#dbeafe;color:#2563eb}.i-vl{background:#ede9fe;color:#7c3aed}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e}
.mp-s{background:#f1f5f9;color:#475569}
.mp-p{background:#ede9fe;color:#5b21b6}
.mp-o{background:#f0fdf4;color:#065f46}

/* Table */
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#fffdf5;}

/* Status badges */
.sb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.sb-received{background:#dbeafe;color:#1e40af}
.sb-in_store{background:#d1fae5;color:#065f46}
.sb-sent_for_melting{background:#fef3c7;color:#92400e}
.sb-melted{background:#ecfdf5;color:#14532d}
.sb-scrapped{background:#fce7f3;color:#9d174d}

/* Condition badges */
.cb{display:inline-flex;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;}
.cb-good{background:#d1fae5;color:#065f46}
.cb-fair{background:#dbeafe;color:#1e40af}
.cb-melting{background:#fef3c7;color:#92400e}
.cb-broken{background:#fee2e2;color:#991b1b}

/* Metal chip */
.mc{display:inline-block;padding:2px 9px;border-radius:12px;font-size:11px;font-weight:600;}
.mc-gold{background:#fef9c3;color:#854d0e}
.mc-silver{background:#f1f5f9;color:#475569}
.mc-platinum{background:#e0f2fe;color:#0369a1}

.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* Select2 customer filter */
.select2-container{width:100%!important;}
.select2-container .select2-selection--single{
    height:36px;border:1.5px solid var(--bdr)!important;border-radius:9px;
    background:var(--bg);display:flex;align-items:center;}
.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:36px;padding-left:10px;font-size:13px;color:var(--txt);font-family:'Outfit',sans-serif;}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:34px;}
.select2-dropdown{z-index:10050;font-family:'Outfit',sans-serif;}
.select2-results__option{padding:8px 12px;font-size:13px;}
.select2-results__option--highlighted{background:#fffbeb!important;color:#92400e!important;}
.s2-opt{display:flex;align-items:center;gap:10px;}
.s2-av{width:28px;height:28px;border-radius:50%;background:#d97706;color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;}
.s2-name{font-size:13px;font-weight:600;color:#101828;}
.s2-meta{font-size:11px;color:#6b7280;}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Old Jewellery Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">♻️ Old Jewellery Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalItems }} items &nbsp;·&nbsp;
                Net Wt {{ number_format($totalNetWt, 3) }}g &nbsp;·&nbsp;
                Exchange ₹{{ number_format($totalExchValue, 0) }}
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.old_jewellery') }}" id="ojForm">

        {{-- Period pills --}}
        <div class="ppills mb-3">
            @foreach([
                'today'      => 'Today',
                'yesterday'  => 'Yesterday',
                'this_week'  => 'This Week',
                'last_week'  => 'Last Week',
                'this_month' => 'This Month',
                'last_month' => 'Last Month',
                'this_year'  => 'This Year',
                'last_year'  => 'Last Year',
                'custom'     => '📅 Custom',
            ] as $k => $l)
            <button type="button" class="pp {{ $period === $k ? 'on' : '' }}"
                    onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">

        {{-- Custom date row --}}
        <div id="crow" class="{{ $period === 'custom' ? '' : 'd-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom ?? $from }}" onchange="this.form.submit()">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to" class="d-inp" value="{{ $dateTo ?? $to }}" onchange="this.form.submit()">
        </div>

        {{-- Filter row --}}
        <div class="frow">

            <div>
    <div class="flabel">Source</div>
    <select name="source" class="f-sel" onchange="this.form.submit()">
        <option value="all"           {{ $source === 'all'           ? 'selected' : '' }}>All Items</option>
        <option value="sale"          {{ $source === 'sale'          ? 'selected' : '' }}>Sale Linked</option>
        <option value="opening_stock" {{ $source === 'opening_stock' ? 'selected' : '' }}>Opening Stock Only</option>
    </select>
</div>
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
                <div class="flabel">Status</div>
                <select name="status" class="f-sel" onchange="this.form.submit()">
                    <option value="all"               {{ $status === 'all'               ? 'selected' : '' }}>All Status</option>
                    <option value="received"          {{ $status === 'received'          ? 'selected' : '' }}>Received</option>
                    <option value="in_store"          {{ $status === 'in_store'          ? 'selected' : '' }}>In Store</option>
                    <option value="sent_for_melting"  {{ $status === 'sent_for_melting'  ? 'selected' : '' }}>Sent for Melting</option>
                    <option value="melted"            {{ $status === 'melted'            ? 'selected' : '' }}>Melted</option>
                    <option value="scrapped"          {{ $status === 'scrapped'          ? 'selected' : '' }}>Scrapped</option>
                </select>
            </div>

            {{-- Condition --}}
            <div>
                <div class="flabel">Condition</div>
                <select name="condition" class="f-sel" onchange="this.form.submit()">
                    <option value="all"     {{ $condition === 'all'     ? 'selected' : '' }}>All Conditions</option>
                    <option value="good"    {{ $condition === 'good'    ? 'selected' : '' }}>Good</option>
                    <option value="fair"    {{ $condition === 'fair'    ? 'selected' : '' }}>Fair</option>
                    <option value="melting" {{ $condition === 'melting' ? 'selected' : '' }}>For Melting</option>
                    <option value="broken"  {{ $condition === 'broken'  ? 'selected' : '' }}>Broken</option>
                </select>
            </div>

            {{-- Customer Select2 --}}
            <div style="min-width:220px;">
                <div class="flabel">Customer</div>
                <select name="contact_id" id="customerFilter">
                    <option value="">All Customers</option>
                    @foreach($customers as $c)
                    <option value="{{ $c->id }}"
                            data-phone="{{ $c->phone }}"
                            data-code="{{ $c->code }}"
                            {{ $contactId == $c->id ? 'selected' : '' }}>
                        {{ $c->name }}{{ $c->code ? ' ('.$c->code.')' : '' }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Search --}}
            <div class="flex-grow-1">
                <div class="flabel">Search (Item No / Invoice / Customer)</div>
                <input type="text" name="search" class="f-inp w-100"
                       placeholder="Item no, invoice no, description..."
                       value="{{ $search }}">
            </div>

            <button type="submit" class="btn-f"><i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search</button>
        </div>
    </form>
</div>

{{-- ── KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-am">
        <div class="sc-ico"><i class="feather-repeat"></i></div>
        <div class="sc-lbl">Total Items</div>
        <div class="sc-val">{{ number_format($totalItems) }}</div>
        <div class="sc-sub">Old jewellery received</div>
    </div>
    <div class="sc sc-gn">
        <div class="sc-ico">⚖️</div>
        <div class="sc-lbl">Net Weight</div>
        <div class="sc-val">{{ number_format($totalNetWt, 3) }} g</div>
        <div class="sc-sub">Gross: {{ number_format($totalGrossWt, 3) }} g</div>
    </div>
    <div class="sc sc-vl">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Exchange Value</div>
        <div class="sc-val">₹{{ number_format($totalExchValue, 2) }}</div>
        <div class="sc-sub">Total deducted from bills</div>
    </div>
    <div class="sc sc-bl">
        <div class="sc-ico"><i class="feather-dollar-sign"></i></div>
        <div class="sc-lbl">Avg Rate / gram</div>
        <div class="sc-val">₹{{ number_format($avgExchRate, 0) }}</div>
        <div class="sc-sub">Exch value ÷ net weight</div>
    </div>
    <div class="sc sc-gy">
        <div class="sc-ico">🧹</div>
        <div class="sc-lbl">Dust / Stone Wt</div>
        <div class="sc-val">{{ number_format($totalDustWt, 3) }} g</div>
        <div class="sc-sub">Deducted from gross</div>
    </div>
</div>

{{-- ── Breakdown cards ── --}}
<div class="mgrid2">

    {{-- Metal Breakdown --}}
    <div class="dc" style="margin-bottom:0;">
        <div class="dh">
            <div class="dt"><div class="di i-am">⚡</div>Metal Breakdown</div>
        </div>
        @forelse($metalBreak as $m)
        @php
            $mc = match($m['metal']) {
                'gold'     => 'mp-g',
                'silver'   => 'mp-s',
                'platinum' => 'mp-p',
                default    => 'mp-o',
            };
        @endphp
        <div class="br">
            <div>
                <span class="br-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
                <div style="font-size:11px;color:var(--sub);margin-top:4px;display:flex;gap:10px;">
                    <span>{{ $m['count'] }} pcs</span>
                    <span style="color:#059669;font-weight:700;">Net: {{ $m['net_wt'] }}g</span>
                    <span>Gross: {{ $m['gross_wt'] }}g</span>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-weight:800;color:var(--txt);">₹{{ number_format($m['exch_value'], 2) }}</div>
                @if($totalExchValue > 0)
                <div style="font-size:10px;color:var(--sub);">{{ round(($m['exch_value']/$totalExchValue)*100,1) }}%</div>
                @endif
            </div>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>

    {{-- Status Breakdown --}}
    <div class="dc" style="margin-bottom:0;">
        <div class="dh">
            <div class="dt"><div class="di i-vl"><i class="feather-activity"></i></div>Status Breakdown</div>
        </div>
        @php
            $statusLabels = [
                'received'         => ['Received',         'sb-received'],
                'in_store'         => ['In Store',         'sb-in_store'],
                'sent_for_melting' => ['Sent for Melting', 'sb-sent_for_melting'],
                'melted'           => ['✓ Melted',         'sb-melted'],
                'scrapped'         => ['Scrapped',         'sb-scrapped'],
            ];
        @endphp
        @forelse($statusBreak as $s)
        @php [$slbl, $scls] = $statusLabels[$s['status']] ?? [ucfirst($s['status']), 'sb-received']; @endphp
        <div class="br">
            <div>
                <span class="sb {{ $scls }}">{{ $slbl }}</span>
                <span style="font-size:11px;color:var(--sub);margin-left:6px;">
                    {{ $s['count'] }} pcs &nbsp;·&nbsp; Net: {{ $s['net_weight'] }}g
                </span>
            </div>
            <span style="font-weight:800;color:var(--txt);">₹{{ number_format($s['exch_value'], 2) }}</span>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>
</div>

{{-- ── Main Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-am"><i class="feather-list"></i></div>
            All Items ({{ $totalItems }})
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($items->isEmpty())
    <div class="empty-state">
        <i class="feather-package" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No old jewellery items found for selected filters.
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item No</th>
                    <th>Invoice / Date</th>
                    <th>Customer</th>
                    <th>Description</th>
                    <th>Metal / Purity</th>
                    <th class="text-center">Gross Wt (g)</th>
                    <th class="text-center">Dust Wt (g)</th>
                    <th class="text-center">Net Wt (g)</th>
                    <th class="text-end">Rate (₹/g)</th>
                    <th class="text-end">Exchange Value</th>
                    <th class="text-center">Condition</th>
                    <th class="text-center">Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i => $item)
                @php
                    $sale     = $item->saleTransaction;
                    $customer = $sale?->customer;

                    $condMap = [
                        'good'    => 'cb-good',
                        'fair'    => 'cb-fair',
                        'melting' => 'cb-melting',
                        'broken'  => 'cb-broken',
                    ];
                    $condLabel = [
                        'good'    => 'Good',
                        'fair'    => 'Fair',
                        'melting' => 'For Melting',
                        'broken'  => 'Broken',
                    ];
                    $statMap = [
                        'received'         => ['Received',         'sb-received'],
                        'in_store'         => ['In Store',         'sb-in_store'],
                        'sent_for_melting' => ['Sent for Melting', 'sb-sent_for_melting'],
                        'melted'           => ['✓ Melted',         'sb-melted'],
                        'scrapped'         => ['Scrapped',         'sb-scrapped'],
                    ];
                    $metalClass = match(strtolower($item->metal_type ?? '')) {
                        'gold'     => 'mc-gold',
                        'silver'   => 'mc-silver',
                        'platinum' => 'mc-platinum',
                        default    => 'mc-gold',
                    };
                    [$statusLabel, $statusClass] = $statMap[$item->status ?? 'received'] ?? ['—', 'sb-received'];
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px;">{{ $i + 1 }}</td>

                    <td>
                        <span style="font-weight:700;color:var(--P);font-size:12px;font-family:monospace;">
                            {{ $item->item_no }}
                        </span>
                    </td>

                    <td>
                        @if($sale)
                        <a href="{{ route('sales.show', $sale) }}"
                           style="font-weight:700;color:#3b82f6;font-size:13px;">
                            {{ $sale->invoice_no }}
                        </a>
                        <div style="font-size:11px;color:var(--sub);">
                            {{ $sale->sale_date->format('d M Y') }}
                        </div>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>

                    <td>
                        @if($customer)
                        <div style="font-weight:600;font-size:13px;">{{ $customer->name }}</div>
                        <div style="font-size:11px;color:var(--sub);">📞 {{ $customer->phone }}</div>
                        @else
                        <span style="color:var(--sub);font-size:12px;">Walk-in</span>
                        @endif
                    </td>

                    <td style="font-size:13px;max-width:160px;">
                        {{ $item->description ?: '—' }}
                    </td>

                    <td>
                        <span class="mc {{ $metalClass }}">{{ ucfirst($item->metal_type ?? '—') }}</span>
                        @if($item->purity)
                        <div style="font-size:10px;color:var(--sub);margin-top:2px;">{{ $item->purity }}</div>
                        @endif
                    </td>

                    <td class="text-center" style="font-weight:600;">
                        {{ number_format($item->gross_weight, 3) }}
                    </td>

                    <td class="text-center" style="color:var(--sub);font-size:12px;">
                        {{ ($item->dust_weight ?? 0) > 0 ? number_format($item->dust_weight, 3) : '—' }}
                    </td>

                    <td class="text-center">
                        <span style="font-weight:800;color:#059669;">{{ number_format($item->net_weight, 3) }}</span>
                    </td>

                    <td class="text-end" style="font-size:12px;">
                        @if(($item->exchange_rate ?? 0) > 0)
                        ₹{{ number_format($item->exchange_rate, 2) }}
                        @else
                        <span style="color:var(--sub);">—</span>
                        @endif
                    </td>

                    <td class="text-end">
                        <span style="font-weight:800;color:#d97706;font-size:13px;">
                            ₹{{ number_format($item->exchange_value ?? 0, 2) }}
                        </span>
                        @if(($item->exchange_rate ?? 0) > 0 && $item->net_weight > 0)
                        <div style="font-size:10px;color:var(--sub);">
                            {{ number_format($item->net_weight, 3) }}g × ₹{{ number_format($item->exchange_rate, 0) }}
                        </div>
                        @endif
                    </td>

                    <td class="text-center">
                        <span class="cb {{ $condMap[$item->condition ?? 'melting'] ?? 'cb-melting' }}">
                            {{ $condLabel[$item->condition ?? 'melting'] ?? ucfirst($item->condition ?? '—') }}
                        </span>
                    </td>

                    <td class="text-center">
                        <span class="sb {{ $statusClass }}">{{ $statusLabel }}</span>
                        @if($item->melting_date)
                        <div style="font-size:10px;color:var(--sub);margin-top:2px;">
                            {{ $item->melting_date->format('d M Y') }}
                        </div>
                        @endif
                    </td>

                    <td style="font-size:12px;color:var(--sub);max-width:120px;">
                        {{ $item->notes ?: '—' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="6" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD);">
                        TOTAL ({{ $totalItems }} items)
                    </td>
                    <td class="text-center" style="font-weight:700;padding:12px 14px;">
                        {{ number_format($totalGrossWt, 3) }}g
                    </td>
                    <td class="text-center" style="font-weight:700;padding:12px 14px;color:var(--sub);">
                        {{ number_format($totalDustWt, 3) }}g
                    </td>
                    <td class="text-center" style="font-weight:800;color:#059669;padding:12px 14px;">
                        {{ number_format($totalNetWt, 3) }}g
                    </td>
                    <td style="padding:12px 14px;">—</td>
                    <td class="text-end" style="font-weight:900;color:#d97706;font-size:15px;padding:12px 14px;">
                        ₹{{ number_format($totalExchValue, 2) }}
                    </td>
                    <td colspan="3" style="padding:12px 14px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>

</div>{{-- .main-content --}}
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
// ── Period pills — auto-submit (except custom) ───────────────────────
function setPeriod(k) {
    document.getElementById('periodInput').value = k;
    document.getElementById('crow').classList.toggle('d-none', k !== 'custom');
    document.querySelectorAll('.pp').forEach(b => b.classList.remove('on'));
    event.target.classList.add('on');
    if (k !== 'custom') {
        document.getElementById('ojForm').submit();
    }
}

// ── Select2 customer filter with name + phone search ─────────────────
$(document).ready(function () {
    $('#customerFilter').select2({
        placeholder: '🔍 Search by name or mobile...',
        allowClear: true,
        // Search in both name and phone via matcher
        matcher: function (params, data) {
            if (!params.term || params.term.trim() === '') return data;
            const term = params.term.toLowerCase();
            const el   = data.element;
            const name  = (data.text || '').toLowerCase();
            const phone = (el?.dataset?.phone || '').toLowerCase();
            const code  = (el?.dataset?.code  || '').toLowerCase();
            if (name.includes(term) || phone.includes(term) || code.includes(term)) {
                return data;
            }
            return null;
        },
        templateResult: function (opt) {
            if (!opt.id) return opt.text;
            const el = opt.element;
            return $(`<div class="s2-opt">
                <div class="s2-av">${(opt.text || '').charAt(0).toUpperCase()}</div>
                <div>
                    <div class="s2-name">${opt.text}</div>
                    <div class="s2-meta">
                        ${el.dataset.phone ? '📞 ' + el.dataset.phone : ''}
                        ${el.dataset.code  ? ' · #' + el.dataset.code  : ''}
                    </div>
                </div>
            </div>`);
        },
        templateSelection: opt => opt.text || opt.id,
    });

    // Auto-submit when customer selected or cleared
    $('#customerFilter').on('change', function () {
        document.getElementById('ojForm').submit();
    });
});
</script>
@endpush