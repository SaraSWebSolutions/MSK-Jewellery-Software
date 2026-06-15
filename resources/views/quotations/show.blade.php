{{-- resources/views/quotations/show.blade.php --}}
@extends('layouts.app')
@section('title', 'Quotation — ' . $quotation->quotation_no)

@section('content')

@php
    /*
     * Logic:
     *  - $quotation->total_amount = NET amount stored (already has advance/scheme/oj deducted)
     *  - Gross (items total before deductions) = total_amount + advance + scheme + oj
     *  - Net Payable shown = total_amount (what customer actually pays)
     *
     * Example from screenshot:
     *   Items total = ₹75,832.15
     *   advance_applied = ₹500
     *   total_amount stored = ₹75,332.15   ← net (75832.15 - 500)
     *   grossTotal = 75332.15 + 500 = 75832.15  ← shown as "Quoted Total"
     *   netPayable = 75332.15                   ← shown as "Net Payable"
     */
    $advanceAmt  = floatval($quotation->advance_applied       ?? 0);
    $schemeAmt   = floatval($quotation->scheme_applied        ?? 0);
    $ojAmt       = floatval($quotation->old_jewellery_exchange ?? 0);

    $netPayable  = floatval($quotation->total_amount);           // NET (already deducted)
    $grossTotal  = $netPayable + $advanceAmt + $schemeAmt + $ojAmt; // GROSS (items total)
    $hasDeductions = ($advanceAmt + $schemeAmt + $ojAmt) > 0;
