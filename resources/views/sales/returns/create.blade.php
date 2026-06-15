{{-- resources/views/sales/returns/create.blade.php --}}
@extends('layouts.app')
@section('title', 'Sales Return & Exchange — ' . $sale->invoice_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Sales Return & Exchange</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Sales</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_no }}</a></li>
            <li class="breadcrumb-item">Return & Exchange</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <a href="{{ route('sales.show', $sale) }}" class="btn btn-light-brand">
            <i class="feather-arrow-left me-2"></i> Back to Sale
        </a>
    </div>
</div>

<div class="main-content">
<form id="returnForm" novalidate>
@csrf

{{-- ══ TOP: Original Sale Info + Return Details ══ --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header py-3">
                <h6 class="fw-bold mb-0"><i class="feather-file-text me-2 text-primary"></i>Original Sale — {{ $sale->invoice_no }}</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="rounded p-3 text-center" style="background:#eff6ff;border:1px solid #bfdbfe;">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Invoice</div>
                            <div class="fw-bold text-primary fs-14">{{ $sale->invoice_no }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="rounded p-3 text-center" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Customer</div>
                            <div class="fw-bold fs-13">{{ $sale->customer->name ?? 'Walk-in' }}</div>
                            @if($sale->customer?->phone)<div class="fs-11 text-muted">{{ $sale->customer->phone }}</div>@endif
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="rounded p-3 text-center" style="background:#fefce8;border:1px solid #fef08a;">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Sale Date</div>
                            <div class="fw-bold fs-13">{{ $sale->sale_date->format('d M Y') }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="rounded p-3 text-center" style="background:#fdf4ff;border:1px solid #e9d5ff;">
                            <div class="fs-11 text-muted fw-semibold text-uppercase mb-1">Sale Total</div>
                            <div class="fw-bold text-success fs-15">₹{{ number_format($sale->total_amount, 2) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header py-3">
                <h6 class="fw-bold mb-0"><i class="feather-settings me-2 text-secondary"></i>Return Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label fw-semibold fs-12">Return Date <span class="text-danger">*</span></label>
                        <input type="date" id="return_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold fs-12">Restocking Fee (₹)</label>
                        <input type="number" id="restocking_fee" class="form-control" placeholder="0.00" step="0.01" min="0" oninput="recalcSummary()">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-12">Reason for Return</label>
                        <input type="text" id="reason" class="form-control" placeholder="e.g. Size issue, customer preference...">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold fs-12">Notes</label>
                        <textarea id="notes" class="form-control" rows="1" placeholder="Any additional notes..."></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ══ TWO-COLUMN: Step 1 (Return) | Step 2 (New Purchase) ══ --}}
<div class="row g-4 mb-4">

    {{-- STEP 1 --}}
    <div class="col-lg-6">
        <div class="card h-100" style="border:2px solid #fca5a5;">
            <div class="card-header py-3 d-flex align-items-center justify-content-between"
                 style="background:linear-gradient(135deg,#fff1f2,#ffe4e6);border-bottom:2px solid #fca5a5;">
                <h6 class="fw-bold mb-0" style="color:#991b1b;">
                    <i class="feather-rotate-ccw me-2"></i>Step 1 — Items to Return
                    <span class="badge ms-2" id="returnCountBadge"
                          style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;font-size:10px;">0 selected</span>
                </h6>
                <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;font-size:12px;color:#991b1b;font-weight:600;">
                    <input type="checkbox" id="selectAll" onchange="toggleAll(this)"> Select All
                </label>
            </div>
            <div class="card-body p-0">
                <div style="max-height:420px;overflow-y:auto;">
                    <table class="table table-bordered mb-0" style="font-size:12px;">
                        <thead style="background:#fff1f2;position:sticky;top:0;z-index:1;">
                            <tr style="color:#991b1b;">
                                <th style="width:36px" class="text-center">✓</th>
                                <th>Tag / Product</th>
                                <th>Weight</th>
                                <th>Value</th>
                                <th class="text-center" style="width:60px">Restock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returnableItems as $item)
                            @php
                                $base      = $item->unit_price + $item->making_charge;
                                $afterDisc = max(0, $base - $item->discount);
                                $tax       = $afterDisc * ($item->cgst_rate + $item->sgst_rate) / 100;
                                $lineTotal = round($afterDisc + $tax, 2);

                                // Proportional OJ exchange deduction
                                $proportion        = ($saleGrossTotal > 0) ? ($lineTotal / $saleGrossTotal) : 1;
                                $itemExchangeShare = round($oldJewelleryExchange * $proportion, 2);
                                $effectivePaid     = max(0, round($lineTotal - $itemExchangeShare, 2));
                            @endphp
                            <tr id="ret_row_{{ $item->id }}">
                                <td class="text-center">
                                    <input type="checkbox" class="item-chk"
                                           data-id="{{ $item->id }}"
                                           data-total="{{ $effectivePaid }}"
                                           data-gross="{{ $lineTotal }}"
                                           onchange="onReturnCheckChange()">
                                </td>
                                <td>
                                    <div>
                                        <span style="background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:5px;padding:1px 7px;font-size:10px;font-weight:700;font-family:monospace;">{{ $item->tag_no }}</span>
                                    </div>
                                    <div class="fw-semibold mt-1" style="font-size:12px;">{{ $item->productMaster?->product_name ?? $item->product_name }}</div>
                                    <div style="font-size:10px;color:#94a3b8;">{{ $item->metal_type }} · {{ $item->purity }}</div>
                                </td>
                                <td>
                                    <div>{{ number_format($item->gross_weight, 3) }}g</div>
                                    <div style="font-size:10px;color:#94a3b8;">Net:{{ number_format($item->net_weight, 3) }}g</div>
                                </td>
                                <td>
                                    <div class="fw-bold" style="color:#dc2626;">₹{{ number_format($effectivePaid, 2) }}</div>
                                    @if($itemExchangeShare > 0)
                                    <div style="font-size:10px;color:#94a3b8;text-decoration:line-through;">₹{{ number_format($lineTotal, 2) }}</div>
                                    <div style="font-size:10px;color:#d97706;">−₹{{ number_format($itemExchangeShare, 2) }} OJ</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-flex justify-content-center mb-0">
                                        <input class="form-check-input restock-chk" type="checkbox" data-id="{{ $item->id }}" checked>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">All items have already been returned.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer py-3" style="background:linear-gradient(135deg,#fff1f2,#ffe4e6);border-top:2px solid #fca5a5;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-11 fw-semibold" style="color:#991b1b;">Return Credit (after restocking fee)</div>
                        <div class="fs-10 text-muted" id="ret_detail_text">0 items · ₹0.00</div>
                    </div>
                    <div class="fw-bold fs-22" style="color:#dc2626;" id="ret_net_credit">₹0.00</div>
                </div>
            </div>
        </div>
    </div>

    {{-- STEP 2 --}}
    <div class="col-lg-6">
        <div class="card h-100" style="border:2px solid #a5b4fc;">
            <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
                 style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-bottom:2px solid #a5b4fc;">
                <h6 class="fw-bold mb-0" style="color:#3730a3;">
                    <i class="feather-shopping-bag me-2"></i>Step 2 — New Items to Purchase
                    <span class="badge ms-2" id="newItemCountBadge"
                          style="background:#e0e7ff;color:#3730a3;border:1px solid #a5b4fc;font-size:10px;">0 items</span>
                </h6>
                <div style="font-size:10px;color:#6366f1;font-weight:600;">Return credit auto-deducted ↓</div>
            </div>

            {{-- Daily rates strip --}}
            <div class="px-3 py-2 d-flex flex-wrap gap-1" style="background:#f5f3ff;border-bottom:1px solid #ddd6fe;">
                @forelse($dailyRatesJson as $rate)
                <span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;border-radius:4px;padding:2px 8px;font-size:10px;font-weight:700;">
                    {{ strtoupper($rate['metal']) }} ₹{{ number_format($rate['rate'],0) }}/{{ $rate['rate_per'] }}
                </span>
                @empty
                <span style="font-size:11px;color:#dc2626;">⚠ No daily rates set</span>
                @endforelse
            </div>

            {{-- Search bar --}}
            <div class="px-3 pt-3 pb-0">
                <div style="position:relative;">
                    <div class="input-group">
                        <div class="input-group-text border-0" style="background:#6366f1;color:white;"><i class="feather-search"></i></div>
                        <input type="text" id="newItemSearch" class="form-control" style="border-color:#6366f1;font-size:13px;"
                               placeholder="Scan tag no / search product name or HUID..."
                               autocomplete="off" oninput="debounceNewSearch(this.value)" onkeydown="handleNewSearchKey(event)">
                        <button type="button" class="btn btn-light border" onclick="clearNewSearch()"><i class="feather-x"></i></button>
                    </div>
                    <div id="newSearchDropdown" class="search-dropdown d-none"></div>
                </div>
            </div>

            {{-- Cart table --}}
            <div class="card-body p-0" style="flex:1;overflow-x:auto;">
                <table class="table table-bordered mb-0" style="font-size:11px;min-width:900px;" id="newCartTable">
                    <thead style="background:#eef2ff;position:sticky;top:0;z-index:1;">
                        <tr style="color:#3730a3;">
                            <th style="width:28px" class="text-center">#</th>
                            <th style="min-width:100px">Tag / Product</th>
                            <th style="min-width:90px">Metal / Purity</th>
                            <th style="min-width:90px">Weight<div style="font-size:9px;font-weight:400;color:#6366f1">gross / net</div></th>
                            <th style="min-width:110px">Wastage<div style="font-size:9px;font-weight:400;color:#6366f1">% · grams ✏️</div></th>
                            <th style="min-width:110px">Rate<div style="font-size:9px;font-weight:400;color:#6366f1">metal value</div></th>
                            <th style="min-width:100px">Price (₹)<div style="font-size:9px;font-weight:400;color:#6366f1">rate × net wt</div></th>
                            <th style="min-width:95px">Making (₹)</th>
                            <th style="min-width:80px">Disc (₹)</th>
                            <th style="min-width:68px">CGST%</th>
                            <th style="min-width:68px">SGST%</th>
                            <th style="min-width:100px">Line Total</th>
                            <th style="width:28px"></th>
                        </tr>
                    </thead>
                    <tbody id="newCartRows">
                        <tr id="newEmptyRow">
                            <td colspan="13" class="text-center py-4" style="color:#a5b4fc;background:#f5f3ff;">
                                <i class="feather-shopping-bag d-block mb-1" style="font-size:26px;opacity:.3;color:#6366f1;"></i>
                                <span style="font-size:12px;">Scan or search items to add</span>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr style="background:#eef2ff;font-weight:700;font-size:11px;color:#3730a3;">
                            <td colspan="3" class="text-end pe-2">TOTALS →</td>
                            <td id="nfoot_weight">0.000 g</td>
                            <td id="nfoot_wastage">—</td>
                            <td>—</td>
                            <td id="nfoot_price">₹0</td>
                            <td id="nfoot_making">₹0</td>
                            <td id="nfoot_disc" style="color:#dc2626;">₹0</td>
                            <td colspan="2">—</td>
                            <td id="nfoot_total" style="color:#4f46e5;">₹0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Footer: Final amount + Balance --}}
            <div class="card-footer py-3" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff);border-top:2px solid #a5b4fc;">

                {{-- Row 1: raw totals --}}
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fs-12 fw-semibold" style="color:#3730a3;">New Sale Total (before credit)</span>
                    <span class="fw-bold fs-15" style="color:#4f46e5;" id="new_sale_raw_total">₹0.00</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fs-12 fw-semibold" style="color:#3730a3;">
                        − Return Credit <span style="font-size:10px;opacity:.7;" id="credit_deduct_hint">(₹0.00)</span>
                    </span>
                    <span class="fw-bold fs-15" style="color:#dc2626;" id="new_sale_credit_deduct">− ₹0.00</span>
                </div>

                {{-- Row 2: bill discount + customer pays --}}
                <div class="d-flex align-items-center gap-2 mt-2 pt-2" style="border-top:1px solid rgba(99,102,241,0.2);">
                    <span class="fs-11 fw-semibold" style="color:#3730a3;white-space:nowrap;">Bill Disc (₹)</span>
                    <input type="number" id="new_bill_disc" class="form-control form-control-sm"
                           style="max-width:100px;font-size:12px;border-color:#a5b4fc;"
                           placeholder="0.00" step="0.01" min="0" oninput="recalcSummary()">
                    <div class="ms-auto text-end">
                        <div class="fs-10 fw-semibold" style="color:#3730a3;" id="customer_pays_label">Customer Pays</div>
                        <div class="fw-bold fs-18" id="new_sale_balance" style="color:#059669;">₹0.00</div>
                    </div>
                </div>

                {{-- ══ FINAL AMOUNT OVERRIDE (back-calc GST from customer-pays amount) ══ --}}
                <div class="mt-2 pt-2" style="border-top:1px solid rgba(99,102,241,0.2);">
                    <div class="fs-11 fw-semibold mb-1" style="color:#3730a3;">
                        Final New Sale Amount
                        <span style="font-size:10px;font-weight:400;opacity:.7;">(what customer pays — GST back-calculated)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="input-group input-group-sm flex-grow-1">
                            <span class="input-group-text" style="background:#eef2ff;border-color:#a5b4fc;color:#4f46e5;font-weight:700;">₹</span>
                            <input type="number" id="new_final_amount" class="form-control"
                                   style="border-color:#a5b4fc;font-size:13px;font-weight:700;"
                                   placeholder="Auto" step="1" min="0"
                                   oninput="onNewFinalAmountInput()">
                            <button type="button" class="btn btn-sm"
                                    style="background:#eef2ff;border:1px solid #a5b4fc;color:#4f46e5;font-weight:600;font-size:11px;"
                                    onclick="resetNewFinalAmount()">↺ Reset</button>
                        </div>
                    </div>

                    {{-- GST breakdown preview (shown when final amount is entered) --}}
                    <div id="final_gst_preview" class="d-none mt-2 rounded px-3 py-2"
                         style="background:#f0f9ff;border:1px solid #bae6fd;font-size:11px;">
                        <div class="d-flex justify-content-between mb-1">
                            <span style="color:#0369a1;">Sub Total (Excl. GST)</span>
                            <span class="fw-bold" id="prev_subtotal" style="color:#0369a1;">—</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span style="color:#6b7280;">CGST @ <span id="prev_cgst_rate">1.500</span>%</span>
                            <span id="prev_cgst_amt" style="color:#6b7280;">—</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span style="color:#6b7280;">SGST @ <span id="prev_sgst_rate">1.500</span>%</span>
                            <span id="prev_sgst_amt" style="color:#6b7280;">—</span>
                        </div>
                        <div class="d-flex justify-content-between" style="border-top:1px solid #bae6fd;padding-top:4px;margin-top:4px;">
                            <span class="fw-bold" style="color:#0c4a6e;">Total Incl. GST</span>
                            <span class="fw-bold" id="prev_total_incl" style="color:#0c4a6e;">—</span>
                        </div>
                    </div>

                    <div id="new_final_diff" class="d-none mt-1 rounded px-2 py-1 text-center"
                         style="background:rgba(251,191,36,0.2);border:1px solid rgba(251,191,36,0.4);font-size:11px;color:#b45309;">
                        ⚡ Adjusted: <span id="new_final_diff_text"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>{{-- ══ END TWO-COLUMN ROW ══ --}}

