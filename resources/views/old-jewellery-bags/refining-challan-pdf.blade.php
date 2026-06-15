{{-- resources/views/old-jewellery-bags/refining-challan-pdf.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Delivery Challan Refining - {{ $oldJewelleryBag->refining_challan_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size:9.5px; color:#000; background:#fff; }
@page { size: A5 portrait; margin: 10mm 12mm 10mm 12mm; }

/* ══ HEADER — NO nested tables, padding-top aligns BILLNO beside GSTIN ══ */
.header-table { width:100%; border-collapse:collapse; }
.header-table td { padding:0; vertical-align:top; }
.hdr-left   { width:15%; }
.hdr-center { width:58%; text-align:center; }
.hdr-right  { width:27%; text-align:right; padding-top:72px; }

.shop-name  { font-size:17px; font-weight:700; letter-spacing:0.5px; line-height:1.2; margin-bottom:2px; }
.shop-addr  { font-size:9px; line-height:1.65; }
.shop-gstin { font-size:10px; font-weight:700; margin-top:2px; }
.billno-box { font-size:9px; line-height:1.9; text-align:right; }
.billno-box .lbl { font-weight:700; }

.header-sep { border:none; border-top:1.5px solid #000; margin:5px 0 7px 0; }

/* ══ TO BLOCK ══ */
.to-block { font-size:9.5px; line-height:1.6; margin-bottom:7px; }
.to-name  { font-weight:700; font-size:10px; }

/* ══ TITLE ══ */
.doc-title { text-align:center; font-size:11px; font-weight:700; text-decoration:underline;
             letter-spacing:0.5px; margin-bottom:6px; text-transform:uppercase; }

/* ══ ITEMS TABLE ══ */
.items-table { width:100%; border-collapse:collapse; font-size:9.5px; }
.items-table thead th {
    font-weight:700; font-style:italic; text-align:center; padding:3px 4px;
    border-bottom:1px solid #000; border-top:1px solid #000; background:#fff;
    font-size:9.5px; white-space:nowrap;
}
.items-table thead th.tl { text-align:left; }
.items-table tbody td   { padding:3px 4px; border:none; vertical-align:top; }
.items-table tbody td.c { text-align:center; }
.items-table tbody td.r { text-align:right; }
.sub-desc { font-size:8.5px; color:#333; }

.items-table tfoot tr.total-row td { border-top:1px solid #000; padding:3px 4px; }
.items-table tfoot tr.total-row td.lbl { text-align:center; font-weight:700; }
.items-table tfoot tr.total-row td.r   { text-align:right; }
.items-table tfoot tr.grand-row td { border-top:1px solid #000; padding:4px 4px 2px; font-weight:700; font-size:10px; }
.items-table tfoot tr.grand-row td.r { text-align:right; }

/* ══ BAG DETAILS ══ */
.detail-table { width:100%; border-collapse:collapse; font-size:9px; margin-top:6px; margin-bottom:8px; }
.detail-table td { padding:2px 4px; }
.detail-table .dlbl { font-weight:700; white-space:nowrap; }

/* ══ FOOTER ══ */
.footer-table { width:100%; border-collapse:collapse; margin-top:10px; }
.footer-table td { vertical-align:top; padding:0; }
.notice-box { border:1.5px solid #000; padding:6px 10px; font-size:9px; line-height:1.7; margin-right:6px; }
.notice-title { text-decoration:underline; font-weight:700; }
.notice-nfs   { font-weight:700; font-size:9.5px; }
.eway-box { border:1px solid #555; padding:6px 8px; font-size:8px; line-height:1.6; margin-left:4px; }

/* ══ SIGNATURES ══ */
.sig-table { width:100%; border-collapse:collapse; margin-top:28px; }
.sig-table td { width:50%; padding:0 4px; font-size:9.5px; font-weight:700; }
.sig-table td:last-child { text-align:right; }
</style>
</head>
<body>

@php
    $bag      = $oldJewelleryBag;
    $supplier = $bag->refiningSupplier ?? $bag->supplier;

    $shopName  = config('app.shop_name',  'MSK THANGAMALIGAI');
    $shopAddr1 = config('app.shop_addr1', '59 , NAGAIKADAI BAZHAR,');
    $shopAddr2 = config('app.shop_addr2', 'VIVEKANANDAR SALAI');
    $shopCity  = config('app.shop_city',  'RAMANATHAPURAM-623501');
    $shopState = config('app.shop_state', 'State : TAMIL NADU');
    $shopPhone = config('app.shop_phone', '04567221234');
    $shopGstin = config('app.shop_gstin', '33ABBFM8524F1ZH');

    $metalLabel = ['gold'=>'Gold','silver'=>'Silver','platinum'=>'Platinum','mixed'=>'Mixed'];
    $metalName  = $metalLabel[$bag->metal_type] ?? ucfirst($bag->metal_type);
    $hsnMap     = ['gold'=>'710813','silver'=>'711011','platinum'=>'711019','mixed'=>'711190'];
    $hsn        = $bag->refining_hsn ?? ($hsnMap[$bag->metal_type] ?? '710813');

    $grossWt = (float)($bag->refining_gross_weight ?? $bag->melted_weight ?? $bag->total_gross_weight ?? 0);
    $netWt   = $grossWt; // Net = Gross for refining challan (loss is 0 at dispatch)
    $lossWt  = 0.000;
    $exchVal = (float)($bag->total_exchange_value ?? 0);
    $purity  = $bag->refining_expected_purity
                ? number_format((float)$bag->refining_expected_purity, 3)
                : ($bag->expected_purity ? number_format((float)$bag->expected_purity, 3) : '');

    $challanDate = $bag->refining_sent_date
        ? $bag->refining_sent_date->format('d-M-Y')
        : now()->format('d-M-Y');

    $cityLine = implode(', ', array_filter([
        $supplier?->city    ?? null,
        $supplier?->state   ?? null,
        $supplier?->pincode ?? null,
    ]));
@endphp

{{-- HEADER --}}
<table class="header-table">
    <tr>
        <td class="hdr-left"></td>
        <td class="hdr-center">
            <div class="shop-name">{{ $shopName }}</div>
            <div class="shop-addr">
                {{ $shopAddr1 }}<br>{{ $shopAddr2 }}<br>{{ $shopCity }}<br>
                {{ $shopState }}<br>Phone No :{{ $shopPhone }}
            </div>
            <div class="shop-gstin">GSTIN : {{ $shopGstin }}</div>
        </td>
        <td class="hdr-right">
            <div class="billno-box">
                <span class="lbl">BILLNO</span> : {{ $bag->refining_challan_no }}<br>
                <span class="lbl">DATE &nbsp;&nbsp;</span> : {{ $challanDate }}
            </div>
        </td>
    </tr>
</table>

<hr class="header-sep">

{{-- TO BLOCK --}}
<div class="to-block">
    <div class="to-name">Mr./Ms. {{ strtoupper($supplier->name ?? 'SUPPLIER NAME') }}</div>
    @if(!empty($supplier?->address))<div>{{ $supplier->address }}</div>@endif
    @if($cityLine)<div>{{ $cityLine }}</div>@endif
    @if(!empty($supplier?->gstin))<div>GSTIN : {{ $supplier->gstin }}</div>@endif
</div>

{{-- TITLE --}}
<div class="doc-title">Delivery Challan For Refining</div>

{{-- ITEMS TABLE --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width:5%;">SNO</th>
            <th style="width:9%;">HSN</th>
            <th style="width:27%;text-align:left;" class="tl">DESCRIPTION</th>
            <th style="width:10%;">PURITY</th>
            <th style="width:13%;text-align:right;">GROSS.WT</th>
            <th style="width:11%;text-align:right;">NET.WT</th>
            <th style="width:10%;text-align:right;">LOSS.WT</th>
            <th style="width:15%;text-align:right;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="c">1</td>
            <td class="c">{{ $hsn }}</td>
            <td>
                {{ $bag->refining_description ?? strtoupper($metalName).' MELTING BIT' }}<br>
                <span class="sub-desc">For making {{ $metalName }} Ornaments</span>
            </td>
            <td class="c">{{ $purity }}</td>
            <td class="r">
                {{ number_format($grossWt, 3) }}<br>
                <span class="sub-desc">Wastage</span>
            </td>
            <td class="r">{{ number_format($netWt, 3) }}</td>
            <td class="r">{{ number_format($lossWt, 3) }}</td>
            <td class="r">{{ number_format($exchVal, 2) }}</td>
        </tr>
    </tbody>
    <tfoot>
        <tr class="total-row">
            <td colspan="3" class="lbl">TOTAL</td>
            <td></td>
            <td class="r"><strong>{{ number_format($grossWt, 3) }}</strong></td>
            <td class="r"><strong>{{ number_format($netWt,   3) }}</strong></td>
            <td class="r"><strong>{{ number_format($lossWt,  3) }}</strong></td>
            <td class="r"><strong>{{ number_format($exchVal,  2) }}</strong></td>
        </tr>
        <tr class="grand-row">
            <td colspan="5"></td>
            <td colspan="2" class="r">TOTAL</td>
            <td class="r">Rs. {{ number_format($exchVal, 2) }}</td>
        </tr>
    </tfoot>
</table>



{{-- FOOTER --}}
<table class="footer-table">
    <tr>
        <td style="width:46%;">
            <div class="notice-box">
                <div class="notice-title">This is sending for REFINING purpose.</div>
                <div class="notice-nfs">***NOT FOR SALE***</div>
            </div>
        </td>
        <td style="width:54%;">
            <div class="eway-box">
                NO E-WAY BILL IS REQUIRED TO BE GENERATED AS THE GOODS COVERED
                UNDER THIS INVOICE ARE EXEMPTED AS PER SERIAL No. 150/151 TO THE
                ANNEXURE TO RULE 138(14) OF THE CGST RULES 2017.
            </div>
        </td>
    </tr>
</table>

{{-- SIGNATURES --}}
<table class="sig-table">
    <tr>
        <td>Receiver</td>
        <td>Authorized Sign</td>
    </tr>
</table>

</body>
</html>