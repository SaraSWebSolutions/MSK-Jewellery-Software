{{-- resources/views/old-jewellery-bags/refining-receipt-pdf.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Receipt Voucher Refining - {{ $oldJewelleryBag->refining_receipt_voucher_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size:9.5px; color:#000; background:#fff; }
@page { size: A5 portrait; margin: 10mm 12mm 10mm 12mm; }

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

.to-block { font-size:9.5px; line-height:1.6; margin-bottom:7px; }
.to-name  { font-weight:700; font-size:10px; }

.doc-title { text-align:center; font-size:11px; font-weight:700; text-decoration:underline;
             letter-spacing:0.5px; margin-bottom:6px; text-transform:uppercase; }

.items-table { width:100%; border-collapse:collapse; font-size:9.5px; }
.items-table thead th {
    font-weight:700; font-style:italic; text-align:center; padding:3px 4px;
    border-bottom:1px solid #000; border-top:1px solid #000; background:#fff;
}
.items-table tbody td { padding:3px 4px; vertical-align:top; border-bottom:none; }
.items-table .sub-line { font-size:8.5px; color:#333; padding-left:4px; }
.items-table tfoot td {
    padding:3px 4px; font-weight:700;
    border-top:1px solid #000; border-bottom:1px solid #000;
}
.text-right  { text-align:right; }
.text-center { text-align:center; }

/* Total block */
.totals-table { width:100%; border-collapse:collapse; margin-top:3px; font-size:9.5px; }
.totals-table td { padding:2px 4px; }
.totals-table .gst-row td { border-top:none; }
.totals-table .final-row td {
    font-weight:700; font-size:10px;
    border-top:1px solid #000; border-bottom:1px solid #000;
    padding:3px 4px;
}
.totals-table .rs-label { text-align:left; font-weight:700; }
.totals-table .amt-cell  { text-align:right; font-weight:700; }

/* Notice + E-Way boxes */
.bottom-table { width:100%; border-collapse:collapse; margin-top:8px; }
.bottom-table td { vertical-align:top; padding:0; }
.notice-box {
    border:1px solid #000; padding:5px 7px;
    font-size:9px; line-height:1.6; width:48%;
}
.notice-box .notice-main { font-style:italic; font-weight:700; text-decoration:underline; }
.notice-box .notice-warn { font-weight:700; font-size:9.5px; }
.eway-box {
    border:1px solid #000; padding:5px 7px;
    font-size:8.5px; line-height:1.55; width:48%; margin-left:4%;
}

/* Signatures */
.sig-table { width:100%; border-collapse:collapse; margin-top:14px; font-size:9px; }
.sig-table td { padding:0; vertical-align:bottom; }
</style>
</head>
<body>

@php
    $bag      = $oldJewelleryBag;
    $supplier = $bag->refiningSupplier ?? null;

    $shopName  = config('app.shop_name',  'MSK THANGAMALIGAI');
    $shopAddr1 = config('app.shop_addr1', '59 , NAGAIKADAI BAZHAR,');
    $shopAddr2 = config('app.shop_addr2', 'VIVEKANANDAR SALAI');
    $shopCity  = config('app.shop_city',  'RAMANATHAPURAM-623501');
    $shopState = config('app.shop_state', 'State : TAMIL NADU');
    $shopPhone = config('app.shop_phone', '04567221234');
    $shopGstin = config('app.shop_gstin', '33ABBFM8524F1ZH');

    $voucherNo   = $bag->refining_receipt_voucher_no ?? ('RRV-'.now()->format('Ymd').'-001');
    $refinedDateRaw = $bag->refined_date;
    if ($refinedDateRaw instanceof \Carbon\Carbon) {
        $voucherDate = $refinedDateRaw->format('d-M-Y');
    } elseif ($refinedDateRaw) {
        $voucherDate = \Carbon\Carbon::parse($refinedDateRaw)->format('d-M-Y');
    } else {
        $voucherDate = now()->format('d-M-Y');
    }

    $cityLine = implode(', ', array_filter([
        $supplier ? $supplier->city    : null,
        $supplier ? $supplier->state   : null,
        $supplier ? $supplier->pincode : null,
    ]));

    // Weights
    $grossWt   = (float)($bag->refining_gross_weight ?? $bag->melted_weight ?? $bag->total_gross_weight ?? 0);
    $wastage   = (float)($bag->refining_loss         ?? 0);
    $netWt     = (float)($bag->refined_weight        ?? ($grossWt - $wastage));
    $purity    = $bag->refining_actual_purity
                    ? number_format((float)$bag->refining_actual_purity, 1)
                    : ($bag->refining_expected_purity
                        ? number_format((float)$bag->refining_expected_purity, 1)
                        : '');
    $hsn       = $bag->refining_hsn ?? '710813';
    $desc      = 'GOLD BAR';

    $mchg     = (float)($bag->refining_mchg_amount   ?? 0);
    $ratePerG = (float)($bag->refining_rate_per_gram ?? 0);
    $baseAmt  = (float)($bag->refining_base_amount
                    ?? $bag->refining_receipt_amount
                    ?? $bag->total_exchange_value
                    ?? 0);

    $gstRate  = 9.00;
    // Always recalculate GST from M.CHG if saved values are zero
    $sgst     = (float)($bag->refining_sgst_amount > 0
                    ? $bag->refining_sgst_amount
                    : round($mchg * $gstRate / 100, 2));
    $cgst     = (float)($bag->refining_cgst_amount > 0
                    ? $bag->refining_cgst_amount
                    : round($mchg * $gstRate / 100, 2));
    // Grand Total = Base + M.CHG + SGST + CGST
    $grandTotal = $baseAmt + $mchg + $sgst + $cgst;

    // Supplier — eager load fallback
    if (!$supplier && $bag->refining_supplier_id) {
        $supplier = \App\Models\Contact::find($bag->refining_supplier_id);
    }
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
                <span class="lbl">BILLNO</span> : {{ $voucherNo }}<br>
                <span class="lbl">DATE &nbsp;&nbsp;</span> : {{ $voucherDate }}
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
<div class="doc-title">Receipt Voucher Refining</div>

{{-- ITEMS TABLE --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width:6%;text-align:center;">SNO</th>
            <th style="width:10%;text-align:center;">HSN</th>
            <th style="width:24%;text-align:left;">DESCRIPTION</th>
            <th style="width:10%;text-align:center;">PURITY</th>
            <th style="width:13%;text-align:center;">GROSS.WT</th>
            <th style="width:13%;text-align:center;">NET.WT</th>
            <th style="width:11%;text-align:center;">M.CHG</th>
            <th style="width:13%;text-align:right;">AMOUNT</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="text-center">1</td>
            <td class="text-center">{{ $hsn }}</td>
            <td>
                {{ $desc }}<br>
                <span class="sub-line">For making Gold Ornaments</span>
            </td>
            <td class="text-center">{{ $purity }}</td>
            <td class="text-center">
                {{ number_format($netWt, 3) }}<br>
                <span class="sub-line">Wastage</span>
                <span class="sub-line">{{ number_format($wastage, 2) }}</span>
            </td>
            <td class="text-center">{{ number_format($netWt, 3) }}</td>
            <td class="text-right">{{ number_format($mchg, 2) }}</td>
            <td class="text-right">{{ number_format($baseAmt, 2) }}</td>
        </tr>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" class="text-center">TOTAL</td>
            <td class="text-center">{{ number_format($netWt, 3) }}</td>
            <td class="text-center">{{ number_format($netWt, 3) }}</td>
            <td class="text-right">{{ number_format($mchg, 2) }}</td>
            <td class="text-right">{{ number_format($baseAmt, 2) }}</td>
        </tr>
    </tfoot>
</table>

{{-- TOTALS BLOCK --}}
<table class="totals-table">
    <tr class="gst-row">
        <td style="width:60%;"></td>
        <td style="width:16%;text-align:center;">SGST @9.00</td>
        <td style="width:8%;text-align:center;">%</td>
        <td class="amt-cell" style="width:16%;">{{ number_format($sgst, 2) }}</td>
    </tr>
    <tr class="gst-row">
        <td></td>
        <td style="text-align:center;">CGST @9.00</td>
        <td style="text-align:center;">%</td>
        <td class="amt-cell">{{ number_format($cgst, 2) }}</td>
    </tr>
    <tr class="final-row">
        <td></td>
        <td colspan="1" class="rs-label">TOTAL</td>
        <td class="rs-label">Rs.</td>
        <td class="amt-cell">{{ number_format($grandTotal, 2) }}</td>
    </tr>
</table>

{{-- NOTICE + E-WAY --}}
<table class="bottom-table">
    <tr>
        <td class="notice-box">
            <div class="notice-main">This is sending for REFINING purpose.</div>
            <div class="notice-warn">***NOT FOR SALE***</div>
        </td>
        <td style="width:4%;"></td>
        <td class="eway-box">
            NO E-WAY BILL IS REQUIRED TO BE GENERATED AS THE GOODS
            COVERED UNDER THIS INVOICE ARE EXEMPTED AS PER SERIAL No.
            150/151 TO THE ANNEXURE TO RULE 138(14) OF THE CGST RULES 2017.
        </td>
    </tr>
</table>

{{-- SIGNATURES --}}
<table class="sig-table">
    <tr>
        <td style="width:40%;">Receiver</td>
        <td style="width:20%;"></td>
        <td style="width:40%;text-align:right;">Authorized Sign</td>
    </tr>
</table>

</body>
</html>