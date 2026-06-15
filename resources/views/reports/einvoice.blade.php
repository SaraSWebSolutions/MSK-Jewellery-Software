{{-- resources/views/reports/einvoice.blade.php --}}
@extends('layouts.app')
@section('title', 'E-Invoice Report')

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
.rp-head{background:linear-gradient(135deg,#1c1830 0%,#0f3460 60%,#16213e 100%);border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;border:1px solid rgba(59,130,246,.3);box-shadow:0 6px 32px rgba(59,130,246,.2);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:#93c5fd;}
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
/* Export buttons */
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}
.btn-json{background:#f59e0b;color:#fff;border:none;border-radius:9px;padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-json:hover{background:#d97706;color:#fff;}
.export-group{display:inline-flex;gap:8px;flex-wrap:wrap;align-items:center;}
.crow{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;}
.d-inp{border:1.5px solid var(--bdr);border-radius:9px;padding:6px 11px;font-size:13px;background:var(--bg);color:var(--txt);max-width:148px;}
.sgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:900px){.sgrid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.sgrid{grid-template-columns:1fr 1fr}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-b{background:#dbeafe;color:#2563eb}
.rt td,.rt th{padding:9px 12px;font-size:12px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}
.empty-state{padding:40px;text-align:center;color:var(--sub);}
.badge-supplier{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;background:#dbeafe;color:#1e40af;}
.req-badge{display:inline-block;font-size:10px;font-weight:700;color:#dc2626;background:#fee2e2;padding:2px 7px;border-radius:8px;margin-left:5px;}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">E-Invoice Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

{{-- ── Report Header ── --}}
<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">🧾 E-Invoice Report — Supplier Sales</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from !== $to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalSales }} invoice(s)
                &nbsp;·&nbsp; Total ₹{{ number_format($totalAmount, 2) }}
            </div>
        </div>

        {{-- ── Export Buttons Group ── --}}
        <div class="export-group">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex">
                <i class="feather-download"></i> Export CSV (Excel)
            </a>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'json']) }}" class="btn-json">
                <i class="feather-code"></i> Export JSON
            </a>
        </div>
    </div>
</div>

{{-- ── Filter Bar ── --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.einvoice') }}" id="einvoiceForm">
        <div class="ppills mb-3">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month','this_year'=>'This Year','custom'=>'📅 Custom'] as $k=>$l)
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
            {{-- Supplier select --}}
            <div style="min-width:220px;">
                <div class="flabel">Supplier <span class="req-badge">REQUIRED</span></div>
                <select name="supplier_id" class="f-sel w-100" onchange="this.form.submit()">
                    <option value="">— All Suppliers —</option>
                    @foreach($suppliers as $sup)
                    <option value="{{ $sup->id }}" {{ $supplierId == $sup->id ? 'selected' : '' }}>
                        {{ $sup->name }} @if($sup->gstin)({{ $sup->gstin }})@endif
                    </option>
                    @endforeach
                </select>
            </div>
            {{-- GSTIN search --}}
            <div style="min-width:200px;">
                <div class="flabel">GSTIN Search</div>
                <input type="text" name="gstin" class="f-inp" placeholder="Search by GSTIN…"
                    value="{{ $gstin }}" style="min-width:200px;">
            </div>
            {{-- Invoice search --}}
            <div style="flex:1;min-width:160px;">
                <div class="flabel">Invoice No</div>
                <input type="text" name="search" class="f-inp w-100"
                    placeholder="Search invoice…" value="{{ $search }}">
            </div>
            <button type="submit" class="btn-f">
                <i class="feather-search" style="font-size:13px;vertical-align:middle;margin-right:5px;"></i>Search
            </button>
        </div>
    </form>
</div>

{{-- ── KPI Cards ── --}}
<div class="sgrid">
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-file-text"></i></div>
        <div class="sc-lbl">Total Invoices</div>
        <div class="sc-val">{{ $totalSales }}</div>
        <div class="sc-sub">E-Invoice eligible</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Taxable Value</div>
        <div class="sc-val">₹{{ number_format($totalTaxable, 2) }}</div>
        <div class="sc-sub">Excl. GST</div>
    </div>
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-percent"></i></div>
        <div class="sc-lbl">Total GST</div>
        <div class="sc-val">₹{{ number_format($totalGst, 2) }}</div>
        <div class="sc-sub">CGST + SGST</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-dollar-sign"></i></div>
        <div class="sc-lbl">Total Invoice Value</div>
        <div class="sc-val">₹{{ number_format($totalAmount, 2) }}</div>
        <div class="sc-sub">Incl. GST + Round-off</div>
    </div>
</div>

{{-- ── Transactions Table ── --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-b"><i class="feather-list"></i></div>
            E-Invoice Transactions ({{ $totalSales }})
        </div>
        {{-- Table header export buttons --}}
        <div class="export-group">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px;">
                <i class="feather-download"></i> CSV
            </a>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'json']) }}" class="btn-json" style="font-size:12px;padding:5px 14px;">
                <i class="feather-code"></i> JSON
            </a>
        </div>
    </div>

    @if($sales->isEmpty())
    <div class="empty-state">
        <i class="feather-file-text" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
        No supplier sales found for selected filters
    </div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Supply Type</th>
                    <th>IGST On Intra</th>
                    <th>Doc Type</th>
                    <th>Doc Number</th>
                    <th>Doc Date</th>
                    <th>Buyer GSTIN</th>
                    <th>Buyer Name</th>
                    <th>Buyer State</th>
                    <th>Buyer Pin</th>
                    <th>Product</th>
                    <th>HSN</th>
                    <th class="text-end">Qty (g)</th>
                    <th>Unit</th>
                    <th class="text-end">Unit Price</th>
                    <th class="text-end">Gross Amt</th>
                    <th class="text-end">Taxable</th>
                    <th class="text-center">GST%</th>
                    <th class="text-end">SGST</th>
                    <th class="text-end">CGST</th>
                    <th class="text-end">Round Off</th>
                    <th class="text-end">Total Invoice</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $i => $s)
                @php
                    $buyer     = $s->customer;
                    $items     = $s->items;
                    $taxable   = round($items->sum(fn($it) => (float)($it->line_total_excl_gst ?? ($it->total ?? 0) / (1 + (((float)($it->cgst_rate??1.5)+(float)($it->sgst_rate??1.5))/100)))), 2);
                    $cgst      = round($s->cgst_amount ?? 0, 2);
                    $sgst      = round($s->sgst_amount ?? 0, 2);
                    $gstRate   = round(($items->avg('cgst_rate') ?? 1.5) + ($items->avg('sgst_rate') ?? 1.5), 1);
                    $grossWt   = round($items->sum('gross_weight'), 3);
                    $firstItem = $items->first();
                    $hsn       = $firstItem?->hsn_code ?? '711319';
                    $unitPrice = $grossWt > 0 ? round($taxable / $grossWt, 2) : 0;
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:11px;">{{ $i+1 }}</td>
                    <td><span class="badge-supplier">B2B</span></td>
                    <td style="font-size:11px;color:var(--sub);">N</td>
                    <td style="font-size:12px;font-weight:600;">INV</td>
                    <td>
                        <a href="{{ route('sales.show', $s) }}" style="font-weight:700;color:#2563eb;">{{ $s->invoice_no }}</a>
                        <div style="font-size:10px;color:var(--sub);">{{ \Carbon\Carbon::parse($s->sale_date)->format('d M Y') }}</div>
                    </td>
                    <td style="font-size:12px;">{{ \Carbon\Carbon::parse($s->sale_date)->format('d/m/Y') }}</td>
                    <td style="font-size:11px;font-weight:600;color:#1e40af;">{{ $buyer?->gstin ?? '—' }}</td>
                    <td>
                        <div style="font-weight:600;font-size:12px;">{{ $buyer?->name ?? 'Walk-in' }}</div>
                        @if($buyer?->phone)<div style="font-size:10px;color:var(--sub);">{{ $buyer->phone }}</div>@endif
                    </td>
                    <td style="font-size:11px;">{{ $buyer?->state ?? '—' }}</td>
                    <td style="font-size:11px;">{{ $buyer?->pincode ?? '—' }}</td>
                    <td style="font-size:11px;">{{ $firstItem?->product_name ?? '—' }}</td>
                    <td style="font-size:11px;font-weight:600;">{{ $hsn }}</td>
                    <td class="text-end" style="font-size:12px;font-weight:700;">{{ round($grossWt, 3) }}</td>
                    <td style="font-size:11px;">GMS</td>
                    <td class="text-end" style="font-size:12px;">₹{{ number_format($unitPrice, 2) }}</td>
                    <td class="text-end" style="font-size:12px;">₹{{ number_format($taxable, 2) }}</td>
                    <td class="text-end" style="font-size:12px;font-weight:700;">₹{{ number_format($taxable, 2) }}</td>
                    <td class="text-center" style="font-size:12px;font-weight:700;">{{ $gstRate }}%</td>
                    <td class="text-end" style="font-size:12px;color:#7c3aed;">₹{{ number_format($sgst, 2) }}</td>
                    <td class="text-end" style="font-size:12px;color:#7c3aed;">₹{{ number_format($cgst, 2) }}</td>
                    <td class="text-end" style="font-size:12px;color:var(--sub);">{{ $s->round_off != 0 ? number_format($s->round_off,2) : '—' }}</td>
                    <td class="text-end" style="font-weight:800;font-size:13px;color:#059669;">₹{{ number_format($s->total_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="12" style="font-weight:700;font-size:13px;padding:11px 12px;color:var(--PD);">
                        TOTALS ({{ $totalSales }} invoices)
                    </td>
                    <td class="text-end" style="font-weight:800;padding:11px 12px;">{{ number_format($totalGrossWt,3) }}</td>
                    <td style="padding:11px 12px;"></td>
                    <td style="padding:11px 12px;"></td>
                    <td class="text-end" style="font-weight:800;padding:11px 12px;">₹{{ number_format($totalTaxable,2) }}</td>
                    <td class="text-end" style="font-weight:800;padding:11px 12px;">₹{{ number_format($totalTaxable,2) }}</td>
                    <td style="padding:11px 12px;"></td>
                    <td class="text-end" style="font-weight:800;color:#7c3aed;padding:11px 12px;">₹{{ number_format($totalSgst,2) }}</td>
                    <td class="text-end" style="font-weight:800;color:#7c3aed;padding:11px 12px;">₹{{ number_format($totalCgst,2) }}</td>
                    <td style="padding:11px 12px;"></td>
                    <td class="text-end" style="font-weight:900;color:#059669;font-size:14px;padding:11px 12px;">₹{{ number_format($totalAmount,2) }}</td>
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
    if(k!=='custom')document.getElementById('einvoiceForm').submit();
}
</script>
@endpush