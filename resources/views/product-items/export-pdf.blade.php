{{-- FILE: resources/views/product-items/export-pdf.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Stock Weight Report</title>
<style>
@page { size: A4 portrait; margin: 12mm 15mm; }
@media print {
    .no-print { display: none !important; }
    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .content { padding-top: 0 !important; }
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: Arial, sans-serif; font-size: 9pt; color: #000; background: #fff; }

/* ── PRINT BAR ── */
.print-bar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 999;
    background: #1a3558; padding: 8px 20px;
    display: flex; align-items: center; gap: 12px;
}
.print-bar-title { color: #fff; font-size: 13px; font-weight: 600; flex: 1; }
.print-bar-hint  { color: rgba(255,255,255,.6); font-size: 11px; }
.btn-print {
    background: #16a34a; color: #fff; border: none; border-radius: 6px;
    padding: 7px 20px; font-size: 13px; font-weight: 700; cursor: pointer;
}
.btn-close {
    background: rgba(255,255,255,.15); color: #fff;
    border: 1px solid rgba(255,255,255,.3); border-radius: 6px;
    padding: 7px 14px; font-size: 12px; cursor: pointer;
}

/* ── CONTENT ── */
.content { padding-top: 50px; }

/* ── OUTER BOX ── */
.rpt-box { border: 1px solid #000; }

/* ── HEADER ── */
.page-header { text-align: center; padding: 10px 14px 8px; border-bottom: 1.5px solid #000; }
.shop-name   { font-size: 14pt; font-weight: bold; text-transform: uppercase; letter-spacing: .04em; }
.shop-addr   { font-size: 8.5pt; margin-top: 2px; color: #333; }
.rpt-line1   { font-weight: bold; font-size: 9.5pt; margin-top: 5px; text-transform: uppercase; }
.rpt-line2   { font-size: 8.5pt; margin-top: 2px; color: #333; }

/* ── TABLE ── */
table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
.table-wrap { border-bottom: 1px solid #000; }
.table-wrap:last-of-type { border-bottom: none; }
td, th { padding: 3px 7px; border: 0.5px solid #aaa; }
td { text-align: right; color: #000; }
td:first-child { text-align: left; }
th {
    background: #000; color: #fff;
    text-align: center; font-size: 8pt; font-weight: bold;
    border-color: #444;
}
th:first-child { text-align: left; }

/* ── SECTION HEADERS ── */
.sec-head td {
    font-weight: bold; font-size: 10pt; text-align: center;
    letter-spacing: .05em; padding: 5px 7px;
    border-left: none; border-right: none;
    background: #f5f5f5; color: #000;
    border-color: #000;
}

/* ── TOTAL ROWS ── */
.total-row td {
    font-weight: bold;
    border-top: 1.5px solid #000;
    background: #f5f5f5;
}

/* ── GRAND TOTAL ── */
.grand-row td {
    font-weight: bold; font-size: 9pt;
    border: 1.5px solid #000;
    background: #f5f5f5;
}

/* ── FOOTER ── */
.footer {
    text-align: center; font-size: 7.5pt; color: #444;
    padding: 5px 14px; border-top: 1px solid #ccc;
}
</style>
</head>
<body>

<div class="print-bar no-print">
    <span class="print-bar-title">&#128438; Stock Weight Report — {{ $shopName }}</span>
    <span class="print-bar-hint">In print dialog → choose "Save as PDF"</span>
    <button class="btn-print" onclick="window.print()">&#128438; Print / Save as PDF</button>
    <button class="btn-close" onclick="window.close()">&#x2715; Close</button>
</div>

<div class="content">
<div class="rpt-box">

    {{-- HEADER --}}
    <div class="page-header">
        <div class="shop-name">{{ $shopName }}</div>
        <div class="shop-addr">{{ $shopAddress }}</div>
        <div class="rpt-line1">
            WISE STOCK (WEIGHT) REPORT &nbsp;&nbsp;
            @if($from || $to)
                Between {{ $from ? \Carbon\Carbon::parse($from)->format('d-M-Y') : '—' }}
                and {{ $to ? \Carbon\Carbon::parse($to)->format('d-M-Y') : '—' }}
            @else
                All Dates
            @endif
        </div>
        <div class="rpt-line2">For Weight Basis ( Gross )</div>
    </div>

    @php
    function fwt($v) { return $v != 0 ? number_format($v, 3) : ''; }
    function fwtZ($v) { return number_format($v, 3); }
    @endphp

    {{-- ══ GOLD ══ --}}
    <div class="table-wrap">
    <table>
        <thead>
            <tr class="sec-head"><td colspan="6"><b>GOLD</b></td></tr>
            <tr>
                <th style="width:40%">Category</th>
                <th>Opening<br>Weight</th>
                <th>Receipt<br>Weight</th>
                <th>Issue<br>Weight</th>
                <th>Closing<br>Weight</th>
                <th>Pcs</th>
            </tr>
        </thead>
        <tbody>
            @foreach($goldCategoryRows as $row)
            <tr>
                <td>{{ $row['label'] }} - ({{ $row['count'] }})</td>
                <td>{{ fwt($row['open_wt']) }}</td>
                <td>{{ fwt($row['receipt_wt']) }}</td>
                <td>{{ fwt($row['issue_wt']) }}</td>
                <td>{{ fwtZ($row['close_wt']) }}</td>
                <td style="text-align:center">{{ $row['close_pcs'] }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td><b>GOLD - TOTAL</b></td>
                <td><b>{{ fwt($goldTotal['open_wt']) }}</b></td>
                <td><b>{{ fwt($goldTotal['receipt_wt']) }}</b></td>
                <td><b>{{ fwt($goldTotal['issue_wt']) }}</b></td>
                <td><b>{{ fwtZ($goldTotal['close_wt']) }}</b></td>
                <td style="text-align:center"><b>{{ $goldTotal['close_pcs'] }}</b></td>
            </tr>
        </tbody>
    </table>
    </div>

    {{-- ══ SILVER ══ --}}
    <div class="table-wrap">
    <table>
        <thead>
            <tr class="sec-head"><td colspan="6"><b>SILVER</b></td></tr>
            <tr>
                <th style="width:40%">Category</th>
                <th>Opening<br>Weight</th>
                <th>Receipt<br>Weight</th>
                <th>Issue<br>Weight</th>
                <th>Closing<br>Weight</th>
                <th>Pcs</th>
            </tr>
        </thead>
        <tbody>
            @foreach($silverCategoryRows as $row)
            <tr>
                <td>{{ $row['label'] }} - ({{ $row['count'] }})</td>
                <td>{{ fwt($row['open_wt']) }}</td>
                <td>{{ fwt($row['receipt_wt']) }}</td>
                <td>{{ fwt($row['issue_wt']) }}</td>
                <td>{{ fwtZ($row['close_wt']) }}</td>
                <td style="text-align:center">{{ $row['close_pcs'] }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td><b>SILVER - TOTAL</b></td>
                <td><b>{{ fwt($silverTotal['open_wt']) }}</b></td>
                <td><b>{{ fwt($silverTotal['receipt_wt']) }}</b></td>
                <td><b>{{ fwt($silverTotal['issue_wt']) }}</b></td>
                <td><b>{{ fwtZ($silverTotal['close_wt']) }}</b></td>
                <td style="text-align:center"><b>{{ $silverTotal['close_pcs'] }}</b></td>
            </tr>
        </tbody>
    </table>
    </div>

    {{-- ══ ORNAMENT POOL ══ --}}
    @if(count($poolRows) > 0)
    <div class="table-wrap">
    <table>
        <thead>
            <tr class="sec-head"><td colspan="5"><b>ORNAMENT POOL</b></td></tr>
            <tr>
                <th style="width:40%">Pool Name</th>
                <th>Opening<br>Weight</th>
                <th>Added<br>(Receipt)</th>
                <th>Used<br>(Issue)</th>
                <th>Available<br>(Closing)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($poolRows as $pool)
            <tr>
                <td>{{ $pool['label'] }}</td>
                <td>{{ fwt($pool['open_wt']) }}</td>
                <td>{{ fwt($pool['receipt_wt']) }}</td>
                <td>{{ fwt($pool['issue_wt']) }}</td>
                <td>{{ fwtZ($pool['close_wt']) }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td><b>ORNAMENT POOL - TOTAL</b></td>
                <td><b>{{ fwt(collect($poolRows)->sum('open_wt')) }}</b></td>
                <td><b>{{ fwt(collect($poolRows)->sum('receipt_wt')) }}</b></td>
                <td><b>{{ fwt(collect($poolRows)->sum('issue_wt')) }}</b></td>
                <td><b>{{ fwtZ(collect($poolRows)->sum('close_wt')) }}</b></td>
            </tr>
        </tbody>
    </table>
    </div>
    @endif

    {{-- ══ OLD JEWELLERY ══ --}}
    <div class="table-wrap">
    <table>
        <thead>
            <tr class="sec-head"><td colspan="5"><b>OLD JEWELLERY</b></td></tr>
            <tr>
                <th style="width:40%">Type</th>
                <th>Opening<br>Weight</th>
                <th>Receipt<br>Weight</th>
                <th>Issue<br>Weight</th>
                <th>Balance<br>Weight</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ojRows as $oj)
            <tr>
                <td>{{ $oj['label'] }}</td>
                <td>{{ fwt($oj['open_wt']) }}</td>
                <td>{{ fwt($oj['receipt_wt']) }}</td>
                <td>{{ fwt($oj['issue_wt']) }}</td>
                <td>{{ fwtZ($oj['close_wt']) }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td><b>OLD JEWELLERY - TOTAL</b></td>
                <td><b>{{ fwt(collect($ojRows)->sum('open_wt')) }}</b></td>
                <td><b>{{ fwt(collect($ojRows)->sum('receipt_wt')) }}</b></td>
                <td><b></b></td>
                <td><b>{{ fwtZ(collect($ojRows)->sum('close_wt')) }}</b></td>
            </tr>
        </tbody>
    </table>
    </div>

    {{-- ══ GRAND TOTALS ══ --}}
    <div class="table-wrap">
    <table>
        <tbody>
            <tr class="grand-row">
                <td style="text-align:left; width:40%"><b>GOLD TOTAL</b></td>
                <td><b>{{ fwt($goldTotal['open_wt']) }}</b></td>
                <td><b>{{ fwt($goldTotal['receipt_wt']) }}</b></td>
                <td><b>{{ fwt($goldTotal['issue_wt']) }}</b></td>
                <td><b>{{ fwtZ($goldTotal['close_wt']) }}</b></td>
                <td style="text-align:center"><b>{{ $goldTotal['close_pcs'] }}</b></td>
            </tr>
            <tr class="grand-row">
                <td style="text-align:left"><b>SILVER TOTAL</b></td>
                <td><b>{{ fwt($silverTotal['open_wt']) }}</b></td>
                <td><b>{{ fwt($silverTotal['receipt_wt']) }}</b></td>
                <td><b>{{ fwt($silverTotal['issue_wt']) }}</b></td>
                <td><b>{{ fwtZ($silverTotal['close_wt']) }}</b></td>
                <td style="text-align:center"><b>{{ $silverTotal['close_pcs'] }}</b></td>
            </tr>
        </tbody>
    </table>
    </div>

    <div class="footer">
        Report Generated On :- {{ now()->format('d-M-Y h:i:s A') }}
    </div>

</div>{{-- end .rpt-box --}}
</div>{{-- end .content --}}

<script>
window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 500); });
</script>
</body>
</html>