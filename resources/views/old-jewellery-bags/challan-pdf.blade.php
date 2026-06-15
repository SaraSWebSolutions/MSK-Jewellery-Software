{{-- resources/views/old-jewellery-bags/challan-pdf.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Delivery Challan - {{ $oldJewelleryBag->challan_no }}</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }

    body {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 9.5px;
        color: #000;
        background: #fff;
        width: 100%;
    }

    /* ══ PAGE ══ */
    @page {
        size: A5 portrait;
        margin: 10mm 12mm 10mm 12mm;
    }

    /* ══ HEADER SECTION ══ */
    /* The header uses a two-column table:
       left col = empty (for BILL NO alignment trick on real receipt it's just overlaid)
       center = shop info
       right = BILL NO / DATE */
    .header-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .header-table td { padding: 0; vertical-align: top; }
    .header-center {
        text-align: center;
        width: 60%;
    }
    .header-right {
        text-align: right;
        width: 25%;
        vertical-align: bottom;
        padding-bottom: 4px;
    }
    .header-left {
        width: 15%;
    }

    .shop-name {
        font-size: 17px;
        font-weight: 700;
        letter-spacing: 0.5px;
        line-height: 1.2;
        margin-bottom: 2px;
    }
    .shop-addr {
        font-size: 9px;
        line-height: 1.65;
    }
    .shop-gstin {
        font-size: 10px;
        font-weight: 700;
        margin-top: 2px;
    }

    .billno-box {
        font-size: 9px;
        line-height: 1.8;
        text-align: right;
    }
    .billno-box .lbl { font-weight: 700; }

    /* separator line under header */
    .header-sep {
        border: none;
        border-top: 1.5px solid #000;
        margin: 5px 0 7px 0;
    }

    /* ══ TO BLOCK ══ */
    /* Left-aligned, no box — exactly like the sample */
    .to-block {
        font-size: 9.5px;
        line-height: 1.65;
        margin-bottom: 8px;
    }
    .to-name {
        font-weight: 700;
        font-size: 10px;
    }

    /* ══ DOC TITLE ══ */
    .doc-title {
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        text-decoration: underline;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
        text-transform: uppercase;
    }

    /* ══ ITEMS TABLE ══ */
    /* Matches sample: no outer box, only horizontal lines, italic header */
    .items-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5px;
        margin-bottom: 0;
    }
    /* Header row — italic bold, bottom border only */
    .items-table thead tr th {
        font-weight: 700;
        font-style: italic;
        text-align: center;
        padding: 3px 4px;
        border-bottom: 1px solid #000;
        border-top: 1px solid #000;
        background: #fff;
        font-size: 9.5px;
        white-space: nowrap;
    }
    .items-table thead tr th.tl { text-align: left; }

    /* Data cells */
    .items-table tbody td {
        padding: 3px 4px;
        border: none;
        vertical-align: top;
    }
    .items-table tbody td.c { text-align: center; vertical-align: top; }
    .items-table tbody td.r { text-align: right;  vertical-align: top; }

    /* Sub-label under description */
    .sub-desc {
        font-size: 8.5px;
        color: #333;
    }

    /* TOTAL row — top border line */
    .items-table tfoot tr.total-row td {
        border-top: 1px solid #000;
        padding: 3px 4px;
        font-weight: 400;
    }
    .items-table tfoot tr.total-row td.lbl {
        text-align: center;
        font-weight: 700;
    }
    .items-table tfoot tr.total-row td.r { text-align: right; }

    /* Grand total row */
    .items-table tfoot tr.grand-row td {
        border-top: 1px solid #000;
        padding: 4px 4px 2px;
        font-weight: 700;
        font-size: 10px;
    }
    .items-table tfoot tr.grand-row td.r { text-align: right; }

    /* ══ BAG DETAILS ══ */
    .detail-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9px;
        margin-top: 6px;
        margin-bottom: 8px;
    }
    .detail-table td {
        padding: 2px 4px;
        vertical-align: top;
    }
    .detail-table .dlbl { font-weight: 700; white-space: nowrap; }

    /* ══ FOOTER ══ */
    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    .footer-table td {
        vertical-align: top;
        padding: 0;
    }
    .notice-box {
        border: 1.5px solid #000;
        padding: 6px 10px;
        font-size: 9px;
        line-height: 1.7;
        margin-right: 6px;
    }
    .notice-title { text-decoration: underline; font-weight: 700; font-size: 9px; }
    .notice-nfs   { font-weight: 700; font-size: 9.5px; }

    .eway-box {
        border: 1px solid #555;
        padding: 6px 8px;
        font-size: 8px;
        line-height: 1.6;
        margin-left: 4px;
    }

    /* ══ SIGNATURES ══ */
    .sig-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 28px;
    }
    .sig-table td {
        width: 50%;
        padding: 0 4px;
        font-size: 9.5px;
        font-weight: 700;
        vertical-align: bottom;
    }
    .sig-table td:last-child { text-align: right; }
