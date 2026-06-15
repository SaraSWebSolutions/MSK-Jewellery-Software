{{-- resources/views/customer_schemes/show.blade.php --}}
@extends('layouts.app')
@section('title', 'Scheme: '.$customerScheme->enrollment_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- Page Header --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">{{ $customerScheme->enrollment_no }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('customer_schemes.index') }}">Customer Schemes</a></li>
            <li class="breadcrumb-item">{{ $customerScheme->enrollment_no }}</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">
            @if($customerScheme->status === 'active')
           <button class="btn btn-success" onclick="openPaymentModal()">
    <span class="me-2 fw-bold">₹</span>Record Payment
</button>
            <button class="btn btn-warning" onclick="openCloseFullCanvas()" style="background:#f59e0b;border-color:#f59e0b;color:#fff;">
                <i class="feather-zap me-2"></i>Close in Full
            </button>
            <button class="btn btn-light-brand" onclick="openCloseEarlyModal()">
                <i class="feather-x-circle me-2"></i>Close Early
            </button>
            @endif
            {{-- Print Receipt — full scheme summary --}}
            @if(in_array($customerScheme->status, ['completed','closed_early']))
            <a href="{{ route('customer_schemes.receipt', $customerScheme) }}" target="_blank"
               class="btn btn-primary">
                <i class="feather-printer me-2"></i>Print Receipt
            </a>
            @endif
            <a href="{{ route('customer_schemes.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
<div style="display:grid;grid-template-columns:380px 1fr;gap:20px;align-items:start;">

    {{-- ─── LEFT COLUMN ─────────────────────────────────────── --}}
    <div style="display:flex;flex-direction:column;gap:16px;">

        {{-- Customer Card --}}
        <div class="info-card">
            <div class="info-card-header"><i class="feather-user me-2"></i>Customer</div>
            <div style="display:flex;align-items:center;gap:14px;padding:16px;">
                <div style="width:52px;height:52px;border-radius:12px;background:{{ $customerScheme->scheme->type_color }};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:18px;flex-shrink:0;">
                    {{ strtoupper(substr($customerScheme->customer->name, 0, 2)) }}
                </div>
                <div>
                    <div style="font-size:16px;font-weight:700;">{{ $customerScheme->customer->name }}</div>
                    <div style="font-size:12px;color:#6b7280;">{{ $customerScheme->customer->code }}</div>
                    <div style="font-size:12px;color:#6b7280;">📞 {{ $customerScheme->customer->phone }}</div>
                    @if($customerScheme->customer->email)
                    <div style="font-size:12px;color:#6b7280;">✉️ {{ $customerScheme->customer->email }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Scheme Card --}}
        <div class="info-card">
            <div class="info-card-header"><i class="feather-star me-2"></i>Scheme Details</div>
            <div style="padding:16px;display:flex;flex-direction:column;gap:10px;">
                <div class="detail-row">
                    <span class="detail-lbl">Scheme</span>
                    <span class="detail-val">{{ $customerScheme->scheme->scheme_name }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-lbl">Type</span>
                    <span class="badge bg-soft-warning text-warning">{{ $customerScheme->scheme->scheme_type_label }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-lbl">Duration</span>
                    <span class="detail-val">{{ $customerScheme->duration_months }} Months
                        @if($customerScheme->bonus_months > 0)
                        + <span class="text-success fw-bold">{{ $customerScheme->bonus_months }} Bonus</span>
                        @endif
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-lbl">Installment</span>
                    <span class="detail-val fw-bold text-primary">₹{{ number_format($customerScheme->installment_amount, 2) }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-lbl">Min. Installment</span>
                    <span class="detail-val text-warning fw-bold">₹{{ number_format($customerScheme->scheme->min_installment, 2) }}</span>
                </div>
                @if($customerScheme->scheme->max_installment)
                <div class="detail-row">
                    <span class="detail-lbl">Max. Installment</span>
                    <span class="detail-val">₹{{ number_format($customerScheme->scheme->max_installment, 2) }}</span>
                </div>
                @endif
                <div class="detail-row">
                    <span class="detail-lbl">Payment Mode</span>
                    <span class="detail-val">{{ ucfirst($customerScheme->payment_mode) }}</span>
                </div>
            </div>
        </div>

        {{-- Enrollment Dates --}}
        <div class="info-card">
            <div class="info-card-header"><i class="feather-calendar me-2"></i>Enrollment Dates</div>
            <div style="padding:16px;display:flex;flex-direction:column;gap:10px;">
                <div class="detail-row">
                    <span class="detail-lbl">Enrolled On</span>
                    <span class="detail-val">{{ $customerScheme->start_date->format('d M Y') }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-lbl">Expected End</span>
                    <span class="detail-val">{{ $customerScheme->expected_end_date->format('d M Y') }}</span>
                </div>
                @if($customerScheme->actual_end_date)
                <div class="detail-row">
                    <span class="detail-lbl">Actual End</span>
                    <span class="detail-val text-success fw-bold">{{ $customerScheme->actual_end_date->format('d M Y') }}</span>
                </div>
                @endif
                @if($customerScheme->status === 'active')
                <div class="detail-row">
                    <span class="detail-lbl">Next Due</span>
                    <span class="detail-val {{ $customerScheme->is_overdue ? 'text-danger fw-bold' : 'fw-bold' }}">
                        {{ $customerScheme->next_due_date?->format('d M Y') ?? '—' }}
                        @if($customerScheme->is_overdue)
                        <span class="badge bg-soft-danger text-danger ms-1">Overdue</span>
                        @endif
                    </span>
                </div>
                @endif
                <div class="detail-row">
                    <span class="detail-lbl">Status</span>
                    <span class="badge {{ $customerScheme->status_badge_class }}">{{ $customerScheme->status_label }}</span>
                </div>
                @if($customerScheme->notes)
                <div style="border-top:1px solid #e5e7eb;padding-top:10px;font-size:12px;color:#6b7280;">
                    📝 {{ $customerScheme->notes }}
                </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ─── RIGHT COLUMN ─────────────────────────────────────── --}}
    <div style="display:flex;flex-direction:column;gap:16px;">

        {{-- Progress Summary --}}
        <div class="info-card">
            <div class="info-card-header"><i class="feather-activity me-2"></i>Payment Progress</div>
            <div style="padding:20px;">
                <div style="margin-bottom:20px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <span style="font-size:14px;font-weight:700;">{{ $customerScheme->total_paid_count }} / {{ $customerScheme->total_months }} Installments</span>
                        <span style="font-size:14px;font-weight:800;color:#7c3aed;">{{ $customerScheme->progress_percent }}%</span>
                    </div>
                    <div style="height:12px;background:#e5e7eb;border-radius:8px;overflow:hidden;">
                        <div id="progressBar" style="height:100%;width:{{ $customerScheme->progress_percent }}%;
                            background:{{ $customerScheme->status==='completed'?'#10b981':($customerScheme->is_overdue?'#ef4444':'linear-gradient(90deg,#7c3aed,#a855f7)') }};
                            border-radius:8px;transition:width .5s;"></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:11px;color:#6b7280;">
                        <span>Started: {{ $customerScheme->start_date->format('d M Y') }}</span>
                        <span id="remainingLabel">{{ $customerScheme->remaining_installments }} remaining</span>
                        <span>End: {{ $customerScheme->expected_end_date->format('d M Y') }}</span>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
                    <div class="sum-box" style="background:#f3f4f6;">
                        <div class="sum-lbl">Total Paid</div>
                        <div class="sum-val" id="totalPaidAmount">₹{{ number_format($customerScheme->total_paid_amount, 2) }}</div>
                        <div class="sum-sub" id="totalPaidCount">{{ $customerScheme->total_paid_count }} payments</div>
                    </div>
                    @if($customerScheme->accumulates_cash)
                    <div class="sum-box" style="background:#f0fdf4;">
                        <div class="sum-lbl" style="color:#065f46;">💰 {{ $customerScheme->cash_account_label ?? 'Cash' }}</div>
                        <div class="sum-val" style="color:#10b981;" id="cashAccumulated">₹{{ number_format($customerScheme->cash_accumulated, 2) }}</div>
                        <div class="sum-sub">credited</div>
                    </div>
                    @endif
                    @if($customerScheme->accumulation_mode === 'none')
                    <div class="sum-box" style="background:#f3f4f6;">
                        <div class="sum-lbl">Remaining Amount</div>
                        <div class="sum-val">₹{{ number_format(($customerScheme->total_months - $customerScheme->total_paid_count) * $customerScheme->installment_amount, 2) }}</div>
                        <div class="sum-sub">to complete</div>
                    </div>
                    @endif
                    <div class="sum-box" style="background:#ede9fe;">
                        <div class="sum-lbl" style="color:#4338ca;">Next Due</div>
                        <div class="sum-val" style="color:#7c3aed;font-size:14px;" id="nextDueDisplay">{{ $customerScheme->next_due_date?->format('d M Y') ?? '—' }}</div>
                        <div class="sum-sub" id="nextDueSub">{{ $customerScheme->status === 'active' ? 'Installment #'.($customerScheme->total_paid_count + 1) : $customerScheme->status_label }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Installment Overview --}}
        <div class="info-card">
            <div class="info-card-header"><i class="feather-grid me-2"></i>Installment Overview</div>
            <div style="padding:16px;">
                @php $paymentsByNo = $customerScheme->payments->keyBy('installment_no'); @endphp
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(44px,1fr));gap:6px;">
                    @for($i = 1; $i <= $customerScheme->total_months; $i++)
                    @php
                        $payment   = $paymentsByNo->get($i);
                        $isBonus   = $i > $customerScheme->duration_months;
                        $isCurrent = !$payment && ($i === ($customerScheme->total_paid_count + 1));
                        if($payment){
                            $bg=$payment->is_late?'#fef3c7':'#d1fae5';
                            $bd=$payment->is_late?'#f59e0b':'#10b981';
                            $cl=$payment->is_late?'#92400e':'#065f46';
                        } elseif($isBonus){
                            $bg='#fef9c3';$bd='#fbbf24';$cl='#92400e';
                        } elseif($isCurrent){
                            $bg='#ede9fe';$bd='#7c3aed';$cl='#4338ca';
                        } else {
                            $bg='#f3f4f6';$bd='#e5e7eb';$cl='#9ca3af';
                        }
                    @endphp
                    <div title="{{ $payment ? 'Paid: ₹'.number_format($payment->amount_paid,2).' on '.$payment->payment_date->format('d M Y').($isBonus?' (Bonus)':'') : 'Installment #'.$i.($isBonus?' (Bonus)':'') }}"
                         style="width:44px;height:44px;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:11px;font-weight:700;cursor:default;
                                background:{{ $bg }};border:2px solid {{ $bd }};color:{{ $cl }};">
                        @if($isBonus)🎁@else{{ $i }}@endif
                        @if($payment)<div style="font-size:9px;line-height:1;">✓</div>@endif
                    </div>
                    @endfor
                </div>
                <div style="display:flex;gap:16px;margin-top:12px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;"><div style="width:12px;height:12px;background:#d1fae5;border:1px solid #10b981;border-radius:3px;"></div>Paid on time</div>
                    <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;"><div style="width:12px;height:12px;background:#fef3c7;border:1px solid #f59e0b;border-radius:3px;"></div>Paid late</div>
                    <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;"><div style="width:12px;height:12px;background:#ede9fe;border:1px solid #7c3aed;border-radius:3px;"></div>Current</div>
                    <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;"><div style="width:12px;height:12px;background:#f3f4f6;border:1px solid #e5e7eb;border-radius:3px;"></div>Pending</div>
                    <div style="display:flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;"><div style="width:12px;height:12px;background:#fef9c3;border:1px solid #fbbf24;border-radius:3px;"></div>Bonus (Free)</div>
                </div>
            </div>
        </div>

        {{-- Payment History Table --}}
        <div class="info-card">
            <div class="info-card-header d-flex align-items-center justify-content-between">
                <span><i class="feather-clock me-2"></i>Payment History</span>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-soft-primary text-primary" id="paymentCountBadge">{{ $customerScheme->payments->count() }} payments</span>
                    @if(in_array($customerScheme->status, ['completed','closed_early']))
                    <a href="{{ route('customer_schemes.receipt', $customerScheme) }}" target="_blank"
                       class="btn btn-sm btn-light-brand" title="Print full receipt">
                        <i class="feather-printer me-1"></i>Print All
                    </a>
                    @endif
                </div>
            </div>
            <div style="overflow-x:auto;">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:40px;">#</th>
                            <th>Receipt</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th style="width:60px;text-align:center;">Print</th>
                        </tr>
                    </thead>
                    <tbody id="paymentHistoryBody">
                        @forelse($customerScheme->payments as $pay)
                        <tr id="pay-row-{{ $pay->id }}"
                            @if($pay->installment_no > $customerScheme->duration_months) style="background:#fffbeb;" @endif>
                            <td class="text-muted fs-12">{{ $pay->installment_no }}</td>
                            <td><span class="fw-semibold text-primary">{{ $pay->receipt_no }}</span></td>
                            <td>
                                {{ $pay->payment_date->format('d M Y') }}
                                @if($pay->is_late)
                                <span class="badge bg-soft-warning text-warning ms-1">{{ $pay->late_days }}d late</span>
                                @endif
                            </td>
                            <td class="fw-bold">₹{{ number_format($pay->amount_paid, 2) }}</td>
                            <td><span class="badge bg-soft-secondary text-secondary">{{ $pay->payment_method_label }}</span></td>
                            <td>
                                @if($pay->installment_no > $customerScheme->duration_months)
                                    <span class="badge bg-soft-warning text-warning">🎁 Bonus</span>
                                @else
                                    <span class="badge bg-soft-primary text-primary">Regular</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $pay->status_badge_class }}">{{ ucfirst($pay->status) }}</span></td>
                            <td style="text-align:center;">
                                <a href="{{ route('customer_schemes.receipt', $customerScheme) }}?pay_id={{ $pay->id }}"
                                   target="_blank"
                                   class="avatar-text avatar-md text-primary"
                                   title="Print receipt for installment #{{ $pay->installment_no }}">
                                    <i class="feather feather-printer"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr id="noPayRow">
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="feather-dollar-sign fs-24 d-block mb-2"></i>
                                No payments yet.
                                @if($customerScheme->status === 'active')
                                <a href="javascript:void(0);" onclick="openPaymentModal()">Record first payment</a>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($customerScheme->payments->count() > 0)
                    <tfoot>
                        <tr style="background:#f9fafb;">
                            <td colspan="3" class="text-end fw-bold fs-12" style="color:#374151;">Regular Payments:</td>
                            <td class="fw-bold text-primary">
                                ₹{{ number_format($customerScheme->payments->where('installment_no', '<=', $customerScheme->duration_months)->sum('amount_paid'), 2) }}
                            </td>
                            <td colspan="4"></td>
                        </tr>
                        @if($customerScheme->bonus_months > 0)
                        <tr style="background:#fffbeb;">
                            <td colspan="3" class="text-end fw-bold fs-12" style="color:#92400e;">🎁 Bonus (by Store):</td>
                            <td class="fw-bold" style="color:#d97706;">
                                ₹{{ number_format($customerScheme->installment_amount * $customerScheme->bonus_months, 2) }}
                                <span style="font-size:10px;font-weight:400;color:#92400e;display:block;">
                                    {{ $customerScheme->bonus_months }} month(s) × ₹{{ number_format($customerScheme->installment_amount, 2) }}
                                </span>
                            </td>
                            <td colspan="4"></td>
                        </tr>
                        @endif
                        <tr style="background:#f0f9ff;">
                            <td colspan="3" class="text-end fw-bold" style="font-size:13px;">Total Scheme Value:</td>
                            <td class="fw-bold text-success" style="font-size:15px;">
                                ₹{{ number_format(
                                    $customerScheme->payments->where('installment_no', '<=', $customerScheme->duration_months)->sum('amount_paid')
                                    + ($customerScheme->installment_amount * $customerScheme->bonus_months),
                                    2
                                ) }}
                                <span style="font-size:10px;color:#6b7280;font-weight:400;display:block;">Paid + Bonus</span>
                            </td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>{{-- /right column --}}
