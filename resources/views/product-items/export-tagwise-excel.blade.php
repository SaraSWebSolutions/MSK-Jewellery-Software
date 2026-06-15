{{-- FILE: resources/views/product-items/export-tagwise-excel.blade.php --}}
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, sans-serif; font-size: 10pt; }
    table { border-collapse: collapse; width: 100%; }
    td, th { border: 1px solid #ccc; padding: 4px 8px; }

    .shop-name { font-size: 14pt; font-weight: bold; text-align: center;
                 background: #1a3558; color: #fff; }
    .shop-addr { font-size: 9pt; text-align: center;
                 background: #1a3558; color: #ddd; }
    .rpt-title { font-size: 11pt; font-weight: bold; text-align: center;
                 background: #1e40af; color: #fff; }
    .col-header { font-weight: bold; background: #1a3558; color: #fff;
                  text-align: center; font-size: 9pt; }

    .data-row td                { background: #ffffff; }
    .data-row:nth-child(even) td{ background: #f9fafb; }

    .status-instock { color: #059669; font-weight: bold; }
    .status-sold    { color: #dc2626; font-weight: bold; }
    .status-other   { color: #92400e; font-weight: bold; }

    .total-row td { font-weight: bold; background: #dbeafe;
                    font-size: 10.5pt; border-top: 2px solid #1a3558; }

    .gold-row td   { background: #fffbeb; }
    .silver-row td { background: #f8fafc; }

    .num { text-align: right; mso-number-format: "0\.000"; }
    .ctr { text-align: center; }
    .blank { background: #f8fafc; border: none; }
    .summary-box td { background: #f0f9ff; font-size: 9pt; }
</style>
</head>
<body>

<table>
    {{-- HEADER --}}
    <tr><td colspan="14" class="shop-name">{{ $shopName }}</td></tr>
    <tr><td colspan="14" class="shop-addr">{{ $shopAddress }}</td></tr>
    <tr><td colspan="14" class="rpt-title">
        TAG-WISE STOCK REPORT &nbsp;&mdash;&nbsp; {{ strtoupper($metalLabel) }}
        @if($from || $to)
            &nbsp;&mdash;&nbsp; Period:
            {{ $from ? \Carbon\Carbon::parse($from)->format('d-M-Y') : 'Start' }}
            to
            {{ $to ? \Carbon\Carbon::parse($to)->format('d-M-Y') : 'Today' }}
        @else
            &nbsp;&mdash;&nbsp; All Dates
        @endif
    </td></tr>

    {{-- SUMMARY ROW --}}
    <tr><td colspan="14" class="blank">&nbsp;</td></tr>
    <tr class="summary-box">
        <td colspan="3"><b>Total Items:</b> {{ $totals['total'] }}</td>
        <td colspan="3"><b>In Stock:</b> {{ $totals['in_stock'] }}</td>
        <td colspan="3"><b>Sold:</b> {{ $totals['sold'] }}</td>
        <td colspan="2"><b>Total Gross Wt:</b> {{ number_format($totals['gross_weight'], 3) }}g</td>
        <td colspan="3"><b>Total Net Wt:</b> {{ number_format($totals['net_weight'], 3) }}g</td>
    </tr>
    <tr><td colspan="14" class="blank">&nbsp;</td></tr>

    {{-- COLUMN HEADERS --}}
    <tr>
        <th class="col-header" style="width:3%">#</th>
        <th class="col-header" style="width:8%">Tag No</th>
        <th class="col-header" style="width:8%">HUID</th>
        <th class="col-header" style="width:14%">Product Name</th>
        <th class="col-header" style="width:10%">Category</th>
        <th class="col-header" style="width:10%">Product Type</th>
        <th class="col-header" style="width:9%">Sub Type</th>
        <th class="col-header" style="width:6%">Metal</th>
        <th class="col-header" style="width:6%">Purity</th>
        <th class="col-header" style="width:7%">Gross Wt (g)</th>
        <th class="col-header" style="width:7%">Net Wt (g)</th>
        <th class="col-header" style="width:7%">Status</th>
        <th class="col-header" style="width:8%">Purchase No</th>
        <th class="col-header" style="width:8%">Entry Date</th>
    </tr>

    {{-- DATA ROWS --}}
    @forelse($rows as $i => $row)
    @php
        $isGold   = strtolower($row['metal_type']) === 'gold';
        $isSilver = strtolower($row['metal_type']) === 'silver';
        $rowClass = $isGold ? 'gold-row' : ($isSilver ? 'silver-row' : 'data-row');
        $statusLower = strtolower($row['status']);
        $statusClass = $statusLower === 'in stock' ? 'status-instock'
                     : ($statusLower === 'sold' ? 'status-sold' : 'status-other');
    @endphp
    <tr class="{{ $rowClass }}">
        <td class="ctr">{{ $i + 1 }}</td>
        <td style="font-family:monospace;font-weight:bold">{{ $row['tag_no'] }}</td>
        <td style="font-family:monospace;font-size:9pt">{{ $row['huid_number'] }}</td>
        <td>{{ $row['product_name'] }}</td>
        <td>{{ $row['category_name'] }}</td>
        <td>{{ $row['product_type'] }}</td>
        <td>{{ $row['sub_type'] }}</td>
        <td class="ctr" style="font-weight:bold">{{ $row['metal_type'] }}</td>
        <td class="ctr">{{ $row['purity'] }}</td>
        <td class="num">{{ number_format($row['gross_weight'], 3) }}</td>
        <td class="num">{{ number_format($row['net_weight'], 3) }}</td>
        <td class="ctr {{ $statusClass }}">{{ $row['status'] }}</td>
        <td class="ctr" style="font-size:9pt">{{ $row['purchase_no'] }}</td>
        <td class="ctr" style="font-size:9pt">{{ $row['created_date'] }}</td>
    </tr>
    @empty
    <tr><td colspan="14" style="text-align:center;padding:20px;color:#999">
        No items found for the selected filters.
    </td></tr>
    @endforelse

    {{-- TOTAL ROW --}}
    @if($rows->count() > 0)
    <tr class="total-row">
        <td colspan="9" style="text-align:right"><b>TOTAL ({{ $totals['total'] }} items)</b></td>
        <td class="num"><b>{{ number_format($totals['gross_weight'], 3) }}</b></td>
        <td class="num"><b>{{ number_format($totals['net_weight'], 3) }}</b></td>
        <td colspan="3"></td>
    </tr>
    @endif

    <tr><td colspan="14" class="blank">&nbsp;</td></tr>
    <tr>
        <td colspan="14" style="text-align:center;color:#888;font-size:8pt;border:none">
            Report Generated On: {{ now()->format('d-M-Y h:i:s A') }}
        </td>
    </tr>
</table>

</body>
</html>