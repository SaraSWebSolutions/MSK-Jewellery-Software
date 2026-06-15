{{-- resources/views/pos/invoice.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice — {{ $sale->invoice_no }}</title>
    <style>
    * { margin:0; padding:0; box-sizing:border-box; }

    body {
        font-family: Arial, sans-serif;
        background: #f0f0f0;
        padding: 20px;
    }

    /* ── Toolbar (hidden on print) ── */
    .toolbar {
        position: fixed;
        top: 0; left: 0; right: 0;
        background: #1e293b;
        color: #fff;
        height: 52px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 9999;
        box-shadow: 0 2px 10px rgba(0,0,0,.3);
    }
    .toolbar-left { font-size: 14px; display:flex; align-items:center; gap:12px; }
    .toolbar-left strong { font-size: 16px; }
    .toolbar-right { display:flex; gap:10px; }
    .btn-print {
        background: #10b981; color: #fff; border: none;
        padding: 9px 24px; border-radius: 7px;
        font-size: 14px; font-weight: 700; cursor: pointer;
    }
    .btn-print:hover { background: #059669; }
    .btn-back {
        background: rgba(255,255,255,.1); color: #fff;
        border: 1px solid rgba(255,255,255,.2);
        padding: 8px 16px; border-radius: 7px;
        font-size: 13px; cursor: pointer;
        text-decoration: none; display:flex; align-items:center; gap:6px;
    }
    .btn-whatsapp {
        background: #25d366; color: #fff; border: none;
        padding: 9px 18px; border-radius: 7px;
        font-size: 14px; font-weight: 700; cursor: pointer;
        display:flex; align-items:center; gap:6px;
    }

    /* ── Invoice Page ── */
    .page-wrap {
        margin-top: 72px;
        display: flex;
        justify-content: center;
    }

    .invoice {
        background: #fff;
        width: 210mm;
        min-height: 297mm;
        padding: 12mm 14mm;
        box-shadow: 0 4px 24px rgba(0,0,0,.15);
        position: relative;
    }

    /* ── Header ── */
    .inv-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding-bottom: 10mm;
        border-bottom: 2px solid #1e3a5f;
        margin-bottom: 8mm;
    }
    .inv-shop-name {
        font-size: 26pt;
        font-weight: 900;
        color: #1e3a5f;
        letter-spacing: 1px;
        line-height: 1.1;
    }
    .inv-shop-sub {
        font-size: 9pt;
        color: #6b7280;
        margin-top: 3px;
        line-height: 1.6;
    }
    .inv-title-block {
        text-align: right;
    }
    .inv-title {
        font-size: 22pt;
        font-weight: 900;
        color: #1e3a5f;
        text-transform: uppercase;
        letter-spacing: 2px;
    }
    .inv-no {
        font-size: 10pt;
        color: #6b7280;
        margin-top: 4px;
    }
    .inv-no strong { color: #111; font-size: 12pt; }

    /* ── Bill To / Details Row ── */
    .inv-meta {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 6mm;
        margin-bottom: 8mm;
        padding: 5mm 6mm;
        background: #f8fafc;
        border-radius: 6px;
        border-left: 4px solid #1e3a5f;
    }
    .inv-meta-block {}
    .inv-meta-label {
        font-size: 7.5pt;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: .5px;
        font-weight: 700;
        margin-bottom: 3px;
    }
    .inv-meta-value {
        font-size: 10pt;
        font-weight: 700;
        color: #111;
        line-height: 1.4;
    }
    .inv-meta-value.small { font-size: 9pt; }

    /* ── Items Table ── */
    .inv-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6mm;
        font-size: 9.5pt;
    }
    .inv-table thead tr {
        background: #1e3a5f;
        color: #fff;
    }
    .inv-table thead th {
        padding: 6px 8px;
        font-weight: 700;
        font-size: 8.5pt;
        text-transform: uppercase;
        letter-spacing: .4px;
        white-space: nowrap;
    }
    .inv-table tbody tr {
        border-bottom: 1px solid #e2e8f0;
    }
    .inv-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }
    .inv-table tbody td {
        padding: 7px 8px;
        vertical-align: top;
        color: #1e293b;
    }
    .inv-table tfoot tr {
        border-top: 2px solid #e2e8f0;
    }
    .inv-table tfoot td {
        padding: 5px 8px;
        font-size: 9pt;
    }

    .td-product-name { font-weight: 700; color: #1e3a5f; font-size: 10pt; }
    .td-product-sub  { font-size: 8pt; color: #6b7280; margin-top: 1px; }
    .td-huid         { font-family: 'Courier New', monospace; font-weight: 700; font-size: 9pt; letter-spacing: 1px; }
    .text-right      { text-align: right; }
    .text-center     { text-align: center; }
    .fw-bold         { font-weight: 700; }

    /* ── Totals Block ── */
    .inv-totals {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 8mm;
    }
    .inv-totals-table {
        width: 68mm;
        border-collapse: collapse;
    }
    .inv-totals-table tr td {
        padding: 4px 8px;
        font-size: 9.5pt;
    }
    .inv-totals-table .t-label { color: #6b7280; }
    .inv-totals-table .t-value { text-align: right; font-weight: 700; color: #111; }
    .inv-totals-table .t-divider td { border-top: 1px solid #e2e8f0; }
    .inv-totals-table .t-grand td {
        font-size: 13pt;
        font-weight: 900;
        color: #1e3a5f;
        border-top: 2px solid #1e3a5f;
        padding-top: 6px;
    }

    /* ── Payment Info ── */
    .inv-payment {
        display: flex;
        gap: 6mm;
        margin-bottom: 8mm;
    }
    .inv-payment-box {
        flex: 1;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        padding: 5mm;
    }
    .inv-payment-box.credit {
        background: #fff1f2;
        border-color: #fecdd3;
    }
    .inv-payment-label {
        font-size: 8pt;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: .5px;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .inv-payment-value {
        font-size: 16pt;
        font-weight: 900;
        color: #059669;
    }
    .inv-payment-box.credit .inv-payment-value { color: #dc2626; }
    .inv-payment-method {
        font-size: 9pt;
        color: #6b7280;
        margin-top: 3px;
    }

    /* ── Footer ── */
    .inv-footer {
        border-top: 1.5px solid #e2e8f0;
        padding-top: 6mm;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
    }
    .inv-footer-left { font-size: 8.5pt; color: #94a3b8; line-height: 1.7; }
    .inv-footer-right { text-align: right; }
    .inv-signature-line {
        width: 50mm;
        border-bottom: 1px solid #1e293b;
        margin-bottom: 3px;
        margin-left: auto;
    }
    .inv-signature-label {
        font-size: 8pt;
        color: #6b7280;
        text-align: right;
    }

    /* ── GSTIN / Tax note ── */
    .inv-tax-note {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 6px;
        padding: 4mm 5mm;
        margin-bottom: 6mm;
        font-size: 8.5pt;
        color: #92400e;
        line-height: 1.6;
    }

    /* ── Watermark for credit ── */
    .watermark {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%,-50%) rotate(-35deg);
        font-size: 80pt;
        font-weight: 900;
        color: rgba(239,68,68,.07);
        pointer-events: none;
        white-space: nowrap;
        z-index: 0;
        letter-spacing: 8px;
    }

    /* ── PRINT ── */
    @media print {
        body      { background: #fff; padding: 0; }
        .toolbar  { display: none !important; }
        .page-wrap{ margin-top: 0; padding: 0; }
        .invoice  { box-shadow: none; padding: 8mm 10mm; width: 210mm; min-height: 297mm; }
        @page     { size: A4 portrait; margin: 5mm; }
    }
    </style>
</head>
<body>

{{-- ── Toolbar ── --}}
<div class="toolbar">
    <div class="toolbar-left">
        <a href="{{ route('pos.index') }}" class="btn-back">← Back</a>
        <strong>{{ $sale->invoice_no }}</strong>
        <span style="color:#94a3b8;font-size:13px;">
            {{ $sale->sale_date->format('d M Y') }} | {{ $sale->customer->name ?? 'Walk-In Customer' }}
        </span>
    </div>
    <div class="toolbar-right">
        <button class="btn-whatsapp" onclick="shareWhatsApp()">
            📱 WhatsApp
        </button>
        <button class="btn-print" onclick="window.print()">
            🖨️ Print Invoice
        </button>
    </div>
</div>

{{-- ── Invoice ── --}}
<div class="page-wrap">
<div class="invoice">

    {{-- Credit watermark --}}
    @if($sale->payment_type === 'credit')
    <div class="watermark">CREDIT</div>
    @endif

    {{-- ── HEADER ── --}}
    <div class="inv-header">
        <div>
            <div class="inv-shop-name">MSK Jewellers</div>{{-- ✅ Change shop name --}}
            <div class="inv-shop-sub">
                123, Gold Street, Chennai - 600001<br>
                📞 +91 98765 43210 &nbsp;|&nbsp; ✉ msk@jewellers.com<br>
                GSTIN: 33XXXXX1234X1ZX
            </div>
        </div>
        <div class="inv-title-block">
            <div class="inv-title">Tax Invoice</div>
            <div class="inv-no">
                Invoice No: <strong>{{ $sale->invoice_no }}</strong>
            </div>
            <div class="inv-no" style="margin-top:4px;">
                Date: <strong>{{ $sale->sale_date->format('d M Y') }}</strong>
            </div>
            <div class="inv-no">
                Time: <strong>{{ \Carbon\Carbon::parse($sale->sale_time)->format('h:i A') }}</strong>
            </div>
        </div>
    </div>

    {{-- ── META ── --}}
    <div class="inv-meta">
        <div class="inv-meta-block">
            <div class="inv-meta-label">Bill To</div>
            <div class="inv-meta-value">
                {{ $sale->customer->name ?? 'Walk-In Customer' }}
                @if($sale->customer?->phone)
                    <br><span style="font-size:9pt;font-weight:500;color:#6b7280">{{ $sale->customer->phone }}</span>
                @endif
                @if($sale->customer?->address)
                    <br><span style="font-size:8.5pt;font-weight:500;color:#6b7280">{{ $sale->customer->address }}</span>
                @endif
            </div>
        </div>
        <div class="inv-meta-block">
            <div class="inv-meta-label">Payment Method</div>
            <div class="inv-meta-value">
                @php
                    $pmLabel = match($sale->payment_type) {
                        'cash'     => '💵 Cash',
                        'card'     => '💳 Card',
                        'gpay'     => '📱 GPay',
                        'multiple' => '🔀 Multiple',
                        'credit'   => '📋 Credit Sale',
                        default    => '—',
                    };
                @endphp
                {{ $pmLabel }}
            </div>
            <div style="font-size:8.5pt;color:#6b7280;margin-top:3px;">
                Status:
                <span style="color:{{ $sale->status === 'completed' ? '#059669' : '#dc2626' }};font-weight:700;">
                    {{ ucfirst($sale->status) }}
                </span>
            </div>
        </div>
        <div class="inv-meta-block">
            <div class="inv-meta-label">Billed By</div>
            <div class="inv-meta-value small">
                {{ $sale->createdBy->name ?? 'Admin' }}
            </div>
            @if($sale->notes)
            <div style="font-size:8.5pt;color:#6b7280;margin-top:3px;">{{ $sale->notes }}</div>
            @endif
        </div>
    </div>

    {{-- ── ITEMS TABLE ── --}}
    <table class="inv-table">
        <thead>
            <tr>
                <th style="width:28px">#</th>
                <th>Product Details</th>
                <th class="text-center">Tag No</th>
                <th class="text-center">HUID</th>
                <th class="text-center">Wt (g)</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $i => $item)
            <tr>
                <td style="color:#94a3b8;font-size:8pt;">{{ $i + 1 }}</td>
                <td>
                    <div class="td-product-name">{{ $item->product_name }}</div>
                    <div class="td-product-sub">
                        {{ $item->product_type }}
                        @if($item->metal_type) · {{ ucfirst($item->metal_type) }} @endif
                        @if($item->purity) {{ $item->purity }} @endif
                    </div>
                </td>
                <td class="text-center" style="font-size:8.5pt;font-weight:600;color:#1e3a5f;">
                    {{ $item->tag_no ?? '—' }}
                </td>
                <td class="text-center">
                    @if($item->huid_number)
                        <span class="td-huid">{{ $item->huid_number }}</span>
                    @else
                        <span style="color:#d1d5db;">—</span>
                    @endif
                </td>
                <td class="text-center">
                    {{ $item->gross_weight > 0 ? number_format($item->gross_weight, 3) : '—' }}
                </td>
                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                <td class="text-right">₹{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right" style="color:{{ $item->discount > 0 ? '#dc2626' : '#d1d5db' }}">
                    {{ $item->discount > 0 ? '₹'.number_format($item->discount, 2) : '—' }}
                </td>
                <td class="text-right fw-bold">₹{{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="color:#94a3b8;font-size:8pt;padding-top:8px;">
                    {{ $sale->items->count() }} item(s)
                </td>
                <td class="text-center fw-bold">
                    {{ $sale->items->sum('quantity') }}
                </td>
                <td colspan="2" class="text-right" style="color:#6b7280;">Subtotal:</td>
                <td class="text-right fw-bold">₹{{ number_format($sale->subtotal, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- ── TAX NOTE ── --}}
    @if($sale->cgst_amount > 0 || $sale->sgst_amount > 0)
    <div class="inv-tax-note">
        <strong>GST Details:</strong> &nbsp;
        CGST (1.5%): ₹{{ number_format($sale->cgst_amount, 2) }}
        &nbsp;|&nbsp;
        SGST (1.5%): ₹{{ number_format($sale->sgst_amount, 2) }}
        &nbsp;|&nbsp;
        Total GST: ₹{{ number_format($sale->cgst_amount + $sale->sgst_amount, 2) }}
        &nbsp;|&nbsp;
        HSN: 71131910
    </div>
    @endif

    {{-- ── TOTALS ── --}}
    <div class="inv-totals">
        <table class="inv-totals-table">
            <tr>
                <td class="t-label">Subtotal</td>
                <td class="t-value">₹{{ number_format($sale->subtotal, 2) }}</td>
            </tr>
            @if($sale->cgst_amount > 0)
            <tr>
                <td class="t-label">CGST (1.5%)</td>
                <td class="t-value">₹{{ number_format($sale->cgst_amount, 2) }}</td>
            </tr>
            <tr>
                <td class="t-label">SGST (1.5%)</td>
                <td class="t-value">₹{{ number_format($sale->sgst_amount, 2) }}</td>
            </tr>
            @endif
            @if($sale->discount_amount > 0)
            <tr>
                <td class="t-label" style="color:#dc2626;">Discount</td>
                <td class="t-value" style="color:#dc2626;">- ₹{{ number_format($sale->discount_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="t-divider"><td colspan="2"></td></tr>
            <tr class="t-grand">
                <td>Grand Total</td>
                <td style="text-align:right;">₹{{ number_format($sale->total_amount, 2) }}</td>
            </tr>
        </table>
    </div>

    {{-- ── PAYMENT INFO ── --}}
    <div class="inv-payment">
        <div class="inv-payment-box {{ $sale->payment_type === 'credit' ? 'credit' : '' }}">
            <div class="inv-payment-label">Amount Paid</div>
            <div class="inv-payment-value">₹{{ number_format($sale->paid_amount, 2) }}</div>
            <div class="inv-payment-method">via {{ $sale->payment_label }}</div>
        </div>

        @if($sale->change_amount > 0)
        <div class="inv-payment-box">
            <div class="inv-payment-label">Change Returned</div>
            <div class="inv-payment-value" style="color:#1d4ed8;">
                ₹{{ number_format($sale->change_amount, 2) }}
            </div>
            <div class="inv-payment-method">Cash returned to customer</div>
        </div>
        @endif

        @if($sale->payment_type === 'multiple')
        <div class="inv-payment-box" style="background:#eff6ff;border-color:#bfdbfe;">
            <div class="inv-payment-label">Payment Breakup</div>
            <div style="font-size:9pt;line-height:2;margin-top:3px;">
                @if($sale->cash_amount > 0)
                    💵 Cash: <strong>₹{{ number_format($sale->cash_amount,2) }}</strong><br>
                @endif
                @if($sale->card_amount > 0)
                    💳 Card: <strong>₹{{ number_format($sale->card_amount,2) }}</strong><br>
                @endif
                @if($sale->gpay_amount > 0)
                    📱 GPay: <strong>₹{{ number_format($sale->gpay_amount,2) }}</strong>
                @endif
            </div>
        </div>
        @endif
    </div>

    {{-- ── FOOTER ── --}}
    <div class="inv-footer">
        <div class="inv-footer-left">
            <strong style="color:#1e3a5f;">Thank you for your purchase!</strong><br>
            All jewellery is BIS Hallmarked. HUID registered with BIS.<br>
            Exchange policy: Within 30 days with original invoice.<br>
            <span style="font-size:8pt;">
                Generated on {{ now()->format('d M Y h:i A') }}
            </span>
        </div>
        <div class="inv-footer-right">
            <div class="inv-signature-line"></div>
            <div class="inv-signature-label">Authorised Signature</div>
        </div>
    </div>

</div>{{-- /invoice --}}
</div>{{-- /page-wrap --}}

<script>
function shareWhatsApp() {
    const phone   = "{{ $sale->customer?->phone ?? '' }}".replace(/\D/g,'');
    const invoice = "{{ $sale->invoice_no }}";
    const total   = "{{ number_format($sale->total_amount, 2) }}";
    const date    = "{{ $sale->sale_date->format('d M Y') }}";

    const msg = `*MSK Jewellers — Invoice*\n\nInvoice No: *${invoice}*\nDate: ${date}\nTotal: *₹${total}*\n\nThank you for your purchase! 🙏`;
    const url = phone
        ? `https://wa.me/91${phone}?text=${encodeURIComponent(msg)}`
        : `https://wa.me/?text=${encodeURIComponent(msg)}`;
    window.open(url, '_blank');
}
</script>
</body>
</html>