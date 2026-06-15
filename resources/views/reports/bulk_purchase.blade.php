{{-- resources/views/reports/bulk_purchase.blade.php --}}
@extends('layouts.app')
@section('title', 'Bulk Purchase Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
:root{--P:#2563eb;--PD:#1d4ed8;--PL:#eff6ff;--PM:#93c5fd;
     --G:#10b981;--AM:#d97706;--R:#ef4444;--V:#7c3aed;
     --bg:#f0f4ff;--card:#fff;--txt:#1c1830;--sub:#3b4f7a;--bdr:#bfdbfe;
     --rad:14px;--sh:0 2px 16px rgba(37,99,235,.08);}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}

/* Header */
.rp-head{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 60%,#1d4ed8 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    border:1px solid rgba(37,99,235,.3);box-shadow:0 6px 32px rgba(37,99,235,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:var(--PM);}

/* Filter bar */
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(37,99,235,.12);}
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
.stoggle{display:flex;border:1.5px solid var(--bdr);border-radius:9px;overflow:hidden;background:var(--bg);}
.stoggle button{padding:7px 14px;font-size:12px;font-weight:600;border:none;
    background:transparent;color:var(--sub);cursor:pointer;transition:all .15s;}
.stoggle button.on{background:var(--P);color:#fff;}

/* KPI grid */
.sgrid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1100px){.sgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);
    border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-bl{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-bl::after{background:#2563eb;}
.sc-gn{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-gn::after{background:#10b981;}
.sc-am{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-am::after{background:#d97706;}
.sc-vl{background:linear-gradient(135deg,#f5f3ff,#ede9fe);border-color:#ddd6fe;}.sc-vl::after{background:#7c3aed;}
.sc-gy{background:linear-gradient(135deg,#f9fafb,#f3f4f6);border-color:#e5e7eb;}.sc-gy::after{background:#6b7280;}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-bl .sc-ico{background:rgba(37,99,235,.15);color:#2563eb;}
.sc-gn .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-am .sc-ico{background:rgba(217,119,6,.15);color:#d97706;}
.sc-vl .sc-ico{background:rgba(124,58,237,.15);color:#7c3aed;}
.sc-gy .sc-ico{background:rgba(107,114,128,.15);color:#4b5563;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}

/* Layout */
.mgrid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:18px;}
@media(max-width:1000px){.mgrid3{grid-template-columns:1fr 1fr}}
@media(max-width:640px){.mgrid3{grid-template-columns:1fr}}
.mgrid2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;}
@media(max-width:768px){.mgrid2{grid-template-columns:1fr}}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-bl{background:#dbeafe;color:#2563eb}.i-gn{background:#d1fae5;color:#059669}
.i-am{background:#fef3c7;color:#d97706}.i-vl{background:#ede9fe;color:#7c3aed}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none;}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e}
.mp-s{background:#f1f5f9;color:#475569}
.mp-p{background:#ede9fe;color:#5b21b6}
.mp-o{background:#f0fdf4;color:#065f46}

/* Table */
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#f8fbff;}

/* Status badges */
.stb{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.stb-pending{background:#dbeafe;color:#1e40af}
.stb-partially{background:#fef3c7;color:#92400e}
.stb-fully{background:#d1fae5;color:#065f46}

/* Progress bar for split */
.split-bar-wrap{height:6px;background:#e5e7eb;border-radius:4px;overflow:hidden;margin-top:4px;}
.split-bar-fill{height:100%;border-radius:4px;background:linear-gradient(90deg,#2563eb,#7c3aed);}

/* Deduction box */
.ded-box{background:#f8fafc;border:1px solid var(--bdr);border-radius:10px;padding:14px 18px;margin-bottom:18px;}
.ded-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f0f4f8;}
.ded-row:last-child{border:none;}

.empty-state{padding:40px;text-align:center;color:var(--sub);}

/* Select2 */
.select2-container{width:100%!important;}
.select2-container .select2-selection--single{
    height:36px;border:1.5px solid var(--bdr)!important;border-radius:9px;
    background:var(--bg);display:flex;align-items:center;}
.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:36px;padding-left:10px;font-size:13px;color:var(--txt);font-family:'Outfit',sans-serif;}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:34px;}
.select2-dropdown{z-index:10050;font-family:'Outfit',sans-serif;}
.select2-results__option{padding:8px 12px;font-size:13px;}
.select2-results__option--highlighted{background:#eff6ff!important;color:#1d4ed8!important;}
.s2-opt{display:flex;align-items:center;gap:10px;}
.s2-av{width:28px;height:28px;border-radius:50%;background:#2563eb;color:#fff;
    display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;}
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
            <li class="breadcrumb-item">Bulk Purchase Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">📦 Bulk Purchase Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalPurchases }} purchases &nbsp;·&nbsp;
                {{ number_format($totalGrossWt, 3) }}g gross &nbsp;·&nbsp;
                Net Payable ₹{{ number_format($totalNetPayable, 0) }}
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.bulk_purchase') }}" id="bpForm">

        {{-- Period pills --}}
        <div class="ppills mb-3">
            @foreach([
                'today'      => 'Today',   'yesterday'  => 'Yesterday',
                'this_week'  => 'This Week','last_week'  => 'Last Week',
                'this_month' => 'This Month','last_month' => 'Last Month',
                'this_year'  => 'This Year','last_year'  => 'Last Year',
                'custom'     => '📅 Custom',
            ] as $k => $l)
            <button type="button" class="pp {{ $period === $k ? 'on' : '' }}"
                    onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">

        {{-- Custom dates --}}
        <div id="crow" class="{{ $period === 'custom' ? '' : 'd-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom ?? $from }}" onchange="this.form.submit()">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to"   class="d-inp" value="{{ $dateTo ?? $to }}"   onchange="this.form.submit()">
        </div>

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
                <div class="flabel">Status</div>
                <select name="status" class="f-sel" onchange="this.form.submit()">
                    <option value="all"             {{ $status === 'all'             ? 'selected' : '' }}>All Status</option>
                    <option value="pending"         {{ $status === 'pending'         ? 'selected' : '' }}>Pending</option>
                    <option value="partially_split" {{ $status === 'partially_split' ? 'selected' : '' }}>Partially Split</option>
                    <option value="fully_split"     {{ $status === 'fully_split'     ? 'selected' : '' }}>Fully Split</option>
                </select>
            </div>

            {{-- Supplier Select2 --}}
            <div style="min-width:230px;">
                <div class="flabel">Supplier</div>
                <select name="contact_id" id="supplierFilter">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}"
                            data-phone="{{ $s->phone }}"
                            data-code="{{ $s->code }}"
                            {{ $contactId == $s->id ? 'selected' : '' }}>
                        {{ $s->name }}{{ $s->code ? ' ('.$s->code.')' : '' }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Search By toggle --}}
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-pno"      class="{{ $searchBy === 'purchase_no' ? 'on' : '' }}" onclick="setSearchBy('purchase_no')">Purchase No</button>
                    <button type="button" id="btn-supplier" class="{{ $searchBy === 'supplier'    ? 'on' : '' }}" onclick="setSearchBy('supplier')">Supplier</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>

            {{-- Search input --}}
            <div class="flex-grow-1">
                <div class="flabel" id="searchLabel">
                    {{ $searchBy === 'supplier' ? 'Supplier Name / Phone' : 'Purchase No / Invoice No' }}
                </div>
                <input type="text" name="search" class="f-inp w-100"
                       placeholder="{{ $searchBy === 'supplier' ? 'Search supplier name or phone…' : 'Search purchase no, invoice no…' }}"
                       value="{{ $search }}">
            </div>

            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-bl">
        <div class="sc-ico"><i class="feather-package"></i></div>
        <div class="sc-lbl">Total Purchases</div>
        <div class="sc-val">{{ number_format($totalPurchases) }}</div>
        <div class="sc-sub">{{ $totalPieces }} pieces</div>
    </div>
    <div class="sc sc-am">
        <div class="sc-ico">⚖️</div>
        <div class="sc-lbl">Gross Weight</div>
        <div class="sc-val">{{ number_format($totalGrossWt, 3) }} g</div>
        <div class="sc-sub">Split: {{ number_format($totalSplitWt, 3) }}g</div>
    </div>
    <div class="sc sc-gn">
        <div class="sc-ico"><i class="feather-layers"></i></div>
        <div class="sc-lbl">Remaining Weight</div>
        <div class="sc-val">{{ number_format($totalRemainingWt, 3) }} g</div>
        @php $splitPct = $totalGrossWt > 0 ? round(($totalSplitWt / $totalGrossWt) * 100, 1) : 0; @endphp
        <div class="sc-sub">{{ $splitPct }}% split so far</div>
    </div>
    <div class="sc sc-vl">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Net Payable</div>
        <div class="sc-val">₹{{ number_format($totalNetPayable, 0) }}</div>
        <div class="sc-sub">Taxable: ₹{{ number_format($totalTaxable, 0) }}</div>
    </div>
    <div class="sc sc-gy">
        <div class="sc-ico"><i class="feather-tag"></i></div>
        <div class="sc-lbl">Total Tax</div>
        <div class="sc-val">₹{{ number_format($totalTax, 0) }}</div>
        <div class="sc-sub">
            @if($totalDiscount > 0) Disc: ₹{{ number_format($totalDiscount, 0) }} @endif
            @if($totalTds > 0) · TDS: ₹{{ number_format($totalTds, 0) }} @endif
        </div>
    </div>
</div>

{{-- ── Deductions summary (if any) ── --}}
@if($totalDiscount > 0 || $totalTds > 0 || $totalTcs > 0)
<div class="ded-box">
    <div style="font-size:13px;font-weight:700;color:var(--sub);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;">
        📉 Deductions & Adjustments
    </div>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;">
        <div>
            <div style="font-size:11px;color:var(--sub);font-weight:600;margin-bottom:3px;">Grand Total</div>
            <div style="font-size:18px;font-weight:800;color:var(--txt);">₹{{ number_format($totalGrandTotal, 2) }}</div>
        </div>
        @if($totalDiscount > 0)
        <div>
            <div style="font-size:11px;color:#dc2626;font-weight:600;margin-bottom:3px;">— Discount</div>
            <div style="font-size:18px;font-weight:800;color:#dc2626;">₹{{ number_format($totalDiscount, 2) }}</div>
        </div>
        @endif
        @if($totalTds > 0)
        <div>
            <div style="font-size:11px;color:#7c3aed;font-weight:600;margin-bottom:3px;">— TDS</div>
            <div style="font-size:18px;font-weight:800;color:#7c3aed;">₹{{ number_format($totalTds, 2) }}</div>
        </div>
        @endif
        @if($totalTcs > 0)
        <div>
            <div style="font-size:11px;color:#d97706;font-weight:600;margin-bottom:3px;">+ TCS</div>
            <div style="font-size:18px;font-weight:800;color:#d97706;">₹{{ number_format($totalTcs, 2) }}</div>
        </div>
        @endif
        <div style="border-left:2px solid var(--bdr);padding-left:16px;">
            <div style="font-size:11px;color:#059669;font-weight:600;margin-bottom:3px;">= Net Payable</div>
            <div style="font-size:20px;font-weight:900;color:#059669;">₹{{ number_format($totalNetPayable, 2) }}</div>
        </div>
    </div>
</div>
@endif

{{-- ── Breakdown cards ── --}}
<div class="mgrid3">

    {{-- Metal Breakdown --}}
    <div class="dc" style="margin-bottom:0;">
        <div class="dh">
            <div class="dt"><div class="di i-am">⚡</div>Metal Breakdown</div>
        </div>
        @forelse($metalBreak as $m)
        @php
            $mc = match($m['metal']) {
                'gold'     => 'mp-g', 'silver' => 'mp-s',
                'platinum' => 'mp-p', default  => 'mp-o',
            };
            $splitPctM = $m['gross_wt'] > 0 ? round((($m['gross_wt'] - $m['remaining_wt']) / $m['gross_wt']) * 100, 1) : 0;
        @endphp
        <div class="br">
            <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">
                    <span class="br-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
                    <span style="font-size:11px;color:var(--sub);">{{ $m['pieces'] }} pcs</span>
                </div>
                <div style="font-size:11px;color:var(--sub);display:flex;gap:8px;">
                    <span style="color:#2563eb;font-weight:700;">{{ $m['gross_wt'] }}g gross</span>
                    <span style="color:#059669;font-weight:700;">{{ $m['remaining_wt'] }}g left</span>
                </div>
                <div class="split-bar-wrap">
                    <div class="split-bar-fill" style="width:{{ $splitPctM }}%;"></div>
                </div>
                <div style="font-size:10px;color:var(--sub);">{{ $splitPctM }}% split</div>
            </div>
            <div style="text-align:right;margin-left:12px;">
                <div style="font-weight:800;color:var(--txt);font-size:14px;">₹{{ number_format($m['total'], 0) }}</div>
                <div style="font-size:10px;color:var(--sub);">Tax: ₹{{ number_format($m['tax'], 0) }}</div>
            </div>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>

    {{-- Status Breakdown --}}
    <div class="dc" style="margin-bottom:0;">
        <div class="dh">
            <div class="dt"><div class="di i-bl"><i class="feather-activity"></i></div>Status Breakdown</div>
        </div>
        @php
            $stLabels = [
                'pending'         => ['Pending',          'stb-pending'],
                'partially_split' => ['Partially Split',  'stb-partially'],
                'fully_split'     => ['Fully Split',      'stb-fully'],
            ];
        @endphp
        @forelse($statusBreak as $s)
        @php [$slbl, $scls] = $stLabels[$s['status']] ?? [ucfirst($s['status']), 'stb-pending']; @endphp
        <div class="br">
            <div>
                <span class="stb {{ $scls }}">{{ $slbl }}</span>
                <div style="font-size:11px;color:var(--sub);margin-top:3px;">
                    {{ $s['count'] }} bills &nbsp;·&nbsp; {{ $s['gross_wt'] }}g
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-weight:800;color:var(--txt);">₹{{ number_format($s['total'], 0) }}</div>
            </div>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>

    {{-- Top Suppliers --}}
    <div class="dc" style="margin-bottom:0;">
        <div class="dh">
            <div class="dt"><div class="di i-gn"><i class="feather-users"></i></div>Top Suppliers</div>
        </div>
        @forelse($supplierBreak as $s)
        <div class="br">
            <div>
                <div style="font-weight:600;font-size:13px;">{{ $s['name'] }}</div>
                <div style="font-size:11px;color:var(--sub);">
                    {{ $s['count'] }} bills &nbsp;·&nbsp; {{ $s['gross_wt'] }}g
                    @if($s['phone']) &nbsp;·&nbsp; {{ $s['phone'] }} @endif
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-weight:800;color:var(--txt);">₹{{ number_format($s['total'], 0) }}</div>
            </div>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>
</div>

{{-- ── Main Purchases Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-bl"><i class="feather-list"></i></div>
            All Purchases ({{ $totalPurchases }})
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
            <i class="feather-download"></i> Export
        </a>
    </div>

    @if($purchases->isEmpty())
    <div class="empty-state">
        <i class="feather-package" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No purchases found for selected filters.
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Purchase No</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Metals</th>
                    <th class="text-center">Pieces</th>
                    <th class="text-center">Gross Wt (g)</th>
                    <th class="text-center">Remaining (g)</th>
                    <th class="text-center">Split %</th>
                    <th class="text-end">Taxable</th>
                    <th class="text-end">Tax</th>
                    <th class="text-end">Net Payable</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchases as $i => $p)
                @php
                    $metals   = $p->items->pluck('metal_type')->filter()->unique()->map('strtoupper')->join(' + ');
                    $grossWt  = round($p->items->sum('gross_weight'), 3);
                    $remWt    = round($p->items->sum('remaining_weight'), 3);
                    $splitWt  = round($grossWt - $remWt, 3);
                    $splitPct = $grossWt > 0 ? round(($splitWt / $grossWt) * 100, 1) : 0;
                    $netPay   = $p->net_payable ?? $p->grand_total ?? 0;
                    [$stlbl, $stcls] = match($p->status) {
                        'partially_split' => ['Partial', 'stb-partially'],
                        'fully_split'     => ['✓ Full',  'stb-fully'],
                        default           => ['Pending', 'stb-pending'],
                    };
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px;">{{ $i + 1 }}</td>
                    <td>
                        <a href="{{ route('purchases.show', $p) }}"
                           style="font-weight:700;color:var(--P);">{{ $p->purchase_no }}</a>
                        @if($p->invoice_no)
                        <div style="font-size:11px;color:var(--sub);">Inv: {{ $p->invoice_no }}</div>
                        @endif
                    </td>
                    <td style="color:var(--sub);">{{ $p->purchase_date->format('d M Y') }}</td>
                    <td>
                        @if($p->supplier)
                        <div style="font-weight:600;">{{ $p->supplier->name }}</div>
                        <div style="font-size:11px;color:var(--sub);">📞 {{ $p->supplier->phone }}</div>
                        @else
                        <span style="color:var(--sub);font-size:12px;">—</span>
                        @endif
                    </td>
                    <td>
                        @foreach($p->items->pluck('metal_type')->filter()->unique() as $mt)
                        @php $mc = match(strtolower($mt)) { 'gold' => 'mp-g', 'silver' => 'mp-s', default => 'mp-o' }; @endphp
                        <span class="br-pill {{ $mc }}" style="display:inline-block;margin-bottom:2px;">{{ strtoupper($mt) }}</span>
                        @endforeach
                    </td>
                    <td class="text-center" style="font-weight:700;">{{ $p->items->sum('pieces') }}</td>
                    <td class="text-center" style="font-weight:700;color:#2563eb;">{{ $grossWt }}</td>
                    <td class="text-center" style="color:#059669;font-weight:700;">{{ $remWt }}</td>
                    <td class="text-center">
                        <div style="font-size:12px;font-weight:700;color:{{ $splitPct >= 100 ? '#059669' : ($splitPct > 0 ? '#d97706' : '#6b7280') }};">
                            {{ $splitPct }}%
                        </div>
                        <div class="split-bar-wrap" style="width:60px;margin:3px auto 0;">
                            <div class="split-bar-fill" style="width:{{ $splitPct }}%;"></div>
                        </div>
                    </td>
                    <td class="text-end" style="font-size:12px;">₹{{ number_format($p->grand_taxable ?? 0, 2) }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);">₹{{ number_format($p->grand_tax ?? 0, 2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#059669;">₹{{ number_format($netPay, 2) }}</td>
                    <td class="text-center"><span class="stb {{ $stcls }}">{{ $stlbl }}</span></td>
                </tr>

                {{-- Metal line detail (expandable sub-rows) --}}
                @if($p->items->count() > 1)
                @foreach($p->items as $item)
                <tr style="background:#f8fbff;">
                    <td style="padding:6px 14px;"></td>
                    <td style="padding:6px 14px;" colspan="3">
                        <span style="font-size:11px;color:var(--sub);">↳</span>
                        @php $imc = match(strtolower($item->metal_type ?? '')) { 'gold' => 'mp-g', 'silver' => 'mp-s', default => 'mp-o' }; @endphp
                        <span class="br-pill {{ $imc }}" style="font-size:10px;">{{ strtoupper($item->metal_type ?? '—') }}</span>
                        @if($item->purity) <span style="font-size:11px;color:var(--sub);margin-left:4px;">{{ $item->purity }}</span> @endif
                    </td>
                    <td class="text-center" style="padding:6px 14px;font-size:12px;">{{ $item->pieces ?? '—' }}</td>
                    <td class="text-center" style="padding:6px 14px;font-size:12px;color:#2563eb;">{{ $item->gross_weight }}g</td>
                    <td class="text-center" style="padding:6px 14px;font-size:12px;color:#059669;">{{ $item->remaining_weight }}g</td>
                    <td class="text-center" style="padding:6px 14px;font-size:11px;color:var(--sub);">
                        ₹{{ number_format($item->rate_per_gram ?? 0, 2) }}/g
                    </td>
                    <td class="text-end" style="padding:6px 14px;font-size:12px;">₹{{ number_format($item->taxable_amount ?? 0, 2) }}</td>
                    <td class="text-end" style="padding:6px 14px;font-size:12px;color:var(--sub);">₹{{ number_format($item->total_tax_amount ?? 0, 2) }}</td>
                    <td class="text-end" style="padding:6px 14px;font-size:12px;font-weight:700;">₹{{ number_format($item->total_amount ?? 0, 2) }}</td>
                    <td style="padding:6px 14px;"></td>
                </tr>
                @endforeach
                @endif
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="5" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD);">
                        TOTAL ({{ $totalPurchases }} purchases)
                    </td>
                    <td class="text-center" style="font-weight:800;padding:12px 14px;">{{ $totalPieces }}</td>
                    <td class="text-center" style="font-weight:800;color:#2563eb;padding:12px 14px;">{{ number_format($totalGrossWt, 3) }}g</td>
                    <td class="text-center" style="font-weight:800;color:#059669;padding:12px 14px;">{{ number_format($totalRemainingWt, 3) }}g</td>
                    <td class="text-center" style="font-weight:800;padding:12px 14px;">{{ $splitPct ?? '' }}</td>
                    <td class="text-end" style="font-weight:800;padding:12px 14px;">₹{{ number_format($totalTaxable, 2) }}</td>
                    <td class="text-end" style="font-weight:800;padding:12px 14px;color:var(--sub);">₹{{ number_format($totalTax, 2) }}</td>
                    <td class="text-end" style="font-weight:900;color:#059669;font-size:15px;padding:12px 14px;">₹{{ number_format($totalNetPayable, 2) }}</td>
                    <td style="padding:12px 14px;"></td>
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
// ── Period pills ──────────────────────────────────────────────────────
function setPeriod(k) {
    document.getElementById('periodInput').value = k;
    document.getElementById('crow').classList.toggle('d-none', k !== 'custom');
    document.querySelectorAll('.pp').forEach(b => b.classList.remove('on'));
    event.target.classList.add('on');
    if (k !== 'custom') document.getElementById('bpForm').submit();
}

// ── Search By toggle ──────────────────────────────────────────────────
function setSearchBy(v) {
    document.getElementById('searchByInput').value = v;
    document.getElementById('btn-pno').classList.toggle('on',      v === 'purchase_no');
    document.getElementById('btn-supplier').classList.toggle('on', v === 'supplier');
    document.getElementById('searchLabel').textContent =
        v === 'supplier' ? 'Supplier Name / Phone' : 'Purchase No / Invoice No';
    document.getElementById('bpForm').submit();
}

// ── Select2 supplier filter ───────────────────────────────────────────
$(document).ready(function () {
    $('#supplierFilter').select2({
        placeholder: '🔍 Search by name or phone...',
        allowClear: true,
        matcher: function (params, data) {
            if (!params.term || params.term.trim() === '') return data;
            const term  = params.term.toLowerCase();
            const el    = data.element;
            const name  = (data.text || '').toLowerCase();
            const phone = (el?.dataset?.phone || '').toLowerCase();
            const code  = (el?.dataset?.code  || '').toLowerCase();
            if (name.includes(term) || phone.includes(term) || code.includes(term)) return data;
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

    $('#supplierFilter').on('change', function () {
        document.getElementById('bpForm').submit();
    });
});
</script>
@endpush