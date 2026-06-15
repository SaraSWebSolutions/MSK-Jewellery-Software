{{-- resources/views/labels/preview.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Labels</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
    * { margin:0; padding:0; box-sizing:border-box; }

    body {
        font-family: Arial, sans-serif;
        background: #cbd5e1;
        min-height: 100vh;
    }

    /* ── Toolbar ───────────────────────────────── */
    .toolbar {
        position: fixed;
        top:0; left:0; right:0;
        background: #1e293b;
        color: #fff;
        height: 54px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 9999;
        box-shadow: 0 2px 10px rgba(0,0,0,.4);
    }
    .toolbar-left strong { font-size:15px; margin-right:8px; }
    .toolbar-left span   { color:#94a3b8; font-size:13px; }
    .btn-print {
        background:#10b981; color:#fff; border:none;
        padding:9px 28px; border-radius:7px;
        font-size:14px; font-weight:700; cursor:pointer;
    }
    .btn-print:hover { background:#059669; }
    .btn-back {
        background:rgba(255,255,255,.1); color:#fff;
        border:1px solid rgba(255,255,255,.2);
        padding:8px 16px; border-radius:7px;
        font-size:13px; cursor:pointer; text-decoration:none;
        margin-right:8px;
    }

    /* ── Page body ─────────────────────────────── */
    .page-body {
        margin-top: 54px;
        padding: 20px;
        display: flex;
        justify-content: center;
    }

    /* ── A4 Paper ──────────────────────────────── */
    .paper {
        background: #fff;
        width: 210mm;
        min-height: 297mm;
        padding: 6mm 8mm;
        box-shadow: 0 4px 24px rgba(0,0,0,.2);
    }

    /* ── Labels grid ───────────────────────────── */
    .labels-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 3mm;
        align-content: flex-start;
    }

    /* ══════════════════════════════════════════════
       LABEL — Exactly matches real MSK tag photo:

       ┌─────────────────────────────────────────┐
       │ [QR]  MSK        │  Wt:7.740            │
       │       NECKLACE   │  [HUID vertical]     │
       │       TUR-11     │  X4SYXD   pcs:1      │
       │ 25L13            │                      │
       └─────────────────────────────────────────┘
    ══════════════════════════════════════════════ */
    .label {
        border: 1px solid #222;
        border-radius: 3px;
        background: #fff;
        page-break-inside: avoid;
        break-inside: avoid;
        display: flex;
        flex-direction: row;   /* horizontal: left-col | right-col */
        overflow: hidden;
    }

    /* ── Left column: QR + shop/product/tag/tag-no ── */
    .label-left {
        display: flex;
        flex-direction: column;
        padding: 2mm 2mm 2mm 2mm;
        gap: 1mm;
        flex: 1;
    }

    .label-qr-row {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 1.5mm;
    }

    .label-qr { line-height:0; flex-shrink:0; }

    .label-text { display:flex; flex-direction:column; gap:0.4mm; justify-content:center; }

    .lt-shop {
        font-weight: 900;
        color: #111;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }
    .lt-product {
        font-weight: 700;
        color: #111;
        white-space: nowrap;
    }
    .lt-tagno {
        color: #333;
        white-space: nowrap;
        margin-top: 0.5mm;
    }
    .lt-bottom-tag {
        color: #555;
        font-size: 85%;
        margin-top: 0.5mm;
        padding-top: 0.5mm;
        border-top: 0.3px dashed #ccc;
    }

    /* ── Right column: Wt | HUID (vertical) | pcs ── */
    .label-right {
        border-left: 0.5px dashed #bbb;
        padding: 2mm 2mm 2mm 2mm;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: flex-start;
        flex-shrink: 0;
    }

    .lr-wt {
        font-weight: 900;
        color: #111;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }

    .lr-huid-block {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 1mm;
        margin-top: 1mm;
    }
    .lr-huid-label {
        writing-mode: vertical-rl;
        transform: rotate(180deg);
        font-size: 5pt;
        color: #888;
        letter-spacing: 0.5px;
        line-height: 1;
        flex-shrink: 0;
    }
    .lr-huid-val {
        font-family: 'Courier New', monospace;
        font-weight: 800;
        letter-spacing: 1.5px;
        color: #111;
        white-space: nowrap;
    }

    .lr-pcs {
        color: #333;
        white-space: nowrap;
        margin-top: auto;
    }
    .lr-pcs strong { font-weight:700; }

    .lr-price {
        font-weight: 800;
        color: #059669;
        white-space: nowrap;
        margin-top: 1mm;
        padding-top: 1mm;
        border-top: 0.5px solid #e5e7eb;
        width: 100%;
        text-align: center;
    }

    /* ── SIZE VARIANTS ─────────────────────────── */

    /* SMALL — 70mm × 22mm (like a jewellery sticker) */
    .sz-small {
        width: 70mm;
        min-height: 22mm;
    }
    .sz-small .label-left  { padding: 1.5mm; gap: 0.5mm; }
    .sz-small .label-right { padding: 1.5mm; min-width: 22mm; }
    .sz-small .label-qr canvas,
    .sz-small .label-qr img  { width:14mm !important; height:14mm !important; }
    .sz-small .lt-shop    { font-size: 7pt; }
    .sz-small .lt-product { font-size: 7pt; }
    .sz-small .lt-tagno   { font-size: 6pt; }
    .sz-small .lt-bottom-tag { font-size: 5.5pt; }
    .sz-small .lr-wt      { font-size: 8pt; }
    .sz-small .lr-huid-val{ font-size: 6pt; }
    .sz-small .lr-pcs     { font-size: 6pt; }
    .sz-small .lr-price   { font-size: 7pt; }

    /* MEDIUM — 90mm × 28mm (matches your photo tag) */
    .sz-medium {
        width: 90mm;
        min-height: 28mm;
    }
    .sz-medium .label-left  { padding: 2mm; gap: 0.8mm; }
    .sz-medium .label-right { padding: 2mm; min-width: 28mm; }
    .sz-medium .label-qr canvas,
    .sz-medium .label-qr img  { width:18mm !important; height:18mm !important; }
    .sz-medium .lt-shop    { font-size: 9pt; }
    .sz-medium .lt-product { font-size: 9pt; }
    .sz-medium .lt-tagno   { font-size: 7.5pt; }
    .sz-medium .lt-bottom-tag { font-size: 6.5pt; }
    .sz-medium .lr-wt      { font-size: 10.5pt; }
    .sz-medium .lr-huid-val{ font-size: 8pt; }
    .sz-medium .lr-pcs     { font-size: 7.5pt; }
    .sz-medium .lr-price   { font-size: 9pt; }

    /* LARGE — 110mm × 36mm */
    .sz-large {
        width: 110mm;
        min-height: 36mm;
    }
    .sz-large .label-left  { padding: 3mm; gap: 1mm; }
    .sz-large .label-right { padding: 3mm; min-width: 36mm; }
    .sz-large .label-qr canvas,
    .sz-large .label-qr img  { width:24mm !important; height:24mm !important; }
    .sz-large .lt-shop    { font-size: 12pt; }
    .sz-large .lt-product { font-size: 12pt; }
    .sz-large .lt-tagno   { font-size: 10pt; }
    .sz-large .lt-bottom-tag { font-size: 8.5pt; }
    .sz-large .lr-wt      { font-size: 13pt; }
    .sz-large .lr-huid-val{ font-size: 10pt; }
    .sz-large .lr-pcs     { font-size: 9pt; }
    .sz-large .lr-price   { font-size: 11pt; }

    /* ── PRINT ─────────────────────────────────── */
    @media print {
        body       { background:#fff; }
        .toolbar   { display:none !important; }
        .page-body { margin-top:0; padding:0; }
        .paper     { box-shadow:none; padding:5mm 6mm; width:210mm; min-height:297mm; }
        .labels-grid { gap:2.5mm; }
        @page { size:A4 portrait; margin:5mm; }
    }
    </style>
</head>
<body>

{{-- ── Toolbar ── --}}
<div class="toolbar">
    <div class="toolbar-left">
        <strong>{{ count($labels) }} Label{{ count($labels) !== 1 ? 's' : '' }}</strong>
        <span>ready to print</span>
    </div>
    <div style="display:flex;align-items:center;">
        <a href="javascript:history.back()" class="btn-back">← Back</a>
        <button class="btn-print" onclick="window.print()">🖨️ &nbsp;Print Now</button>
    </div>
</div>

{{-- ── Paper ── --}}
<div class="page-body">
<div class="paper">

@php
    $sz          = $settings['label_size'] ?? 'medium';
    $perRow      = max(1, (int)($settings['per_row'] ?? 2));
    $showShop    = $settings['show_shop']    ?? true;
    $showProduct = $settings['show_product'] ?? true;
    $showTag     = $settings['show_tag']     ?? true;
    $showWeight  = $settings['show_weight']  ?? true;
    $showHuid    = $settings['show_huid']    ?? true;
    $showPcs     = $settings['show_pcs']     ?? true;
    $showPrice   = $settings['show_price']   ?? true;
    $showQr      = $settings['show_qr']      ?? true;
    $SHOP        = 'MSK'; // Change to your shop name

    $colWidth = match($sz) {
        'small'  => '70mm',
        'large'  => '110mm',
        default  => '90mm',
    };
@endphp

<div class="labels-grid"
     style="display:grid; grid-template-columns:repeat({{ $perRow }}, {{ $colWidth }}); gap:3mm; align-content:start;">

@foreach($labels as $i => $label)

<div class="label sz-{{ $sz }}">

    {{-- LEFT: QR + Text ─────────────── --}}
    <div class="label-left">
        <div class="label-qr-row">

            {{-- QR Code --}}
            @if($showQr)
            <div class="label-qr" id="qr_{{ $i }}"></div>
            @endif

            {{-- Shop / Product / Tag No --}}
            <div class="label-text">
                @if($showShop)
                    <div class="lt-shop">{{ $SHOP }}</div>
                @endif
                @if($showProduct)
                    <div class="lt-product">
                        {{ $label->productType?->type_name ?? $label->product_name ?? '—' }}
                    </div>
                @endif
                @if($showTag)
                    <div class="lt-tagno">{{ $label->tag_no }}</div>
                @endif
            </div>

        </div>

        {{-- Tag No below (like "25L13" in your photo) --}}
        @if($showTag)
        <div class="lt-bottom-tag">{{ $label->tag_no }}</div>
        @endif
    </div>

    {{-- RIGHT: Wt | HUID | pcs ──────── --}}
    <div class="label-right">

        {{-- Weight --}}
        @if($showWeight)
        <div class="lr-wt">Wt:{{ number_format($label->gross_weight, 3) }}</div>
        @endif

        {{-- HUID with vertical label --}}
        @if($showHuid && $label->huid_number)
        <div class="lr-huid-block">
            <span class="lr-huid-label">HUID</span>
            <span class="lr-huid-val">{{ $label->huid_number }}</span>
        </div>
        @endif

        {{-- pcs --}}
        @if($showPcs)
        <div class="lr-pcs">pcs:<strong>{{ $label->pieces }}</strong></div>
        @endif

        {{-- Price --}}
        @if($showPrice && ($label->sale_price ?? 0) > 0)
        <div class="lr-price">₹{{ number_format($label->sale_price, 2) }}</div>
        @endif

    </div>

</div>{{-- /label --}}
@endforeach

</div>{{-- /labels-grid --}}
</div>{{-- /paper --}}
</div>{{-- /page-body --}}

{{-- QR Code Generation --}}
@if($showQr)
<script>
const QR_PX = { small: 53, medium: 68, large: 91 };
const qrPx  = QR_PX["{{ $sz }}"] || 68;

@foreach($labels as $i => $label)
(function(){
    const el = document.getElementById('qr_{{ $i }}');
    if (!el) return;
    new QRCode(el, {
        text: JSON.stringify({
            tag:   "{{ addslashes($label->tag_no) }}",
            type:  "{{ addslashes($label->productType?->type_name ?? '') }}",
            metal: "{{ addslashes(ucfirst($label->metal_type ?? '')) }}",
            purity:"{{ addslashes($label->purity ?? '') }}",
            wt:    {{ (float)$label->gross_weight }},
            huid:  "{{ addslashes($label->huid_number ?? '') }}",
            pcs:   {{ (int)$label->pieces }},
        }),
        width:        qrPx,
        height:       qrPx,
        colorDark:    '#000000',
        colorLight:   '#ffffff',
        correctLevel: QRCode.CorrectLevel.M,
    });
})();
@endforeach
</script>
@endif

</body>
</html>