@endphp

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">{{ $quotation->quotation_no }}</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('quotations.index') }}">Quotations</a></li>
            <li class="breadcrumb-item">{{ $quotation->quotation_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2 flex-wrap">
            @if(!in_array($quotation->status, ['converted','rejected']))
            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-light-brand">
                <i class="feather-edit-2 me-1"></i>Edit
            </a>
            <a href="{{ route('quotations.print', $quotation) }}" target="_blank" class="btn btn-sm btn-warning">
                <i class="feather-printer me-1"></i>Print
            </a>
            @endif
            @if($quotation->status !== 'converted')
            <button class="btn btn-success fw-semibold" onclick="openConvertCanvas()">
                <i class="feather-shopping-cart me-1"></i>Convert to Sale
            </button>
            @else
            <a href="{{ route('sales.show', $quotation->converted_to_sale_id) }}" class="btn btn-primary fw-semibold">
                <i class="feather-external-link me-1"></i>View Sale {{ $quotation->sale?->invoice_no }}
            </a>
            @endif
            <a href="{{ route('quotations.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">

    <div class="row g-3 mb-4">
        {{-- Left: Info Card --}}
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Customer</div>
                            <div class="fw-bold fs-15">{{ $quotation->customer?->name ?? 'Walk-in Customer' }}</div>
                            @if($quotation->customer?->phone)
                            <div class="fs-12 text-muted">{{ $quotation->customer->phone }}</div>
                            @endif
                        </div>
                        <div class="col-sm-3">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Quotation Date</div>
                            <div class="fw-semibold">{{ $quotation->quotation_date->format('d M Y') }}</div>
                        </div>
                        <div class="col-sm-3">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Valid Until</div>
                            <div class="fw-semibold {{ $quotation->isExpired() ? 'text-danger' : '' }}">
                                {{ $quotation->valid_until?->format('d M Y') ?? '—' }}
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Status</div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge {{ $quotation->statusBadgeClass() }} fs-12 px-3 py-2">
                                    {{ ucfirst($quotation->status) }}
                                </span>
                                @if($quotation->status !== 'converted')
                                <div class="d-flex gap-1">
                                    @foreach(['draft','sent','accepted','rejected'] as $s)
                                    @if($quotation->status !== $s)
                                    <button class="btn btn-sm btn-light py-0 px-2 fs-11"
                                            onclick="changeStatus('{{ $s }}')">→ {{ ucfirst($s) }}</button>
                                    @endif
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Sales Person</div>
                            <div class="fw-semibold">{{ $quotation->salesPerson?->name ?? '—' }}</div>
                        </div>
                        <div class="col-sm-3">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Created By</div>
                            <div class="fw-semibold">{{ $quotation->createdBy?->name ?? '—' }}</div>
                        </div>

                        {{-- Advance Applied --}}
                        @if($advanceAmt > 0)
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3 rounded px-3 py-2"
                                 style="background:#f5f3ff;border:1.5px solid #7c3aed;">
                                <div style="width:36px;height:36px;background:#7c3aed;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <span style="font-size:16px;">💜</span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fs-11 fw-semibold text-uppercase mb-1" style="color:#6d28d9;">Customer Advance Applied</div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        @if($quotation->advance_voucher_no)
                                        <span style="background:#ede9fe;border:1px solid #c4b5fd;color:#6d28d9;border-radius:5px;padding:2px 8px;font-size:11px;font-weight:700;font-family:monospace;">
                                            🎫 {{ $quotation->advance_voucher_no }}
                                        </span>
                                        @endif
                                        <span class="fw-bold fs-14" style="color:#7c3aed;">₹{{ number_format($advanceAmt, 2) }} deducted</span>
                                        <span class="fs-11 text-muted">— will be adjusted on conversion to sale</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- Scheme Applied --}}
                        @if($schemeAmt > 0)
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3 rounded px-3 py-2"
                                 style="background:#f0fdf4;border:1.5px solid #10b981;">
                                <div style="width:36px;height:36px;background:#059669;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <span style="font-size:16px;">🪙</span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fs-11 fw-semibold text-uppercase mb-1" style="color:#065f46;">Gold Scheme Applied</div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        @if($quotation->scheme_enrollment_no)
                                        <span style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;border-radius:5px;padding:2px 8px;font-size:11px;font-weight:700;font-family:monospace;">
                                            {{ $quotation->scheme_enrollment_no }}
                                        </span>
                                        @endif
                                        <span class="fw-bold fs-14" style="color:#059669;">₹{{ number_format($schemeAmt, 2) }} deducted</span>
                                        <span class="fs-11 text-muted">— will be redeemed on conversion to sale</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        @if($quotation->notes)
                        <div class="col-12">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Notes</div>
                            <div class="fs-13 text-muted">{{ $quotation->notes }}</div>
                        </div>
                        @endif

                        @if($quotation->converted_to_sale_id)
                        <div class="col-12">
                            <div class="alert alert-success py-2 mb-0 fs-13">
                                ✅ Converted to Sale
                                <a href="{{ route('sales.show', $quotation->converted_to_sale_id) }}" class="fw-bold ms-1">
                                    {{ $quotation->sale?->invoice_no }}
                                </a>
                                on {{ $quotation->converted_at?->format('d M Y') }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Summary Card --}}
        <div class="col-lg-4">
            <div class="card h-100" style="background:linear-gradient(135deg,#1a3558,#25527e);color:#fff;border:none">
                <div class="card-body d-flex flex-column justify-content-center text-center py-4">

                    <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Quoted Total</div>
                    {{-- Gross = items total (net + deductions) --}}
                    <div class="fw-bold text-success" style="font-size:36px">
                        ₹{{ number_format($grossTotal, 2) }}
                    </div>

                    <hr style="border-color:rgba(255,255,255,0.2)" class="my-3">

                    <div class="row g-2 text-start">
                        <div class="col-6 fs-12 opacity-70">Subtotal</div>
                        <div class="col-6 fs-12 fw-semibold text-end">₹{{ number_format($quotation->subtotal, 2) }}</div>

                        <div class="col-6 fs-12 opacity-70">Discount</div>
                        <div class="col-6 fs-12 fw-semibold text-end text-warning">
                            - ₹{{ number_format($quotation->discount_amount, 2) }}
                        </div>

                        <div class="col-6 fs-12 opacity-70">CGST</div>
                        <div class="col-6 fs-12 fw-semibold text-end">₹{{ number_format($quotation->cgst_amount, 2) }}</div>

                        <div class="col-6 fs-12 opacity-70">SGST</div>
                        <div class="col-6 fs-12 fw-semibold text-end">₹{{ number_format($quotation->sgst_amount, 2) }}</div>

                        {{-- Deductions separator --}}
                        @if($hasDeductions)
                        <div class="col-12"><div style="border-top:1px solid rgba(255,255,255,0.2)" class="mt-1 pt-1"></div></div>
                        @endif

                        @if($ojAmt > 0)
                        <div class="col-6 fs-12 opacity-70">♻ Old Jewellery</div>
                        <div class="col-6 fs-12 fw-semibold text-end text-warning">- ₹{{ number_format($ojAmt, 2) }}</div>
                        @endif

                        @if($advanceAmt > 0)
                        <div class="col-6 fs-12 opacity-70">💜 Advance</div>
                        <div class="col-6 fs-12 fw-semibold text-end" style="color:#c4b5fd">
                            - ₹{{ number_format($advanceAmt, 2) }}
                        </div>
                        @endif

                        @if($schemeAmt > 0)
                        <div class="col-6 fs-12 opacity-70">🪙 Scheme</div>
                        <div class="col-6 fs-12 fw-semibold text-end" style="color:#6ee7b7">
                            - ₹{{ number_format($schemeAmt, 2) }}
                        </div>
                        @endif

                        {{-- Net Payable (only shown when there are deductions) --}}
                        @if($hasDeductions)
                        <div class="col-12">
                            <div style="border-top:1px solid rgba(255,255,255,0.35)" class="mt-2 pt-2"></div>
                        </div>
                        <div class="col-6 fs-13 fw-bold">Net Payable</div>
                        <div class="col-6 fs-13 fw-bold text-end text-success">
                            ₹{{ number_format($netPayable, 2) }}
                        </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="card mb-4">
        <div class="card-header py-3">
            <h6 class="fw-bold mb-0">
                <i class="feather-tag me-2 text-warning"></i>
                Quoted Items
                <span class="badge bg-soft-warning text-warning ms-2">{{ $quotation->items->count() }} items</span>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Tag No</th><th>Product</th><th>Metal / Purity</th>
                            <th>Weight</th><th>Wastage</th><th>Rate</th><th>Metal Price</th>
                            <th>Making</th><th>Discount</th><th>CGST</th><th>SGST</th><th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($quotation->items as $i => $item)
                        <tr>
                            <td class="text-center text-muted fs-12">{{ $i+1 }}</td>
                            <td>
                                <span style="background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:6px;padding:2px 9px;font-size:11px;font-weight:700;font-family:monospace">
                                    {{ $item->tag_no }}
                                </span>
                                @if($item->huid_number)
                                <div class="fs-10 text-muted mt-1">{{ $item->huid_number }}</div>
                                @endif
                            </td>
                           <td>
    <div class="fw-semibold fs-12">{{ $item->productMaster?->product_name ?? $item->product_name }}</div>
    @php
        $subTypeName = $item->stockItem?->productSubType?->sub_type_name;
    @endphp
    @if($subTypeName)
        <span class="badge mt-1" style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:9px;">
            {{ $subTypeName }}
        </span>
    @else
        <div class="fs-10 text-muted">{{ $item->product_type }}</div>
    @endif