{{-- ══ SETTLEMENT SUMMARY + PAYMENT + SUBMIT (full width) ══ --}}
<div class="card mb-4" style="background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);border:none;">
    <div class="card-body py-4 text-white">
        <div class="row g-4 align-items-center">

            {{-- Settlement equation --}}
            <div class="col-lg-5">
                <div class="fs-11 opacity-50 text-uppercase fw-semibold mb-3">Settlement Summary</div>

                {{-- ── MAIN EQUATION ROW ── --}}
                <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
                    <div class="text-center">
                        <div class="fs-10 opacity-50 mb-1">New Sale Total</div>
                        <div class="fw-bold fs-18" style="color:#a5b4fc;" id="eq_new_sale">₹0.00</div>
                    </div>
                    <div class="fs-20 opacity-30">−</div>
                    <div class="text-center">
                        <div class="fs-10 opacity-50 mb-1">Return Credit</div>
                        <div class="fw-bold fs-18" style="color:#fca5a5;" id="eq_credit">₹0.00</div>
                    </div>
                    <div class="fs-20 opacity-30">=</div>
                    <div class="text-center">
                        <div class="fs-10 opacity-50 mb-1" id="eq_balance_label">Balance</div>
                        <div class="fw-bold fs-24" id="eq_balance">₹0.00</div>
                    </div>
                </div>

                {{-- ── GST BREAKDOWN (shown for exchange when final override active) ── --}}
                <div id="eq_gst_breakdown" class="rounded px-3 py-2 mb-2 d-none"
                     style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);font-size:11px;">
                    <div class="fs-10 opacity-50 mb-2 fw-semibold text-uppercase">New Sale GST Breakdown</div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="opacity-70">Sub Total (Excl. GST)</span>
                        <span class="fw-semibold" id="eq_subtotal">—</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="opacity-60">CGST @ <span id="eq_cgst_rate">1.500</span>%</span>
                        <span class="opacity-70" id="eq_cgst_amt">—</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="opacity-60">SGST @ <span id="eq_sgst_rate">1.500</span>%</span>
                        <span class="opacity-70" id="eq_sgst_amt">—</span>
                    </div>
                    <div class="d-flex justify-content-between" style="border-top:1px solid rgba(255,255,255,0.15);padding-top:4px;margin-top:4px;">
                        <span class="fw-semibold">Total Incl. GST</span>
                        <span class="fw-bold" style="color:#a5b4fc;" id="eq_total_incl">—</span>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="opacity-60">− Return Credit</span>
                        <span class="opacity-70" id="eq_credit_line">—</span>
                    </div>
                    <div class="d-flex justify-content-between mt-1" style="border-top:1px solid rgba(255,255,255,0.15);padding-top:4px;">
                        <span class="fw-bold" style="color:#34d399;">Customer Pays</span>
                        <span class="fw-bold fs-14" style="color:#34d399;" id="eq_customer_pays_final">—</span>
                    </div>
                </div>

                {{-- Refund info bar --}}
                <div id="refund_info_bar" class="rounded px-3 py-2 d-none mb-2"
                     style="background:rgba(252,165,165,0.15);border:1.5px solid rgba(252,165,165,0.5);">
                    <div class="fs-11 fw-semibold" style="color:#fca5a5;">💵 Refund to customer</div>
                    <div class="fw-bold fs-20" id="refund_amount_display" style="color:#fca5a5;">₹0.00</div>
                    <div class="fs-10 opacity-60 mt-1">Select refund method on the right →</div>
                </div>

                <div id="settlement_badge" class="rounded px-3 py-2 d-inline-flex align-items-center gap-2"
                     style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);">
                    <span id="settlement_icon">⏳</span>
                    <span class="fs-12 fw-semibold" id="settlement_text">Select items to begin</span>
                </div>
            </div>

            {{-- Payment settings --}}
            <div class="col-lg-4">
                <div class="rounded p-3" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);">
                    <div class="fs-11 opacity-50 text-uppercase fw-semibold mb-3">Payment Collection</div>

                    <div id="new_purchase_payment_block">
                        <label class="fs-11 opacity-70 mb-1 d-block">New Purchase Payment Method</label>
                        <div class="d-flex flex-wrap gap-2 mb-2" id="payMethodPills">
                            <button type="button" class="pay-pill active" data-method="cash" onclick="selectPayMethod('cash')">💵 Cash</button>
                            <button type="button" class="pay-pill" data-method="card" onclick="selectPayMethod('card')">💳 Card</button>
                            <button type="button" class="pay-pill" data-method="gpay" onclick="selectPayMethod('gpay')">📱 GPay</button>
                        </div>
                        <input type="hidden" id="new_payment_type" value="cash">
                    </div>

                    <div id="paid_amount_block" class="mt-2">
                        <label class="fs-11 opacity-70 mb-1 d-block">Amount Collected from Customer (₹)</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.25);color:#a5b4fc;font-weight:700;">₹</span>
                            <input type="number" id="new_paid_amount" class="form-control fw-bold text-white"
                                   style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);font-size:18px;height:46px;"
                                   placeholder="0.00" step="0.01" min="0"
                                   oninput="document.getElementById('new_paid_amount').dataset.manual='1'; calcChange();">
                        </div>
                    </div>

                    <div class="mt-2 d-flex justify-content-between align-items-center rounded px-2 py-1"
                         style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);">
                        <span class="fs-11 opacity-70" id="change_label">Change Return</span>
                        <span class="fw-bold fs-14" id="change_display" style="color:#34d399;">₹0.00</span>
                    </div>

                    {{-- Refund method --}}
                    <div id="refund_method_block" class="mt-3 d-none">
                        <div class="rounded p-2 mb-2" style="background:rgba(252,165,165,0.1);border:1px solid rgba(252,165,165,0.3);">
                            <div class="fs-11 fw-semibold mb-2" style="color:#fca5a5;">Refund Method to Customer</div>
                            <div class="d-flex flex-wrap gap-2" id="refundMethodPills">
                                <button type="button" class="refund-pill active" data-method="cash" onclick="selectRefundMethod('cash')">💵 Cash</button>
                                <button type="button" class="refund-pill" data-method="card" onclick="selectRefundMethod('card')">💳 Card</button>
                                <button type="button" class="refund-pill" data-method="gpay" onclick="selectRefundMethod('gpay')">📱 GPay</button>
                                <button type="button" class="refund-pill" data-method="store_credit" onclick="selectRefundMethod('store_credit')">🎫 Store Credit</button>
                            </div>
                            <input type="hidden" id="refund_method" value="cash">
                            <div class="mt-2 d-flex justify-content-between align-items-center rounded px-2 py-1"
                                 style="background:rgba(252,165,165,0.15);border:1px solid rgba(252,165,165,0.3);">
                                <span class="fs-11" style="color:#fca5a5;">Refund Amount</span>
                                <span class="fw-bold fs-14" id="refund_amount_pill" style="color:#fca5a5;">₹0.00</span>
                            </div>
                        </div>
                    </div>

                    <div id="ref_card" class="mt-2 d-none">
                        <label class="fs-11 opacity-70 mb-1 d-block">Card Last 4 / Txn ID</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="card_last4" class="form-control ref-input" placeholder="Last 4" maxlength="4">
                            <input type="text" id="card_txn_id" class="form-control ref-input" placeholder="Txn ID">
                        </div>
                    </div>
                    <div id="ref_upi" class="mt-2 d-none">
                        <label class="fs-11 opacity-70 mb-1 d-block">UPI Txn ID / UPI ID</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="upi_txn_id" class="form-control ref-input" placeholder="UPI Txn ID">
                            <input type="text" id="upi_id" class="form-control ref-input" placeholder="9876@okaxis">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Submit --}}
            <div class="col-lg-3 d-flex flex-column gap-3">
                <div id="mode_indicator" class="rounded p-3 text-center"
                     style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);">
                    <div class="fs-11 opacity-50 mb-1">Transaction Mode</div>
                    <div class="fw-bold fs-14" id="mode_text">↩ Return Only</div>
                    <div class="fs-11 opacity-60 mt-1" id="mode_sub">Add new items above to create exchange</div>
                </div>

                <button type="submit" id="submitBtn"
                        style="height:58px;font-size:16px;font-weight:700;border:none;border-radius:12px;cursor:pointer;
                               background:linear-gradient(135deg,#7c3aed,#6d28d9);color:white;letter-spacing:.3px;">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                    <i class="feather-check-circle me-1" id="btnIcon"></i>
                    <span id="btnText">✅ Process Return</span>
                </button>
                <div class="fs-10 opacity-40 text-center">
                    Stock restored for checked items · New invoice generated if exchange
                </div>
            </div>
        </div>
    </div>
</div>

</form>
</div>
@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.25);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
.search-dropdown{position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:1060;background:#fff;border-radius:10px;box-shadow:0 16px 48px rgba(0,0,0,.18);max-height:340px;overflow-y:auto;border:1px solid #e2e8f0;}
.search-item{padding:9px 13px;cursor:pointer;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;transition:background .1s;font-size:13px;}
.search-item:hover,.search-item.si-active{background:#eef2ff;}
.search-item:last-child{border-bottom:none;}
#newCartTable td{vertical-align:middle;padding:5px 6px;}
#newCartTable input.form-control{font-size:11px;padding:4px 6px;}
.new-line-total{background:#eef2ff!important;font-weight:800;color:#4f46e5;font-size:12px;}
.btn-rm{width:24px;height:24px;background:#fee2e2;border:none;border-radius:50%;color:#b91c1c;cursor:pointer;font-size:11px;display:flex;align-items:center;justify-content:center;}
.btn-rm:hover{background:#fecaca;}
.tag-indigo{background:#eef2ff;border:1px solid #a5b4fc;color:#4338ca;border-radius:5px;padding:1px 7px;font-size:10px;font-weight:700;font-family:monospace;}
.ref-input{background:rgba(255,255,255,0.13)!important;border:1px solid rgba(255,255,255,0.2)!important;color:#fff!important;font-size:12px!important;}
.ref-input::placeholder{color:rgba(255,255,255,0.3)!important;}
tr.row-selected td{background:#fff1f2!important;}
.pay-pill{padding:6px 12px;border-radius:20px;font-size:11px;font-weight:600;cursor:pointer;border:1.5px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.7);transition:all .18s;white-space:nowrap;}
.pay-pill:hover{background:rgba(255,255,255,0.15);border-color:rgba(255,255,255,0.4);}
.pay-pill.active{background:#6366f1;border-color:#818cf8;color:#fff;box-shadow:0 0 0 3px rgba(99,102,241,0.3);}
.refund-pill{padding:5px 10px;border-radius:16px;font-size:11px;font-weight:600;cursor:pointer;border:1.5px solid rgba(252,165,165,0.3);background:rgba(252,165,165,0.08);color:rgba(252,165,165,0.8);transition:all .18s;white-space:nowrap;}
.refund-pill:hover{background:rgba(252,165,165,0.2);}
.refund-pill.active{background:#dc2626;border-color:#ef4444;color:#fff;box-shadow:0 0 0 3px rgba(220,38,38,0.3);}
</style>
@endpush

@push('scripts')
<script>
const SALE_ID     = {{ $sale->id }};
const CONTACT_ID  = '{{ $sale->contact_id ?? "" }}';
const DAILY_RATES = @json($dailyRatesJson);

/* ── state ── */
let newCartItems           = [];
let newCartIdx             = 0;
let newSearchTimer         = null;
let newActiveIdx           = -1;
let toastTimer             = null;
let newFinalAmountOverride = null; // null = auto, number = customer-pays override

/* ── helpers ── */
const fmt    = n => '₹' + parseFloat(n||0).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
const round2 = n => Math.round((parseFloat(n)||0) * 100) / 100;

function showToast(m, t='success') {
    const el = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = m;
    document.getElementById('toastIcon').textContent = t==='success' ? '✅' : '❌';
    el.className = 'ajax-toast show ' + (t==='success' ? 'toast-success' : 'toast-error');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 5000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

/* ── toggle all return checkboxes ── */
function toggleAll(cb) {
    document.querySelectorAll('.item-chk').forEach(c => c.checked = cb.checked);
    onReturnCheckChange();
}
function onReturnCheckChange() {
    document.querySelectorAll('.item-chk').forEach(chk => {
        chk.closest('tr').classList.toggle('row-selected', chk.checked);
    });
    recalcSummary();
}

/* ── daily rate lookup ── */
function getDailyRate(metal, purity) {
    if (!metal) return 0;
    let r = DAILY_RATES.find(x =>
        x.metal.toLowerCase() === metal.toLowerCase() &&
        purity && x.purity && x.purity.toLowerCase() === purity.toLowerCase()
    );
    if (!r) r = DAILY_RATES.find(x => x.metal.toLowerCase() === metal.toLowerCase());
    return r ? r.rate : 0;
}

/* ── payment method pills ── */
function selectPayMethod(method) {
    document.getElementById('new_payment_type').value = method;
    document.querySelectorAll('.pay-pill').forEach(b => b.classList.toggle('active', b.dataset.method === method));
    document.getElementById('ref_card').classList.toggle('d-none', method !== 'card');
    document.getElementById('ref_upi').classList.toggle('d-none', method !== 'gpay');
}
function selectRefundMethod(method) {
    document.getElementById('refund_method').value = method;
    document.querySelectorAll('.refund-pill').forEach(b => b.classList.toggle('active', b.dataset.method === method));
}

/* ══════════════════════════════════════════════════════════
   calcLineTotal — matches invoice.blade.php back-calc logic
   Uses actual item GST rates. Returns whole rupee total.
   ══════════════════════════════════════════════════════════ */
function calcLineTotal(unitPrice, makingCharge, discount, cgstRate, sgstRate) {
    const base      = round2(unitPrice) + round2(makingCharge);
    const afterDisc = round2(Math.max(0, base - round2(discount)));
    const cgst      = Math.round(afterDisc * round2(cgstRate) / 100);
    const sgst      = Math.round(afterDisc * round2(sgstRate) / 100);
    return Math.round(afterDisc + cgst + sgst);
}

/* ══════════════════════════════════════════════════════════
   getAvgGstRates — get weighted avg GST rates from cart
   ══════════════════════════════════════════════════════════ */
function getAvgGstRates() {
    if (!newCartItems.length) return { cgst: 1.5, sgst: 1.5 };
    const avgCgst = newCartItems.reduce((a, i) => a + (i.cgst_rate || 1.5), 0) / newCartItems.length;
    const avgSgst = newCartItems.reduce((a, i) => a + (i.sgst_rate || 1.5), 0) / newCartItems.length;
    return { cgst: avgCgst, sgst: avgSgst };
}

/* ══════════════════════════════════════════════════════════
   backCalcGst — given final (incl GST) amount, return parts
   Matches invoice.blade.php:
     cgst = finalAmt × cgstRate / (100 + cgstRate + sgstRate)
     sgst = finalAmt × sgstRate / (100 + cgstRate + sgstRate)
     subtotal = finalAmt − cgst − sgst
   ══════════════════════════════════════════════════════════ */
function backCalcGst(finalAmtInclGst, cgstRate, sgstRate) {
    const divisor = 100 + cgstRate + sgstRate;
    const cgst    = round2(finalAmtInclGst * cgstRate / divisor);
    const sgst    = round2(finalAmtInclGst * sgstRate / divisor);
    const sub     = round2(finalAmtInclGst - cgst - sgst);
    return { subtotal: sub, cgst, sgst, total: round2(sub + cgst + sgst) };
}

/* ══════════════════════════════════════════════════════════
   recalcSummary — master recalc
   ══════════════════════════════════════════════════════════ */
function recalcSummary() {
    /* ── Return side ── */
    let returnTotal = 0, returnCount = 0;
    document.querySelectorAll('.item-chk:checked').forEach(c => {
        returnTotal = round2(returnTotal + round2(c.getAttribute('data-total') || 0));
        returnCount++;
    });
    const restockFee = round2(document.getElementById('restocking_fee').value || 0);
    const netCredit  = round2(Math.max(0, returnTotal - restockFee));

    document.getElementById('returnCountBadge').textContent = returnCount + ' selected';
    document.getElementById('ret_net_credit').textContent   = fmt(netCredit);
    document.getElementById('ret_detail_text').textContent  =
        returnCount + ' item' + (returnCount !== 1 ? 's' : '') +
        ' · ' + fmt(returnTotal) +
        (restockFee > 0 ? ' − ₹' + restockFee.toFixed(2) + ' fee' : '');

    /* ── New sale side ── */
    let newSaleRaw = 0;
    let tGW = 0, tWW = 0, tWV = 0, tP = 0, tMk = 0, tD = 0;

    newCartItems.forEach(item => {
        const lt = calcLineTotal(item.unit_price, item.making_charge, item.discount, item.cgst_rate, item.sgst_rate);
        newSaleRaw = round2(newSaleRaw + lt);
        tGW += item.gross_weight   || 0;
        tWW += item.wastage_weight || 0;
        tWV += item.wastage_value  || 0;
        tP  += item.unit_price     || 0;
        tMk += item.making_charge  || 0;
        tD  += item.discount       || 0;
    });

    /* Footer row */
    document.getElementById('nfoot_weight').textContent  = tGW.toFixed(3) + ' g';
    document.getElementById('nfoot_price').textContent   = '₹' + Math.round(tP).toLocaleString('en-IN');
    document.getElementById('nfoot_making').textContent  = '₹' + Math.round(tMk).toLocaleString('en-IN');
    document.getElementById('nfoot_disc').textContent    = tD > 0 ? '−₹' + Math.round(tD).toLocaleString('en-IN') : '₹0';
    document.getElementById('nfoot_total').textContent   = '₹' + Math.round(newSaleRaw).toLocaleString('en-IN');
    if (tWW > 0) {
        document.getElementById('nfoot_wastage').innerHTML =
            `<span style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;border-radius:4px;padding:1px 5px;font-size:10px;">${tWW.toFixed(3)}g</span>` +
            (tWV > 0 ? `<div style="font-size:10px;color:#d97706;margin-top:2px;">₹${Math.round(tWV).toLocaleString('en-IN')}</div>` : '');
    } else {
        document.getElementById('nfoot_wastage').textContent = '—';
    }

    const newBillDisc = round2(document.getElementById('new_bill_disc').value || 0);
    const newSaleNet  = round2(Math.max(0, newSaleRaw - newBillDisc));
    const isExchange  = newCartItems.length > 0;

    document.getElementById('new_sale_raw_total').textContent     = fmt(newSaleRaw);
    document.getElementById('new_sale_credit_deduct').textContent = '− ' + fmt(netCredit);
    document.getElementById('credit_deduct_hint').textContent     = fmt(netCredit);

    /* ── Balance (what customer actually pays or gets back) ── */
    const balance = round2(newSaleNet - netCredit);

    if (balance > 0.005) {
        document.getElementById('new_sale_balance').textContent = fmt(balance);
        document.getElementById('new_sale_balance').style.color = '#059669';
        document.getElementById('customer_pays_label').textContent = 'Customer Pays';
    } else if (balance < -0.005) {
        document.getElementById('new_sale_balance').textContent = fmt(Math.abs(balance));
        document.getElementById('new_sale_balance').style.color = '#dc2626';
        document.getElementById('customer_pays_label').textContent = 'Refund to Customer';
    } else {
        document.getElementById('new_sale_balance').textContent = '₹0.00';
        document.getElementById('new_sale_balance').style.color = '#10b981';
        document.getElementById('customer_pays_label').textContent = 'Fully Settled';
    }

    /* ── Equation display ── */
    document.getElementById('eq_new_sale').textContent = fmt(newSaleNet);
    document.getElementById('eq_credit').textContent   = fmt(netCredit);
    document.getElementById('eq_balance').textContent  = fmt(Math.abs(balance));

    /* ── GST breakdown in settlement (shown when exchange + final override) ── */
    const gstBreakdown = document.getElementById('eq_gst_breakdown');
    if (isExchange && newFinalAmountOverride !== null) {
        const { cgst: avgCgst, sgst: avgSgst } = getAvgGstRates();
        const finalGross = round2(newFinalAmountOverride + netCredit); // gross = customer-pays + credit
        const parts      = backCalcGst(finalGross, avgCgst, avgSgst);

        gstBreakdown.classList.remove('d-none');
        document.getElementById('eq_cgst_rate').textContent     = avgCgst.toFixed(3);
        document.getElementById('eq_sgst_rate').textContent     = avgSgst.toFixed(3);
        document.getElementById('eq_subtotal').textContent      = fmt(parts.subtotal);
        document.getElementById('eq_cgst_amt').textContent      = fmt(parts.cgst);
        document.getElementById('eq_sgst_amt').textContent      = fmt(parts.sgst);
        document.getElementById('eq_total_incl').textContent    = fmt(parts.total);
        document.getElementById('eq_credit_line').textContent   = '− ' + fmt(netCredit);
        document.getElementById('eq_customer_pays_final').textContent = fmt(round2(parts.total - netCredit));
    } else {
        gstBreakdown.classList.add('d-none');
    }

    /* ── Settlement badge + refund bar ── */
    const badge      = document.getElementById('settlement_badge');
    const icon       = document.getElementById('settlement_icon');
    const text       = document.getElementById('settlement_text');
    const eqLbl      = document.getElementById('eq_balance_label');
    const refundBar  = document.getElementById('refund_info_bar');
    const refundDisp = document.getElementById('refund_amount_display');
    const refundPill = document.getElementById('refund_amount_pill');
    const refBlock   = document.getElementById('refund_method_block');

    if (returnCount === 0) {
        badge.style.cssText = 'background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);';
        icon.textContent = '⏳'; text.textContent = 'Select items to return';
        eqLbl.textContent = 'Balance';
        document.getElementById('eq_balance').style.color = 'rgba(255,255,255,0.5)';
        refundBar.classList.add('d-none');
        refBlock.classList.add('d-none');
    } else if (!isExchange) {
        badge.style.cssText = 'background:rgba(252,165,165,0.15);border:1px solid rgba(252,165,165,0.4);';
        icon.textContent = '💵'; text.textContent = 'Refund ' + fmt(netCredit) + ' to customer';
        eqLbl.textContent = 'Refund';
        document.getElementById('eq_balance').style.color = '#fca5a5';
        refundBar.classList.remove('d-none');
        refundDisp.textContent = fmt(netCredit);
        if (refundPill) refundPill.textContent = fmt(netCredit);
        refBlock.classList.remove('d-none');
    } else if (balance > 0.005) {
        badge.style.cssText = 'background:rgba(99,102,241,0.2);border:1px solid rgba(99,102,241,0.5);';
        icon.textContent = '💰'; text.textContent = 'Customer pays ' + fmt(balance);
        eqLbl.textContent = 'Customer Pays';
        document.getElementById('eq_balance').style.color = '#a5b4fc';
        refundBar.classList.add('d-none');
        refBlock.classList.add('d-none');
    } else if (balance < -0.005) {
        const refundAmt = round2(Math.abs(balance));
        badge.style.cssText = 'background:rgba(252,165,165,0.15);border:1px solid rgba(252,165,165,0.4);';
        icon.textContent = '💵'; text.textContent = 'Refund ' + fmt(refundAmt) + ' to customer';
        eqLbl.textContent = 'Refund';
        document.getElementById('eq_balance').style.color = '#fca5a5';
        refundBar.classList.remove('d-none');
        refundDisp.textContent = fmt(refundAmt);
        if (refundPill) refundPill.textContent = fmt(refundAmt);
        refBlock.classList.remove('d-none');
    } else {
        badge.style.cssText = 'background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.4);';
        icon.textContent = '✅'; text.textContent = 'Fully settled — no cash movement';
        eqLbl.textContent = 'Balance';
        document.getElementById('eq_balance').style.color = '#34d399';
        refundBar.classList.add('d-none');
        refBlock.classList.add('d-none');
    }

    /* ── Mode indicator ── */
    document.getElementById('mode_text').textContent = isExchange ? '🔄 Return + New Sale' : '↩ Return Only';
    document.getElementById('mode_text').style.color = isExchange ? '#a5b4fc' : '#fca5a5';
    document.getElementById('mode_sub').textContent  = isExchange
        ? newCartItems.length + ' new item' + (newCartItems.length !== 1 ? 's' : '') + ' · new invoice will be generated'
        : 'Add new items above to create an exchange';

    /* ── Auto-fill paid amount ── */
    const paidEl = document.getElementById('new_paid_amount');
    if (!paidEl.dataset.manual) {
        if (!isExchange)       paidEl.value = '0.00';
        else if (balance >= 0) paidEl.value = balance.toFixed(2);
        else                   paidEl.value = newSaleNet.toFixed(2);
    }

    document.getElementById('btnText').textContent = isExchange
        ? '🔄 Process Return + New Invoice' : '✅ Process Return';

    calcChange();
}

function calcChange() {
    const paid     = round2(document.getElementById('new_paid_amount').value || 0);
    const eqLbl    = document.getElementById('eq_balance_label').textContent;
    const isRefund = eqLbl === 'Refund';
    const rawBal   = document.getElementById('eq_balance').textContent.replace('₹','').replace(/,/g,'');
    const balance  = round2(rawBal || 0);
    const change   = isRefund ? 0 : round2(paid - balance);
    const chEl     = document.getElementById('change_display');
    const chLbl    = document.getElementById('change_label');
    if (isRefund) {
        chEl.textContent = '—'; chEl.style.color = '#94a3b8';
        chLbl.textContent = 'N/A (refund mode)';
    } else if (change >= 0) {
        chEl.textContent = fmt(change); chEl.style.color = '#34d399';
        chLbl.textContent = 'Change Return';
    } else {
        chEl.textContent = fmt(Math.abs(change)); chEl.style.color = '#fca5a5';
        chLbl.textContent = 'Still Due';
    }
}

/* ══════════════════════════════════════════════════════════
   FINAL AMOUNT OVERRIDE
   ─────────────────────────────────────────────────────────
   The "Final Amount" = what the CUSTOMER PAYS (balance).
   i.e. the amount after return credit is deducted.

   So:   grossSaleTotal = customerPays + netCredit
   Then: GST is back-calculated from grossSaleTotal
         (same logic as invoice.blade.php)

   Display: sub-total, CGST, SGST, total incl GST, − credit = customer pays
   ══════════════════════════════════════════════════════════ */
function onNewFinalAmountInput() {
    const val = parseFloat(document.getElementById('new_final_amount').value);

    if (isNaN(val) || val < 0) {
        newFinalAmountOverride = null;
        document.getElementById('final_gst_preview').classList.add('d-none');
        document.getElementById('new_final_diff').classList.add('d-none');
        recalcSummary();
        return;
    }

    newFinalAmountOverride = val;

    /* ── Get current return credit ── */
    let retTotal = 0;
    document.querySelectorAll('.item-chk:checked').forEach(c => {
        retTotal = round2(retTotal + round2(c.getAttribute('data-total') || 0));
    });
    const restockFeeNow = round2(document.getElementById('restocking_fee').value || 0);
    const netCreditNow  = round2(Math.max(0, retTotal - restockFeeNow));

    /*
     grossSaleTotal = what the new sale invoice must show as "Total Incl. GST"
     = customerPays + returnCredit
     Then back-calc: cgst = gross × cgstRate / (100 + cgst + sgst)
    */
    const grossSaleTotal = round2(val + netCreditNow);
    const { cgst: avgCgst, sgst: avgSgst } = getAvgGstRates();
    const parts = backCalcGst(grossSaleTotal, avgCgst, avgSgst);

    /* ── Show GST preview ── */
    const prev = document.getElementById('final_gst_preview');
    prev.classList.remove('d-none');
    document.getElementById('prev_cgst_rate').textContent  = avgCgst.toFixed(3);
    document.getElementById('prev_sgst_rate').textContent  = avgSgst.toFixed(3);
    document.getElementById('prev_subtotal').textContent   = fmt(parts.subtotal);
    document.getElementById('prev_cgst_amt').textContent   = fmt(parts.cgst);
    document.getElementById('prev_sgst_amt').textContent   = fmt(parts.sgst);
    document.getElementById('prev_total_incl').textContent = fmt(parts.total);

    /* ── Diff badge: compare vs auto-calculated balance ── */
    const billDiscNow = round2(document.getElementById('new_bill_disc').value || 0);
    let rawTotalNow = 0;
    newCartItems.forEach(item => {
        rawTotalNow = round2(rawTotalNow +
            calcLineTotal(item.unit_price, item.making_charge, item.discount, item.cgst_rate, item.sgst_rate));
    });
    const autoBalance = round2(Math.max(0, rawTotalNow - billDiscNow) - netCreditNow);
    const diff = round2(autoBalance - val);
    const diffEl  = document.getElementById('new_final_diff');
    const diffTxt = document.getElementById('new_final_diff_text');
    if (Math.abs(diff) > 0.5) {
        diffEl.classList.remove('d-none');
        diffTxt.textContent = diff > 0
            ? `₹${Math.round(diff).toLocaleString('en-IN')} less for customer`
            : `₹${Math.round(Math.abs(diff)).toLocaleString('en-IN')} more for customer`;
        diffEl.style.background = diff > 0 ? 'rgba(251,191,36,0.2)' : 'rgba(239,68,68,0.1)';
    } else {
        diffEl.classList.add('d-none');
    }

    /*
     Back-distribute wastage across cart items so that
     the new sale gross = grossSaleTotal
    */
    distributeNewWastageForFinalAmount(grossSaleTotal);
    recalcSummary();
}

function resetNewFinalAmount() {
    newFinalAmountOverride = null;
    newCartItems.forEach(item => {
        const rate    = item.daily_rate_used || 0;
        const netWt   = item.net_weight || item.gross_weight || 0;
        const origPct = item.wastage_percent_original ?? item.wastage_percent;
        const wWt     = parseFloat((netWt * origPct / 100).toFixed(3));
        const wVal    = rate > 0 ? parseFloat((rate * wWt).toFixed(2)) : 0;
        item.wastage_weight  = wWt;
        item.wastage_value   = wVal;
        item.wastage_percent = origPct;
        item.unit_price      = parseFloat((item.metal_cost + wVal).toFixed(2));
        _updateNewWastageDOM(item, origPct, wWt, wVal, item.unit_price);
        calcNewLineTotal(item._idx);
    });
    document.getElementById('new_final_amount').value = '';
    document.getElementById('final_gst_preview').classList.add('d-none');
    document.getElementById('new_final_diff').classList.add('d-none');
    recalcSummary();
}

/* ══════════════════════════════════════════════════════════
   distributeNewWastageForFinalAmount
   ─────────────────────────────────────────────────────────
   targetFinal = gross sale total (incl GST) = customerPays + credit

   Back-calc (per item using its own GST rates):
     afterDisc = targetPreGst (distributed proportionally)
     wastage   = afterDisc − metal − making + discount

   This is more accurate than single gstFactor=1.03 because
   each item may have different GST rates.
   ══════════════════════════════════════════════════════════ */
function distributeNewWastageForFinalAmount(targetFinalGross) {
    if (!newCartItems.length) return;

    /* Use weighted avg GST to find total pre-GST target */
    const { cgst: avgCgst, sgst: avgSgst } = getAvgGstRates();
    const gstDivisor    = 100 + avgCgst + avgSgst;
    const targetPreGst  = round2(targetFinalGross * 100 / gstDivisor);

    const totalMetal  = newCartItems.reduce((a, i) => a + (i.metal_cost || 0), 0);
    const totalMaking = newCartItems.reduce((a, i) => a + (i.making_charge || 0), 0);
    const totalDisc   = newCartItems.reduce((a, i) => a + (i.discount || 0), 0);

    /* wastage budget = targetPreGst − metal − making + disc */
    const totalNewWastage = round2(targetPreGst - totalMetal - totalMaking + totalDisc);

    if (totalNewWastage < 0) {
        showToast(
            `⚠ Amount too low — min customer pays: ₹${Math.round(
                (totalMetal + totalMaking - totalDisc) * (gstDivisor / 100) -
                parseFloat(document.getElementById('new_bill_disc').value || 0)
            ).toLocaleString('en-IN')}`,
            'error'
        );
        /* Zero out wastage */
        newCartItems.forEach(item => {
            item.wastage_value = 0; item.wastage_weight = 0; item.wastage_percent = 0;
            item.unit_price = parseFloat(item.metal_cost.toFixed(2));
            _updateNewWastageDOM(item, 0, 0, 0, item.unit_price);
            calcNewLineTotal(item._idx);
        });
        return;
    }

    /* Distribute proportionally by metal cost share */
    newCartItems.forEach(item => {
        const rate      = item.daily_rate_used || 0;
        const netWt     = item.net_weight || item.gross_weight || 0;
        const metalCost = item.metal_cost || 0;
        const share     = totalMetal > 0 ? (metalCost / totalMetal) : (1 / newCartItems.length);
        const newVal    = Math.max(0, parseFloat((totalNewWastage * share).toFixed(2)));
        const newWt     = rate > 0 ? parseFloat((newVal / rate).toFixed(3)) : 0;
        const newPct    = netWt > 0 ? parseFloat(((newWt / netWt) * 100).toFixed(4)) : 0;
        item.wastage_value   = newVal;
        item.wastage_weight  = newWt;
        item.wastage_percent = newPct;
        item.unit_price      = parseFloat((metalCost + newVal).toFixed(2));
        _updateNewWastageDOM(item, newPct, newWt, newVal, item.unit_price);
        calcNewLineTotal(item._idx);
    });
}

function _updateNewWastageDOM(item, pct, wt, val, unitPrice) {
    const idx   = item._idx;
    const pctEl = document.getElementById(`nwp_${idx}`);
    const wtEl  = document.getElementById(`nww_${idx}`);
    const valEl = document.getElementById(`nwv_${idx}`);
    const prEl  = document.getElementById(`np_${idx}`);
    if (pctEl) pctEl.value      = pct.toFixed(2);
    if (wtEl)  wtEl.textContent = wt.toFixed(3) + 'g';
    if (valEl) valEl.value      = val.toFixed(2);
    if (prEl)  prEl.value       = unitPrice.toFixed(2);
}

/* ══════════════════════════════════════════════════════════
   NEW ITEM SEARCH
   ══════════════════════════════════════════════════════════ */
function debounceNewSearch(val) {
    clearTimeout(newSearchTimer); newActiveIdx = -1;
    if (!val.trim()) { hideNewDropdown(); return; }
    newSearchTimer = setTimeout(() => fetchNewStock(val), 240);
}
function fetchNewStock(q) {
    fetch('{{ route("sales.searchStock") }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(items => {
            if (items.length === 1 && items[0].tag_no.toLowerCase() === q.trim().toLowerCase()) {
                addNewItem(items[0]); clearNewSearch(); return;
            }
            renderNewDropdown(items);
        }).catch(() => {});
}
function renderNewDropdown(items) {
    const dd = document.getElementById('newSearchDropdown');
    if (!items.length) {
        dd.innerHTML = '<div class="search-item justify-content-center py-3 text-muted fs-12">No matching items</div>';
        dd.classList.remove('d-none'); return;
    }
    dd.innerHTML = items.map((item, i) => {
        const dr   = getDailyRate(item.metal_type, item.purity);
        const nw   = parseFloat(item.net_weight) || parseFloat(item.gross_weight) || 0;
        const mc   = parseFloat(item.making_charge_amt) || 0;
        const prev = round2((dr > 0 ? dr * nw : 0) + mc);
        return `<div class="search-item" data-i="${i}"
            onclick='addNewItem(${JSON.stringify(item).replace(/'/g,"&#39;")})'
            onmouseenter="newActiveIdx=${i}">
            <span class="tag-indigo">${item.tag_no}</span>
            <div class="flex-grow-1">
                <div class="fw-semibold">${item.product_name}</div>
                <div class="text-muted" style="font-size:11px;">${item.metal_type} · ${item.purity} · ${parseFloat(item.gross_weight).toFixed(3)}g</div>
            </div>
            <div class="fw-bold" style="color:#4f46e5;font-size:13px;">${prev > 0 ? fmt(prev) : '—'}</div>
        </div>`;
    }).join('');
    dd.classList.remove('d-none');
}
function hideNewDropdown() { document.getElementById('newSearchDropdown').classList.add('d-none'); newActiveIdx = -1; }
function clearNewSearch()  { document.getElementById('newItemSearch').value = ''; hideNewDropdown(); }
function handleNewSearchKey(e) {
    if (e.key === 'Enter') e.preventDefault();
    const dd  = document.getElementById('newSearchDropdown');
    const its = dd.querySelectorAll('.search-item[data-i]');
    if (!its.length) return;
    if (e.key === 'ArrowDown')      { e.preventDefault(); newActiveIdx = Math.min(newActiveIdx + 1, its.length - 1); its.forEach((el, i) => el.classList.toggle('si-active', i === newActiveIdx)); }
    else if (e.key === 'ArrowUp')   { e.preventDefault(); newActiveIdx = Math.max(newActiveIdx - 1, 0); its.forEach((el, i) => el.classList.toggle('si-active', i === newActiveIdx)); }
    else if (e.key === 'Enter' && newActiveIdx >= 0) its[newActiveIdx]?.click();
    else if (e.key === 'Escape')    hideNewDropdown();
}
document.addEventListener('click', e => {
    if (!e.target.closest('#newItemSearch') && !e.target.closest('#newSearchDropdown')) hideNewDropdown();
});

/* ══════════════════════════════════════════════════════════
   ADD ITEM TO NEW CART
   ══════════════════════════════════════════════════════════ */
function addNewItem(item) {
    if (newCartItems.find(c => c.stock_item_id === item.id)) {
        showToast('Tag ' + item.tag_no + ' already in cart!', 'error'); clearNewSearch(); return;
    }
    const dr    = getDailyRate(item.metal_type, item.purity);
    const nw    = parseFloat(item.net_weight)   || parseFloat(item.gross_weight) || 0;
    const gw    = parseFloat(item.gross_weight) || 0;
    const wPct  = parseFloat(item.wastage_percent) || 0;
    const wWt   = round2(parseFloat(item.wastage_weight) || gw * wPct / 100);
    const wVal  = round2(dr > 0 ? dr * wWt : 0);
    const mCost = round2(dr > 0 ? dr * nw : 0);
    const mcRate = parseFloat(item.making_charge_rate) || 0;
    const mcType = item.making_charge_type || 'per_gram';
    const mcAmt  = round2(parseFloat(item.making_charge_amt) || (mcType === 'per_gram' ? nw * mcRate : mcRate));
    newCartIdx++;
    const row = {
        _idx:                     newCartIdx,
        stock_item_id:            item.id,
        stock_item_ids:           item.stock_item_ids  || [item.id],
        db_tag_nos:               item.db_tag_nos      || [item.tag_no],
        product_master_id:        item.product_master_id ?? null,
        tag_no:                   item.tag_no,
        product_name:             item.product_name,
        product_type:             item.product_type    ?? '',
        metal_type:               item.metal_type      ?? '',
        purity:                   item.purity          ?? '',
        hsn_code:                 item.hsn_code        ?? '',
        huid_number:              item.huid_number     ?? '',
        gross_weight:             gw,
        net_weight:               nw,
        wastage_percent:          wPct,
        wastage_percent_original: wPct,
        wastage_weight:           wWt,
        wastage_value:            wVal,
        daily_rate_used:          dr,
        metal_cost:               mCost,
        making_charge_type:       mcType,
        making_charge_rate:       mcRate,
        unit_price:               round2(mCost + wVal),
        making_charge:            mcAmt,
        discount:                 0,
        cgst_rate:                1.5,
        sgst_rate:                1.5,
    };
    newCartItems.push(row);
    appendNewRow(row);
    updateNewBadge();
    recalcSummary();
    clearNewSearch();
    showToast(item.tag_no + ' added ✓', 'success');
}

/* ══════════════════════════════════════════════════════════
   APPEND ROW TO CART TABLE
   ══════════════════════════════════════════════════════════ */
function appendNewRow(row) {
    const idx = row._idx;
    document.getElementById('newEmptyRow')?.remove();
    const dr = row.daily_rate_used || 0;

    const wCell = `
        <div class="d-flex align-items-center gap-1 mb-1">
            <input type="number" class="form-control form-control-sm" id="nwp_${idx}"
                   value="${row.wastage_percent.toFixed(2)}" step="0.01" min="0" max="100"
                   style="width:52px;font-size:11px;padding:3px 4px;border-color:#a5b4fc;background:#f5f3ff;"
                   oninput="updateNewWastage(${idx},'pct',this.value)">
            <span style="font-size:10px;color:#6366f1;font-weight:700;">%</span>
        </div>
        <div style="font-size:10px;color:#94a3b8;" id="nww_${idx}">${(row.wastage_weight||0).toFixed(3)}g</div>
        <div class="d-flex align-items-center gap-1 mt-1">
            <span style="font-size:10px;color:#d97706;">₹</span>
            <input type="number" class="form-control form-control-sm" id="nwv_${idx}"
                   value="${(row.wastage_value||0).toFixed(2)}" step="1" min="0"
                   style="width:68px;font-size:11px;padding:3px 4px;border-color:#a5b4fc;background:#f5f3ff;"
                   oninput="updateNewWastage(${idx},'val',this.value)">
        </div>
        ${dr > 0 ? `<div style="font-size:10px;color:#94a3b8;margin-top:2px;">@ ₹${Math.round(dr).toLocaleString('en-IN')}/g</div>` : ''}`;

    const rateHtml = dr > 0
        ? `<span style="background:#fef3c7;color:#92400e;border-radius:4px;padding:1px 5px;font-size:10px;font-weight:700;">₹${Math.round(dr).toLocaleString('en-IN')}/g</span>
           <div style="font-size:11px;color:#94a3b8;margin-top:2px;">Metal:<strong style="color:#4f46e5;">₹${Math.round(row.metal_cost).toLocaleString('en-IN')}</strong></div>
           <div style="font-size:10px;color:#94a3b8;">${row.net_weight.toFixed(3)}g×₹${Math.round(dr)}</div>`
        : `<span style="color:#94a3b8;font-size:11px;">No rate</span>`;

    const mkBadge = row.making_charge_rate > 0
        ? `<div class="mt-1"><span style="background:#ede9fe;color:#7c3aed;border:1px solid #c4b5fd;border-radius:4px;padding:1px 5px;font-size:10px;font-weight:700;">${row.making_charge_type === 'per_gram' ? `₹${row.making_charge_rate}/g` : `₹${row.making_charge_rate}/pc`}</span></div>`
        : '';

    const tr = document.createElement('tr');
    tr.id = 'ncr_' + idx; tr.dataset.idx = idx;
    tr.innerHTML =
        `<td class="text-center">
            <span style="width:22px;height:22px;background:#eef2ff;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#4f46e5;">${newCartItems.length}</span>
         </td>
         <td>
            <span class="tag-indigo">${row.tag_no}</span>
            <div class="fw-semibold mt-1" style="font-size:11px;">${row.product_name}</div>
            ${row.huid_number ? `<div style="font-size:10px;color:#94a3b8;">${row.huid_number}</div>` : ''}
         </td>
         <td>
            <span style="background:#fef3c7;color:#92400e;border-radius:4px;padding:1px 5px;font-size:10px;font-weight:700;">${row.metal_type}</span>
            <div style="font-size:10px;color:#94a3b8;margin-top:2px;">${row.purity}</div>
         </td>
         <td>
            <div style="font-size:11px;font-weight:600;">${row.gross_weight.toFixed(3)} <span style="color:#94a3b8;font-size:10px;">g</span></div>
            <span style="background:#f0fdf4;color:#15803d;border:1px solid #86efac;border-radius:4px;padding:1px 5px;font-size:10px;font-weight:700;">Net:${row.net_weight.toFixed(3)}g</span>
         </td>
         <td style="background:#f5f3ff;">${wCell}</td>
         <td>${rateHtml}</td>
         <td>
            <input type="number" class="form-control" id="np_${idx}"
                   value="${row.unit_price.toFixed(2)}" step="0.01" min="0"
                   style="width:100px;font-size:11px;padding:4px 5px;"
                   oninput="updateNewField(${idx},'unit_price',this.value)">
            <div style="font-size:10px;color:#94a3b8;margin-top:2px;">metal+wastage</div>
         </td>
         <td>
            <input type="number" class="form-control" id="nm_${idx}"
                   value="${row.making_charge.toFixed(2)}" step="0.01" min="0"
                   style="width:90px;font-size:11px;padding:4px 5px;"
                   oninput="updateNewField(${idx},'making_charge',this.value)">
            ${mkBadge}
         </td>
         <td>
            <input type="number" class="form-control" id="nd_${idx}"
                   value="0" step="0.01" min="0"
                   style="width:80px;font-size:11px;padding:4px 5px;"
                   oninput="updateNewField(${idx},'discount',this.value)">
         </td>
         <td>
            <div class="input-group" style="width:68px;">
                <input type="number" class="form-control" id="ncgst_${idx}"
                       value="${row.cgst_rate}" step="0.01" min="0"
                       style="font-size:11px;padding:4px 5px;"
                       oninput="updateNewField(${idx},'cgst_rate',this.value)">
                <span class="input-group-text px-1" style="font-size:10px;">%</span>
            </div>
         </td>
         <td>
            <div class="input-group" style="width:68px;">
                <input type="number" class="form-control" id="nsgst_${idx}"
                       value="${row.sgst_rate}" step="0.01" min="0"
                       style="font-size:11px;padding:4px 5px;"
                       oninput="updateNewField(${idx},'sgst_rate',this.value)">
                <span class="input-group-text px-1" style="font-size:10px;">%</span>
            </div>
         </td>
         <td>
            <input type="text" class="form-control" id="nlt_${idx}" readonly
                   style="width:95px;font-size:11px;padding:4px 5px;background:#eef2ff;font-weight:800;color:#4f46e5;">
         </td>
         <td>
            <button type="button" onclick="removeNewItem(${idx})"
                    style="width:24px;height:24px;background:#fee2e2;border:none;border-radius:50%;color:#b91c1c;cursor:pointer;font-size:11px;display:flex;align-items:center;justify-content:center;">✕</button>
         </td>`;

    document.getElementById('newCartRows').appendChild(tr);
    calcNewLineTotal(idx);
}

/* ── wastage update ── */
function updateNewWastage(idx, source, val) {
    const item  = newCartItems.find(c => c._idx === idx); if (!item) return;
    const rate  = item.daily_rate_used || 0;
    const netWt = item.net_weight || item.gross_weight || 0;
    if (source === 'pct') {
        const newPct = parseFloat(val) || 0;
        const newWt  = parseFloat((netWt * newPct / 100).toFixed(3));
        const newVal = rate > 0 ? parseFloat((rate * newWt).toFixed(2)) : 0;
        item.wastage_percent = newPct; item.wastage_weight = newWt; item.wastage_value = newVal;
        const wtEl  = document.getElementById(`nww_${idx}`);
        const valEl = document.getElementById(`nwv_${idx}`);
        if (wtEl)  wtEl.textContent = newWt.toFixed(3) + 'g';
        if (valEl) valEl.value = newVal.toFixed(2);
    } else {
        const newVal = parseFloat(val) || 0;
        const newWt  = rate > 0 ? parseFloat((newVal / rate).toFixed(3)) : 0;
        const newPct = netWt > 0 ? parseFloat(((newWt / netWt) * 100).toFixed(2)) : 0;
        item.wastage_value = newVal; item.wastage_weight = newWt; item.wastage_percent = newPct;
        const wtEl  = document.getElementById(`nww_${idx}`);
        const pctEl = document.getElementById(`nwp_${idx}`);
        if (wtEl)  wtEl.textContent = newWt.toFixed(3) + 'g';
        if (pctEl) pctEl.value = newPct.toFixed(2);
    }
    item.unit_price = parseFloat((item.metal_cost + item.wastage_value).toFixed(2));
    const prEl = document.getElementById(`np_${idx}`);
    if (prEl) prEl.value = item.unit_price.toFixed(2);
    calcNewLineTotal(idx); recalcSummary();
}

function updateNewField(idx, field, val) {
    const item = newCartItems.find(c => c._idx === idx); if (!item) return;
    item[field] = round2(val);
    calcNewLineTotal(idx); recalcSummary();
}

function calcNewLineTotal(idx) {
    const item = newCartItems.find(c => c._idx === idx); if (!item) return;
    const total = calcLineTotal(item.unit_price, item.making_charge, item.discount, item.cgst_rate, item.sgst_rate);
    const el = document.getElementById('nlt_' + idx);
    if (el) el.value = '₹' + total.toLocaleString('en-IN');
}

function removeNewItem(idx) {
    newCartItems = newCartItems.filter(c => c._idx !== idx);
    document.getElementById('ncr_' + idx)?.remove();
    if (!newCartItems.length) {
        document.getElementById('newCartRows').innerHTML =
            `<tr id="newEmptyRow"><td colspan="13" class="text-center py-4" style="color:#a5b4fc;background:#f5f3ff;">
             <i class="feather-shopping-bag d-block mb-1" style="font-size:26px;opacity:.3;color:#6366f1;"></i>
             <span style="font-size:12px;">Scan or search items to add</span></td></tr>`;
        /* Clear final override when cart emptied */
        newFinalAmountOverride = null;
        document.getElementById('new_final_amount').value = '';
        document.getElementById('final_gst_preview').classList.add('d-none');
        document.getElementById('new_final_diff').classList.add('d-none');
    }
    updateNewBadge(); recalcSummary();
}
function updateNewBadge() {
    const n = newCartItems.length;
    document.getElementById('newItemCountBadge').textContent = n + ' item' + (n !== 1 ? 's' : '');
}

/* ══════════════════════════════════════════════════════════
   SUBMIT
   ══════════════════════════════════════════════════════════ */
document.getElementById('returnForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const returnSelected = [];
    document.querySelectorAll('.item-chk:checked').forEach(c => {
        const id      = c.getAttribute('data-id');
        const restock = document.querySelector('.restock-chk[data-id="' + id + '"]')?.checked ?? true;
        returnSelected.push({ sale_item_id: parseInt(id), restock: restock ? 1 : 0 });
    });
    if (!returnSelected.length) { showToast('Select at least one item to return!', 'error'); return; }

    const isExchange = newCartItems.length > 0;
    const btn        = document.getElementById('submitBtn');
    btn.disabled = true;
    document.getElementById('btnSpinner').classList.remove('d-none');
    document.getElementById('btnIcon').classList.add('d-none');
    document.getElementById('btnText').textContent = 'Processing...';

    const token      = document.querySelector('[name="_token"]').value;
    const restockFee = round2(document.getElementById('restocking_fee').value || 0);

    let returnTotal = 0;
    document.querySelectorAll('.item-chk:checked').forEach(c => {
        returnTotal = round2(returnTotal + round2(c.getAttribute('data-total') || 0));
    });
    const netCredit    = round2(Math.max(0, returnTotal - restockFee));
    const refundMethod = isExchange ? 'exchange' : (document.getElementById('refund_method')?.value || 'cash');

    const returnPayload = {
        _token:                token,
        sales_transaction_id:  SALE_ID,
        return_date:           document.getElementById('return_date').value,
        refund_method:         refundMethod,
        reason:                document.getElementById('reason').value,
        restocking_fee:        restockFee,
        notes:                 document.getElementById('notes').value,
        card_last4:            document.getElementById('card_last4')?.value  || '',
        card_txn_id:           document.getElementById('card_txn_id')?.value || '',
        upi_txn_id:            document.getElementById('upi_txn_id')?.value  || '',
        upi_id:                document.getElementById('upi_id')?.value      || '',
        items:                 returnSelected,
    };

    fetch('{{ route("sale-returns.store") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
        body:   JSON.stringify(returnPayload),
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        if (!ok || data.status !== 'success') {
            resetBtn(btn); showToast(data.message || 'Return failed!', 'error'); return;
        }
        if (!isExchange) {
            showToast(data.message, 'success');
            setTimeout(() => { window.location.href = data.tags_url || data.redirect; }, 1800);
            return;
        }

        /* ── Exchange: build new sale payload ── */
        const newBillDisc = round2(document.getElementById('new_bill_disc').value || 0);
        const paymentType = document.getElementById('new_payment_type').value;

        /* Compute gross sale total (what invoice shows as Total Incl. GST) */
        let newSaleGross = 0;
        if (newFinalAmountOverride !== null) {
            /*
             finalOverride = customerPays
             grossSaleTotal = customerPays + netCredit  ← sent to store() as final_amount
             store() back-calculates GST from final_amount
            */
            newSaleGross = round2(newFinalAmountOverride + netCredit);
        } else {
            newCartItems.forEach(item => {
                newSaleGross = round2(newSaleGross +
                    calcLineTotal(item.unit_price, item.making_charge, item.discount, item.cgst_rate, item.sgst_rate));
            });
            newSaleGross = round2(Math.max(0, newSaleGross - newBillDisc));
        }

        const balanceForPayload = round2(newSaleGross - netCredit);
        const cashDue           = round2(Math.max(0, balanceForPayload));

        const saleItems = newCartItems.map(item => ({
            stock_item_id:      item.stock_item_id,
            stock_item_ids:     item.stock_item_ids || [item.stock_item_id],
            db_tag_nos:         item.db_tag_nos     || [item.tag_no],
            product_master_id:  item.product_master_id ?? null,
            tag_no:             item.tag_no,
            product_name:       item.product_name,
            product_type:       item.product_type   ?? '',
            metal_type:         item.metal_type     ?? '',
            purity:             item.purity         ?? '',
            huid_number:        item.huid_number    ?? '',
            gross_weight:       item.gross_weight,
            net_weight:         item.net_weight,
            pieces:             1,
            wastage_percent:    item.wastage_percent  || 0,
            wastage_weight:     item.wastage_weight   || 0,
            daily_rate_used:    item.daily_rate_used  || 0,
            metal_cost:         item.metal_cost       || 0,
            making_charge_type: item.making_charge_type,
            making_charge_rate: item.making_charge_rate || 0,
            unit_price:         item.unit_price,
            making_charge:      item.making_charge    || 0,
            discount:           item.discount         || 0,
            cgst_rate:          item.cgst_rate        || 1.5,
            sgst_rate:          item.sgst_rate        || 1.5,
        }));

        const salePayload = {
            _token:                       token,
            contact_id:                   CONTACT_ID,
            sale_date:                    document.getElementById('return_date').value,
            sale_time:                    new Date().toTimeString().slice(0, 8),
            payment_type:                 paymentType,
            discount_amount:              newBillDisc,
            discount_percent:             0,
            /*
             final_amount = grossSaleTotal (= customerPays + credit)
             store() will back-calc GST from this and set total_amount = final_amount
            */
            final_amount:                 newSaleGross,
            paid_amount:                  newSaleGross,
            cash_amount:                  paymentType === 'cash'  ? cashDue : 0,
            card_amount:                  paymentType === 'card'  ? cashDue : 0,
            gpay_amount:                  paymentType === 'gpay'  ? cashDue : 0,
            old_jewellery_enabled:        true,
            old_jewellery_exchange:       netCredit,
            old_jewellery_exchange_total: netCredit,
            notes: 'Exchange — return ' + (data.return_no || '') + ' / orig {{ $sale->invoice_no }}',
            items: saleItems,
        };

        return fetch('{{ route("sales.store") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            body: JSON.stringify(salePayload),
        })
        .then(r => r.json().then(d => ({ ok: r.ok, d })))
        .then(({ ok, d }) => {
            resetBtn(btn);
            if (ok && d.status === 'success') {
                showToast('✅ Return done + New Invoice ' + d.invoice_no + ' created!', 'success');
                setTimeout(() => { window.location.href = d.redirect; }, 2200);
            } else {
                showToast('Return processed. New sale failed: ' + (d.message || 'error'), 'error');
                setTimeout(() => { window.location.href = data.redirect; }, 3500);
            }
        });
    })
    .catch(() => { resetBtn(btn); showToast('Network error. Try again.', 'error'); });
});

function resetBtn(btn) {
    if (!btn) btn = document.getElementById('submitBtn');
    btn.disabled = false;
    document.getElementById('btnSpinner').classList.add('d-none');
    document.getElementById('btnIcon').classList.remove('d-none');
    document.getElementById('btnText').textContent = newCartItems.length > 0
        ? '🔄 Process Return + New Invoice' : '✅ Process Return';
}

document.addEventListener('DOMContentLoaded', recalcSummary);
</script>
@endpush