{{-- resources/views/reports/purchase.blade.php --}}
@extends('layouts.app')
@section('title', 'Purchase Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{--P:#905cc1;--PD:#6d3fa0;--PL:#f4eefb;--PM:#c4a0e8;
     --G:#f59e0b;--GN:#10b981;--B:#3b82f6;--R:#f87171;
     --bg:#f4f2f9;--card:#fff;--txt:#1c1830;--sub:#6b5f8a;--bdr:#e8e1f5;
     --rad:14px;--sh:0 2px 16px rgba(144,92,193,.08);}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}
.rp-head{background:linear-gradient(135deg,#1c1830 0%,#102040 60%,#0a1e3a 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    border:1px solid rgba(59,130,246,.3);box-shadow:0 6px 32px rgba(59,130,246,.15);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:#93c5fd;}
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);}
.f-inp:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(144,92,193,.12);}
.ppills{display:flex;flex-wrap:wrap;gap:5px;}
.pp{padding:6px 14px;border-radius:30px;font-size:12px;font-weight:600;
    border:1.5px solid var(--bdr);background:var(--bg);color:var(--sub);
    cursor:pointer;transition:all .15s;white-space:nowrap;}
.pp:hover{background:var(--PL);border-color:var(--PM);color:var(--PD);}
.pp.on{background:var(--P);border-color:var(--P);color:#fff;}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;
    padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;}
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
.sgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1000px){.sgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);
    border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:22px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}