</td>
                            <td>
                                <span class="badge bg-soft-warning text-warning fs-10">{{ $item->metal_type }}</span>
                                <div class="fs-10 text-muted mt-1">{{ $item->purity }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold fs-12">{{ number_format($item->gross_weight, 3) }}g gross</div>
                                <div class="fs-11 text-muted">Net: {{ number_format($item->net_weight, 3) }}g</div>
                            </td>
                            <td>
                                @if($item->wastage_percent > 0)
                                <div class="fw-bold fs-13" style="color:#c2410c">{{ $item->wastage_percent }}%</div>
                                <div class="fs-11 text-muted">{{ number_format($item->wastage_weight, 3) }}g</div>
                                @if($item->wastage_amount > 0)
                                <div class="fs-11 fw-bold" style="color:#d97706">₹{{ number_format($item->wastage_amount, 2) }}</div>
                                @endif
                                @else
                                <span class="text-muted fs-11">—</span>
                                @endif
                            </td>
                            <td>
                                @if($item->daily_rate_used > 0)
                                <span style="background:#fef3c7;color:#92400e;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700">
                                    ₹{{ number_format($item->daily_rate_used, 0) }}/g
                                </span>
                                @else
                                <span class="text-muted fs-11">—</span>
                                @endif
                            </td>
                            <td class="fw-semibold">₹{{ number_format($item->unit_price, 2) }}</td>
                            <td>₹{{ number_format($item->making_charge, 2) }}</td>
                            <td class="text-danger">{{ $item->discount > 0 ? '- ₹'.number_format($item->discount,2) : '—' }}</td>
                            <td class="text-muted fs-12">{{ $item->cgst_rate }}%<br><small>₹{{ number_format($item->cgst_amount,2) }}</small></td>
                            <td class="text-muted fs-12">{{ $item->sgst_rate }}%<br><small>₹{{ number_format($item->sgst_amount,2) }}</small></td>
                            <td class="fw-bold text-success">₹{{ number_format($item->total, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="13" class="text-center py-4 text-muted">No items</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="7" class="text-end text-muted fs-12 pe-3">TOTAL →</td>
                            <td>₹{{ number_format($quotation->items->sum('unit_price'), 2) }}</td>
                            <td>₹{{ number_format($quotation->items->sum('making_charge'), 2) }}</td>
                            <td class="text-danger">₹{{ number_format($quotation->items->sum('discount'), 2) }}</td>
                            <td>₹{{ number_format($quotation->items->sum('cgst_amount'), 2) }}</td>
                            <td>₹{{ number_format($quotation->items->sum('sgst_amount'), 2) }}</td>
                            {{-- Footer shows gross (items total before deductions) --}}
                            <td class="text-success fs-14">₹{{ number_format($grossTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- ══════════════════════════════════════════════════════
     CONVERT TO SALE — RIGHT OFFCANVAS
══════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="convertOffcanvas"
     data-bs-backdrop="false" data-bs-scroll="true"
     style="width:min(520px,100vw);">

    {{-- Header --}}
    <div class="offcanvas-header border-0 py-4"
         style="background:linear-gradient(135deg,#1a3558,#25527e);">
        <div>
            <h5 class="fw-bold text-white mb-1">
                <i class="feather-shopping-cart me-2 text-warning"></i>Convert to Sale
            </h5>
            <div class="fs-12 opacity-70 text-white">{{ $quotation->quotation_no }}</div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                data-bs-dismiss="offcanvas"></button>
    </div>

    {{-- Totals & Deduction Chips --}}
    <div class="px-4 py-3" style="background:linear-gradient(135deg,#1a3558,#25527e);">
        <div class="d-flex align-items-end justify-content-between">
            <div>
                <div class="fs-11 opacity-60 text-white text-uppercase fw-semibold mb-1">Quoted Total</div>
                {{-- Show GROSS (items total before deductions) --}}
                <div class="fw-bold text-success" style="font-size:32px;line-height:1">
                    ₹{{ number_format($grossTotal, 2) }}
                </div>
            </div>
            @if($hasDeductions)
            <div class="text-end">
                <div class="fs-11 opacity-60 text-white mb-1">Net Payable</div>
                {{-- Show NET (what customer actually pays) --}}
                <div class="fw-bold text-warning fs-22">
                    ₹{{ number_format($netPayable, 2) }}
                </div>
            </div>
            @endif
        </div>

        {{-- Deduction chips --}}
        @if($hasDeductions)
        <div class="d-flex flex-wrap gap-2 mt-3">
            @if($ojAmt > 0)
            <span style="background:rgba(251,191,36,.2);color:#fbbf24;border:1px solid rgba(251,191,36,.4);border-radius:20px;padding:4px 12px;font-size:11px;font-weight:600;">
                ♻ Old Jewellery: -₹{{ number_format($ojAmt, 2) }}
            </span>
            @endif
            @if($advanceAmt > 0)
            <span style="background:rgba(196,181,253,.2);color:#c4b5fd;border:1px solid rgba(196,181,253,.4);border-radius:20px;padding:4px 12px;font-size:11px;font-weight:600;">
                💜 Advance{{ $quotation->advance_voucher_no ? ' ('.$quotation->advance_voucher_no.')' : '' }}: -₹{{ number_format($advanceAmt, 2) }}
            </span>
            @endif
            @if($schemeAmt > 0)
            <span style="background:rgba(110,231,183,.2);color:#6ee7b7;border:1px solid rgba(110,231,183,.4);border-radius:20px;padding:4px 12px;font-size:11px;font-weight:600;">
                🪙 Scheme{{ $quotation->scheme_enrollment_no ? ' ('.$quotation->scheme_enrollment_no.')' : '' }}: -₹{{ number_format($schemeAmt, 2) }}
            </span>
            @endif
        </div>
        @endif
    </div>

    {{-- Scrollable Body --}}
    <div class="offcanvas-body p-0" style="overflow-y:auto;background:#f8fafc;">
        <div class="p-4">

            {{-- Sale Date --}}
            <div class="mb-4">
                <label class="fs-12 fw-semibold text-muted text-uppercase mb-2 d-block">
                    <i class="feather-calendar me-1"></i>Sale Date <span class="text-danger">*</span>
                </label>
                <input type="date" id="cvt_sale_date" class="form-control fw-semibold"
                       style="font-size:15px;height:44px;" value="{{ date('Y-m-d') }}">
            </div>

            {{-- Payment Method --}}
            <div class="mb-4">
                <label class="fs-12 fw-semibold text-muted text-uppercase mb-2 d-block">
                    <i class="feather-credit-card me-1"></i>Payment Method
                </label>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="pay-pill active" data-pay="cash"     onclick="cvtSelectPay('cash')">💵 Cash</button>
                    <button type="button" class="pay-pill"        data-pay="card"     onclick="cvtSelectPay('card')">💳 Card</button>
                    <button type="button" class="pay-pill"        data-pay="gpay"     onclick="cvtSelectPay('gpay')">📱 GPay/UPI</button>
                    <button type="button" class="pay-pill"        data-pay="multiple" onclick="cvtSelectPay('multiple')">🔀 Split</button>
                    <button type="button" class="pay-pill"        data-pay="credit"   onclick="cvtSelectPay('credit')">📋 Credit</button>
                    <input type="hidden" id="cvt_payment_type" value="cash">
                </div>
            </div>

            {{-- Cash --}}
            <div id="cvt_box_cash" class="pay-panel">
                <label class="fs-12 fw-semibold text-muted mb-2 d-block">Paid Amount (₹)</label>
                <input type="number" id="cvt_paid_amount" class="form-control fw-bold mb-3"
                       style="font-size:24px;height:56px;" placeholder="0.00" step="0.01"
                       oninput="cvtCalcChange()">
                <div class="d-flex justify-content-between align-items-center rounded px-3 py-3"
                     style="background:#f0fdf4;border:1px solid #86efac;">
                    <span class="fs-13 text-muted fw-semibold">Change Return</span>
                    <span class="fw-bold fs-18 text-success" id="cvt_change">₹0.00</span>
                </div>
            </div>

            {{-- Card --}}
            <div id="cvt_box_card" class="pay-panel d-none">
                <label class="fs-12 fw-semibold text-muted mb-2 d-block">Paid Amount (₹)</label>
                <input type="number" id="cvt_paid_card" class="form-control fw-bold mb-3"
                       style="font-size:22px;height:52px;" placeholder="0.00" step="0.01">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">Last 4 Digits</label>
                        <input type="text" id="cvt_card_last4" class="form-control" maxlength="4"
                               placeholder="1234" oninput="this.value=this.value.replace(/\D/g,'')">
                    </div>
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">Bank Name</label>
                        <input type="text" id="cvt_card_bank" class="form-control" placeholder="HDFC / SBI...">
                    </div>
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">Txn / Approval ID</label>
                        <input type="text" id="cvt_card_txn" class="form-control" placeholder="TXN123456">
                    </div>
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">Card Holder Name</label>
                        <input type="text" id="cvt_card_holder" class="form-control" placeholder="Name on card">
                    </div>
                </div>
            </div>

            {{-- GPay --}}
            <div id="cvt_box_gpay" class="pay-panel d-none">
                <label class="fs-12 fw-semibold text-muted mb-2 d-block">Paid Amount (₹)</label>
                <input type="number" id="cvt_paid_gpay" class="form-control fw-bold mb-3"
                       style="font-size:22px;height:52px;" placeholder="0.00" step="0.01">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">UPI Txn ID</label>
                        <input type="text" id="cvt_upi_txn" class="form-control" placeholder="UPI Ref ID">
                    </div>
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">UPI ID</label>
                        <input type="text" id="cvt_upi_id" class="form-control" placeholder="9876@okaxis">
                    </div>
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">Payer Name</label>
                        <input type="text" id="cvt_upi_name" class="form-control" placeholder="Payer name">
                    </div>
                    <div class="col-6">
                        <label class="fs-11 text-muted mb-1 d-block">Bank Ref</label>
                        <input type="text" id="cvt_upi_bank" class="form-control" placeholder="Bank reference">
                    </div>
                </div>
            </div>

            {{-- Split --}}
            <div id="cvt_box_multiple" class="pay-panel d-none">
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <label class="fs-11 text-muted mb-1 d-block text-center">💵 Cash</label>
                        <input type="number" id="cvt_cash_amt" class="form-control text-center fw-bold"
                               placeholder="0.00" step="0.01" oninput="cvtSplitChange()">
                    </div>
                    <div class="col-4">
                        <label class="fs-11 text-muted mb-1 d-block text-center">💳 Card</label>
                        <input type="number" id="cvt_card_amt" class="form-control text-center fw-bold"
                               placeholder="0.00" step="0.01" oninput="cvtSplitChange()">
                    </div>
                    <div class="col-4">
                        <label class="fs-11 text-muted mb-1 d-block text-center">📱 GPay</label>
                        <input type="number" id="cvt_gpay_amt" class="form-control text-center fw-bold"
                               placeholder="0.00" step="0.01" oninput="cvtSplitChange()">
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center rounded px-3 py-2"
                     style="background:#f8fafc;border:1px solid #e2e8f0;">
                    <span class="fs-13 text-muted fw-semibold">Balance Remaining</span>
                    <span class="fw-bold fs-16" id="cvt_split_bal">₹0.00</span>
                </div>
            </div>

            {{-- Credit --}}
            <div id="cvt_box_credit" class="pay-panel d-none">
                <div class="rounded p-4 text-center"
                     style="background:#fff5f5;border:1.5px solid #fca5a5;">
                    <div class="fs-13 text-muted fw-semibold mb-2">📋 Full Credit Sale</div>
                    <div class="fw-bold text-danger" style="font-size:28px">
                        ₹{{ number_format($netPayable, 2) }}
                    </div>
                    <div class="fs-12 text-muted mt-2">Amount will be recorded as pending receivable</div>
                </div>
            </div>

        </div>
    </div>

    {{-- Fixed Footer --}}
    <div class="border-top px-4 py-3 d-flex gap-2 align-items-center" style="background:#fff;">
        <button type="button" class="btn btn-light fw-semibold px-4"
                data-bs-dismiss="offcanvas">Cancel</button>
        <button type="button" class="btn btn-success fw-bold flex-grow-1"
                id="cvtConfirmBtn" onclick="confirmConvert()"
                style="height:48px;font-size:16px;">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="cvtSpinner"></span>
            <i class="feather-check-circle me-1"></i>Confirm & Convert to Sale
        </button>
    </div>
</div>

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.2);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.pay-pill{padding:8px 16px;border-radius:24px;font-size:13px;font-weight:600;cursor:pointer;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;transition:all .18s}
.pay-pill:hover{border-color:#94a3b8;color:#1e293b}
.pay-pill.active{background:#f0fdf4;border-color:#10b981;color:#065f46}
</style>
@endpush

@push('scripts')
<script>
/*
 * cvtNetPayable = what customer actually pays (total_amount stored = already has deductions)
 * cvtGrossTotal = items total before deductions (shown as "Quoted Total")
 * Payment inputs and change calc use cvtNetPayable
 */
const cvtNetPayable = {{ $netPayable }};
const cvtGrossTotal = {{ $grossTotal }};
let   cvtPayType    = 'cash';

function showToast(m,t='success'){
    const el=document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent=m;
    document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';
    el.className='ajax-toast show '+(t==='success'?'toast-success':'toast-error');
    setTimeout(()=>el.classList.remove('show'),4500);
}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}
function fmt(n){return '₹'+parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}

function changeStatus(newStatus){
    if(!confirm(`Change status to "${newStatus}"?`))return;
    fetch(`{{ route('quotations.status', $quotation) }}`,{
        method:'PATCH',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({status:newStatus}),
    }).then(r=>r.json()).then(data=>{
        if(data.status==='success'){showToast(data.message);setTimeout(()=>location.reload(),1200);}
        else showToast(data.message,'error');
    });
}

function openConvertCanvas(){
    // Pre-fill with NET payable (what customer actually needs to pay)
    document.getElementById('cvt_paid_amount').value = cvtNetPayable.toFixed(2);
    cvtCalcChange();
    cvtSelectPay('cash');
    new bootstrap.Offcanvas(document.getElementById('convertOffcanvas')).show();
}

function cvtSelectPay(type){
    cvtPayType=type;
    document.querySelectorAll('#convertOffcanvas .pay-pill').forEach(b=>b.classList.toggle('active',b.dataset.pay===type));
    ['cash','card','gpay','multiple','credit'].forEach(t=>document.getElementById('cvt_box_'+t).classList.toggle('d-none',t!==type));
    if(type==='cash') { document.getElementById('cvt_paid_amount').value=cvtNetPayable.toFixed(2); cvtCalcChange(); }
    if(type==='card') document.getElementById('cvt_paid_card').value=cvtNetPayable.toFixed(2);
    if(type==='gpay') document.getElementById('cvt_paid_gpay').value=cvtNetPayable.toFixed(2);
    if(type==='multiple') cvtSplitChange();
}

function cvtCalcChange(){
    const paid=parseFloat(document.getElementById('cvt_paid_amount').value)||0;
    // Change = paid - net payable (not gross)
    document.getElementById('cvt_change').textContent=fmt(Math.max(0,paid-cvtNetPayable));
}

function cvtSplitChange(){
    const cash=parseFloat(document.getElementById('cvt_cash_amt').value)||0;
    const card=parseFloat(document.getElementById('cvt_card_amt').value)||0;
    const gpay=parseFloat(document.getElementById('cvt_gpay_amt').value)||0;
    const bal=cvtNetPayable-cash-card-gpay;
    const balEl=document.getElementById('cvt_split_bal');
    balEl.textContent=fmt(Math.abs(bal));
    balEl.style.color=Math.abs(bal)<0.01?'#10b981':bal>0?'#f59e0b':'#ef4444';
}

function confirmConvert(){
    const saleDate=document.getElementById('cvt_sale_date').value;
    if(!saleDate){showToast('Please select a sale date','error');return;}

    let paidAmount=0,cashAmt=0,cardAmt=0,gpayAmt=0;
    if(cvtPayType==='cash')   paidAmount=parseFloat(document.getElementById('cvt_paid_amount').value)||0;
    if(cvtPayType==='card')   paidAmount=parseFloat(document.getElementById('cvt_paid_card').value)||0;
    if(cvtPayType==='gpay')   paidAmount=parseFloat(document.getElementById('cvt_paid_gpay').value)||0;
    if(cvtPayType==='credit') paidAmount=0;
    if(cvtPayType==='multiple'){
        cashAmt=parseFloat(document.getElementById('cvt_cash_amt').value)||0;
        cardAmt=parseFloat(document.getElementById('cvt_card_amt').value)||0;
        gpayAmt=parseFloat(document.getElementById('cvt_gpay_amt').value)||0;
        paidAmount=cashAmt+cardAmt+gpayAmt;
        if(Math.abs(paidAmount-cvtNetPayable)>1){
            showToast("Split amounts don't match the net payable total!",'error');return;
        }
    }

    const btn=document.getElementById('cvtConfirmBtn'),sp=document.getElementById('cvtSpinner');
    btn.disabled=true;sp.classList.remove('d-none');

    fetch(`/quotations/{{ $quotation->id }}/convert`,{
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},
        body:JSON.stringify({
            sale_date:saleDate,payment_type:cvtPayType,paid_amount:paidAmount,
            cash_amount:cvtPayType==='multiple'?cashAmt:(cvtPayType==='cash'?paidAmount:0),
            card_amount:cvtPayType==='multiple'?cardAmt:(cvtPayType==='card'?paidAmount:0),
            gpay_amount:cvtPayType==='multiple'?gpayAmt:(cvtPayType==='gpay'?paidAmount:0),
            card_last4:document.getElementById('cvt_card_last4')?.value||'',
            card_bank:document.getElementById('cvt_card_bank')?.value||'',
            card_txn_id:document.getElementById('cvt_card_txn')?.value||'',
            card_holder_name:document.getElementById('cvt_card_holder')?.value||'',
            upi_txn_id:document.getElementById('cvt_upi_txn')?.value||'',
            upi_id:document.getElementById('cvt_upi_id')?.value||'',
            upi_payer_name:document.getElementById('cvt_upi_name')?.value||'',
            upi_bank_ref:document.getElementById('cvt_upi_bank')?.value||'',
        }),
    })
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({data})=>{
        btn.disabled=false;sp.classList.add('d-none');
        if(data.status==='success'){showToast(data.message,'success');setTimeout(()=>window.location.href=data.redirect,1500);}
        else showToast(data.message||'Something went wrong!','error');
    })
    .catch(()=>{btn.disabled=false;sp.classList.add('d-none');showToast('Network error!','error');});
}
</script>
@endpush
@endsection