</div>
</div>

{{-- ══════════════════════════════════════════════════════
     RECORD PAYMENT — OFFCANVAS
══════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="paymentCanvas" style="width:520px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
           <h5 class="offcanvas-title fw-bold mb-0">
    <span class="me-2 fw-bold text-success">₹</span>Record Payment
</h5>
            <small class="text-muted">{{ $customerScheme->enrollment_no }}</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        {{-- Info bar --}}
        <div style="background:#f8f9ff;border:1px solid #e0e7ff;border-radius:10px;padding:12px 16px;margin-bottom:14px;display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
            <div><div class="pm-lbl">Customer</div><div class="pm-val">{{ $customerScheme->customer->name }}</div></div>
            <div><div class="pm-lbl">Installment No.</div><div class="pm-val" style="color:#7c3aed;" id="modalInstallNo">#{{ $customerScheme->total_paid_count + 1 }} of {{ $customerScheme->total_months }}</div></div>
            <div><div class="pm-lbl">Std. Installment</div><div class="pm-val" style="color:#10b981;">₹{{ number_format($customerScheme->installment_amount, 2) }}</div></div>
            <div><div class="pm-lbl">Due Date</div><div class="pm-val {{ $customerScheme->is_overdue ? 'text-danger' : '' }}">{{ $customerScheme->next_due_date?->format('d M Y') ?? '—' }}</div></div>
        </div>
        {{-- Payment rules notice --}}
        @if($customerScheme->payment_mode !== 'anytime' || $customerScheme->scheme->min_installment > 0)
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:12px;color:#92400e;display:flex;align-items:flex-start;gap:8px;">
            <i class="feather-alert-circle" style="flex-shrink:0;margin-top:1px;"></i>
            <span>
                @if($customerScheme->payment_mode !== 'anytime')
                One payment per <strong>
                    @if($customerScheme->payment_mode === 'monthly') month
                    @elseif($customerScheme->payment_mode === 'weekly') week
                    @elseif($customerScheme->payment_mode === 'daily') day
                    @endif</strong>.
                @endif
                @if($customerScheme->scheme->min_installment > 0)
                Min: <strong>₹{{ number_format($customerScheme->scheme->min_installment, 2) }}</strong>.
                @endif
                @if($customerScheme->scheme->max_installment > 0)
                Max: <strong>₹{{ number_format($customerScheme->scheme->max_installment, 2) }}</strong>.
                @endif
            </span>
        </div>
        @endif
        <form id="paymentForm" novalidate>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="sm-label">Amount Paid (₹) <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="pm_amount_paid" class="sm-fc"
                               value="{{ $customerScheme->installment_amount }}"
                               min="{{ $customerScheme->scheme->min_installment ?? 1 }}"
                               step="0.01" oninput="onAmountInput()">
                    </div>
                    <div class="sm-err" id="err_pm_amount"></div>
                    @if($customerScheme->scheme->min_installment > 0)
                    <small style="color:#6b7280;font-size:11px;margin-top:3px;display:block;">
                        Min: ₹{{ number_format($customerScheme->scheme->min_installment,2) }}
                        @if($customerScheme->scheme->max_installment > 0) · Max: ₹{{ number_format($customerScheme->scheme->max_installment,2) }} @endif
                    </small>
                    @endif
                </div>
                <div class="col-6">
                    <label class="sm-label">Payment Date <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-calendar"></i></span>
                        <input type="date" id="pm_payment_date" class="sm-fc"
                               value="{{ date('Y-m-d') }}"
                               onchange="onPaymentDateChange()">
                    </div>
                    <div id="payDateWarning" style="display:none;margin-top:6px;padding:8px 10px;background:#fee2e2;border-radius:6px;font-size:12px;color:#991b1b;font-weight:600;line-height:1.4;"></div>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="sm-label">Payment Method <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-credit-card"></i></span>
                        <select id="pm_payment_method" class="sm-fc">
                            <option value="cash">💵 Cash</option>
                            <option value="upi">📱 UPI</option>
                            <option value="card">💳 Card</option>
                            <option value="bank_transfer">🏦 Bank Transfer</option>
                            <option value="cheque">📝 Cheque</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="col-6">
                    <label class="sm-label">Reference / Txn No.</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-hash"></i></span>
                        <input type="text" id="pm_reference_no" class="sm-fc" placeholder="UPI ID / Cheque no.">
                    </div>
                </div>
            </div>
            @if(in_array($customerScheme->accumulation_mode, ['cash_amount','both']))
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;margin-bottom:14px;">
                <div style="font-size:13px;font-weight:700;color:#065f46;margin-bottom:8px;">💰 {{ $customerScheme->cash_account_label ?? 'Cash / Wallet' }} Credit</div>
                <div id="cashCreditDisplay" style="font-size:28px;font-weight:800;color:#10b981;">₹{{ number_format($customerScheme->installment_amount, 2) }}</div>
                <div style="font-size:11px;color:#6b7280;">Same as amount paid</div>
            </div>
            @endif
            <div class="mb-4">
                <label class="sm-label">Notes</label>
                <textarea id="pm_notes" class="sm-fc"
                          style="border-radius:6px;resize:vertical;border:1px solid #d0d5dd;padding:8px 10px;width:100%;font-size:13px;"
                          rows="2" placeholder="Optional notes..."></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="button" class="btn btn-success flex-fill" id="payBtn" onclick="savePayment()">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="paySpinner"></span>
                    <i class="feather-check-circle me-2" id="payIcon"></i>
                    <span id="payBtnText">Record Payment</span>
                </button>
            </div>
        </form>
    </div>
</div>



{{-- ══════════════════════════════════════════════════════
     CLOSE IN FULL — OFFCANVAS
══════════════════════════════════════════════════════ --}}
@php
    $cf_instAmt            = (float) $customerScheme->installment_amount;
    $cf_totalMonths        = (int)   $customerScheme->total_months;
    $cf_durationMonths     = (int)   $customerScheme->duration_months;
    $cf_bonusMonths        = (int)   $customerScheme->bonus_months;
    $cf_paidCount          = (int)   $customerScheme->total_paid_count;
    $cf_remaining          = (int)   $customerScheme->remaining_installments;
    $cf_remaining_customer = max(0, $cf_durationMonths - $cf_paidCount);
    $cf_alreadyPaid        = (float) $customerScheme->total_paid_amount;
    $cf_customerPays       = $cf_remaining_customer * $cf_instAmt;
    $cf_bonusValue         = $cf_bonusMonths * $cf_instAmt;
    $cf_customerTotal      = $cf_durationMonths * $cf_instAmt;
    $cf_grandTotal         = $cf_customerTotal + $cf_bonusValue;
@endphp

<div class="offcanvas offcanvas-end" tabindex="-1" id="closeFullCanvas" style="width:500px;">
    <div class="offcanvas-header border-bottom py-3" style="background:#fffbeb;">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0" style="color:#92400e;"><i class="feather-zap me-2"></i>Close Scheme in Full</h5>
            <small style="color:#b45309;">Single-shot full settlement · {{ $customerScheme->enrollment_no }}</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        {{-- 4-box summary --}}
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:16px;">
            <div style="background:#f8f9ff;border:1px solid #e0e7ff;border-radius:8px;padding:10px;text-align:center;">
                <div style="font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;">Duration</div>
                <div style="font-size:18px;font-weight:800;color:#4338ca;">{{ $cf_durationMonths }}</div>
                <div style="font-size:10px;color:#6b7280;">months</div>
            </div>
            <div style="background:#fef9c3;border:1px solid #fde68a;border-radius:8px;padding:10px;text-align:center;">
                <div style="font-size:10px;color:#92400e;text-transform:uppercase;font-weight:600;">Bonus</div>
                <div style="font-size:18px;font-weight:800;color:#d97706;">{{ $cf_bonusMonths }}</div>
                <div style="font-size:10px;color:#92400e;">month(s) free</div>
            </div>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px;text-align:center;">
                <div style="font-size:10px;color:#065f46;text-transform:uppercase;font-weight:600;">Paid</div>
                <div style="font-size:18px;font-weight:800;color:#10b981;">{{ $cf_paidCount }}</div>
                <div style="font-size:10px;color:#065f46;">of {{ $cf_totalMonths }}</div>
            </div>
            <div style="background:#fee2e2;border:1px solid #fecaca;border-radius:8px;padding:10px;text-align:center;">
                <div style="font-size:10px;color:#991b1b;text-transform:uppercase;font-weight:600;">Remaining</div>
                <div style="font-size:18px;font-weight:800;color:#ef4444;">{{ $cf_remaining_customer }}</div>
                <div style="font-size:10px;color:#991b1b;">to collect</div>
            </div>
        </div>
        {{-- Scheme explainer --}}
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:12px 14px;margin-bottom:16px;">
            <div style="font-weight:700;margin-bottom:8px;font-size:13px;color:#92400e;">📋 How This Scheme Works</div>
            <table style="width:100%;border-collapse:collapse;font-size:12px;">
                <tr><td style="padding:4px 0;color:#78350f;">Customer pays ({{ $cf_durationMonths }} months × ₹{{ number_format($cf_instAmt,2) }})</td><td style="text-align:right;font-weight:700;color:#92400e;">₹{{ number_format($cf_durationMonths * $cf_instAmt, 2) }}</td></tr>
                @if($cf_bonusMonths > 0)
                <tr><td style="padding:4px 0;color:#065f46;">🎁 Store gives FREE ({{ $cf_bonusMonths }} bonus × ₹{{ number_format($cf_instAmt,2) }})</td><td style="text-align:right;font-weight:700;color:#10b981;">+ ₹{{ number_format($cf_bonusValue, 2) }}</td></tr>
                @endif
                <tr style="border-top:1px solid #fde68a;"><td style="padding:5px 0;font-weight:700;color:#92400e;font-size:13px;">Total Scheme Value</td><td style="text-align:right;font-weight:800;font-size:15px;color:#d97706;">₹{{ number_format($cf_totalMonths * $cf_instAmt, 2) }}</td></tr>
            </table>
        </div>
        {{-- Collect now --}}
        <div style="background:#f0fdf4;border:2px solid #10b981;border-radius:10px;padding:12px 14px;margin-bottom:16px;">
            <div style="font-size:12px;font-weight:700;color:#065f46;margin-bottom:4px;">💰 Collect from Customer Now</div>
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <div style="font-size:12px;color:#047857;">{{ $cf_remaining_customer }} remaining × ₹{{ number_format($cf_instAmt,2) }}</div>
                <div style="font-size:26px;font-weight:900;color:#059669;">₹{{ number_format($cf_customerPays, 2) }}</div>
            </div>
            @if($cf_bonusMonths > 0)
            <div style="margin-top:5px;font-size:11px;color:#047857;padding-top:5px;border-top:1px solid #bbf7d0;">
                🎁 Store will credit ₹{{ number_format($cf_bonusValue, 2) }} bonus — no extra charge to customer
            </div>
            @endif
        </div>
        {{-- Inputs --}}
        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="sm-label">Settlement Amount (₹) <span class="text-danger">*</span></label>
                <div class="sm-ig"><span class="sm-igt">₹</span><input type="number" id="cf_amount" class="sm-fc" value="{{ $cf_customerPays }}" min="0" step="0.01" oninput="calcCloseFullBreakdown()"></div>
                <small style="font-size:11px;color:#6b7280;margin-top:2px;display:block;">Suggested: ₹{{ number_format($cf_customerPays, 2) }}</small>
            </div>
            <div class="col-6">
                <label class="sm-label">Closure Date <span class="text-danger">*</span></label>
                <div class="sm-ig"><span class="sm-igt"><i class="feather-calendar"></i></span><input type="date" id="cf_close_date" class="sm-fc" value="{{ date('Y-m-d') }}"></div>
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="sm-label">Payment Method <span class="text-danger">*</span></label>
                <div class="sm-ig"><span class="sm-igt"><i class="feather-credit-card"></i></span>
                    <select id="cf_payment_method" class="sm-fc">
                        <option value="cash">💵 Cash</option><option value="upi">📱 UPI</option>
                        <option value="card">💳 Card</option><option value="bank_transfer">🏦 Bank Transfer</option>
                        <option value="cheque">📝 Cheque</option><option value="other">Other</option>
                    </select>
                </div>
            </div>
            <div class="col-6">
                <label class="sm-label">Reference / Txn No.</label>
                <div class="sm-ig"><span class="sm-igt"><i class="feather-hash"></i></span><input type="text" id="cf_reference_no" class="sm-fc" placeholder="UPI ID / Cheque no."></div>
            </div>
        </div>
        {{-- Breakdown table --}}
        <div style="border:1px solid #e0e7ff;border-radius:10px;overflow:hidden;margin-bottom:16px;">
            <div style="background:#4338ca;color:#fff;padding:8px 14px;font-size:12px;font-weight:700;letter-spacing:.5px;">📊 CLOSURE BREAKDOWN</div>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:#f8f9ff;border-bottom:1px solid #e0e7ff;">
                        <th style="padding:7px 12px;font-size:11px;color:#6b7280;font-weight:600;text-align:left;">Description</th>
                        <th style="padding:7px 12px;font-size:11px;color:#6b7280;font-weight:600;text-align:center;width:60px;">Months</th>
                        <th style="padding:7px 12px;font-size:11px;color:#6b7280;font-weight:600;text-align:right;width:110px;">Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @if($cf_paidCount > 0)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:8px 12px;color:#374151;"><i class="feather-check-circle text-success me-1" style="font-size:12px;"></i>Already paid installments</td>
                        <td style="padding:8px 12px;text-align:center;color:#6b7280;">{{ $cf_paidCount }}</td>
                        <td style="padding:8px 12px;text-align:right;font-weight:700;">{{ number_format($cf_alreadyPaid, 2) }}</td>
                    </tr>
                    @endif
                    <tr style="border-bottom:1px solid #f3f4f6;background:#faf5ff;">
                        <td style="padding:8px 12px;color:#374151;"><i class="feather-zap" style="font-size:12px;color:#f59e0b;"></i>&nbsp;Collecting now (single shot)</td>
                        <td style="padding:8px 12px;text-align:center;color:#6b7280;">{{ $cf_remaining_customer }}</td>
                        <td style="padding:8px 12px;text-align:right;font-weight:700;color:#7c3aed;" id="cf_bd_now">{{ number_format($cf_customerPays, 2) }}</td>
                    </tr>
                    @if($cf_bonusMonths > 0)
                    <tr style="border-bottom:1px solid #fde68a;background:#fffbeb;">
                        <td style="padding:8px 12px;color:#92400e;">🎁 &nbsp;<strong>Bonus by store</strong> (free — no charge)</td>
                        <td style="padding:8px 12px;text-align:center;font-weight:700;color:#d97706;">{{ $cf_bonusMonths }}</td>
                        <td style="padding:8px 12px;text-align:right;font-weight:700;color:#d97706;">+ {{ number_format($cf_bonusValue, 2) }}</td>
                    </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr style="background:#f3f4f6;border-top:2px solid #d1d5db;">
                        <td style="padding:8px 12px;font-weight:700;color:#374151;">Customer Total</td>
                        <td style="padding:8px 12px;text-align:center;font-weight:700;color:#374151;">{{ $cf_durationMonths }}</td>
                        <td style="padding:8px 12px;text-align:right;font-weight:700;" id="cf_bd_customer_total">{{ number_format($cf_customerTotal, 2) }}</td>
                    </tr>
                    <tr style="background:#4338ca;">
                        <td style="padding:10px 12px;font-weight:800;color:#fff;font-size:14px;">🏆 Grand Total (incl. Bonus)</td>
                        <td style="padding:10px 12px;text-align:center;font-weight:700;color:#c7d2fe;">{{ $cf_totalMonths }}</td>
                        <td style="padding:10px 12px;text-align:right;font-weight:900;color:#fff;font-size:16px;" id="cf_bd_grand_total">{{ number_format($cf_grandTotal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mb-4">
            <label class="sm-label">Notes</label>
            <textarea id="cf_notes" class="sm-fc" style="border-radius:6px;resize:vertical;border:1px solid #d0d5dd;padding:8px 10px;width:100%;font-size:13px;" rows="2" placeholder="Optional closure notes..."></textarea>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-light-brand flex-fill" data-bs-dismiss="offcanvas">Cancel</button>
            <button type="button" class="btn flex-fill fw-bold" id="cfBtn" onclick="saveCloseFull()" style="background:#f59e0b;border-color:#f59e0b;color:#fff;">
                <span class="spinner-border spinner-border-sm me-2 d-none" id="cfSpinner"></span>
                <i class="feather-zap me-2" id="cfIcon"></i>
                <span id="cfBtnText">Close Scheme in Full</span>
            </button>
        </div>
    </div>
</div>

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:99999;min-width:320px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast.toast-warning{background:#fef3c7;border-left:4px solid #f59e0b;color:#92400e;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.info-card{background:#fff;border-radius:12px;border:1px solid #e5e7eb;overflow:hidden;}
.info-card-header{padding:12px 16px;background:#f9fafb;border-bottom:1px solid #e5e7eb;font-size:13px;font-weight:700;color:#374151;display:flex;align-items:center;}
.detail-row{display:flex;align-items:center;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f3f4f6;}
.detail-row:last-child{border-bottom:none;}
.detail-lbl{font-size:12px;color:#6b7280;flex-shrink:0;}
.detail-val{font-size:13px;font-weight:600;text-align:right;}
.sum-box{border-radius:10px;padding:12px 14px;border:1px solid #e5e7eb;}
.sum-lbl{font-size:11px;color:#6b7280;font-weight:600;margin-bottom:4px;}
.sum-val{font-size:18px;font-weight:800;line-height:1;}
.sum-sub{font-size:10px;color:#9ca3af;margin-top:3px;}
.pm-lbl{font-size:10px;color:#6b7280;text-transform:uppercase;font-weight:600;margin-bottom:2px;}
.pm-val{font-size:13px;font-weight:700;color:#1e1b4b;}
.sm-label{display:block;font-size:13px;font-weight:600;margin-bottom:5px;color:#344054;}
.sm-err{font-size:12px;color:#ef4444;margin-top:3px;display:none;}
.sm-err.show{display:block;}
.sm-ig{display:flex;align-items:stretch;border:1px solid #d0d5dd;border-radius:6px;overflow:hidden;background:#fff;}
.sm-ig:focus-within{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.12);}
.sm-igt{display:flex;align-items:center;justify-content:center;padding:0 10px;background:#f9fafb;border-right:1px solid #d0d5dd;color:#667085;font-size:13px;flex-shrink:0;}
.sm-fc{flex:1;min-width:0;border:none!important;outline:none!important;box-shadow:none!important;padding:8px 10px;font-size:13px;background:#fff;appearance:auto;}
.sm-fc::placeholder{color:#98a2b3;}
.offcanvas-end{box-shadow:-8px 0 32px rgba(0,0,0,.12);}
@media(max-width:900px){.main-content>div:first-child{grid-template-columns:1fr!important;}}
</style>
@endpush

@push('scripts')
<script>
const CSRF         = document.querySelector('meta[name="csrf-token"]').content;
const BASE_URL     = '/customer-schemes';
const ENROLL_ID    = {{ $customerScheme->id }};
const RECEIPT_URL  = '{{ route("customer_schemes.receipt", $customerScheme) }}';
const ACC_MODE     = '{{ $customerScheme->accumulation_mode }}';
const PAYMENT_MODE = '{{ $customerScheme->payment_mode }}';
const MIN_AMOUNT   = {{ (float)($customerScheme->scheme->min_installment ?? 0) }};
const MAX_AMOUNT   = {{ (float)($customerScheme->scheme->max_installment ?? 0) }};
const LAST_PAY_DATE = '{{ optional($customerScheme->payments->first())?->payment_date?->format('Y-m-d') ?? '' }}';

const CF_ALREADY_PAID      = {{ $cf_alreadyPaid }};
const CF_INST_AMT          = {{ $cf_instAmt }};
const CF_BONUS_VALUE       = {{ $cf_bonusValue }};
const CF_REMAINING_CUST    = {{ $cf_remaining_customer }};
const CF_DURATION          = {{ $cf_durationMonths }};
const CF_CUSTOMER_TOTAL    = {{ $cf_customerTotal }};
const CF_GRAND_TOTAL_FIXED = {{ $cf_grandTotal }};

let toastTimer   = null;
let paymentCount = {{ $customerScheme->payments->count() }};

/* ── Toast ── */
function showToast(msg, type='success'){
    const el=document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent=msg;
    document.getElementById('toastIcon').textContent=type==='success'?'✅':type==='warning'?'⚠️':'❌';
    el.className='ajax-toast toast-'+type; el.classList.add('show');
    clearTimeout(toastTimer); toastTimer=setTimeout(()=>el.classList.remove('show'),5000);
}
function hideToast(){ document.getElementById('ajaxToast').classList.remove('show'); }

/* ── Frequency check ── */
function checkFrequencyBlock(lastDateStr, payDateStr){
    if(!lastDateStr||!payDateStr||PAYMENT_MODE==='anytime') return null;
    const [lY,lM,lD]=lastDateStr.split('-').map(Number);
    const [pY,pM,pD]=payDateStr.split('-').map(Number);
    switch(PAYMENT_MODE){
        case 'monthly':
            if(lY===pY&&lM===pM){const mn=new Date(pY,pM-1,1).toLocaleString('en-IN',{month:'long',year:'numeric'});return `⚠️ Payment already recorded for ${mn}. One payment per month allowed.`;}break;
        case 'weekly':{const isoWeek=(y,m,d)=>{const dt=new Date(Date.UTC(y,m-1,d));dt.setUTCDate(dt.getUTCDate()+4-(dt.getUTCDay()||7));const ys=new Date(Date.UTC(dt.getUTCFullYear(),0,1));return[dt.getUTCFullYear(),Math.ceil((((dt-ys)/86400000)+1)/7)];};const[lWY,lW]=isoWeek(lY,lM,lD);const[pWY,pW]=isoWeek(pY,pM,pD);if(lWY===pWY&&lW===pW)return `⚠️ Payment already recorded this week. One payment per week allowed.`;break;}
        case 'daily':if(lastDateStr===payDateStr)return `⚠️ Payment already recorded on ${payDateStr}. One payment per day allowed.`;break;
    }
    return null;
}

/* ── Open Payment Offcanvas ── */
function openPaymentModal(){
    const today='{{ date("Y-m-d") }}';
    const blocked=checkFrequencyBlock(LAST_PAY_DATE,today);
    if(blocked){showToast(blocked,'error');return;}
    document.getElementById('pm_amount_paid').value='{{ $customerScheme->installment_amount }}';
    document.getElementById('pm_payment_date').value=today;
    document.getElementById('pm_payment_method').value='cash';
    document.getElementById('pm_reference_no').value='';
    document.getElementById('pm_notes').value='';
    document.getElementById('err_pm_amount').classList.remove('show');
    document.getElementById('payDateWarning').style.display='none';
    new bootstrap.Offcanvas(document.getElementById('paymentCanvas')).show();
}
function onPaymentDateChange(){
    const selDate=document.getElementById('pm_payment_date').value;
    const warn=document.getElementById('payDateWarning');
    const blocked=checkFrequencyBlock(LAST_PAY_DATE,selDate);
    if(blocked){warn.textContent=blocked;warn.style.display='';}else{warn.style.display='none';}
}
function onAmountInput(){
    const amount=parseFloat(document.getElementById('pm_amount_paid').value)||0;
    const errEl=document.getElementById('err_pm_amount');
    if(MIN_AMOUNT>0&&amount>0&&amount<MIN_AMOUNT){errEl.textContent=`Minimum ₹${MIN_AMOUNT.toLocaleString('en-IN',{minimumFractionDigits:2})}`;errEl.classList.add('show');}
    else if(MAX_AMOUNT>0&&amount>MAX_AMOUNT){errEl.textContent=`Maximum ₹${MAX_AMOUNT.toLocaleString('en-IN',{minimumFractionDigits:2})}`;errEl.classList.add('show');}
    else{errEl.textContent='';errEl.classList.remove('show');}
    const cashEl=document.getElementById('cashCreditDisplay');
    if(cashEl) cashEl.textContent='₹'+amount.toLocaleString('en-IN',{minimumFractionDigits:2});
}

/* ── Save Payment ── */
function savePayment(){
    const amount=parseFloat(document.getElementById('pm_amount_paid').value)||0;
    const selDate=document.getElementById('pm_payment_date').value;
    if(MIN_AMOUNT>0&&amount<MIN_AMOUNT){showToast(`❌ Minimum ₹${MIN_AMOUNT.toLocaleString('en-IN',{minimumFractionDigits:2})}`,'error');return;}
    if(MAX_AMOUNT>0&&amount>MAX_AMOUNT){showToast(`❌ Maximum ₹${MAX_AMOUNT.toLocaleString('en-IN',{minimumFractionDigits:2})}`,'error');return;}
    const blocked=checkFrequencyBlock(LAST_PAY_DATE,selDate);
    if(blocked){showToast(blocked,'error');return;}
    const btn=document.getElementById('payBtn'),sp=document.getElementById('paySpinner'),ic=document.getElementById('payIcon'),bt=document.getElementById('payBtnText');
    btn.disabled=true;sp.classList.remove('d-none');ic.classList.add('d-none');bt.textContent='Recording...';
    fetch(`${BASE_URL}/${ENROLL_ID}/payment`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({amount_paid:amount,payment_date:selDate,payment_method:document.getElementById('pm_payment_method').value,reference_no:document.getElementById('pm_reference_no').value,notes:document.getElementById('pm_notes').value,_token:CSRF})})
    .then(r=>r.json().then(d=>({s:r.status,d}))).then(({s,d})=>{
        btn.disabled=false;sp.classList.add('d-none');ic.classList.remove('d-none');bt.textContent='Record Payment';
        if(d.status==='success'){
            showToast(d.message,'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('paymentCanvas'))?.hide();
            appendPaymentRow(d.payment);
            updateProgress(d.enrollment);
            if(d.new_status==='completed') setTimeout(()=>location.reload(),1500);
        } else { showToast(d.message||'Error!','error'); }
    }).catch(()=>{btn.disabled=false;sp.classList.add('d-none');ic.classList.remove('d-none');bt.textContent='Record Payment';showToast('Network error.','error');});
}

/* ── Append new payment row ── */
function appendPaymentRow(p){
    const tbody=document.getElementById('paymentHistoryBody');
    const nd=document.getElementById('noPayRow'); if(nd)nd.remove();
    const lateHtml=p.is_late?`<span class="badge bg-soft-warning text-warning ms-1">${p.late_days}d late</span>`:'';
    const isBonus=p.installment_no>CF_DURATION;
    const typeBadge=isBonus?`<span class="badge bg-soft-warning text-warning">🎁 Bonus</span>`:`<span class="badge bg-soft-primary text-primary">Regular</span>`;
    const printUrl=`${RECEIPT_URL}?pay_id=${p.id}`;
    tbody.insertAdjacentHTML('afterbegin',`
        <tr id="pay-row-${p.id}" ${isBonus?'style="background:#fffbeb;"':''}>
            <td class="text-muted fs-12">${p.installment_no}</td>
            <td><span class="fw-semibold text-primary">${p.receipt_no}</span></td>
            <td>${p.payment_date}${lateHtml}</td>
            <td class="fw-bold">₹${parseFloat(p.amount_paid).toLocaleString('en-IN',{minimumFractionDigits:2})}</td>
            <td><span class="badge bg-soft-secondary text-secondary">${p.payment_method}</span></td>
            <td>${typeBadge}</td>
            <td><span class="badge bg-soft-success text-success">Paid</span></td>
            <td style="text-align:center;">
                <a href="${printUrl}" target="_blank" class="avatar-text avatar-md text-primary" title="Print receipt">
                    <i class="feather feather-printer"></i>
                </a>
            </td>
        </tr>`);
    paymentCount++;
    const badge=document.getElementById('paymentCountBadge');
    if(badge) badge.textContent=paymentCount+' payments';
}

/* ── Update progress ── */
function updateProgress(e){
    const set=(id,val)=>{const el=document.getElementById(id);if(el)el.textContent=val;};
    const bar=document.getElementById('progressBar');
    if(bar) bar.style.width=e.progress_percent+'%';
    set('totalPaidAmount','₹'+parseFloat(e.total_paid_amount).toLocaleString('en-IN',{minimumFractionDigits:2}));
    set('totalPaidCount',e.total_paid_count+' payments');
    set('cashAccumulated','₹'+parseFloat(e.cash_accumulated||0).toLocaleString('en-IN',{minimumFractionDigits:2}));
    set('nextDueDisplay',e.next_due_date||'—');
    set('nextDueSub',e.status==='active'?'Installment #'+(e.total_paid_count+1):e.status_label);
    set('remainingLabel',e.remaining_installments+' remaining');
    set('modalInstallNo','#'+(e.total_paid_count+1)+' of '+e.total_months);
}

/* ── Close Early ── */
function openCloseEarlyModal(){
    document.getElementById('ce_closure_reason').value='';
    document.getElementById('ce_penalty').value='0';
    new bootstrap.Modal(document.getElementById('closeEarlyModal')).show();
}
function saveCloseEarly(){
    const payload={closure_reason:document.getElementById('ce_closure_reason').value,penalty_amount:document.getElementById('ce_penalty').value,_token:CSRF};
    if(!payload.closure_reason.trim()){showToast('Please enter closure reason.','error');return;}
    fetch(`${BASE_URL}/${ENROLL_ID}/close-early`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify(payload)})
    .then(r=>r.json()).then(d=>{
        if(d.status==='success'){showToast(d.message,'success');bootstrap.Modal.getInstance(document.getElementById('closeEarlyModal'))?.hide();setTimeout(()=>location.reload(),1200);}
        else showToast(d.message,'error');
    });
}

/* ── Close in Full ── */
function openCloseFullCanvas(){
    document.getElementById('cf_amount').value=(CF_REMAINING_CUST*CF_INST_AMT).toFixed(2);
    document.getElementById('cf_close_date').value='{{ date("Y-m-d") }}';
    document.getElementById('cf_payment_method').value='cash';
    document.getElementById('cf_reference_no').value='';
    document.getElementById('cf_notes').value='';
    calcCloseFullBreakdown();
    new bootstrap.Offcanvas(document.getElementById('closeFullCanvas')).show();
}
function calcCloseFullBreakdown(){
    const amount=parseFloat(document.getElementById('cf_amount').value)||0;
    const fmt=v=>v.toLocaleString('en-IN',{minimumFractionDigits:2});
    const nowEl=document.getElementById('cf_bd_now');
    const custEl=document.getElementById('cf_bd_customer_total');
    const grandEl=document.getElementById('cf_bd_grand_total');
    if(nowEl)   nowEl.textContent  =fmt(amount);
    if(custEl)  custEl.textContent =fmt(CF_CUSTOMER_TOTAL);
    if(grandEl) grandEl.textContent=fmt(CF_GRAND_TOTAL_FIXED);
}
function saveCloseFull(){
    const amount=parseFloat(document.getElementById('cf_amount').value)||0;
    if(amount<=0){showToast('Please enter the settlement amount.','error');return;}
    const btn=document.getElementById('cfBtn'),sp=document.getElementById('cfSpinner'),ic=document.getElementById('cfIcon'),bt=document.getElementById('cfBtnText');
    btn.disabled=true;sp.classList.remove('d-none');ic.classList.add('d-none');bt.textContent='Processing...';
    fetch(`${BASE_URL}/${ENROLL_ID}/close-full`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify({settlement_amount:amount,close_date:document.getElementById('cf_close_date').value,payment_method:document.getElementById('cf_payment_method').value,reference_no:document.getElementById('cf_reference_no').value,closure_notes:document.getElementById('cf_notes').value,_token:CSRF})})
    .then(r=>r.json()).then(d=>{
        btn.disabled=false;sp.classList.add('d-none');ic.classList.remove('d-none');bt.textContent='Close Scheme in Full';
        if(d.status==='success'){showToast(d.message,'success');bootstrap.Offcanvas.getInstance(document.getElementById('closeFullCanvas'))?.hide();setTimeout(()=>location.reload(),1500);}
        else{showToast(d.message||'Error!','error');}
    }).catch(()=>{btn.disabled=false;sp.classList.add('d-none');ic.classList.remove('d-none');bt.textContent='Close Scheme in Full';showToast('Network error.','error');});
}
</script>
@endpush

@endsection
{{-- ══════════════════════════════════════════════════════
     CLOSE EARLY MODAL
══════════════════════════════════════════════════════ --}}
<div class="modal fade" id="closeEarlyModal" tabindex="-1">
    <div class="modal-dialog" style="max-width:480px;">
        <div class="modal-content" style="border-radius:12px;">
            <div class="modal-header" style="padding:1rem 1.5rem;">
                <h5 class="modal-title fw-bold text-danger"><i class="feather-x-circle me-2"></i>Close Enrollment Early</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div style="padding:1.25rem 1.5rem;">
                <div style="margin-bottom:12px;">
                    <label class="sm-label">Closure Reason <span class="text-danger">*</span></label>
                    <textarea id="ce_closure_reason" class="sm-fc" style="border-radius:6px;resize:vertical;" rows="3" placeholder="Reason for early closure..."></textarea>
                </div>
                <div>
                    <label class="sm-label">Penalty Amount (₹)</label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="ce_penalty" class="sm-fc" value="0" min="0" step="0.01">
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="padding:1rem 1.5rem;">
                <button type="button" class="btn btn-light-brand" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="saveCloseEarly()">
                    <i class="feather-x-circle me-2"></i>Confirm Close
                </button>
            </div>
        </div>
    </div>
</div>