<html>
<head>
<meta charset="UTF-8">
<style>
body { font-family: Arial, sans-serif; font-size: 10pt; }
table { border-collapse: collapse; width: 100%; }
td, th { border: 1px solid #ccc; padding: 4px 8px; }
.shop-name { font-size:14pt; font-weight:bold; text-align:center; background:#1a3558; color:#fff; }
.shop-addr { font-size:9pt; text-align:center; background:#1a3558; color:#ddd; }
.rpt-title { font-size:11pt; font-weight:bold; text-align:center; background:#1e40af; color:#fff; }
.col-header { font-weight:bold; background:#1a3558; color:#fff; text-align:center; font-size:10pt; }
.group-header { font-weight:bold; background:#eff6ff; color:#1e3a5f; font-size:10pt; }
.data-row td { background:#ffffff; }
.data-row:nth-child(even) td { background:#f9fafb; }
.subtotal-row td { font-weight:bold; background:#fef9c3; }
.grand-total td { font-weight:bold; background:#1a3558; color:#fff; font-size:11pt; }
.num { text-align:right; }
.ctr { text-align:center; }
.blank { background:#f8fafc; border:none; }
.in-stock { color:#059669; font-weight:bold; }
.sold { color:#dc2626; font-weight:bold; }
</style>
</head>
<body>
<table>
    {{-- ── Shop header ── --}}
    <tr><td colspan="12" class="shop-name">{{ $shopName }}</td></tr>
    <tr><td colspan="12" class="shop-addr">{{ $shopAddress }}</td></tr>
    <tr><td colspan="12" class="rpt-title">
        STOCK REPORT — {{ strtoupper($tabLabel) }}
        @if($from || $to)
            &nbsp;|&nbsp; Period:
            {{ $from ? \Carbon\Carbon::parse($from)->format('d-M-Y') : 'Start' }}
            to
            {{ $to ? \Carbon\Carbon::parse($to)->format('d-M-Y') : 'Today' }}
        @else
            &nbsp;|&nbsp; All Dates
        @endif
        @if($status !== 'all') &nbsp;|&nbsp; Status: {{ ucfirst(str_replace('_',' ',$status)) }} @endif
    </td></tr>
    <tr><td colspan="12" class="blank">&nbsp;</td></tr>

    {{-- ════════════════════════════════════════════════════════
         MASTER TAB  →  flat tag-wise rows, sub-grouped by product
         ════════════════════════════════════════════════════════ --}}
    @if($tab === 'master')

        @php
            $grandTotal=0; $grandInStock=0; $grandSold=0;
            $grandTotalWt=0; $grandSoldWt=0; $grandBalWt=0;
            $groupNum=0;
        @endphp

        {{-- Column headers (12 cols) --}}
        <tr>
            <th class="col-header">#</th>
            <th class="col-header">Tag No</th>
            <th class="col-header">Product Name</th>
            <th class="col-header">Sub Type</th>
            <th class="col-header">Category</th>
            <th class="col-header">Metal / Purity</th>
            <th class="col-header">HUID</th>
            <th class="col-header">Gross Wt (g)</th>
            <th class="col-header">Net Wt (g)</th>
            <th class="col-header">Status</th>
            <th class="col-header">Purchase No</th>
            <th class="col-header">Split Date</th>
        </tr>

        @php $rowNum = 0; @endphp
        @foreach($grouped as $productName => $groupItems)
            @php
                $groupInStock = $groupItems->filter(fn($i) => $i['status'] === 'in_stock');
                $groupSold    = $groupItems->filter(fn($i) => $i['status'] === 'sold');
                $groupTotalWt = round($groupItems->sum('net_weight'), 3);
                $groupSoldWt  = round($groupSold->sum('net_weight'), 3);
                $groupBalWt   = round($groupInStock->sum('net_weight'), 3);
                $groupNum++;

                $grandTotal   += $groupItems->count();
                $grandInStock += $groupInStock->count();
                $grandSold    += $groupSold->count();
                $grandTotalWt += $groupTotalWt;
                $grandSoldWt  += $groupSoldWt;
                $grandBalWt   += $groupBalWt;
            @endphp

            {{-- Product group header --}}
            <tr style="background:#eff6ff;">
                <td colspan="7" style="font-weight:bold;color:#1e3a5f;font-size:10pt;">
                    {{ $groupNum }}. {{ $productName }}
                    &nbsp;({{ $groupItems->count() }} pcs &middot; In Stock: {{ $groupInStock->count() }} &middot; Sold: {{ $groupSold->count() }})
                </td>
                <td class="num" style="font-weight:bold;color:#1e3a5f;">{{ number_format($groupTotalWt,3) }}</td>
                <td class="num" style="font-weight:bold;color:#dc2626;">{{ number_format($groupSoldWt,3) }}</td>
                <td class="num" style="font-weight:bold;color:#059669;" colspan="3">Bal: {{ number_format($groupBalWt,3) }}g</td>
            </tr>

            {{-- Individual tag rows --}}
            @foreach($groupItems as $item)
            @php $rowNum++; @endphp
            <tr class="data-row">
                <td class="ctr" style="color:#94a3b8;font-size:9pt;">{{ $rowNum }}</td>
                <td style="font-family:monospace;font-weight:bold;color:#15803d;">{{ $item['tag_no'] ?? '—' }}</td>
                <td>{{ $item['product_master_name'] ?? $item['product_name'] ?? '—' }}</td>
                <td style="color:#7c3aed;font-size:9pt;">{{ $item['sub_type_name'] ?? '—' }}</td>
                <td style="font-size:9pt;">{{ $item['category_name'] ?? '—' }}</td>
                <td style="font-size:9pt;">{{ strtoupper($item['metal_type'] ?? '—') }}{{ $item['purity'] ? ' · '.$item['purity'] : '' }}</td>
                <td style="font-family:monospace;font-size:9pt;">{{ $item['huid_number'] ?? '—' }}</td>
                <td class="num">{{ number_format($item['gross_weight'] ?? 0, 3) }}</td>
                <td class="num" style="font-weight:bold;">{{ number_format($item['net_weight'] ?? 0, 3) }}</td>
                <td class="ctr {{ $item['status'] === 'in_stock' ? 'in-stock' : 'sold' }}">
                    {{ $item['status'] === 'in_stock' ? 'In Stock' : ucfirst(str_replace('_',' ',$item['status'])) }}
                </td>
                <td style="font-size:9pt;">{{ $item['purchase_no'] ?? '—' }}</td>
                <td style="font-size:9pt;">{{ $item['split_date'] ?? '—' }}</td>
            </tr>
            @endforeach

            {{-- Spacer between product groups --}}
            <tr><td colspan="12" style="background:#f8fafc;border:none;height:4px;"></td></tr>

        @endforeach

        {{-- Grand Total (master) --}}
        <tr><td colspan="12" class="blank">&nbsp;</td></tr>
        <tr class="grand-total">
            <td colspan="7"><b>GRAND TOTAL — {{ $grandTotal }} items</b></td>
            <td class="num"><b>{{ number_format($grandTotalWt, 3) }}</b></td>
            <td class="num"><b>{{ number_format($grandBalWt, 3) }}</b></td>
            <td class="ctr"><b>In Stock: {{ $grandInStock }}</b></td>
            <td class="ctr"><b>Sold: {{ $grandSold }}</b></td>
            <td></td>
        </tr>

    {{-- ════════════════════════════════════════════════════════
         OTHER TABS  →  summary grouped rows (category / type / subtype)
         ════════════════════════════════════════════════════════ --}}
    @else

        {{-- Column headers change per tab (9 cols) --}}
        <tr>
            <th class="col-header" style="width:5%">#</th>
            @if($tab === 'category')
                <th class="col-header" style="width:30%">Category</th>
                <th class="col-header">Metals</th>
                <th class="col-header"></th>
            @elseif($tab === 'type')
                <th class="col-header" style="width:25%">Product Type</th>
                <th class="col-header">Category</th>
                <th class="col-header"></th>
            @else {{-- subtype --}}
                <th class="col-header" style="width:22%">Sub Type</th>
                <th class="col-header">Product Type</th>
                <th class="col-header">Category</th>
            @endif
            <th class="col-header ctr">Total Pcs</th>
            <th class="col-header ctr">In Stock</th>
            <th class="col-header ctr">Sold</th>
            <th class="col-header num">Total Wt (g)</th>
            <th class="col-header num">Sold Wt (g)</th>
            <th class="col-header num">Balance Wt (g)</th>
        </tr>

        @php
            $grandTotal   = 0; $grandInStock = 0; $grandSold = 0;
            $grandTotalWt = 0; $grandSoldWt  = 0; $grandBalWt = 0;
            $rowNum = 0;
        @endphp

        @foreach($grouped as $groupName => $groupItems)
        @php
            $inStock  = $groupItems->filter(fn($i) => $i['status'] === 'in_stock');
            $sold     = $groupItems->filter(fn($i) => $i['status'] === 'sold');
            $totalWt  = round($groupItems->sum('net_weight'), 3);
            $soldWt   = round($sold->sum('net_weight'), 3);
            $balWt    = round($inStock->sum('net_weight'), 3);

            $grandTotal   += $groupItems->count();
            $grandInStock += $inStock->count();
            $grandSold    += $sold->count();
            $grandTotalWt += $totalWt;
            $grandSoldWt  += $soldWt;
            $grandBalWt   += $balWt;
            $rowNum++;

            $firstItem = $groupItems->first();
            $metals = $groupItems->pluck('metal_type')->filter()->unique()->map('strtoupper')->join(' + ');
        @endphp
        <tr class="data-row">
            <td class="ctr">{{ $rowNum }}</td>
            @if($tab === 'category')
                <td><b>{{ $groupName }}</b></td>
                <td>{{ $metals }}</td>
                <td></td>
            @elseif($tab === 'type')
                <td><b>{{ $groupName }}</b></td>
                <td>{{ $firstItem['category_name'] ?? '—' }}</td>
                <td></td>
            @else
                <td><b>{{ $groupName }}</b></td>
                <td>{{ $firstItem['product_type_name'] ?? '—' }}</td>
                <td>{{ $firstItem['category_name'] ?? '—' }}</td>
            @endif
            <td class="ctr">{{ $groupItems->count() }}</td>
            <td class="ctr in-stock">{{ $inStock->count() }}</td>
            <td class="ctr sold">{{ $sold->count() }}</td>
            <td class="num">{{ number_format($totalWt, 3) }}</td>
            <td class="num sold">{{ $soldWt > 0 ? number_format($soldWt, 3) : '—' }}</td>
            <td class="num in-stock">{{ number_format($balWt, 3) }}</td>
        </tr>
        @endforeach

        {{-- Grand Total (other tabs) --}}
        <tr><td colspan="9" class="blank">&nbsp;</td></tr>
        <tr class="grand-total">
            <td colspan="4"><b>GRAND TOTAL</b></td>
            <td class="ctr"><b>{{ $grandTotal }}</b></td>
            <td class="ctr"><b>{{ $grandInStock }}</b></td>
            <td class="ctr"><b>{{ $grandSold }}</b></td>
            <td class="num"><b>{{ number_format($grandTotalWt, 3) }}</b></td>
            <td class="num"><b>{{ number_format($grandSoldWt, 3) }}</b></td>
            <td class="num"><b>{{ number_format($grandBalWt, 3) }}</b></td>
        </tr>

    @endif
    {{-- ── end tab split ── --}}

    <tr><td colspan="12" class="blank">&nbsp;</td></tr>
    <tr>
        <td colspan="12" style="text-align:center;color:#888;font-size:8pt;border:none;">
            Report Generated: {{ now()->format('d-M-Y h:i:s A') }}
        </td>
    </tr>
</table>
</body>
</html>