</style>
</head>
<body>

@php
    $bag      = $oldJewelleryBag;
    $supplier = $bag->supplier;

    $shopName  = config('app.shop_name',  'MSK THANGAMALIGAI');
    $shopAddr1 = config('app.shop_addr1', '59 , NAGAIKADAI BAZHAR,');
    $shopAddr2 = config('app.shop_addr2', 'VIVEKANANDAR SALAI');
    $shopCity  = config('app.shop_city',  'RAMANATHAPURAM-623501');
    $shopState = config('app.shop_state', 'State : TAMIL NADU');
    $shopPhone = config('app.shop_phone', '04567221234');
    $shopGstin = config('app.shop_gstin', '33ABBFM8524F1ZH');

    $metalLabel = ['gold'=>'Gold','silver'=>'Silver','platinum'=>'Platinum','mixed'=>'Mixed'];
    $metalName  = $metalLabel[$bag->metal_type] ?? ucfirst($bag->metal_type);
    $hsnMap     = ['gold'=>'710812','silver'=>'711011','platinum'=>'711019','mixed'=>'711190'];
    $hsn        = $hsnMap[$bag->metal_type] ?? '710812';

    $grossWt = (float)($bag->total_gross_weight   ?? 0);
    $netWt   = (float)($bag->total_net_weight     ?? 0);
    $lossWt  = (float)($bag->total_dust_weight    ?? 0);
    $exchVal = (float)($bag->total_exchange_value ?? 0);
    $purity  = $bag->expected_purity ? number_format((float)$bag->expected_purity, 3) : '';

    $challanDate = $bag->sent_date
        ? $bag->sent_date->format('d-M-Y')
        : now()->format('d-M-Y');

    // Supplier city/state/pin line
    $cityLine = implode(', ', array_filter([
        $supplier?->city    ?? null,
        $supplier?->state   ?? null,
        $supplier?->pincode ?? null,
    ]));
@endphp

{{-- ══════════════════════════
     HEADER
══════════════════════════ --}}
<table class="header-table">
    <tr>
        <td class="header-left"></td>
        <td class="header-center">
            <div class="shop-name">{{ $shopName }}</div>
            <div class="shop-addr">
                {{ $shopAddr1 }}<br>
                {{ $shopAddr2 }}<br>
                {{ $shopCity }}<br>
                {{ $shopState }}<br>
                Phone No :{{ $shopPhone }}
            </div>
            <div class="shop-gstin">GSTIN : {{ $shopGstin }}</div>
        </td>
        <td class="header-right">
            <div class="billno-box">
                <span class="lbl">BILLNO</span> : {{ $bag->challan_no }}<br>
                <span class="lbl">DATE &nbsp;&nbsp;</span> : {{ $challanDate }}
            </div>
        </td>
    </tr>
</table>

<hr class="header-sep">

