{{-- resources/views/credits/receipt.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt – {{ $payment->receipt_no }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9pt;
    color: #000;
    background: #fff;
    line-height: 1.4;
}

/* ── Letterhead spacers ── */
.lh-top    { display:none; }
.lh-bottom { display:none; }

/* ── SCREEN ── */
@media screen {
    html { background:#888; min-height:100vh; }
    body { max-width:210mm; margin:0 auto; background:#fff; box-shadow:0 0 40px rgba(0,0,0,.4); padding:8mm; margin-top:50px; }
    .print-bar { position:fixed;top:0;left:0;right:0;display:flex;align-items:center;justify-content:center;gap:8px;padding:9px 20px;background:#222;z-index:100; }
    .btn-print { background:#000;color:#fff;border:none;padding:7px 22px;font-size:12px;font-weight:700;border-radius:3px;cursor:pointer;letter-spacing:.5px; }
    .btn-back  { background:transparent;color:rgba(255,255,255,.7);border:1px solid rgba(255,255,255,.3);padding:7px 14px;font-size:11px;border-radius:3px;cursor:pointer;text-decoration:none; }
}

/* ── PRINT ── */
@media print {
    .print-bar { display:none !important; }
    .lh-top    { display:block !important; height:45mm; width:100%; }
    .lh-bottom { display:block !important; height:50mm; width:100%; }
    @page { size:A4; margin:48mm 8mm 50mm 8mm; }
    body { font-size: 7.5pt; }
}

/* ══ HEADER ══ */
.invoice-container { padding: 10px; }

.top-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-bottom: 1.5px solid #000;
    padding-bottom: 3px;
    margin-bottom: 2px;
}
.cust-block { padding-right: 6px; }
.cust-block .cust-head { font-size:7pt; font-weight:900; text-transform:uppercase; color:#555; }
.cust-block .cust-name { font-size:10pt; font-weight:900; }
.cust-block .cust-line { font-size:7.5pt; color:#222; line-height:1.4; }
.bill-meta { border-left:1px solid #ccc; padding-left:6px; font-weight:bold; }
.bm-row { display:flex; justify-content:space-between; font-size:7.5pt; padding:0.5px 0; }
.bm-lbl { color:#000; font-weight:700; }
.bm-val { font-weight:800; }

/* ══ SECTION TITLE ══ */
.sec-bar {
    text-align:center; font-size:8pt; font-weight:900;
    letter-spacing:2px; text-transform:uppercase;
    border-top:1px solid #000; border-bottom:1px solid #000;
    padding:2px 0; margin:3px 0 4px;
}
.voucher-subtitle {
    text-align:center; font-size:8.5pt; color:#333; margin-bottom:6px; font-weight:700;
}

/* ══ DESCRIPTION — no box, just divider lines ══ */
.desc-section {
    width: 100%;
    font-size: 8.5pt;
    border-top: 1px solid #000;
    border-bottom: 1px solid #000;
    padding: 5px 0;
    margin-bottom: 4px;
}
.desc-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}
.received-text { font-size: 8.5pt; line-height: 1.8; }
.received-text .by-name { font-weight: 900; font-size: 9.5pt; }
.desc-amount { font-size: 11pt; font-weight: 900; white-space: nowrap; }

/* ══ PAYMENT ROWS (like invoice pay-row) ══ */
.pay-ref-bar { font-size:7pt; color:#000; font-weight:900; margin-top:2px; }
.pay-row {
    display:flex; justify-content:space-between;
    padding:1.5px 0; font-size:9pt; font-weight:900;
    border-bottom:0.3px solid #ddd;
}
.pay-row .pk { font-weight:900; }
.pay-row.upi-row .pk, .pay-row.upi-row .pv { color:#065f46; }
.words-row {
    font-size:7.5pt; color:#000; font-weight:900;
    padding:2px 0; border-top:0.5px solid #ccc; margin-top:1px;
}

/* ══ TOTALS ══ */
.totals-wrap { display:flex; justify-content:flex-end; margin-top:4px; }
.totals-right { width:52%; }
.t-row {
    display:flex; justify-content:space-between;
    padding:1.5px 0; font-size:7.5pt;
    border-bottom:0.3px solid #ddd;
}
.t-row:last-child { border-bottom:none; }
.t-lbl { color:#000; font-weight:900; }
.t-val { font-weight:700; }
.t-row.bold-row .t-lbl,
.t-row.bold-row .t-val { font-weight:900; font-size:8.5pt; }
.cleared-tag {
    display:inline-block; font-size:6.5pt; font-weight:900;
    border:1px solid #065f46; color:#065f46;
    padding:0 3px; border-radius:2px; margin-left:4px; vertical-align:middle;
}

/* ══ GRAND TOTAL ══ */
.grand-full {
    display:flex; justify-content:space-between; align-items:center;
    border-top:1.5px solid #000; border-bottom:1.5px solid #000;
    padding:3px 0; margin-top:3px;
    font-size:10pt; font-weight:900;
}
.grand-full .g-val { font-family:'Courier New',monospace; font-size:11pt; }

/* ══ SIGNATURE — matches invoice exactly ══ */
.sig-section {
    display:grid; grid-template-columns:1fr 1fr 1fr;
    margin-top:8px;
    border-top:1.5px solid #000;
    padding-top:36%;
    page-break-inside:avoid;
}
.sig-box {
    padding:4px 6px 4px;
    font-size:7pt; min-height:45px;
    display:flex; flex-direction:column;
}
.sig-title { font-size:7pt; font-weight:900; text-transform:uppercase; letter-spacing:.4px; margin-bottom:3px; }
.terms-text { font-size:9px; color:#000; line-height:1.5; text-align:justify; }
.sig-bank   { font-size:9px; color:#000; line-height:1.5; text-align:justify; }
.sig-sign-line {
    margin-top:14px; padding-top:2px;
    border-top:0.5px solid #999;
    font-size:6pt; color:#888; text-align:center;
}
.sig-box-center { text-align:center; width:100%; }
.sig-box-center .sig-bank { display:inline-block; text-align:left; }
</style>
</head>
<body>

{{-- ── TOOLBAR ── --}}
<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨 &nbsp;Print Receipt</button>
    <a class="btn-back" href="{{ route('credits.show', $payment->customerCredit) }}">← Back</a>
    <a class="btn-back" href="{{ route('credits.index') }}">⊞ All</a>
</div>

{{-- TOP GAP for letterhead header --}}
<div class="lh-top"></div>

@php
    $biz     = \App\Models\BusinessSetting::getInstance();
    $credit  = $payment->customerCredit;
    $sale    = $credit->sale;
    $contact = $credit->contact;

    $sym = $biz->currency_symbol ?? '₹';

    // ── Amount calculations ────────────────────────────────────────────
    $upfrontPaid  = round((float)($sale?->paid_amount ?? 0), 2);
    $fullBill     = round((float)$credit->credit_amount, 2);
    $actualCredit = round(max(0, $fullBill - $upfrontPaid), 2);

    $paymentsUpToNow = round(
        \App\Models\CreditPayment::where('customer_credit_id', $credit->id)
            ->where('id', '<=', $payment->id)
            ->sum('amount_paid'),
        2
    );
    $balanceAfter = round(max(0, $actualCredit - $paymentsUpToNow), 2);

    // ── Method label ──────────────────────────────────────────────────
    $methodLabels = [
        'cash'   => 'Cash',
        'card'   => 'Card',
        'gpay'   => 'GPay',
        'upi'    => 'UPI',
        'bank'   => 'Bank Transfer',
        'cheque' => 'Cheque',
    ];
    $methodLabel = $methodLabels[$payment->payment_method] ?? ucfirst($payment->payment_method);

    // ── Amount in words ───────────────────────────────────────────────
    $ones_ = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten',
              'Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    $tens_ = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    function rcpt_n2w($n,$o,$t){
        if($n==0)return '';
        if($n<20)return $o[$n].' ';
        if($n<100)return $t[(int)($n/10)].($n%10?' '.$o[$n%10]:'').' ';
        if($n<1000)return $o[(int)($n/100)].' Hundred '.rcpt_n2w($n%100,$o,$t);
        if($n<100000)return rcpt_n2w((int)($n/1000),$o,$t).'Thousand '.rcpt_n2w($n%1000,$o,$t);
        if($n<10000000)return rcpt_n2w((int)($n/100000),$o,$t).'Lakh '.rcpt_n2w($n%100000,$o,$t);
        return rcpt_n2w((int)($n/10000000),$o,$t).'Crore '.rcpt_n2w($n%10000000,$o,$t);
    }
    $rupees = (int) floor($payment->amount_paid);
    $paise  = (int) round(($payment->amount_paid - $rupees) * 100);
    $words  = 'Rupees '.trim(rcpt_n2w($rupees,$ones_,$tens_));
    if($paise > 0) $words .= ' and '.trim(rcpt_n2w($paise,$ones_,$tens_)).' Paise';
    $words .= ' Only';

    $isGpay = in_array($payment->payment_method, ['gpay','upi']);
@endphp

<div class="invoice-container">

{{-- ══ 1. CUSTOMER + BILL META ══ --}}
<div class="top-section">
    <div class="cust-block">
        <div class="cust-head">Customer Details</div>
        <div class="cust-name">
            {{ $contact ? 'Mr./Ms. '.$contact->name : 'Walk-in Customer' }}
        </div>
        <div class="cust-line">
            @if($contact?->address){{ $contact->address }}<br>@endif
            @if($contact?->city || $contact?->state)
                {{ $contact?->city }}@if($contact?->state), {{ strtoupper($contact->state) }}@endif<br>
            @endif
            @if($contact?->phone){{ $contact->phone }}@endif
        </div>
    </div>
    <div class="bill-meta">
        <div class="bm-row"><span class="bm-lbl">GSTBILL NO</span><span class="bm-val">{{ $sale?->invoice_no ?? '—' }}</span></div>
        <div class="bm-row"><span class="bm-lbl">RECEIPT NO</span><span class="bm-val">{{ $payment->receipt_no }}</span></div>
        <div class="bm-row"><span class="bm-lbl">RECEIPT DATE</span><span class="bm-val">{{ \Carbon\Carbon::parse($payment->payment_date)->format($biz->date_format ?? 'd-M-Y') }}</span></div>
        <div class="bm-row"><span class="bm-lbl">CREDIT REF NO</span><span class="bm-val" style="color:#cc0000;">{{ $credit->credit_no }}</span></div>
        <div class="bm-row"><span class="bm-lbl">PLACE OF SUPPLY</span><span class="bm-val">{{ strtoupper($biz->state ?? 'TAMILNADU (33)') }}</span></div>
    </div>
</div>

{{-- ══ 2. TITLE ══ --}}
<div class="sec-bar">Receipt Voucher</div>
<div class="voucher-subtitle">Credit No : {{ $credit->credit_no }}</div>

{{-- ══ 3. DESCRIPTION — no box, divider lines only ══ --}}
<div class="desc-section">
    <div class="desc-inner">
        <div class="received-text">
            Received with Thanks From<br>
            <span class="by-name">{{ $contact ? 'Mr./Ms. '.$contact->name : 'Walk-in Customer' }}</span><br>
            Towards Credit Sales Ref.No &nbsp;<strong>{{ $credit->credit_no }}</strong>
            @if($payment->notes)<br><em>{{ $payment->notes }}</em>@endif
        </div>
        <div class="desc-amount">{{ $sym }} {{ number_format($payment->amount_paid, 2) }}</div>
    </div>
</div>

{{-- ══ 4. PAYMENT ROW (like invoice payment rows) ══ --}}
@if($credit->credit_no)
<div class="pay-ref-bar">[Ref: {{ $credit->credit_no }}]</div>
@endif

@if($isGpay)
<div class="pay-row upi-row"><span class="pk">UPI / GPAY &nbsp; ₹.</span><span class="pv">{{ number_format(round($payment->amount_paid), 0) }}</span></div>
@elseif($payment->payment_method === 'card')
<div class="pay-row"><span class="pk">CARD &nbsp; ₹.</span><span class="pv">{{ number_format(round($payment->amount_paid), 0) }}</span></div>
@else
<div class="pay-row"><span class="pk">CASH RECD &nbsp; ₹.</span><span class="pv">{{ number_format(round($payment->amount_paid), 0) }}</span></div>
@endif
<div class="words-row">( {{ $words }} )</div>

{{-- ══ 5. TOTALS ══ --}}
<div class="totals-wrap">
    <div class="totals-right">
        <div class="t-row"><span class="t-lbl">Total Credit Amount</span><span class="t-val">{{ number_format($actualCredit, 2) }}</span></div>
        <div class="t-row"><span class="t-lbl">Received Amount</span><span class="t-val">{{ number_format($paymentsUpToNow, 2) }}</span></div>
        <div class="t-row bold-row" style="border-top:1px solid #000;margin-top:1px;padding-top:2px;">
            <span class="t-lbl">
                Balance Amount
                @if($balanceAfter <= 0)<span class="cleared-tag">CLEARED</span>@endif
            </span>
            <span class="t-val">{{ number_format($balanceAfter, 2) }}</span>
        </div>
    </div>
</div>

{{-- ══ 6. GRAND TOTAL ══ --}}
<div class="grand-full">
    <span>GRAND TOTAL &nbsp; ₹.</span>
    <span class="g-val">{{ number_format(round($payment->amount_paid), 0) }}</span>
</div>

{{-- ══ 7. SIGNATURES — identical structure to invoice ══ --}}
<div class="sig-section">
    <div class="sig-box">
        <div class="sig-title">Salesman Signature</div>
        <div class="terms-text">
            1.Price including Hallmark Charges ₹35/pcs.<br>
            2.customer can get the purity of hallmark jewellery/ Artefacts verified from any of the BIS Recognised A&amp;H centre
        </div>
    </div>
    <div class="sig-box">
        <div class="sig-title" style="text-align:center;">Customer Signature</div>
    </div>
    <div class="sig-box">
        <div class="sig-box-center">
            <div class="sig-title">For {{ $biz->business_name ?? 'MSK THANGA MALIGAI' }}</div>
            <div class="sig-bank">
                @if($biz->bank_name ?? false)Bank: {{ $biz->bank_name }}<br>@endif
                @if($biz->bank_branch ?? false)Branch: {{ $biz->bank_branch }}<br>@endif
                @if($biz->bank_account_no ?? false)A/C: {{ $biz->bank_account_no }}<br>@endif
                @if($biz->bank_ifsc ?? false)IFSC: {{ $biz->bank_ifsc }}@endif
            </div>
        </div>
    </div>
</div>

</div>{{-- /invoice-container --}}

{{-- BOTTOM GAP for letterhead footer --}}
<div class="lh-bottom"></div>

<script>
    @if(request()->query('auto') === '1')
    window.addEventListener('load', () => window.print());
    @endif
</script>

</body>
</html>