{{-- resources/views/sales/show.blade.php --}}
@extends('layouts.app')
@section('title', 'Invoice ' . $sale->invoice_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header d-print-none">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Sale Detail</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Sales</a></li>
            <li class="breadcrumb-item">{{ $sale->invoice_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            @php
                $statusMap = match($sale->status) {
                    'completed' => ['#10b981', '#d1fae5', 'Completed', '✓'],
                    'suspended' => ['#f59e0b', '#fef3c7', 'Suspended', '⏸'],
                    'cancelled' => ['#ef4444', '#fee2e2', 'Cancelled', '✕'],
                    default     => ['#6b7280', '#f3f4f6', ucfirst($sale->status), '•'],
                };
            @endphp
            <span class="status-pill" style="background:{{ $statusMap[1] }};color:{{ $statusMap[0] }};border:1.5px solid {{ $statusMap[0] }}40;">
                {{ $statusMap[3] }} {{ $statusMap[2] }}
            </span>
            <a href="{{ route('sales.invoice', $sale) }}" target="_blank" class="btn-action">
                <i class="feather-printer"></i> Print
            </a>
            <a href="{{ route('sales.index') }}" class="btn-action">
                <i class="feather-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

@php
    // ── Basic sale data ──────────────────────────────────────────────────
    $ojItems        = $sale->oldJewelleryItems ?? collect();
    $hasOJItems     = $ojItems->count() > 0;
    $ojExchange     = (float) ($sale->old_jewellery_exchange ?? $ojItems->sum('exchange_value') ?? 0);
    $hasOJ          = $hasOJItems || $ojExchange > 0;

    $advanceApplied = (float) ($sale->advance_applied ?? 0);
    $advanceVoucher = $sale->advance_voucher_no ?? null;
    $hasAdvance     = $advanceApplied > 0;

    // ── Scheme info ──────────────────────────────────────────────────────
    $schemeApplied      = (float) ($sale->scheme_applied ?? 0);
    $schemeEnrollmentNo = $sale->scheme_enrollment_no ?? null;
    $hasScheme          = $schemeApplied > 0;
    $schemeName         = null;
    if ($hasScheme && !empty($sale->scheme_id)) {
        try {
            $schemeName = \App\Models\CustomerScheme::find($sale->scheme_id)?->scheme_name ?? null;
        } catch (\Exception $e) {}
    }

    // ── Exchange sale detection ──────────────────────────────────────────
    $isExchangeSale       = str_contains($sale->notes ?? '', 'Exchange') || str_contains($sale->notes ?? '', 'RTN-');
    $exchangeReturnCredit = $ojExchange;

    // ── Back-calculated GST (matches invoice.blade.php logic exactly) ───
    // store() saves total_amount = final customer-pays amount, then back-calculates
    // CGST/SGST from that. So subtotal MUST be derived, never read from raw column.
    //
    //   Example: customer pays 20,000
    //   CGST stored = 20,000 × 1.5/103 = 291.26
    //   SGST stored = 20,000 × 1.5/103 = 291.26
    //   Sub Total   = 20,000 − 291.26 − 291.26 = 19,417.48
    //   Total incl. GST = 19,417.48 + 291.26 + 291.26 = 20,000 ✅
   $grandTotal  = (float) $sale->total_amount;
$salesItems  = $sale->items->filter(fn($i) => ($i->item_type ?? 'sale') === 'sale');
$avgCgst     = $salesItems->avg('cgst_rate') ?? 1.5;
$avgSgst     = $salesItems->avg('sgst_rate') ?? 1.5;

$computeRawLine = function($item) {
    if (!empty($item->line_total_excl_gst) && (float)$item->line_total_excl_gst > 0)
        return (float)$item->line_total_excl_gst;
    if (!empty($item->subtotal) && (float)$item->subtotal > 0)
        return (float)$item->subtotal;
    $storedTotal = (float)($item->total ?? 0);
    $cgstRate = (float)($item->cgst_rate ?? 1.5);
    $sgstRate = (float)($item->sgst_rate ?? 1.5);
    if ($storedTotal > 0 && ($cgstRate + $sgstRate) > 0)
        return round($storedTotal / (1 + ($cgstRate + $sgstRate) / 100), 2);
    $metalCost  = (float)($item->metal_cost ?? 0);
    $rate       = (float)($item->daily_rate_used ?? 0);
    $netWt      = (float)($item->net_weight ?: $item->gross_weight);
    $mcAmt      = (float)($item->making_charge ?? 0);
    $wastageAmt = (float)($item->wastage_amount ?? 0);
    if ($wastageAmt == 0 && ($item->wastage_weight ?? 0) > 0 && $rate > 0)
        $wastageAmt = round(round((float)$item->wastage_weight, 3) * $rate, 2);
    return $metalCost > 0
        ? ($metalCost + $wastageAmt + $mcAmt)
        : ($rate * $netWt + $wastageAmt + $mcAmt);
};

$itemSubtotalSum = round($salesItems->sum($computeRawLine), 2);
$cgstAmt         = round($itemSubtotalSum * $avgCgst / 100, 2);
$sgstAmt         = round($itemSubtotalSum * $avgSgst / 100, 2);
$totalInclGst    = round($itemSubtotalSum + $cgstAmt + $sgstAmt, 2);
$cartTotal       = $totalInclGst + $ojExchange + $advanceApplied + $schemeApplied;

    // ── cartTotal = bill total BEFORE any deductions ─────────────────────
    // This is what the items actually totalled to before OJ/advance/scheme deductions
    $cartTotal = $grandTotal + $ojExchange + $advanceApplied + $schemeApplied;

    // ── Credit bill data ─────────────────────────────────────────────────
    $creditPayments = $creditRecord?->payments()->orderByDesc('payment_date')->get() ?? collect();
    $creditBalance  = $creditRecord ? (float) $creditRecord->balance_amount : 0;
    $creditPaid     = $creditRecord ? (float) $creditRecord->paid_amount     : 0;
    $creditTotal    = $creditRecord ? (float) $creditRecord->credit_amount   : 0;
    $creditStatus   = $creditRecord?->status ?? null;
    $creditDueDate  = $creditRecord?->due_date ?? ($sale->credit_due_date ?? null);
    $isOverdue      = $creditRecord?->isOverdue() ?? false;
    $creditNo       = $creditRecord?->credit_no ?? null;
@endphp

<div class="main-content">

    {{-- ══ CREDIT BILL PANEL ══ --}}
    @if($isCreditSale)
    <div class="credit-panel mb-4"
         style="border:2px solid {{ $isOverdue ? '#ef4444' : ($creditStatus === 'paid' ? '#10b981' : '#f59e0b') }};
                border-radius:14px;overflow:hidden;">

        <div style="background:{{ $isOverdue ? 'linear-gradient(135deg,#7f1d1d,#dc2626)' : ($creditStatus === 'paid' ? 'linear-gradient(135deg,#064e3b,#059669)' : 'linear-gradient(135deg,#78350f,#d97706)') }};
                    padding:12px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div class="d-flex align-items-center gap-3">
                <span style="font-size:22px;">{{ $creditStatus === 'paid' ? '✅' : ($isOverdue ? '⚠️' : '📋') }}</span>
                <div>
                    <div class="fw-bold text-white fs-15">
                        Credit Bill
                        @if($creditRecord)
                        <span style="font-size:12px;background:rgba(255,255,255,0.2);padding:2px 10px;border-radius:20px;margin-left:6px;">
                            {{ $creditRecord->credit_no }}
                        </span>
                        @endif
                    </div>
                    <div class="text-white opacity-75 fs-12 mt-1">
                        @if($creditStatus === 'paid')
                            ✓ Fully paid — No balance due
                        @elseif($isOverdue)
                            ⚠ Payment overdue{{ $creditDueDate ? ' since ' . \Carbon\Carbon::parse($creditDueDate)->format('d M Y') : '' }}
                        @else
                            Payment pending{{ $creditDueDate ? ' · Due: ' . \Carbon\Carbon::parse($creditDueDate)->format('d M Y') : '' }}
                        @endif
                    </div>
                </div>
            </div>
            @if($creditStatus !== 'paid' && $creditBalance > 0)
            <button type="button" onclick="openCreditPayModal()"
                    style="background:#fff;color:#92400e;border:none;border-radius:8px;
                           padding:8px 20px;font-size:13px;font-weight:700;cursor:pointer;
                           display:flex;align-items:center;gap:6px;white-space:nowrap;">
                <i class="feather-dollar-sign"></i> Collect Payment
            </button>
            @endif
        </div>

        <div style="background:#fffbeb;padding:16px 20px;display:flex;gap:12px;flex-wrap:wrap;">
            <div style="flex:1;min-width:130px;background:#fff;border:1px solid #fde68a;border-radius:10px;padding:12px 16px;text-align:center;">
                <div style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#92400e;font-weight:700;margin-bottom:6px;">Total Bill Amount</div>
                <div style="font-size:22px;font-weight:800;color:#1e293b;">₹{{ number_format($creditTotal, 2) }}</div>
            </div>
            <div style="flex:1;min-width:130px;background:#fff;border:1px solid #86efac;border-radius:10px;padding:12px 16px;text-align:center;">
                <div style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#059669;font-weight:700;margin-bottom:6px;">Total Paid</div>
                <div style="font-size:22px;font-weight:800;color:#059669;">₹{{ number_format($creditPaid, 2) }}</div>
                @if($creditPayments->count() > 0)
                <div style="font-size:10px;color:#6b7280;margin-top:2px;">{{ $creditPayments->count() }} payment{{ $creditPayments->count() !== 1 ? 's' : '' }}</div>
                @endif
            </div>
            <div style="flex:1;min-width:130px;background:{{ $creditBalance > 0 ? '#fef2f2' : '#f0fdf4' }};
                        border:2px solid {{ $creditBalance > 0 ? '#fca5a5' : '#86efac' }};
                        border-radius:10px;padding:12px 16px;text-align:center;">
                <div style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;
                            color:{{ $creditBalance > 0 ? '#dc2626' : '#059669' }};font-weight:700;margin-bottom:6px;">Balance Due</div>
                <div style="font-size:24px;font-weight:800;color:{{ $creditBalance > 0 ? '#dc2626' : '#059669' }};">
                    ₹{{ number_format($creditBalance, 2) }}
                </div>
                @if($creditStatus === 'paid')
                <div style="font-size:11px;color:#059669;font-weight:600;margin-top:2px;">✓ Cleared</div>
                @endif
            </div>
            @if($creditStatus !== 'paid' && $creditBalance > 0)
            <div style="flex:1;min-width:130px;display:flex;align-items:center;justify-content:center;">
                <button onclick="openCreditPayModal()"
                        style="background:linear-gradient(135deg,#d97706,#f59e0b);color:#fff;
                               border:none;border-radius:10px;padding:14px 20px;font-size:13px;
                               font-weight:700;cursor:pointer;width:100%;text-align:center;">
                    <i class="feather-dollar-sign d-block mb-1" style="font-size:22px;"></i>
                    Collect Payment<br>
                    <span style="font-size:10px;opacity:.85;">₹{{ number_format($creditBalance, 2) }} due</span>
                </button>
            </div>
            @endif
            @if($creditTotal > 0)
            <div style="flex-basis:100%;margin-top:4px;">
                @php $pct = min(100, ($creditPaid / $creditTotal) * 100); @endphp
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#92400e;font-weight:600;margin-bottom:4px;">
                    <span>Payment Progress</span>
                    <span>{{ number_format($pct, 1) }}% paid</span>
                </div>
                <div style="background:#fde68a;border-radius:20px;height:10px;overflow:hidden;">
                    <div style="height:100%;border-radius:20px;width:{{ $pct }}%;
                                background:{{ $pct >= 100 ? '#10b981' : ($pct > 50 ? '#f59e0b' : '#ef4444') }};
                                transition:width .4s ease;"></div>
                </div>
            </div>
            @endif
        </div>

        @if($creditPayments->count() > 0)
        <div style="border-top:1px solid #fde68a;">
            <div style="padding:10px 20px;background:#fef9c3;font-size:12px;font-weight:700;color:#92400e;
                        text-transform:uppercase;letter-spacing:.4px;display:flex;align-items:center;gap:6px;">
                <i class="feather-clock" style="font-size:13px;"></i>
                Payment History ({{ $creditPayments->count() }} receipts)
            </div>
            <div class="table-responsive">
                <table style="width:100%;font-size:12px;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#fffde7;color:#78350f;font-size:11px;font-weight:700;text-transform:uppercase;">
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;">#</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;">Receipt No</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;">Date</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;">Method</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;">Reference</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;text-align:right;">Amount Paid</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;text-align:right;">Balance After</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;">Notes</th>
                            <th style="padding:8px 14px;border-bottom:1px solid #fde68a;text-align:center;">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $runningBalance = $creditTotal; @endphp
                        @foreach($creditPayments->sortBy('payment_date') as $pi => $pay)
                        @php
                            $runningBalance -= $pay->amount_paid;
                            $methodIcon = match($pay->payment_method) {
                                'cash'       => '💵',
                                'card'       => '💳',
                                'gpay','upi' => '📱',
                                'bank'       => '🏦',
                                'cheque'     => '📑',
                                default      => '💰',
                            };
                        @endphp
                        <tr style="border-bottom:1px solid #fef3c7;background:{{ $pi % 2 === 0 ? '#fff' : '#fffde7' }};">
                            <td style="padding:9px 14px;color:#6b7280;">{{ $pi + 1 }}</td>
                            <td style="padding:9px 14px;"><span style="font-family:monospace;font-weight:700;color:#1e3a5f;font-size:12px;">{{ $pay->receipt_no }}</span></td>
                            <td style="padding:9px 14px;white-space:nowrap;">{{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }}</td>
                            <td style="padding:9px 14px;">
                                <span style="background:#fef3c7;color:#92400e;border-radius:12px;padding:2px 8px;font-size:11px;font-weight:600;">
                                    {{ $methodIcon }} {{ ucfirst($pay->payment_method) }}
                                </span>
                            </td>
                            <td style="padding:9px 14px;color:#6b7280;font-size:11px;">{{ $pay->reference_no ?: '—' }}</td>
                            <td style="padding:9px 14px;text-align:right;font-weight:800;color:#059669;font-size:13px;">₹{{ number_format($pay->amount_paid, 2) }}</td>
                            <td style="padding:9px 14px;text-align:right;font-size:12px;font-weight:700;color:{{ $runningBalance > 0 ? '#dc2626' : '#059669' }};">
                                ₹{{ number_format(max(0, $runningBalance), 2) }}
                                @if($runningBalance <= 0)<div style="font-size:10px;color:#059669;">✓ Cleared</div>@endif
                            </td>
                            <td style="padding:9px 14px;color:#6b7280;font-size:11px;">{{ $pay->notes ?: '—' }}</td>
                            <td style="padding:9px 14px;text-align:center;">
                                <button onclick="printReceipt({{ $pay->id }})"
                                        style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:6px;padding:3px 10px;font-size:10px;font-weight:600;cursor:pointer;">
                                    🖨 Print
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background:#fef3c7;font-weight:800;border-top:2px solid #d97706;">
                            <td colspan="5" style="padding:10px 14px;color:#92400e;font-size:12px;">TOTALS</td>
                            <td style="padding:10px 14px;text-align:right;font-size:14px;color:#059669;">₹{{ number_format($creditPaid, 2) }}</td>
                            <td style="padding:10px 14px;text-align:right;font-size:14px;color:{{ $creditBalance > 0 ? '#dc2626' : '#059669' }};">₹{{ number_format($creditBalance, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @else
        <div style="padding:20px;text-align:center;color:#92400e;background:#fffde7;font-size:13px;">
            <i class="feather-clock d-block mb-2" style="font-size:28px;opacity:.3;"></i>
            No payments collected yet.
            @if($creditStatus !== 'paid' && $creditBalance > 0)
            <br>
            <button onclick="openCreditPayModal()"
                    style="margin-top:8px;background:#d97706;color:#fff;border:none;border-radius:8px;padding:7px 20px;font-size:13px;font-weight:600;cursor:pointer;">
                Collect First Payment
            </button>
            @endif
        </div>
        @endif
    </div>
    @endif
    {{-- ══ END CREDIT PANEL ══ --}}

    {{-- ══ TOP INFO CARDS ══ --}}
    <div class="row g-3 mb-4">

        {{-- Invoice Info --}}
        <div class="col-lg-4">
            <div class="info-card h-100">
                <div class="info-card-header">
                    <span class="info-card-icon" style="background:#eff6ff;color:#3b82f6;"><i class="feather-file-text"></i></span>
                    <span class="info-card-title">Invoice Details</span>
                </div>
                <div class="info-rows">
                    <div class="info-row">
                        <span class="info-label">Invoice No</span>
                        <span class="info-val fw-bold text-primary">{{ $sale->invoice_no }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date</span>
                        <span class="info-val">{{ $sale->sale_date->format('d M Y') }}</span>
                    </div>
                    @if($sale->sale_time)
                    <div class="info-row">
                        <span class="info-label">Time</span>
                        <span class="info-val">{{ \Carbon\Carbon::parse($sale->sale_time)->format('h:i A') }}</span>
                    </div>
                    @endif
                    <div class="info-row">
                        <span class="info-label">Status</span>
                        <span class="info-val">
                            <span class="status-pill-sm" style="background:{{ $statusMap[1] }};color:{{ $statusMap[0] }};">{{ $statusMap[2] }}</span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Created By</span>
                        <span class="info-val">{{ $sale->createdBy->name ?? '—' }}</span>
                    </div>
                    @if($sale->salesPerson)
                    <div class="info-row">
                        <span class="info-label">Sales Person</span>
                        <span class="info-val">{{ $sale->salesPerson->name }}</span>
                    </div>
                    @endif
                    @if($isCreditSale && $creditRecord)
                    <div class="info-row" style="background:#fffbeb;">
                        <span class="info-label" style="color:#d97706;">Credit Status</span>
                        <span class="info-val">
                            @php
                                $csBadge = match($creditStatus) {
                                    'open'        => ['#fef3c7','#92400e','Open'],
                                    'partial'     => ['#dbeafe','#1e40af','Partial'],
                                    'paid'        => ['#d1fae5','#065f46','Paid ✓'],
                                    'overdue'     => ['#fee2e2','#991b1b','Overdue ⚠'],
                                    'written_off' => ['#f3f4f6','#374151','Written Off'],
                                    default       => ['#f3f4f6','#374151', ucfirst($creditStatus ?? '—')],
                                };
                            @endphp
                            <span class="status-pill-sm" style="background:{{ $csBadge[0] }};color:{{ $csBadge[1] }};">{{ $csBadge[2] }}</span>
                        </span>
                    </div>
                    @if($creditDueDate)
                    <div class="info-row" style="background:#fffbeb;">
                        <span class="info-label" style="color:#d97706;">Due Date</span>
                        <span class="info-val fw-semibold {{ $isOverdue ? 'text-danger' : '' }}">
                            {{ \Carbon\Carbon::parse($creditDueDate)->format('d M Y') }}
                            @if($isOverdue)
                            <div class="fs-10 text-danger">Overdue by {{ \Carbon\Carbon::parse($creditDueDate)->diffInDays(today()) }}d</div>
                            @endif
                        </span>
                    </div>
                    @endif
                    @endif
                </div>
            </div>
        </div>

        {{-- Customer Info --}}
        <div class="col-lg-4">
            <div class="info-card h-100">
                <div class="info-card-header">
                    <span class="info-card-icon" style="background:#f0fdf4;color:#10b981;"><i class="feather-user"></i></span>
                    <span class="info-card-title">Customer</span>
                </div>
                @if($sale->customer)
                <div class="customer-avatar-block">
                    <div class="cust-initials">{{ strtoupper(substr($sale->customer->name, 0, 2)) }}</div>
                    <div>
                        <div class="cust-name">{{ $sale->customer->name }}</div>
                        @if($sale->customer->phone)<div class="cust-sub">📱 {{ $sale->customer->phone }}</div>@endif
                    </div>
                </div>
                <div class="info-rows mt-2">
                    @if($sale->customer->address)
                    <div class="info-row"><span class="info-label">Address</span><span class="info-val">{{ $sale->customer->address }}</span></div>
                    @endif
                    @if($sale->customer->gstin)
                    <div class="info-row"><span class="info-label">GSTIN</span><span class="info-val font-mono">{{ $sale->customer->gstin }}</span></div>
                    @endif
                </div>
                @else
                <div class="customer-avatar-block">
                    <div class="cust-initials" style="background:#fef3c7;color:#d97706;">WI</div>
                    <div>
                        <div class="cust-name">Walk-in Customer</div>
                        <div class="cust-sub text-muted">No contact linked</div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- ══ PAYMENT SUMMARY CARD — back-calculated GST (matches invoice) ══ --}}
        <div class="col-lg-4">
            <div class="info-card h-100" style="border-top:3px solid #1e3a5f;">
                <div class="info-card-header">
                    <span class="info-card-icon" style="background:#f0f4ff;color:#1e3a5f;"><i class="feather-credit-card"></i></span>
                    <span class="info-card-title">Payment Summary</span>
                </div>
                <div class="info-rows">

                    {{-- Payment type row --}}
                    <div class="info-row">
                        <span class="info-label">Payment Type</span>
                        <span class="info-val">
                            @php
                                $payLabel = match($sale->payment_type) {
                                    'cash'     => '💵 Cash',
                                    'card'     => '💳 Card',
                                    'gpay'     => '📱 GPay',
                                    'multiple' => '🔀 Multiple',
                                    'credit'   => '📋 Credit',
                                    default    => ucfirst($sale->payment_type ?? '—'),
                                };
                            @endphp
                            <span class="fw-semibold">{{ $payLabel }}</span>
                        </span>
                    </div>

                    {{-- Split amounts for multiple payment --}}
                    @if($sale->payment_type === 'multiple')
                        @if(($sale->cash_amount ?? 0) > 0)
                        <div class="info-row"><span class="info-label">💵 Cash</span><span class="info-val">₹{{ number_format($sale->cash_amount, 2) }}</span></div>
                        @endif
                        @if(($sale->card_amount ?? 0) > 0)
                        <div class="info-row"><span class="info-label">💳 Card</span><span class="info-val">₹{{ number_format($sale->card_amount, 2) }}</span></div>
                        @endif
                        @if(($sale->gpay_amount ?? 0) > 0)
                        <div class="info-row"><span class="info-label">📱 GPay</span><span class="info-val">₹{{ number_format($sale->gpay_amount, 2) }}</span></div>
                        @endif
                    @endif

                    {{-- ── GST BREAKDOWN (back-calculated — matches invoice) ── --}}
                    <div style="border-top:1px dashed #e2e8f0;margin:4px 0;"></div>

                    {{-- Sub Total = Grand Total - CGST - SGST --}}
                    <div class="info-row">
                        <span class="info-label" style="font-size:11px;">Sub Total (Excl. GST)</span>
                        <span class="info-val fw-semibold">₹{{ number_format($itemSubtotalSum, 2) }}</span>
                    </div>

                    {{-- CGST back-calculated --}}
                    <div class="info-row" style="background:#fafafa;">
                        <span class="info-label" style="font-size:11px;color:#6b7280;">
                            CGST @ {{ number_format($avgCgst, 3) }}%
                        </span>
                        <span class="info-val" style="color:#6b7280;font-size:12px;">
                            ₹{{ number_format($cgstAmt, 2) }}
                        </span>
                    </div>

                    {{-- SGST back-calculated --}}
                    <div class="info-row" style="background:#fafafa;">
                        <span class="info-label" style="font-size:11px;color:#6b7280;">
                            SGST @ {{ number_format($avgSgst, 3) }}%
                        </span>
                        <span class="info-val" style="color:#6b7280;font-size:12px;">
                            ₹{{ number_format($sgstAmt, 2) }}
                        </span>
                    </div>

                    {{-- Total Incl. GST = always equals grandTotal --}}
                    <div class="info-row" style="background:#f0f9ff;border-top:1px solid #e0f2fe;">
                        <span class="info-label fw-bold" style="font-size:12px;color:#0369a1;">Total (Incl. GST)</span>
                        <span class="info-val fw-bold" style="color:#0369a1;">₹{{ number_format($totalInclGst, 2) }}</span>
                    </div>

                    <div style="border-top:1px dashed #e2e8f0;margin:4px 0;"></div>

                    {{-- Discount --}}
                    @if(($sale->discount_amount ?? 0) > 0)
                    <div class="info-row">
                        <span class="info-label">Discount</span>
                        <span class="info-val text-danger fw-semibold">-₹{{ number_format($sale->discount_amount, 2) }}</span>
                    </div>
                    @endif

                    {{-- Old Jewellery Exchange --}}
                    @if($hasOJ && $ojExchange > 0)
                    <div class="info-row" style="background:#fffbeb;">
                        <span class="info-label" style="color:#d97706;">♻ OJ Exchange</span>
                        <span class="info-val fw-semibold" style="color:#d97706;">-₹{{ number_format($ojExchange, 2) }}</span>
                    </div>
                    @endif

                    {{-- Advance Applied --}}
                    @if($hasAdvance)
                    <div class="info-row" style="background:#f5f3ff;">
                        <span class="info-label" style="color:#7c3aed;">
                            💜 Advance Applied
                            @if($advanceVoucher)<div class="fs-10 text-muted mt-1">{{ $advanceVoucher }}</div>@endif
                        </span>
                        <span class="info-val fw-semibold" style="color:#7c3aed;">-₹{{ number_format($advanceApplied, 2) }}</span>
                    </div>
                    @endif

                    {{-- Scheme Redeemed --}}
                    @if($hasScheme)
                    <div class="info-row" style="background:#ecfdf5;">
                        <span class="info-label" style="color:#059669;">
                            🪙 Scheme Redeemed
                            @if($schemeEnrollmentNo)<div class="fs-10 text-muted mt-1">{{ $schemeEnrollmentNo }}</div>@endif
                            @if($schemeName)<div class="fs-10 text-muted">{{ $schemeName }}</div>@endif
                        </span>
                        <span class="info-val fw-semibold" style="color:#059669;">-₹{{ number_format($schemeApplied, 2) }}</span>
                    </div>
                    @endif

                </div>

                {{-- ── Grand Total / Deduction summary box ── --}}
                @if($hasOJ || $hasAdvance || $hasScheme)
                <div class="px-3 pb-1 pt-1">
                    <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded mb-1"
                         style="background:#f8fafc;border:1px solid #e2e8f0;font-size:13px">
                        <span class="text-muted">Cart Total (incl. GST)</span>
                        <span class="fw-semibold text-secondary">₹{{ number_format($cartTotal, 2) }}</span>
                    </div>
                    @if($hasOJ && $ojExchange > 0)
                    <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded mb-1"
                         style="background:#fffbeb;border:1px solid #fde68a;font-size:13px">
                        <span style="color:#d97706;">♻ OJ Exchange Deducted</span>
                        <span class="fw-bold" style="color:#d97706;">-₹{{ number_format($ojExchange, 2) }}</span>
                    </div>
                    @endif
                    @if($hasAdvance)
                    <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded mb-1"
                         style="background:#f5f3ff;border:1px solid #ddd6fe;font-size:13px">
                        <span style="color:#7c3aed;">💜 Advance Deducted</span>
                        <span class="fw-bold" style="color:#7c3aed;">-₹{{ number_format($advanceApplied, 2) }}</span>
                    </div>
                    @endif
                    @if($hasScheme)
                    <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded mb-2"
                         style="background:#ecfdf5;border:1px solid #86efac;font-size:13px">
                        <span style="color:#059669;">
                            🪙 Scheme Redeemed
                            @if($schemeEnrollmentNo)<span class="fs-11 text-muted ms-1">({{ $schemeEnrollmentNo }})</span>@endif
                        </span>
                        <span class="fw-bold" style="color:#059669;">-₹{{ number_format($schemeApplied, 2) }}</span>
                    </div>
                    @endif
                </div>
                <div class="grand-total-box" style="background:linear-gradient(135deg,#1a3558,#25527e);">
                    <span class="gt-label">Payable (after deductions)</span>
                    <span class="gt-value">₹{{ number_format($grandTotal, 2) }}</span>
                </div>
                @else
                <div class="grand-total-box">
                    <span class="gt-label">Grand Total</span>
                    <span class="gt-value">₹{{ number_format($grandTotal, 2) }}</span>
                </div>
                @endif

                {{-- Paid / Balance rows --}}
                <div class="info-rows pt-1">
                    @if($isCreditSale)
                    <div class="info-row" style="background:#fffbeb;">
                        <span class="info-label" style="color:#d97706;">Paid So Far</span>
                        <span class="info-val fw-bold text-success">₹{{ number_format($creditPaid, 2) }}</span>
                    </div>
                    <div class="info-row" style="background:{{ $creditBalance > 0 ? '#fef2f2' : '#f0fdf4' }};">
                        <span class="info-label" style="color:{{ $creditBalance > 0 ? '#dc2626' : '#059669' }};">Balance Due</span>
                        <span class="info-val fw-bold fs-15" style="color:{{ $creditBalance > 0 ? '#dc2626' : '#059669' }};">
                            ₹{{ number_format($creditBalance, 2) }}
                            @if($creditBalance <= 0)<div class="fs-10" style="color:#059669;">✓ Fully Paid</div>@endif
                        </span>
                    </div>
                    @if($creditStatus !== 'paid' && $creditBalance > 0)
                    <div class="info-row" style="background:#fef2f2;">
                        <span class="info-label"></span>
                        <span class="info-val">
                            <button onclick="openCreditPayModal()"
                                    style="background:#dc2626;color:#fff;border:none;border-radius:6px;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;">
                                💰 Collect Now
                            </button>
                        </span>
                    </div>
                    @endif
                    @else
                    <div class="info-row">
                        <span class="info-label">Paid Amount</span>
                        <span class="info-val fw-bold text-success">₹{{ number_format($sale->paid_amount ?? 0, 2) }}</span>
                    </div>
                    {{-- Exchange info rows --}}
                    @if($isExchangeSale && $exchangeReturnCredit > 0)
                    <div class="info-row" style="background:#fff1f2;">
                        <span class="info-label" style="color:#dc2626;">🔄 Return Credit Applied</span>
                        <span class="info-val fw-semibold" style="color:#dc2626;">-₹{{ number_format($exchangeReturnCredit, 2) }}</span>
                    </div>
                    <div class="info-row" style="background:#fef2f2;">
                        <span class="info-label" style="color:#dc2626;font-size:11px;">Refund to Customer</span>
                        <span class="info-val fw-bold" style="color:#dc2626;">
                            ₹{{ number_format(max(0, $exchangeReturnCredit - ($sale->paid_amount ?? 0)), 2) }}
                        </span>
                    </div>
                    @endif
                    {{-- Don't show change for exchange sales --}}
                    @if(($sale->change_amount ?? 0) > 0 && !$isExchangeSale)
                    <div class="info-row">
                        <span class="info-label">Change Returned</span>
                        <span class="info-val text-warning fw-semibold">₹{{ number_format($sale->change_amount, 2) }}</span>
                    </div>
                    @endif
                    @endif
                </div>
            </div>
        </div>
        {{-- ══ END PAYMENT SUMMARY ══ --}}

    </div>

    {{-- ══ CUSTOMER ADVANCE SECTION ══ --}}
    @if($hasAdvance)
    <div class="card mb-4" style="border:2px solid #7c3aed;">
        <div class="card-header-custom" style="background:linear-gradient(135deg,#f5f3ff,#ede9fe);border-bottom:2px solid #ddd6fe;">
            <div class="d-flex align-items-center gap-2">
                <span style="font-size:18px;">💜</span>
                <span class="fw-bold fs-14" style="color:#5b21b6;">Customer Advance Applied</span>
                @if($advanceVoucher)
                <span class="badge ms-1 px-2 py-1" style="background:#ddd6fe;color:#5b21b6;font-size:11px;">🎫 {{ $advanceVoucher }}</span>
                @endif
            </div>
            <div class="fs-12 fw-semibold" style="color:#7c3aed;">
                Deducted: <span style="font-size:15px;">₹{{ number_format($advanceApplied, 2) }}</span>
            </div>
        </div>
        <div class="px-4 py-3">
            <div class="row g-3 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold text-muted mb-1 text-uppercase">Cart Total</div>
                    <div class="fw-bold fs-16 text-secondary">₹{{ number_format($cartTotal, 2) }}</div>
                </div>
                @if($hasOJ && $ojExchange > 0)
                <div class="col-auto"><span style="font-size:20px;color:#d97706;opacity:.7">−</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#d97706;">OJ Exchange</div>
                    <div class="fw-bold fs-16" style="color:#d97706;">₹{{ number_format($ojExchange, 2) }}</div>
                </div>
                @endif
                <div class="col-auto"><span style="font-size:20px;color:#7c3aed;opacity:.7">−</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#7c3aed;">Advance Applied</div>
                    <div class="fw-bold fs-16" style="color:#7c3aed;">₹{{ number_format($advanceApplied, 2) }}</div>
                </div>
                @if($hasScheme)
                <div class="col-auto"><span style="font-size:20px;color:#059669;opacity:.7">−</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#059669;">Scheme</div>
                    <div class="fw-bold fs-16" style="color:#059669;">₹{{ number_format($schemeApplied, 2) }}</div>
                </div>
                @endif
                <div class="col-auto"><span style="font-size:20px;color:#6b7280;opacity:.7">=</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#059669;">Customer Paid</div>
                    <div class="fw-bold fs-18" style="color:#059669;">₹{{ number_format($grandTotal, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ══ CUSTOMER SCHEME SECTION ══ --}}
    @if($hasScheme && !$hasAdvance)
    <div class="card mb-4" style="border:2px solid #10b981;">
        <div class="card-header-custom" style="background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-bottom:2px solid #86efac;">
            <div class="d-flex align-items-center gap-2">
                <span style="font-size:18px;">🪙</span>
                <span class="fw-bold fs-14" style="color:#065f46;">Gold Scheme Redeemed</span>
                @if($schemeEnrollmentNo)
                <span class="badge ms-1 px-2 py-1" style="background:#bbf7d0;color:#065f46;font-size:11px;">{{ $schemeEnrollmentNo }}</span>
                @endif
                @if($schemeName)
                <span class="badge ms-1 px-2 py-1" style="background:#d1fae5;color:#065f46;font-size:11px;">{{ $schemeName }}</span>
                @endif
            </div>
            <div class="fs-12 fw-semibold" style="color:#059669;">
                Deducted: <span style="font-size:15px;">₹{{ number_format($schemeApplied, 2) }}</span>
            </div>
        </div>
        <div class="px-4 py-3">
            <div class="row g-3 align-items-center justify-content-center">
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold text-muted mb-1 text-uppercase">Cart Total</div>
                    <div class="fw-bold fs-16 text-secondary">₹{{ number_format($cartTotal, 2) }}</div>
                </div>
                @if($hasOJ && $ojExchange > 0)
                <div class="col-auto"><span style="font-size:20px;color:#d97706;opacity:.7">−</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#d97706;">OJ Exchange</div>
                    <div class="fw-bold fs-16" style="color:#d97706;">₹{{ number_format($ojExchange, 2) }}</div>
                </div>
                @endif
                <div class="col-auto"><span style="font-size:20px;color:#059669;opacity:.7">−</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#059669;">Scheme Redeemed</div>
                    <div class="fw-bold fs-16" style="color:#059669;">₹{{ number_format($schemeApplied, 2) }}</div>
                </div>
                <div class="col-auto"><span style="font-size:20px;color:#6b7280;opacity:.7">=</span></div>
                <div class="col-auto text-center">
                    <div class="fs-11 fw-semibold mb-1 text-uppercase" style="color:#059669;">Customer Paid</div>
                    <div class="fw-bold fs-18" style="color:#059669;">₹{{ number_format($grandTotal, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ══ OLD JEWELLERY EXCHANGE SECTION ══ --}}
    @if($hasOJItems)
    <div class="card mb-4" style="border:2px solid #d97706;">
        <div class="card-header-custom" style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-bottom:2px solid #fde68a;">
            <div class="d-flex align-items-center gap-2">
                <span style="font-size:18px;">♻</span>
                <span class="fw-bold fs-14" style="color:#92400e;">Old Jewellery Exchange</span>
                <span class="badge ms-1 px-2 py-1" style="background:#fde68a;color:#78350f;font-size:11px;">
                    {{ $ojItems->count() }} item{{ $ojItems->count() !== 1 ? 's' : '' }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-3 fs-12" style="color:#92400e;">
                <span>Total Exchange Value: <strong class="fs-14">₹{{ number_format($ojExchange, 2) }}</strong></span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:12px;">
                <thead style="background:#fef9c3;">
                    <tr style="color:#78350f;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">
                        <th class="py-2 px-3" style="width:36px">#</th>
                        <th class="py-2 px-3">Description</th>
                        <th class="py-2 px-3">Metal / Purity</th>
                        <th class="py-2 px-3 text-center">Gross Wt (g)</th>
                        <th class="py-2 px-3 text-center">Dust/Stone (g)</th>
                        <th class="py-2 px-3 text-center">Net Wt (g)</th>
                        <th class="py-2 px-3 text-end">Rate (₹/g)</th>
                        <th class="py-2 px-3 text-end">Value (₹)</th>
                        <th class="py-2 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ojItems as $i => $oj)
                    @php
                        $statusMap2 = [
                            'received'         => ['#dbeafe','#1e40af','Received'],
                            'in_store'         => ['#f0fdf4','#166534','In Store'],
                            'sent_for_melting' => ['#fef9c3','#854d0e','For Melting'],
                            'melted'           => ['#f0fdf4','#14532d','✓ Melted'],
                            'scrapped'         => ['#fce7f3','#9d174d','Scrapped'],
                        ];
                        $stat = $statusMap2[$oj->status ?? 'received'] ?? $statusMap2['received'];
                    @endphp
                    <tr style="background:{{ $i % 2 === 0 ? '#fffde7' : '#fffbeb' }};border-bottom:1px solid #fde68a;">
                        <td class="py-2 px-3 text-muted text-center">{{ $i + 1 }}</td>
                        <td class="py-2 px-3 fw-semibold">{{ $oj->description ?: '—' }}</td>
                        <td class="py-2 px-3">
                            <span class="fw-semibold" style="color:#92400e;">{{ ucfirst($oj->metal_type ?? '—') }}</span>
                            @if($oj->purity)<div class="fs-10 text-muted mt-1">{{ $oj->purity }}</div>@endif
                        </td>
                        <td class="py-2 px-3 text-center fw-semibold">{{ number_format($oj->gross_weight ?? 0, 3) }}</td>
                        <td class="py-2 px-3 text-center text-muted">{{ ($oj->dust_weight ?? 0) > 0 ? number_format($oj->dust_weight, 3) : '—' }}</td>
                        <td class="py-2 px-3 text-center"><span class="fw-bold" style="color:#059669;">{{ number_format($oj->net_weight ?? 0, 3) }}</span></td>
                        <td class="py-2 px-3 text-end">@if(($oj->exchange_rate ?? 0) > 0)<span class="fw-semibold">₹{{ number_format($oj->exchange_rate, 2) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="py-2 px-3 text-end"><span class="fw-bold fs-13" style="color:#d97706;">₹{{ number_format($oj->exchange_value ?? 0, 2) }}</span></td>
                        <td class="py-2 px-3 text-center">
                            <span class="px-2 py-1 rounded-pill fs-10 fw-semibold" style="background:{{ $stat[0] }};color:{{ $stat[1] }};">{{ $stat[2] }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:#fef3c7;font-weight:700;border-top:2px solid #d97706;">
                        <td colspan="3" class="py-2 px-3 text-end fs-12" style="color:#92400e;">TOTALS →</td>
                        <td class="py-2 px-3 text-center" style="color:#92400e;">{{ number_format($ojItems->sum('gross_weight'), 3) }} g</td>
                        <td class="py-2 px-3 text-center text-muted">{{ number_format($ojItems->sum('dust_weight'), 3) }} g</td>
                        <td class="py-2 px-3 text-center" style="color:#059669;">{{ number_format($ojItems->sum('net_weight'), 3) }} g</td>
                        <td class="py-2 px-3 text-end text-muted">—</td>
                        <td class="py-2 px-3 text-end fs-14" style="color:#d97706;">₹{{ number_format($ojItems->sum('exchange_value'), 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    {{-- ══ SALE RETURNS SECTION ══ --}}
    @if(isset($saleReturns) && $saleReturns->count() > 0)
    <div class="card mb-4" style="border:2px solid #fca5a5;">
        <div class="card-header-custom" style="background:linear-gradient(135deg,#fff1f2,#ffe4e6);border-bottom:2px solid #fca5a5;">
            <div class="d-flex align-items-center gap-2">
                <i class="feather-rotate-ccw" style="color:#dc2626;font-size:16px;"></i>
                <span class="fw-bold fs-14" style="color:#991b1b;">Sale Returns</span>
                <span class="badge ms-1 px-2 py-1" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;font-size:11px;">
                    {{ $saleReturns->count() }} return{{ $saleReturns->count() !== 1 ? 's' : '' }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end">
                    <div class="fs-10 text-muted fw-semibold uppercase mb-0">Total Refunded</div>
                    <div class="fw-bold fs-16" style="color:#dc2626;">₹{{ number_format($totalReturnedAmount, 2) }}</div>
                </div>
                @if($sale->status !== 'cancelled' && $saleReturns->flatMap->items->pluck('sale_item_id')->count() < $sale->items->count())
                <a href="{{ route('sale-returns.create', $sale) }}" class="btn btn-sm fw-semibold"
                   style="background:#dc2626;color:white;border:none;border-radius:8px;padding:6px 16px;font-size:12px;white-space:nowrap;">
                    <i class="feather-plus me-1"></i> New Return
                </a>
                @endif
            </div>
        </div>
        @foreach($saleReturns as $ri => $ret)
        @php
            $refundIcons = ['cash'=>'💵','card'=>'💳','gpay'=>'📱','store_credit'=>'🎫','exchange'=>'🔄'];
            $refundIcon = $refundIcons[$ret->refund_method] ?? '💰';
        @endphp
        <div style="border-top:{{ $ri > 0 ? '2px solid #fca5a5' : 'none' }};">
            <div style="background:#fff1f2;padding:10px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span style="font-family:monospace;font-weight:800;color:#991b1b;font-size:13px;">{{ $ret->return_no }}</span>
                    <span style="font-size:12px;color:#6b7280;"><i class="feather-calendar" style="font-size:11px;"></i> {{ $ret->return_date->format('d M Y') }}</span>
                    <span style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;border-radius:12px;padding:2px 10px;font-size:11px;font-weight:600;">
                        {{ $refundIcon }} {{ ucfirst(str_replace('_', ' ', $ret->refund_method)) }}
                    </span>
                    @if($ret->reason)<span style="font-size:11px;color:#6b7280;font-style:italic;">"{{ $ret->reason }}"</span>@endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('sale-returns.show', $ret) }}" style="font-size:11px;color:#1d4ed8;font-weight:600;text-decoration:none;">View Details →</a>
                    <a href="{{ route('sale-returns.invoice', $ret) }}" target="_blank" style="font-size:11px;color:#6b7280;font-weight:600;text-decoration:none;">🖨 Print</a>
                </div>
            </div>
            <div class="table-responsive">
                <table style="width:100%;font-size:12px;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#fef2f2;color:#991b1b;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;">#</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;">Tag No</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;">Product</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;">Metal / Purity</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:center;">Weight</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:right;">Unit Price</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:right;">Making</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:right;">Disc</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:right;">GST</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:right;">Refund</th>
                            <th style="padding:7px 14px;border-bottom:1px solid #fca5a5;text-align:center;">Restocked?</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ret->items as $ii => $rItem)
                        <tr style="border-bottom:1px solid #fef2f2;background:{{ $ii % 2 === 0 ? '#fff' : '#fff8f8' }};">
                            <td style="padding:8px 14px;color:#9ca3af;">{{ $ii + 1 }}</td>
                            <td style="padding:8px 14px;"><span style="font-family:monospace;font-weight:700;background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:5px;padding:1px 7px;font-size:11px;">{{ $rItem->tag_no }}</span></td>
                            <td style="padding:8px 14px;"><div class="fw-semibold">{{ $rItem->productMaster?->product_name ?? $rItem->product_name }}</div>@if($rItem->product_type)<div style="font-size:10px;color:#9ca3af;">{{ $rItem->product_type }}</div>@endif</td>
                            <td style="padding:8px 14px;"><span style="background:#fef3c7;color:#92400e;border-radius:10px;padding:1px 8px;font-size:10px;font-weight:600;">{{ ucfirst($rItem->metal_type ?? '—') }}</span>@if($rItem->purity)<div style="font-size:10px;color:#9ca3af;margin-top:2px;">{{ $rItem->purity }}</div>@endif</td>
                            <td style="padding:8px 14px;text-align:center;"><div class="fw-semibold">{{ number_format($rItem->gross_weight ?? 0, 3) }}g</div><div style="font-size:10px;color:#9ca3af;">Net: {{ number_format($rItem->net_weight ?? 0, 3) }}g</div></td>
                            <td style="padding:8px 14px;text-align:right;">₹{{ number_format($rItem->unit_price ?? 0, 2) }}</td>
                            <td style="padding:8px 14px;text-align:right;">₹{{ number_format($rItem->making_charge ?? 0, 2) }}</td>
                            <td style="padding:8px 14px;text-align:right;color:#dc2626;font-weight:600;">@if(($rItem->discount ?? 0) > 0)-₹{{ number_format($rItem->discount, 2) }}@else —@endif</td>
                            <td style="padding:8px 14px;text-align:right;font-size:11px;color:#6b7280;">₹{{ number_format(($rItem->cgst_amount ?? 0) + ($rItem->sgst_amount ?? 0), 2) }}</td>
                            <td style="padding:8px 14px;text-align:right;font-weight:800;color:#dc2626;font-size:13px;">₹{{ number_format($rItem->total ?? 0, 2) }}</td>
                            <td style="padding:8px 14px;text-align:center;">@if($rItem->restock)<span style="background:#d1fae5;color:#065f46;border-radius:12px;padding:2px 10px;font-size:10px;font-weight:700;">✓ Restocked</span>@else<span style="background:#f3f4f6;color:#6b7280;border-radius:12px;padding:2px 10px;font-size:10px;font-weight:600;">No</span>@endif</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background:#fef2f2;font-weight:700;border-top:2px solid #fca5a5;">
                            <td colspan="5" style="padding:9px 14px;color:#991b1b;font-size:11px;text-align:right;">{{ $ret->items->count() }} item{{ $ret->items->count() !== 1 ? 's' : '' }} returned</td>
                            <td style="padding:9px 14px;text-align:right;font-size:12px;">₹{{ number_format($ret->subtotal ?? 0, 2) }}</td>
                            <td colspan="2" style="padding:9px 14px;text-align:right;font-size:11px;color:#dc2626;">@if(($ret->discount_amount ?? 0) > 0)-₹{{ number_format($ret->discount_amount, 2) }}@else —@endif</td>
                            <td style="padding:9px 14px;text-align:right;font-size:11px;color:#6b7280;">₹{{ number_format(($ret->cgst_amount ?? 0) + ($ret->sgst_amount ?? 0), 2) }}</td>
                            <td style="padding:9px 14px;text-align:right;" colspan="2">
                                @if(($ret->restocking_fee ?? 0) > 0)<div style="font-size:11px;color:#d97706;margin-bottom:2px;">Restock fee: -₹{{ number_format($ret->restocking_fee, 2) }}</div>@endif
                                <div style="font-size:15px;font-weight:800;color:#dc2626;">Net Refund: ₹{{ number_format($ret->net_refund_amount ?? 0, 2) }}</div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @if($ret->notes)
            <div style="padding:8px 20px;background:#fffbfb;border-top:1px solid #fef2f2;font-size:12px;color:#6b7280;">
                <i class="feather-message-square me-1"></i><strong>Notes:</strong> {{ $ret->notes }}
            </div>
            @endif
        </div>
        @endforeach
        @if($saleReturns->count() > 1)
        <div style="background:linear-gradient(135deg,#991b1b,#dc2626);padding:14px 20px;display:flex;justify-content:space-between;align-items:center;">
            <span class="fw-bold text-white fs-13">Total Refunded Across {{ $saleReturns->count() }} Returns</span>
            <span class="fw-bold text-white fs-20">₹{{ number_format($totalReturnedAmount, 2) }}</span>
        </div>
        @endif
    </div>
    @endif

    {{-- ══ ITEMS TABLE ══ --}}
    <div class="card">
        <div class="card-header-custom">
            <div class="d-flex align-items-center gap-2">
                <i class="feather-package text-primary"></i>
                <span class="fw-semibold fs-14">Item Details</span>
                <span class="badge bg-soft-primary text-primary ms-1">{{ $sale->items->count() }} items</span>
            </div>
            <div class="d-flex align-items-center gap-3 fs-12 text-muted">
                <span>Total Gross: <strong>{{ number_format($sale->items->sum('gross_weight'), 3) }}g</strong></span>
                <span>Total Net: <strong>{{ number_format($sale->items->sum('net_weight'), 3) }}g</strong></span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table sale-detail-table mb-0">
                <thead>
                    <tr>
                        <th style="width:36px" class="text-center">#</th>
                        <th>Tag No</th>
                        <th>Product</th>
                        <th>Metal / Purity</th>
                        <th class="col-group-start" colspan="2"><div class="col-group-label">WEIGHT</div><div class="col-group-sub">GROSS / NET</div></th>
                        <th colspan="3"><div class="col-group-label">WASTAGE</div><div class="col-group-sub">% · GRAMS · VALUE</div></th>
                        <th><div class="col-group-label">RATE</div><div class="col-group-sub">METAL VALUE</div></th>
                        <th><div class="col-group-label">PRICE (₹)</div><div class="col-group-sub">RATE × NET WT</div></th>
                        <th colspan="2"><div class="col-group-label">MAKING (₹)</div><div class="col-group-sub">FROM STOCK CONFIG</div></th>
                        <th><div class="col-group-label">DISC (₹)</div></th>
                        <th><div class="col-group-label">CGST%</div></th>
                        <th><div class="col-group-label">SGST%</div></th>
                        <th class="col-total"><div class="col-group-label">LINE TOTAL</div></th>
                    </tr>
                    <tr class="sub-header-row">
                        <td></td><td></td><td></td><td></td>
                        <td class="sub-th">Gross (g)</td><td class="sub-th">Net (g)</td>
                        <td class="sub-th">%</td><td class="sub-th">Grams</td><td class="sub-th">Value (₹)</td>
                        <td class="sub-th">₹/g</td><td class="sub-th">₹</td>
                        <td class="sub-th">Type</td><td class="sub-th">Amt (₹)</td>
                        <td class="sub-th">₹</td><td class="sub-th">%</td><td class="sub-th">%</td><td class="sub-th">₹</td>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->items as $i => $item)
                    @php $wastageAmt = ($item->wastage_weight ?? 0) * ($item->daily_rate_used ?? 0); @endphp
                    <tr class="item-row">
                        <td class="col-num text-muted">{{ $i + 1 }}</td>
                        <td><span class="tag-badge">{{ $item->tag_no }}</span></td>
                        <td>
                            <div class="fw-semibold fs-13">{{ $item->productMaster?->product_name ?? $item->product_name }}</div>
                            @if($item->product_type)<div class="fs-10 text-muted">{{ $item->product_type }}</div>@endif
                            @if($item->huid_number)<div class="fs-10 text-muted font-mono">HUID: {{ $item->huid_number }}</div>@endif
                        </td>
                        <td>
                            <span class="metal-chip metal-{{ strtolower($item->metal_type ?? 'gold') }}">{{ ucfirst($item->metal_type ?? '—') }}</span>
                            @if($item->purity)<div class="fs-10 text-muted mt-1">{{ $item->purity }}</div>@endif
                        </td>
                        <td class="text-center fw-semibold">{{ number_format($item->gross_weight ?? 0, 3) }}</td>
                        <td class="text-center text-muted">{{ number_format($item->net_weight ?? $item->gross_weight ?? 0, 3) }}</td>
                        <td class="text-center">@if(($item->wastage_percent ?? 0) > 0)<span class="val-chip val-warn">{{ number_format($item->wastage_percent, 2) }}%</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-center">@if(($item->wastage_weight ?? 0) > 0)<span class="fw-semibold text-warning">{{ number_format($item->wastage_weight, 3) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-end">@if($wastageAmt > 0)<span class="fs-12">₹{{ number_format($wastageAmt, 2) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-end">@if(($item->daily_rate_used ?? 0) > 0)<span class="fs-12 fw-semibold">₹{{ number_format($item->daily_rate_used, 2) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-end">@if(($item->metal_cost ?? 0) > 0)<span class="fs-12 fw-semibold text-primary">₹{{ number_format($item->metal_cost, 2) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-center">@if($item->making_charge_type)<span class="val-chip val-info">{{ $item->making_charge_type === 'per_gram' ? '/g' : '/pc' }}@if(($item->making_charge_rate ?? 0) > 0) · ₹{{ number_format($item->making_charge_rate, 0) }}@endif</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-end">@if(($item->making_charge ?? 0) > 0)<span class="fs-12 fw-semibold">₹{{ number_format($item->making_charge, 2) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-end">@if(($item->discount ?? 0) > 0)<span class="text-danger fw-semibold fs-12">-₹{{ number_format($item->discount, 2) }}</span>@else<span class="text-muted">—</span>@endif</td>
                        <td class="text-center">
                            <span class="fs-12">{{ number_format($item->cgst_rate ?? 0, 1) }}%</span>
                            <div class="fs-10 text-muted">₹{{ number_format($item->cgst_amount ?? 0, 2) }}</div>
                        </td>
                        <td class="text-center">
                            <span class="fs-12">{{ number_format($item->sgst_rate ?? 0, 1) }}%</span>
                            <div class="fs-10 text-muted">₹{{ number_format($item->sgst_amount ?? 0, 2) }}</div>
                        </td>
                        <td class="col-total"><span class="line-total">₹{{ number_format($item->total ?? 0, 2) }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="tfoot-row">
                        <td colspan="4" class="text-end fw-semibold pe-3" style="font-size:12px;color:#1e3a5f;">TOTALS</td>
                        <td class="text-center fw-bold">{{ number_format($sale->items->sum('gross_weight'), 3) }}</td>
                        <td class="text-center fw-bold">{{ number_format($sale->items->sum('net_weight'), 3) }}</td>
                        <td class="text-center text-muted">—</td>
                        <td class="text-center fw-semibold text-warning">{{ number_format($sale->items->sum('wastage_weight'), 3) }}</td>
                        <td class="text-end">—</td>
                        <td class="text-end">—</td>
                        <td class="text-end fw-bold text-primary">₹{{ number_format($sale->items->sum('metal_cost'), 2) }}</td>
                        <td class="text-center">—</td>
                        <td class="text-end fw-bold">₹{{ number_format($sale->items->sum('making_charge'), 2) }}</td>
                        <td class="text-end text-danger fw-bold">-₹{{ number_format($sale->items->sum('discount'), 2) }}</td>
                        {{-- CGST footer: use back-calculated total, not sum of item cgst_amount --}}
                        <td class="text-center">
                            <div class="fw-bold">₹{{ number_format($cgstAmt, 2) }}</div>
                            <div class="fs-10 text-muted">{{ number_format($avgCgst, 3) }}%</div>
                        </td>
                        {{-- SGST footer: use back-calculated total --}}
                        <td class="text-center">
                            <div class="fw-bold">₹{{ number_format($sgstAmt, 2) }}</div>
                            <div class="fs-10 text-muted">{{ number_format($avgSgst, 3) }}%</div>
                        </td>
                        {{-- Grand total cell with back-calculated breakdown --}}
                        <td class="col-total">
                            @if($hasOJ || $hasAdvance || $hasScheme)
                                {{-- Show crossed-out cart total + deduction note --}}
                                <div style="font-size:11px;color:#6b7280;text-align:right;line-height:1.8;">
                                    <div>Excl. GST: ₹{{ number_format($itemSubtotalSum, 2) }}</div>
                                    <div>GST: ₹{{ number_format($cgstAmt + $sgstAmt, 2) }}</div>
                                </div>
                                <span class="line-total" style="font-size:13px;color:#6b7280;text-decoration:line-through;">
                                    ₹{{ number_format($cartTotal, 2) }}
                                </span>
                                <div class="fs-10 mt-1" style="color:#7c3aed;">After deductions:</div>
                                <span class="line-total" style="font-size:15px;">
                                    ₹{{ number_format($grandTotal, 2) }}
                                </span>
                            @else
                                {{-- Normal sale: show excl/incl GST breakdown --}}
                                <div style="font-size:11px;color:#6b7280;text-align:right;line-height:1.8;">
                                    <div>Excl. GST: ₹{{ number_format($itemSubtotalSum, 2) }}</div>
                                    <div>GST: ₹{{ number_format($cgstAmt + $sgstAmt, 2) }}</div>
                                </div>
                                <span class="line-total" style="font-size:15px;">
                                    ₹{{ number_format($grandTotal, 2) }}
                                </span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if($sale->notes)
        <div class="px-4 py-3 border-top">
            <span class="fs-12 text-muted"><i class="feather-message-square me-1"></i><strong>Notes:</strong> {{ $sale->notes }}</span>
        </div>
        @endif
    </div>

    <div class="text-center mt-4 mb-2 text-muted fs-11">
        <i class="feather-check-circle text-success me-1"></i>
        Transaction recorded on {{ $sale->created_at->format('d M Y, h:i A') }} &nbsp;·&nbsp;
        Ref: <strong>{{ $sale->invoice_no }}</strong>
    </div>

</div>

{{-- ══ COLLECT PAYMENT OFFCANVAS ══ --}}
@if($isCreditSale && $creditRecord && $creditStatus !== 'paid' && $creditBalance > 0)
<div class="offcanvas offcanvas-end" tabindex="-1" id="creditPayOffcanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:min(460px,100vw)">
    <div class="offcanvas-header py-3 border-0" style="background:linear-gradient(135deg,#78350f,#d97706)">
        <div>
            <h6 class="fw-bold text-white mb-0"><i class="feather-dollar-sign me-2"></i>Collect Payment</h6>
            <div class="fs-11 text-white opacity-70 mt-1">{{ $creditRecord->credit_no }} · Balance: ₹{{ number_format($creditBalance, 2) }}</div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-4">
        <div class="rounded-3 p-3 mb-4 text-center" style="background:linear-gradient(135deg,#fef2f2,#fee2e2);border:2px solid #fca5a5;">
            <div class="fs-11 fw-semibold text-uppercase text-muted mb-1">Balance Due</div>
            <div class="fw-bold text-danger" style="font-size:32px;line-height:1.1;">₹{{ number_format($creditBalance, 2) }}</div>
            @if($creditPaid > 0)
            <div class="fs-11 text-muted mt-1">Already paid: ₹{{ number_format($creditPaid, 2) }} of ₹{{ number_format($creditTotal, 2) }}</div>
            @endif
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Amount Collecting ₹ <span class="text-danger">*</span></label>
            <div class="input-group mb-1">
                <span class="input-group-text fw-bold fs-15">₹</span>
                <input type="number" id="ocAmount" class="form-control fw-bold" style="font-size:24px;height:56px"
                       placeholder="0.00" step="0.01" min="0.01" max="{{ $creditBalance }}" oninput="ocCalcRemaining()">
                <button class="btn btn-outline-danger fw-semibold px-3" onclick="ocSetFull()" title="Set full balance amount">Full</button>
            </div>
            <div class="d-flex justify-content-between align-items-center rounded px-3 py-2"
                 style="background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;">
                <span class="text-muted">Remaining after this payment</span>
                <span class="fw-bold" id="ocRemainingDisplay" style="color:#dc2626;">₹{{ number_format($creditBalance, 2) }}</span>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Payment Date <span class="text-danger">*</span></label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-calendar"></i></div>
                <input type="date" id="ocDate" class="form-control" value="{{ date('Y-m-d') }}">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Payment Method <span class="text-danger">*</span></label>
            <div class="d-flex flex-wrap gap-2" id="ocMethodPills">
                <button type="button" class="oc-method-pill active" data-method="cash"   onclick="ocSelectMethod('cash')">💵 Cash</button>
                <button type="button" class="oc-method-pill"        data-method="card"   onclick="ocSelectMethod('card')">💳 Card</button>
                <button type="button" class="oc-method-pill"        data-method="gpay"   onclick="ocSelectMethod('gpay')">📱 GPay</button>
                <button type="button" class="oc-method-pill"        data-method="bank"   onclick="ocSelectMethod('bank')">🏦 Bank</button>
                <button type="button" class="oc-method-pill"        data-method="cheque" onclick="ocSelectMethod('cheque')">📑 Cheque</button>
            </div>
            <input type="hidden" id="ocMethod" value="cash">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Reference No <span class="fs-11 text-muted">(optional)</span></label>
            <input type="text" id="ocRef" class="form-control" placeholder="Txn ID / Cheque number">
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">Notes (optional)</label>
            <input type="text" id="ocNotes" class="form-control" placeholder="Any note about this payment...">
        </div>
        <div class="rounded-3 p-3 mb-4" style="background:#f0fdf4;border:1px solid #86efac;font-size:12px;color:#065f46;">
            <i class="feather-info me-1"></i>A payment receipt will be generated after saving.
        </div>
    </div>
    <div class="border-top px-4 py-3 d-flex gap-2 align-items-center" style="background:#fff;">
        <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="offcanvas">Cancel</button>
        <button type="button" class="btn btn-success fw-bold flex-grow-1" id="ocSaveBtn" onclick="ocSubmitPayment()" style="height:48px;font-size:15px;">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="ocSpinner"></span>
            <i class="feather-check-circle me-2" id="ocBtnIcon"></i>
            Save Payment
        </button>
    </div>
</div>
@endif

<iframe id="receiptFrame" style="display:none;"></iframe>

@endsection

@push('styles')
<style>
:root { --navy:#1e3a5f; --navy2:#162d4a; --navylt:#2a4a6f; }
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.2);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.status-pill{display:inline-flex;align-items:center;gap:5px;padding:5px 14px;border-radius:20px;font-size:13px;font-weight:600}
.status-pill-sm{display:inline-flex;align-items:center;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:600}
.btn-action{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:13px;font-weight:500;background:#f1f5f9;color:#374151;border:1px solid #e2e8f0;text-decoration:none;transition:all .15s}
.btn-action:hover{background:#e2e8f0;color:#1e293b}
.info-card{background:#fff;border-radius:12px;border:1px solid #e8edf2;box-shadow:0 1px 6px rgba(0,0,0,.05);overflow:hidden}
.info-card-header{display:flex;align-items:center;gap:10px;padding:14px 16px 12px;border-bottom:1px solid #f0f4f8}
.info-card-icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
.info-card-title{font-size:13px;font-weight:700;color:#1e293b;text-transform:uppercase;letter-spacing:.4px}
.info-rows{padding:8px 0}
.info-row{display:flex;justify-content:space-between;align-items:flex-start;padding:6px 16px;font-size:13px}
.info-row:hover{background:#f8fafc}
.info-label{color:#6b7280;flex-shrink:0;margin-right:12px}
.info-val{text-align:right;color:#1e293b;font-weight:500}
.font-mono{font-family:monospace;font-size:12px}
.customer-avatar-block{display:flex;align-items:center;gap:12px;padding:12px 16px;background:#f8fafc;border-bottom:1px solid #f0f4f8}
.cust-initials{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#1e3a5f,#3b82f6);color:#fff;font-size:14px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.cust-name{font-size:14px;font-weight:700;color:#1e293b}
.cust-sub{font-size:12px;color:#6b7280}
.grand-total-box{display:flex;justify-content:space-between;align-items:center;margin:8px 12px 8px;padding:10px 16px;background:linear-gradient(135deg,var(--navy),var(--navylt));border-radius:10px;color:#fff}
.gt-label{font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;opacity:.85}
.gt-value{font-size:18px;font-weight:800}
.card-header-custom{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #e8edf2;background:#f8fafc}
.sale-detail-table{font-size:12px;border-collapse:separate;border-spacing:0}
.sale-detail-table thead tr:first-child th{background:var(--navy)!important;color:#fff!important;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;padding:10px 10px 4px;border-bottom:none!important;border-right:1px solid var(--navylt);white-space:nowrap;vertical-align:bottom;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.col-group-label{font-size:11px;font-weight:700;line-height:1.2}
.col-group-sub{font-size:9px;font-weight:400;opacity:.7;margin-top:2px;text-transform:none;letter-spacing:0}
.col-group-start{border-left:2px solid rgba(255,255,255,.15)!important}
.sub-header-row td{background:#2d4f7a!important;color:rgba(255,255,255,.8)!important;font-size:9px;font-weight:600;text-transform:uppercase;letter-spacing:.3px;padding:4px 10px 6px;border-bottom:2px solid #1a3252!important;white-space:nowrap;text-align:center;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.sub-th{color:rgba(255,255,255,.75)!important}
.item-row td{padding:10px 10px;border-bottom:1px solid #f0f4f8;vertical-align:middle}
.item-row:last-child td{border-bottom:none}
.item-row:hover td{background:#f8fbff}
.tfoot-row td{background:#f0f4ff!important;border-top:2px solid var(--navy)!important;padding:10px 10px;font-size:12px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.col-num{width:36px;text-align:center}
.col-total{text-align:right;background:#f8fbff}
.tag-badge{font-family:'Courier New',monospace;font-size:11px;font-weight:700;background:#1e3a5f14;color:#1e3a5f;padding:2px 8px;border-radius:5px;border:1px solid #1e3a5f22;display:inline-block}
.metal-chip{display:inline-block;padding:2px 9px;border-radius:12px;font-size:11px;font-weight:600}
.metal-gold{background:#fef9c3;color:#854d0e}
.metal-silver{background:#f1f5f9;color:#475569}
.metal-platinum{background:#e0f2fe;color:#0369a1}
.metal-diamond{background:#fce7f3;color:#9d174d}
.val-chip{display:inline-block;padding:2px 7px;border-radius:10px;font-size:10px;font-weight:600}
.val-warn{background:#fef3c7;color:#d97706}
.val-info{background:#e0f2fe;color:#0369a1}
.line-total{font-size:13px;font-weight:800;color:#10b981;white-space:nowrap}
.oc-method-pill{padding:7px 16px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid #dee2e6;background:#fff;color:#6c757d;transition:all .18s}
.oc-method-pill:hover{background:#f8fafc;border-color:#94a3b8}
.oc-method-pill.active{background:#d97706;border-color:#d97706;color:#fff;box-shadow:0 0 0 3px rgba(217,119,6,.2)}
@media print{.page-header,.d-print-none,.sidebar,.navbar,.breadcrumb{display:none!important}.main-content{margin:0!important;padding:0!important}body{background:white!important;font-size:10px}.info-card{box-shadow:none!important;border:1px solid #ccc!important}.sale-detail-table{font-size:9px!important}.card{box-shadow:none!important}}
</style>
@endpush

@push('scripts')
<script>
let toastTimer = null;
function showToast(m, t = 'success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t === 'success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t === 'success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 4500);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function openCreditPayModal() {
    const inp = document.getElementById('ocAmount');
    if (!inp) return;
    inp.value = '';
    document.getElementById('ocRef').value   = '';
    document.getElementById('ocNotes').value = '';
    document.getElementById('ocDate').value  = '{{ date("Y-m-d") }}';
    ocSelectMethod('cash');
    ocCalcRemaining();
    new bootstrap.Offcanvas(document.getElementById('creditPayOffcanvas')).show();
}

function ocSelectMethod(method) {
    document.getElementById('ocMethod').value = method;
    document.querySelectorAll('.oc-method-pill').forEach(b =>
        b.classList.toggle('active', b.dataset.method === method)
    );
}

const CREDIT_BALANCE = {{ $creditBalance }};

function ocCalcRemaining() {
    const paying = parseFloat(document.getElementById('ocAmount').value) || 0;
    const rem    = Math.max(0, CREDIT_BALANCE - paying);
    const remEl  = document.getElementById('ocRemainingDisplay');
    if (!remEl) return;
    remEl.textContent = '₹' + rem.toLocaleString('en-IN', { minimumFractionDigits: 2 });
    remEl.style.color = rem <= 0 ? '#059669' : '#dc2626';
    if (rem <= 0 && paying > 0) remEl.textContent += ' ✓ Fully cleared';
}

function ocSetFull() {
    const inp = document.getElementById('ocAmount');
    if (!inp) return;
    inp.value = CREDIT_BALANCE.toFixed(2);
    ocCalcRemaining();
}

function ocSubmitPayment() {
    const amount = parseFloat(document.getElementById('ocAmount').value) || 0;
    if (amount <= 0) { showToast('Enter a valid amount to collect.', 'error'); return; }
    if (amount > CREDIT_BALANCE + 0.01) {
        showToast('Amount exceeds balance due of ₹' + CREDIT_BALANCE.toLocaleString('en-IN', { minimumFractionDigits: 2 }), 'error');
        return;
    }
    const btn = document.getElementById('ocSaveBtn');
    const sp  = document.getElementById('ocSpinner');
    const ic  = document.getElementById('ocBtnIcon');
    btn.disabled = true; sp.classList.remove('d-none'); ic.classList.add('d-none');
    fetch('/credits/{{ $creditRecord?->id ?? 0 }}/pay', {
        method : 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        body: JSON.stringify({
            amount_paid    : amount,
            payment_method : document.getElementById('ocMethod').value,
            reference_no   : document.getElementById('ocRef').value.trim()   || null,
            notes          : document.getElementById('ocNotes').value.trim() || null,
            payment_date   : document.getElementById('ocDate').value,
        })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false; sp.classList.add('d-none'); ic.classList.remove('d-none');
        if (data.status === 'success') {
            showToast(data.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('creditPayOffcanvas'))?.hide();
            setTimeout(() => location.reload(), 1400);
        } else {
            showToast(data.message || 'Error saving payment.', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false; sp.classList.add('d-none'); ic.classList.remove('d-none');
        showToast('Network error. Please try again.', 'error');
    });
}

function printReceipt(paymentId) {
    const frame = document.getElementById('receiptFrame');
    frame.src   = '/credits/receipt/' + paymentId;
    frame.onload = function () { frame.contentWindow.print(); };
}
</script>
@endpush