{{-- ══════════════════════════
     TO BLOCK (no border, left-aligned — matches sample)
══════════════════════════ --}}
<div class="to-block">
    <div class="to-name">Mr./Ms. {{ strtoupper($supplier->name ?? 'SUPPLIER NAME') }}</div>
    @if(!empty($supplier?->address))
    <div>{{ $supplier->address }}</div>
    @endif
    @if($cityLine)
    <div>{{ $cityLine }}</div>
    @endif
    @if(!empty($supplier?->gstin))
    <div>GSTIN : {{ $supplier->gstin }}</div>
    @endif
</div>

{{-- ══════════════════════════
     TITLE
══════════════════════════ --}}
<div class="doc-title">Delivery Challan For Melting</div>

{{-- ══════════════════════════
     ITEMS TABLE
     Exact column order from sample:
     SNO | HSN | DESCRIPTION | PURITY | GROSS.WT | NET.WT | LOSS.WT | AMOUNT
══════════════════════════ --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width:5%;text-align:center;">SNO</th>
            <th style="width:9%;text-align:center;">HSN</th>
            <th style="width:26%;text-align:left;" class="tl">DESCRIPTION</th>
            <th style="width:10%;text-align:center;">PURITY</th>
            <th style="width:12%;text-align:right;">GROSS.WT</th>
            <th style="width:11%;text-align:right;">NET.WT</th>
            <th style="width:11%;text-align:right;">LOSS.WT</th>
            <th style="width:16%;text-align:right;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="c">1</td>
            <td class="c">{{ $hsn }}</td>
            <td>
                OLD {{ strtoupper($metalName) }}<br>
                <span class="sub-desc">For making {{ $metalName }} Ornaments</span>
                @if($bag->description)
                <br><span class="sub-desc">{{ $bag->description }}</span>
                @endif
            </td>
            <td class="c">{{ $purity }}</td>
            <td class="r">{{ number_format($grossWt, 3) }}</td>
            <td class="r">{{ number_format($netWt,   3) }}</td>
            <td class="r">{{ number_format($lossWt,  3) }}</td>
            <td class="r">{{ number_format($exchVal,  2) }}</td>
        </tr>
    </tbody>
    <tfoot>
        {{-- TOTAL row --}}
        <tr class="total-row">
            <td colspan="3" class="lbl">TOTAL</td>
            <td></td>
            <td class="r"><strong>{{ number_format($grossWt, 3) }}</strong></td>
            <td class="r"><strong>{{ number_format($netWt,   3) }}</strong></td>
            <td class="r"><strong>{{ number_format($lossWt,  3) }}</strong></td>
            <td class="r"><strong>{{ number_format($exchVal,  2) }}</strong></td>
        </tr>
        {{-- GRAND TOTAL row --}}
        <tr class="grand-row">
            <td colspan="5"></td>
            <td colspan="2" class="r">TOTAL</td>
            <td class="r">Rs.{{ number_format($exchVal, 2) }}</td>
        </tr>
    </tfoot>
</table>

{{-- ══════════════════════════
     BAG DETAILS
══════════════════════════ --}}


{{-- ══════════════════════════
     FOOTER NOTICE BOXES
══════════════════════════ --}}
<table class="footer-table">
    <tr>
        <td style="width:46%;">
            <div class="notice-box">
                <div class="notice-title">This is sending for MELTING purpose.</div>
                <div class="notice-nfs">***NOT FOR SALE***</div>
            </div>
        </td>
        <td style="width:54%;">
            <div class="eway-box">
                NO E-WAY BILL IS REQUIRED TO BE GENERATED AS
                THE GOODS COVERED UNDER THIS INVOICE ARE
                EXEMPTED AS PER SERIAL No. 150/151 TO THE
                ANNEXURE TO RULE 138(14) OF THE CGST RULES 2017.
            </div>
        </td>
    </tr>
</table>

{{-- ══════════════════════════
     SIGNATURES
══════════════════════════ --}}
<table class="sig-table">
    <tr>
        <td>Receiver</td>
        <td>Authorized Sign</td>
    </tr>
</table>

</body>
</html>