.mgrid2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;}
@media(max-width:768px){.mgrid2{grid-template-columns:1fr}}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-p{background:var(--PL);color:var(--P)}.i-g{background:#fef3c7;color:#d97706}
.i-n{background:#d1fae5;color:#059669}.i-b{background:#dbeafe;color:#2563eb}
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}
.br{display:flex;justify-content:space-between;align-items:center;padding:10px 18px;border-bottom:1px solid var(--bdr);}
.br:last-child{border:none}
.br-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e}.mp-s{background:#f1f5f9;color:#475569}.mp-o{background:var(--PL);color:var(--PD)}
.stbadge{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.st-in{background:#d1fae5;color:#065f46}.st-sold{background:#fee2e2;color:#991b1b}
.empty-state{padding:40px;text-align:center;color:var(--sub);}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Purchase Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">📦 Purchase Report</div>
            <div class="rp-head-sub">
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                @if($from!==$to) → {{ \Carbon\Carbon::parse($to)->format('d M Y') }} @endif
                &nbsp;·&nbsp; {{ $totalItems }} items &nbsp;·&nbsp; ₹{{ number_format($totalCost,0) }} cost value
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.purchase') }}">
        <div class="ppills mb-3">
            @foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week',
                      'last_week'=>'Last Week','this_month'=>'This Month','last_month'=>'Last Month',
                      'this_year'=>'This Year','last_year'=>'Last Year','custom'=>'📅 Custom'] as $k=>$l)
            <button type="button" class="pp {{ $period===$k?'on':'' }}" onclick="setPeriod('{{ $k }}')">{{ $l }}</button>
            @endforeach
        </div>
        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">
        <div id="crow" class="{{ $period==='custom'?'':'d-none' }} crow mb-3">
            <input type="date" name="date_from" class="d-inp" value="{{ $dateFrom??$from }}">
            <span style="color:var(--sub)">→</span>
            <input type="date" name="date_to" class="d-inp" value="{{ $dateTo??$to }}">
        </div>
        <div class="frow">
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-tag" class="{{ $searchBy==='tag'?'on':'' }}" onclick="setSearchBy('tag')">Tag / HUID</button>
                    <button type="button" id="btn-supplier" class="{{ $searchBy==='supplier'?'on':'' }}" onclick="setSearchBy('supplier')">Supplier</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>
            <div class="flex-grow-1">
                <div class="flabel" id="searchLabel">{{ $searchBy==='supplier'?'Supplier Name':'Tag No / HUID / Product' }}</div>
                <input type="text" name="search" class="f-inp w-100"
                    placeholder="{{ $searchBy==='supplier'?'Search supplier name…':'Search tag no, HUID, product…' }}"
                    value="{{ $search }}">
            </div>
            <button type="submit" class="btn-f">Apply Filter</button>
        </div>
    </form>
</div>

{{-- KPI --}}
<div class="sgrid">
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-package"></i></div>
        <div class="sc-lbl">Items Purchased</div>
        <div class="sc-val">{{ number_format($totalItems) }}</div>
        <div class="sc-sub">In-Stock: {{ $inStock }} · Sold: {{ $sold }}</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-dollar-sign"></i></div>
        <div class="sc-lbl">Total Cost Value</div>
        <div class="sc-val">₹{{ number_format($totalCost,2) }}</div>
        <div class="sc-sub">Avg ₹{{ number_format($avgCost,0) }} / item</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Total Sale Value</div>
        <div class="sc-val">₹{{ number_format($totalSaleVal,2) }}</div>
        <div class="sc-sub">Potential: ₹{{ number_format($totalSaleVal-$totalCost,0) }}</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-disc"></i></div>
        <div class="sc-lbl">Gross Weight</div>
        <div class="sc-val">{{ number_format($totalGrossWt,3) }} g</div>
        <div class="sc-sub">Net: {{ number_format($totalNetWt,3) }} g</div>
    </div>
</div>

{{-- Metal + Type breakdown --}}
<div class="mgrid2">
    <div class="dc" style="margin-bottom:0">
        <div class="dh"><div class="dt"><div class="di i-g"><i class="feather-zap"></i></div>Metal Breakdown</div></div>
        @forelse($metalBreak as $m)
        @php $mc=match($m['metal']){'gold'=>'mp-g','silver'=>'mp-s',default=>'mp-o'};@endphp
        <div class="br">
            <div>
                <span class="br-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
                <span style="font-size:11px;color:var(--sub);margin-left:6px">{{ $m['pieces'] }} pcs · {{ $m['gross_wt'] }}g</span>
            </div>
            <div style="text-align:right">
                <div style="font-weight:800;font-size:13px;color:var(--txt)">₹{{ number_format($m['cost'],0) }}</div>
                <div style="font-size:11px;color:var(--sub)">Sale: ₹{{ number_format($m['sale_val'],0) }}</div>
            </div>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>
    <div class="dc" style="margin-bottom:0">
        <div class="dh"><div class="dt"><div class="di i-p"><i class="feather-grid"></i></div>Product Type Breakdown</div></div>
        @forelse($typeBreak as $t)
        <div class="br">
            <div>
                <span style="font-weight:600;font-size:13px;color:var(--txt)">{{ $t['type'] }}</span>
                <span style="font-size:11px;color:var(--sub);margin-left:8px">{{ $t['pieces'] }} pcs</span>
            </div>
            <span style="font-weight:800;color:var(--P)">₹{{ number_format($t['cost'],0) }}</span>
        </div>
        @empty
        <div class="empty-state">No data</div>
        @endforelse
    </div>
</div>

{{-- Items Table --}}
<div class="dc">
    <div class="dh">
        <div class="dt"><div class="di i-b"><i class="feather-list"></i></div>Purchase Items ({{ $totalItems }})</div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px">
            <i class="feather-download"></i> Export
        </a>
    </div>
    @if($items->isEmpty())
    <div class="empty-state"><i class="feather-package" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4"></i>No purchases found</div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th><th>Tag No</th><th>Product</th><th>Metal</th><th>Purity</th>
                    <th>Gross Wt</th><th>Net Wt</th><th>HUID</th>
                    <th>Status</th><th>Cost Price</th><th class="text-end">Sale Price</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i=>$item)
                <tr>
                    <td style="color:var(--sub);font-size:12px">{{ $i+1 }}</td>
                    <td style="font-weight:700;color:var(--P)">{{ $item->tag_no }}</td>
                    <td>
                        <div style="font-weight:600">{{ $item->product_name }}</div>
                        <div style="font-size:11px;color:var(--sub)">{{ $item->product_type }}</div>
                    </td>
                    <td>
                        <span class="br-pill {{ strtolower($item->metal_type??'')==='gold'?'mp-g':(strtolower($item->metal_type??'')==='silver'?'mp-s':'mp-o') }}">
                            {{ strtoupper($item->metal_type??'—') }}
                        </span>
                    </td>
                    <td style="font-size:12px">{{ $item->purity??'—' }}</td>
                    <td style="font-size:12px">{{ $item->gross_weight }}g</td>
                    <td style="font-size:12px">{{ $item->net_weight }}g</td>
                    <td style="font-size:11px;color:var(--sub)">{{ $item->huid_number??'—' }}</td>
                    <td>
                        <span class="stbadge {{ $item->status==='in_stock'?'st-in':'st-sold' }}">
                            {{ $item->status==='in_stock'?'✓ In Stock':'✗ Sold' }}
                        </span>
                    </td>
                    <td style="font-weight:700;color:var(--txt)">₹{{ number_format($item->cost_price,2) }}</td>
                    <td style="text-align:right;font-weight:800;color:var(--GN)">₹{{ number_format($item->sale_price,2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="9" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD)">TOTAL ({{ $totalItems }} items)</td>
                    <td style="font-weight:800;color:var(--P);padding:12px 14px">₹{{ number_format($totalCost,2) }}</td>
                    <td style="text-align:right;font-weight:900;color:var(--GN);font-size:15px;padding:12px 14px">₹{{ number_format($totalSaleVal,2) }}</td>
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
}
function setSearchBy(v){
    document.getElementById('searchByInput').value=v;
    document.getElementById('btn-tag').classList.toggle('on',v==='tag');
    document.getElementById('btn-supplier').classList.toggle('on',v==='supplier');
    document.getElementById('searchLabel').textContent=v==='supplier'?'Supplier Name':'Tag No / HUID / Product';
}
</script>
@endpush