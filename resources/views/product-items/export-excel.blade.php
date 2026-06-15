{{-- FILE: resources/views/product-items/export-excel.blade.php --}}
{{-- This is an HTML file served with application/vnd.ms-excel headers.
     Excel and LibreOffice Calc open it natively — no package needed. --}}
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, sans-serif; font-size: 10pt; }
    table { border-collapse: collapse; width: 100%; }
    td, th { border: 1px solid #ccc; padding: 4px 8px; }

    .shop-name  { font-size: 14pt; font-weight: bold; text-align: center; background: #1a3558; color: #fff; }
    .shop-addr  { font-size: 9pt;  text-align: center; background: #1a3558; color: #ddd; }
    .rpt-title  { font-size: 11pt; font-weight: bold; text-align: center; background: #1e40af; color: #fff; }
    .col-header { font-weight: bold; background: #1a3558; color: #fff; text-align: center; }

    .sec-gold   { font-size: 12pt; font-weight: bold; background: #fef3c7; color: #b45309; }
    .sec-silver { font-size: 12pt; font-weight: bold; background: #f1f5f9; color: #334155; }
    .sec-pool   { font-size: 12pt; font-weight: bold; background: #e0f2fe; color: #0369a1; }
    .sec-oj     { font-size: 12pt; font-weight: bold; background: #ffedd5; color: #9a3412; }

    .data-row td { background: #ffffff; }
    .data-row:nth-child(even) td { background: #f9fafb; }

    .total-gold   { font-weight: bold; background: #fef9c3; }
    .total-silver { font-weight: bold; background: #f1f5f9; }
    .total-pool   { font-weight: bold; background: #e0f2fe; }
    .total-oj     { font-weight: bold; background: #ffedd5; }
    .grand-total  { font-weight: bold; background: #dbeafe; font-size: 11pt; }

    .num  { text-align: right; mso-number-format: "0\.000"; }
    .ctr  { text-align: center; }
    .blank { background: #f8fafc; border: none; }
</style>
</head>
<body>

<table>
    {{-- ── HEADER ─────────────────────────────────────────── --}}
    <tr><td colspan="7" class="shop-name">{{ $shopName }}</td></tr>
    <tr><td colspan="7" class="shop-addr">{{ $shopAddress }}</td></tr>
    <tr><td colspan="7" class="rpt-title">
        WISE STOCK (WEIGHT) REPORT &nbsp;|&nbsp; For Weight Basis (Gross)
        @if($from || $to)
            &nbsp;&mdash;&nbsp; Period:
            {{ $from ? \Carbon\Carbon::parse($from)->format('d-M-Y') : 'Start' }}
            to
            {{ $to ? \Carbon\Carbon::parse($to)->format('d-M-Y') : 'Today' }}
        @else
            &nbsp;&mdash;&nbsp; All Dates
        @endif
    </td></tr>
    <tr><td colspan="7" class="blank">&nbsp;</td></tr>

    {{-- ── COLUMN HEADERS ────────────────────────────────── --}}
    <tr>
        <th class="col-header" style="width:35%">Category</th>
        <th class="col-header ctr">Pcs</th>
        <th class="col-header">Opening Weight</th>
        <th class="col-header">Receipt Weight</th>
        <th class="col-header">Issue Weight</th>
        <th class="col-header">Closing Weight</th>
        <th class="col-header ctr">Closing Pcs</th>
    </tr>

    {{-- ══════════════════════════════════════════════════════
         GOLD SECTION
    ═══════════════════════════════════════════════════════ --}}
    <tr><td colspan="7" class="sec-gold">&#9670; GOLD</td></tr>
    @foreach($goldCategoryRows as $row)
    <tr class="data-row">
        <td>{{ $row['label'] }} &nbsp;<small style="color:#999">({{ $row['count'] }} pcs)</small></td>
        <td class="ctr">{{ $row['open_pcs'] }}</td>
        <td class="num">{{ number_format($row['open_wt'], 3) }}</td>
        <td class="num">{{ $row['receipt_wt'] > 0 ? number_format($row['receipt_wt'], 3) : '' }}</td>
        <td class="num">{{ $row['issue_wt'] > 0 ? number_format($row['issue_wt'], 3) : '' }}</td>
        <td class="num">{{ number_format($row['close_wt'], 3) }}</td>
        <td class="ctr">{{ $row['close_pcs'] }}</td>
    </tr>
    @endforeach
    <tr class="total-gold">
        <td><b>GOLD - TOTAL</b></td>
        <td class="ctr"><b>{{ $goldTotal['open_pcs'] }}</b></td>
        <td class="num"><b>{{ number_format($goldTotal['open_wt'], 3) }}</b></td>
        <td class="num"><b>{{ $goldTotal['receipt_wt'] > 0 ? number_format($goldTotal['receipt_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ $goldTotal['issue_wt'] > 0 ? number_format($goldTotal['issue_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ number_format($goldTotal['close_wt'], 3) }}</b></td>
        <td class="ctr"><b>{{ $goldTotal['close_pcs'] }}</b></td>
    </tr>

    <tr><td colspan="7" class="blank">&nbsp;</td></tr>

    {{-- ══════════════════════════════════════════════════════
         SILVER SECTION
    ═══════════════════════════════════════════════════════ --}}
    <tr><td colspan="7" class="sec-silver">&#9670; SILVER</td></tr>
    @foreach($silverCategoryRows as $row)
    <tr class="data-row">
        <td>{{ $row['label'] }} &nbsp;<small style="color:#999">({{ $row['count'] }} pcs)</small></td>
        <td class="ctr">{{ $row['open_pcs'] }}</td>
        <td class="num">{{ number_format($row['open_wt'], 3) }}</td>
        <td class="num">{{ $row['receipt_wt'] > 0 ? number_format($row['receipt_wt'], 3) : '' }}</td>
        <td class="num">{{ $row['issue_wt'] > 0 ? number_format($row['issue_wt'], 3) : '' }}</td>
        <td class="num">{{ number_format($row['close_wt'], 3) }}</td>
        <td class="ctr">{{ $row['close_pcs'] }}</td>
    </tr>
    @endforeach
    <tr class="total-silver">
        <td><b>SILVER - TOTAL</b></td>
        <td class="ctr"><b>{{ $silverTotal['open_pcs'] }}</b></td>
        <td class="num"><b>{{ number_format($silverTotal['open_wt'], 3) }}</b></td>
        <td class="num"><b>{{ $silverTotal['receipt_wt'] > 0 ? number_format($silverTotal['receipt_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ $silverTotal['issue_wt'] > 0 ? number_format($silverTotal['issue_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ number_format($silverTotal['close_wt'], 3) }}</b></td>
        <td class="ctr"><b>{{ $silverTotal['close_pcs'] }}</b></td>
    </tr>

    @if(count($poolRows) > 0)
    <tr><td colspan="7" class="blank">&nbsp;</td></tr>

    {{-- ══════════════════════════════════════════════════════
         ORNAMENT POOL SECTION
    ═══════════════════════════════════════════════════════ --}}
    <tr><td colspan="7" class="sec-pool">&#9670; ORNAMENT POOL</td></tr>
    @foreach($poolRows as $pool)
    <tr class="data-row">
        <td>{{ $pool['label'] }}</td>
        <td class="ctr">-</td>
        <td class="num">{{ number_format($pool['open_wt'], 3) }}</td>
        <td class="num">{{ $pool['receipt_wt'] > 0 ? number_format($pool['receipt_wt'], 3) : '' }}</td>
        <td class="num">{{ $pool['issue_wt'] > 0 ? number_format($pool['issue_wt'], 3) : '' }}</td>
        <td class="num">{{ number_format($pool['close_wt'], 3) }}</td>
        <td class="ctr">-</td>
    </tr>
    @endforeach
    @php
        $poolTotOpen = collect($poolRows)->sum('open_wt');
        $poolTotReceipt = collect($poolRows)->sum('receipt_wt');
        $poolTotIssue = collect($poolRows)->sum('issue_wt');
        $poolTotClose = collect($poolRows)->sum('close_wt');
    @endphp
    <tr class="total-pool">
        <td><b>ORNAMENT POOL - TOTAL</b></td>
        <td class="ctr">-</td>
        <td class="num"><b>{{ number_format($poolTotOpen, 3) }}</b></td>
        <td class="num"><b>{{ $poolTotReceipt > 0 ? number_format($poolTotReceipt, 3) : '' }}</b></td>
        <td class="num"><b>{{ $poolTotIssue > 0 ? number_format($poolTotIssue, 3) : '' }}</b></td>
        <td class="num"><b>{{ number_format($poolTotClose, 3) }}</b></td>
        <td class="ctr">-</td>
    </tr>
    @endif

    <tr><td colspan="7" class="blank">&nbsp;</td></tr>

    {{-- ══════════════════════════════════════════════════════
         OLD JEWELLERY SECTION
    ═══════════════════════════════════════════════════════ --}}
    <tr><td colspan="7" class="sec-oj">&#9670; OLD JEWELLERY</td></tr>
    @foreach($ojRows as $oj)
    <tr class="data-row">
        <td>{{ $oj['label'] }}</td>
        <td class="ctr">-</td>
        <td class="num">{{ $oj['open_wt'] > 0 ? number_format($oj['open_wt'], 3) : '' }}</td>
        <td class="num">{{ $oj['receipt_wt'] > 0 ? number_format($oj['receipt_wt'], 3) : '' }}</td>
        <td class="num">-</td>
        <td class="num">{{ number_format($oj['close_wt'], 3) }}</td>
        <td class="ctr">-</td>
    </tr>
    @endforeach
    @php
        $ojTotOpen = collect($ojRows)->sum('open_wt');
        $ojTotReceipt = collect($ojRows)->sum('receipt_wt');
        $ojTotClose = collect($ojRows)->sum('close_wt');
    @endphp
    <tr class="total-oj">
        <td><b>OLD JEWELLERY - TOTAL</b></td>
        <td class="ctr">-</td>
        <td class="num"><b>{{ $ojTotOpen > 0 ? number_format($ojTotOpen, 3) : '' }}</b></td>
        <td class="num"><b>{{ $ojTotReceipt > 0 ? number_format($ojTotReceipt, 3) : '' }}</b></td>
        <td class="num">-</td>
        <td class="num"><b>{{ number_format($ojTotClose, 3) }}</b></td>
        <td class="ctr">-</td>
    </tr>

    <tr><td colspan="7" class="blank">&nbsp;</td></tr>

    {{-- ══════════════════════════════════════════════════════
         GRAND TOTALS
    ═══════════════════════════════════════════════════════ --}}
    <tr class="grand-total">
        <td><b>GOLD TOTAL</b></td>
        <td class="ctr"><b>{{ $goldTotal['open_pcs'] }}</b></td>
        <td class="num"><b>{{ number_format($goldTotal['open_wt'], 3) }}</b></td>
        <td class="num"><b>{{ $goldTotal['receipt_wt'] > 0 ? number_format($goldTotal['receipt_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ $goldTotal['issue_wt'] > 0 ? number_format($goldTotal['issue_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ number_format($goldTotal['close_wt'], 3) }}</b></td>
        <td class="ctr"><b>{{ $goldTotal['close_pcs'] }}</b></td>
    </tr>
    <tr class="grand-total">
        <td><b>SILVER TOTAL</b></td>
        <td class="ctr"><b>{{ $silverTotal['open_pcs'] }}</b></td>
        <td class="num"><b>{{ number_format($silverTotal['open_wt'], 3) }}</b></td>
        <td class="num"><b>{{ $silverTotal['receipt_wt'] > 0 ? number_format($silverTotal['receipt_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ $silverTotal['issue_wt'] > 0 ? number_format($silverTotal['issue_wt'], 3) : '' }}</b></td>
        <td class="num"><b>{{ number_format($silverTotal['close_wt'], 3) }}</b></td>
        <td class="ctr"><b>{{ $silverTotal['close_pcs'] }}</b></td>
    </tr>

    <tr><td colspan="7" class="blank">&nbsp;</td></tr>
    <tr>
        <td colspan="7" style="text-align:center; color:#888; font-size:8pt; border:none;">
            Report Generated On: {{ now()->format('d-M-Y h:i:s A') }}
        </td>
    </tr>
</table>

</body>
</html>