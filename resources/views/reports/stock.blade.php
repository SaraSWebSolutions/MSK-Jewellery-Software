{{-- resources/views/reports/stock.blade.php --}}
@extends('layouts.app')
@section('title', 'Stock Report')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root{--P:#905cc1;--PD:#6d3fa0;--PL:#f4eefb;--PM:#c4a0e8;
     --G:#f59e0b;--GN:#10b981;--B:#3b82f6;--R:#f87171;
     --bg:#f4f2f9;--card:#fff;--txt:#1c1830;--sub:#6b5f8a;--bdr:#e8e1f5;
     --rad:14px;--sh:0 2px 16px rgba(144,92,193,.08);}
*{font-family:'Outfit',sans-serif;}
.main-content{background:var(--bg)!important;}
.rp-head{background:linear-gradient(135deg,#0a1f12 0%,#0f2d1a 60%,#123520 100%);
    border-radius:var(--rad);padding:24px 28px;margin-bottom:18px;
    border:1px solid rgba(16,185,129,.3);box-shadow:0 6px 32px rgba(16,185,129,.12);}
.rp-head-title{font-size:22px;font-weight:900;color:#fff;margin-bottom:4px;}
.rp-head-sub{font-size:13px;color:#6ee7b7;}
.fbar{background:var(--card);border-radius:var(--rad);padding:16px 20px;
    box-shadow:var(--sh);border:1px solid var(--bdr);margin-bottom:18px;}
.frow{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;}
.flabel{font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--sub);margin-bottom:5px;}
.f-inp,.f-sel{border:1.5px solid var(--bdr);border-radius:9px;padding:7px 12px;
    font-size:13px;background:var(--bg);color:var(--txt);font-family:'Outfit',sans-serif;}
.f-inp:focus,.f-sel:focus{border-color:var(--P);outline:none;box-shadow:0 0 0 3px rgba(144,92,193,.12);}
.btn-f{background:var(--P);color:#fff;border:none;border-radius:9px;
    padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;}
.btn-ex{background:#10b981;color:#fff;border:none;border-radius:9px;
    padding:8px 18px;font-size:13px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.btn-ex:hover{background:#059669;color:#fff;}
.btn-clear{background:var(--bg);color:var(--sub);border:1.5px solid var(--bdr);
    border-radius:9px;padding:8px 14px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;}
.stoggle{display:flex;border:1.5px solid var(--bdr);border-radius:9px;overflow:hidden;background:var(--bg);}
.stoggle button{padding:7px 14px;font-size:12px;font-weight:600;border:none;
    background:transparent;color:var(--sub);cursor:pointer;transition:all .15s;}
.stoggle button.on{background:var(--P);color:#fff;}
.kgrid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:18px;}
@media(max-width:1100px){.kgrid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:700px){.kgrid{grid-template-columns:repeat(2,1fr)}}
.sc{border-radius:var(--rad);padding:18px 20px;box-shadow:var(--sh);border:1px solid transparent;position:relative;overflow:hidden;}
.sc::after{content:'';position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.1;}
.sc-p{background:linear-gradient(135deg,#f4eefb,#eaddf6);border-color:#d9bff0;}.sc-p::after{background:var(--P);}
.sc-g{background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fde68a;}.sc-g::after{background:var(--G);}
.sc-n{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-color:#a7f3d0;}.sc-n::after{background:var(--GN);}
.sc-b{background:linear-gradient(135deg,#eff6ff,#dbeafe);border-color:#bfdbfe;}.sc-b::after{background:var(--B);}
.sc-r{background:linear-gradient(135deg,#fff1f2,#fee2e2);border-color:#fecaca;}.sc-r::after{background:var(--R);}
.sc-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:11px;}
.sc-p .sc-ico{background:rgba(144,92,193,.15);color:var(--P);}
.sc-g .sc-ico{background:rgba(245,158,11,.15);color:#d97706;}
.sc-n .sc-ico{background:rgba(16,185,129,.15);color:#059669;}
.sc-b .sc-ico{background:rgba(59,130,246,.15);color:#2563eb;}
.sc-r .sc-ico{background:rgba(248,113,113,.15);color:#dc2626;}
.sc-lbl{font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--sub);margin-bottom:3px;}
.sc-val{font-size:20px;font-weight:900;color:var(--txt);line-height:1.1;}
.sc-sub{font-size:11px;color:var(--sub);margin-top:4px;}
.mbrk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;margin-bottom:18px;}
.mb-card{background:var(--card);border-radius:var(--rad);padding:18px;box-shadow:var(--sh);border:1px solid var(--bdr);}
.mb-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
.mb-pill{font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px;}
.mp-g{background:#fef3c7;color:#92400e}.mp-s{background:#f1f5f9;color:#475569}.mp-o{background:var(--PL);color:var(--PD)}
.mb-stat{display:flex;justify-content:space-between;font-size:12px;padding:5px 0;border-bottom:1px solid var(--bdr);}
.mb-stat:last-child{border:none}
.mb-stat-l{color:var(--sub)}.mb-stat-v{font-weight:700;color:var(--txt)}
.util-bar{height:6px;background:#f0ebfa;border-radius:4px;margin-top:10px;overflow:hidden;}
.util-fill{height:6px;background:var(--P);border-radius:4px;}
.dc{background:var(--card);border-radius:var(--rad);box-shadow:var(--sh);border:1px solid var(--bdr);overflow:hidden;margin-bottom:18px;}
.dh{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--bdr);}
.dt{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:var(--txt);}
.di{width:28px;height:28px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;}
.i-p{background:var(--PL);color:var(--P)}.i-g{background:#fef3c7;color:#d97706}
.i-n{background:#d1fae5;color:#059669}.i-b{background:#dbeafe;color:#2563eb}
.rt td,.rt th{padding:10px 14px;font-size:13px;vertical-align:middle;border-color:var(--bdr);}
.rt thead th{background:var(--bg);font-weight:700;font-size:10px;letter-spacing:.6px;text-transform:uppercase;color:var(--sub);}
.rt tbody tr:hover{background:#faf8ff;}
.stbadge{display:inline-flex;align-items:center;gap:3px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.st-in{background:#d1fae5;color:#065f46}.st-sold{background:#fee2e2;color:#991b1b}
.empty-state{padding:40px;text-align:center;color:var(--sub);}
.profit-tag{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:700;}
.pt-pos{background:#d1fae5;color:#065f46}.pt-neg{background:#fee2e2;color:#991b1b}
</style>
@endpush

@section('content')
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Reports</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Stock Report</li>
        </ul>
    </div>
</div>

<div class="main-content">

<div class="rp-head">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="rp-head-title">📦 Stock Report</div>
            <div class="rp-head-sub">
                Current inventory snapshot &nbsp;·&nbsp;
                {{ $totalItems }} total &nbsp;·&nbsp;
                {{ $inStockItems->count() }} in stock &nbsp;·&nbsp;
                {{ $soldItems->count() }} sold
            </div>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="btn-ex">
            <i class="feather-download"></i> Export Excel
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="fbar">
    <form method="GET" action="{{ route('reports.stock') }}">
        <div class="frow">
            <div>
                <div class="flabel">Status</div>
                <select name="status" class="f-sel">
                    <option value="all"      {{ $status==='all'?'selected':'' }}>All Status</option>
                    <option value="in_stock" {{ $status==='in_stock'?'selected':'' }}>In Stock</option>
                    <option value="sold"     {{ $status==='sold'?'selected':'' }}>Sold</option>
                </select>
            </div>
            <div>
                <div class="flabel">Metal</div>
                <select name="metal" class="f-sel">
                    <option value="all" {{ $metal==='all'?'selected':'' }}>All Metals</option>
                    @foreach($metalOptions as $m)
                    <option value="{{ $m }}" {{ $metal===$m?'selected':'' }}>{{ ucfirst($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <div class="flabel">Product Type</div>
                <select name="type" class="f-sel">
                    <option value="all" {{ $type==='all'?'selected':'' }}>All Types</option>
                    @foreach($typeOptions as $t)
                    <option value="{{ $t }}" {{ $type===$t?'selected':'' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <div class="flabel">Search By</div>
                <div class="stoggle">
                    <button type="button" id="btn-tag" class="{{ $searchBy==='tag'?'on':'' }}" onclick="setSearchBy('tag')">Tag / HUID</button>
                    <button type="button" id="btn-product" class="{{ $searchBy==='product'?'on':'' }}" onclick="setSearchBy('product')">Product</button>
                </div>
                <input type="hidden" name="search_by" id="searchByInput" value="{{ $searchBy }}">
            </div>
            <div class="flex-grow-1">
                <div class="flabel" id="searchLabel">{{ $searchBy==='product'?'Product Name':'Tag No / HUID' }}</div>
                <input type="text" name="search" class="f-inp w-100"
                    placeholder="{{ $searchBy==='product'?'Search product name…':'Search tag no, HUID…' }}"
                    value="{{ $search }}">
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-f">Filter</button>
                <a href="{{ route('reports.stock') }}" class="btn-clear">Clear</a>
            </div>
        </div>
    </form>
</div>

{{-- KPI Cards --}}
<div class="kgrid">
    <div class="sc sc-p">
        <div class="sc-ico"><i class="feather-layers"></i></div>
        <div class="sc-lbl">Total Items</div>
        <div class="sc-val">{{ number_format($totalItems) }}</div>
        <div class="sc-sub">All stock items</div>
    </div>
    <div class="sc sc-n">
        <div class="sc-ico"><i class="feather-check-circle"></i></div>
        <div class="sc-lbl">In Stock</div>
        <div class="sc-val">{{ number_format($inStockItems->count()) }}</div>
        <div class="sc-sub">{{ $totalItems>0?round(($inStockItems->count()/$totalItems)*100,1):0 }}% of total</div>
    </div>
    <div class="sc sc-r">
        <div class="sc-ico"><i class="feather-shopping-bag"></i></div>
        <div class="sc-lbl">Sold</div>
        <div class="sc-val">{{ number_format($soldItems->count()) }}</div>
        <div class="sc-sub">{{ $totalItems>0?round(($soldItems->count()/$totalItems)*100,1):0 }}% sold</div>
    </div>
    <div class="sc sc-g">
        <div class="sc-ico"><i class="feather-dollar-sign"></i></div>
        <div class="sc-lbl">Stock Cost Value</div>
        <div class="sc-val">₹{{ number_format($inStockCost,0) }}</div>
        <div class="sc-sub">In-stock items only</div>
    </div>
    <div class="sc sc-b">
        <div class="sc-ico"><i class="feather-trending-up"></i></div>
        <div class="sc-lbl">Potential Profit</div>
        <div class="sc-val">₹{{ number_format($potentialProfit,0) }}</div>
        <div class="sc-sub">Sale − Cost (in stock)</div>
    </div>
</div>

{{-- Metal Breakdown Cards --}}
@if($metalBreak->isNotEmpty())
<div style="margin-bottom:18px">
    <div style="font-size:13px;font-weight:700;color:var(--txt);margin-bottom:12px;padding-left:2px">Metal-wise Stock Breakdown</div>
    <div class="mbrk-grid">
        @foreach($metalBreak as $m)
        @php $mc=match($m['metal']){'gold'=>'mp-g','silver'=>'mp-s',default=>'mp-o'};
              $util=$m['total']>0?round(($m['sold']/$m['total'])*100,1):0;@endphp
        <div class="mb-card">
            <div class="mb-head">
                <span class="mb-pill {{ $mc }}">{{ ucfirst($m['metal']) }}</span>
                <span style="font-size:11px;color:var(--sub)">{{ $util }}% sold</span>
            </div>
            <div class="mb-stat"><span class="mb-stat-l">Total Items</span><span class="mb-stat-v">{{ $m['total'] }}</span></div>
            <div class="mb-stat"><span class="mb-stat-l">In Stock</span><span class="mb-stat-v" style="color:var(--GN)">{{ $m['in_stock'] }}</span></div>
            <div class="mb-stat"><span class="mb-stat-l">Sold</span><span class="mb-stat-v" style="color:var(--R)">{{ $m['sold'] }}</span></div>
            <div class="mb-stat"><span class="mb-stat-l">Gross Wt</span><span class="mb-stat-v">{{ $m['gross_wt'] }}g</span></div>
            <div class="mb-stat"><span class="mb-stat-l">Cost Value</span><span class="mb-stat-v">₹{{ number_format($m['cost_val'],0) }}</span></div>
            <div class="mb-stat"><span class="mb-stat-l">Sale Value</span><span class="mb-stat-v" style="color:var(--P)">₹{{ number_format($m['sale_val'],0) }}</span></div>
            <div class="util-bar"><div class="util-fill" style="width:{{ $util }}%"></div></div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Stock Table --}}
<div class="dc">
    <div class="dh">
        <div class="dt">
            <div class="di i-p"><i class="feather-list"></i></div>
            Stock Items ({{ $totalItems }})
            <span style="font-size:11px;font-weight:400;color:var(--sub)">
                · Gross {{ number_format($totalGrossWt,3) }}g · Net {{ number_format($totalNetWt,3) }}g
            </span>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="btn-ex" style="font-size:12px;padding:5px 14px">
            <i class="feather-download"></i> Export
        </a>
    </div>
    @if($items->isEmpty())
    <div class="empty-state"><i class="feather-package" style="font-size:36px;display:block;margin-bottom:10px;opacity:.4"></i>No stock items found</div>
    @else
    <div class="table-responsive">
        <table class="table mb-0 rt">
            <thead>
                <tr>
                    <th>#</th><th>Tag No</th><th>Product</th><th>Metal</th><th>Purity</th>
                    <th>HUID</th><th>Gross Wt</th><th>Net Wt</th>
                    <th>Status</th><th>Cost Price</th><th>Sale Price</th><th class="text-end">Margin</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i=>$item)
                @php
                    $margin = $item->sale_price - $item->cost_price;
                    $mPct   = $item->cost_price > 0 ? round(($margin/$item->cost_price)*100,1) : 0;
                @endphp
                <tr>
                    <td style="color:var(--sub);font-size:12px">{{ $i+1 }}</td>
                    <td style="font-weight:700;color:var(--P)">{{ $item->tag_no }}</td>
                    <td>
                        <div style="font-weight:600">{{ $item->product_name }}</div>
                        <div style="font-size:11px;color:var(--sub)">{{ $item->product_type }}</div>
                    </td>
                    <td>
                        <span class="mb-pill {{ strtolower($item->metal_type??'')==='gold'?'mp-g':(strtolower($item->metal_type??'')==='silver'?'mp-s':'mp-o') }}">
                            {{ strtoupper($item->metal_type??'—') }}
                        </span>
                    </td>
                    <td style="font-size:12px">{{ $item->purity??'—' }}</td>
                    <td style="font-size:11px;color:var(--sub)">{{ $item->huid_number??'—' }}</td>
                    <td style="font-size:12px">{{ $item->gross_weight }}g</td>
                    <td style="font-size:12px">{{ $item->net_weight }}g</td>
                    <td>
                        <span class="stbadge {{ $item->status==='in_stock'?'st-in':'st-sold' }}">
                            {{ $item->status==='in_stock'?'✓ In Stock':'✗ Sold' }}
                        </span>
                    </td>
                    <td style="font-weight:700;color:var(--txt)">₹{{ number_format($item->cost_price,2) }}</td>
                    <td style="font-weight:700;color:var(--GN)">₹{{ number_format($item->sale_price,2) }}</td>
                    <td style="text-align:right">
                        <span class="profit-tag {{ $margin>=0?'pt-pos':'pt-neg' }}">
                            {{ $margin>=0?'+':'' }}₹{{ number_format($margin,0) }} ({{ $mPct }}%)
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--PL);">
                    <td colspan="9" style="font-weight:700;font-size:13px;padding:12px 14px;color:var(--PD)">TOTAL ({{ $totalItems }} items)</td>
                    <td style="font-weight:800;color:var(--P);padding:12px 14px">₹{{ number_format($totalCostVal,2) }}</td>
                    <td style="font-weight:800;color:var(--GN);padding:12px 14px">₹{{ number_format($totalSaleVal,2) }}</td>
                    <td style="text-align:right;padding:12px 14px">
                        <span class="profit-tag {{ ($totalSaleVal-$totalCostVal)>=0?'pt-pos':'pt-neg' }}">
                            +₹{{ number_format($totalSaleVal-$totalCostVal,0) }}
                        </span>
                    </td>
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
function setSearchBy(v){
    document.getElementById('searchByInput').value=v;
    document.getElementById('btn-tag').classList.toggle('on',v==='tag');
    document.getElementById('btn-product').classList.toggle('on',v==='product');
    document.getElementById('searchLabel').textContent=v==='product'?'Product Name':'Tag No / HUID';
}
</script>
@endpush