{{-- resources/views/sales/edit.blade.php --}}
@extends('layouts.app')
@section('title', 'Edit Sale — ' . $sale->invoice_no)

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Edit Sale — {{ $sale->invoice_no }}</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Sales</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_no }}</a></li>
            <li class="breadcrumb-item">Edit</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex gap-2 align-items-center flex-wrap">
            @forelse($dailyRatesJson as $rate)
            <span class="badge fs-11 px-2 py-2" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;white-space:nowrap;">
                🟡 {{ ucfirst($rate['metal']) }} @if($rate['purity'])({{ $rate['purity'] }})@endif
                ₹{{ number_format($rate['rate'],0) }}/{{ $rate['rate_per'] }}
            </span>
            @empty
            <span class="badge bg-soft-danger text-danger fs-11 px-2 py-2">⚠ No daily rates set</span>
            @endforelse
            <a href="{{ route('sales.show', $sale) }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <form id="saleForm" novalidate>
        @csrf
        @method('PUT')

        {{-- Invoice Info Banner --}}
        <div class="alert mb-4 py-2 px-3 d-flex align-items-center gap-3"
             style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px">
            <i class="feather-info text-primary"></i>
            <span class="fs-13">
                Editing Invoice <strong>{{ $sale->invoice_no }}</strong> —
                Originally created on <strong>{{ $sale->sale_date->format('d M Y') }}</strong>.
                Items already <span class="text-danger fw-bold">sold</span> are pre-loaded below.
            </span>
        </div>

        {{-- SECTION 1 — Customer & Bill Details --}}
        <div class="card stretch stretch-full mb-4">
            <div class="card-header py-3">
                <h6 class="fw-bold mb-0"><i class="feather-user me-2 text-primary"></i>Customer & Bill Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-lg-4 col-md-6">
                        <label class="form-label fw-semibold fs-12">Customer</label>
                        <div class="input-group">
                            <div class="input-group-text"><i class="feather-user"></i></div>
                            <select id="contact_id" class="form-control">
                                <option value="">Walk-in Customer</option>
                                @foreach($contacts as $c)
                                <option value="{{ $c->id }}" {{ $sale->contact_id == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}@if($c->phone) ({{ $c->phone }})@endif
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold fs-12">Sale Date <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-text"><i class="feather-calendar"></i></div>
                            <input type="date" id="sale_date" class="form-control" value="{{ $sale->sale_date->format('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold fs-12">Sales Person</label>
                        <div class="input-group">
                            <div class="input-group-text"><i class="feather-briefcase"></i></div>
                            <select id="sales_person_id" class="form-control">
                                <option value="">— Select —</option>
                                @foreach($salesPersons as $sp)
                                <option value="{{ $sp->id }}" {{ $sale->sales_person_id == $sp->id ? 'selected' : '' }}>
                                    {{ $sp->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold fs-12">Notes</label>
                        <input type="text" id="notes" class="form-control" placeholder="Any notes..." value="{{ $sale->notes ?? '' }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 2 — Cart --}}
        <div class="card stretch stretch-full mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="fw-bold mb-0">
                    <i class="feather-tag me-2 text-warning"></i>Sale Items
                    <span class="badge bg-soft-warning text-warning ms-2" id="itemCountBadge">0 items</span>
                </h6>
                <div style="position:relative;width:100%;max-width:500px;">
                    <div class="input-group">
                        <div class="input-group-text bg-primary text-white border-0"><i class="feather-search"></i></div>
                        <input type="text" id="tagSearch" class="form-control border-primary"
                               placeholder="Search to add more items..."
                               autocomplete="off" oninput="debounceSearch(this.value)" onkeydown="handleSearchKey(event)">
                        <button type="button" class="btn btn-light border" onclick="clearSearch()"><i class="feather-x"></i></button>
                    </div>
                    <div id="searchDropdown" class="search-dropdown d-none"></div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="cartTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width:36px" class="text-center">#</th>
                                <th style="min-width:110px">Tag No</th>
                                <th style="min-width:160px">Product</th>
                                <th style="min-width:100px">Metal / Purity</th>
                                <th style="min-width:110px">Weight<div style="font-size:9px;color:#94a3b8;font-weight:400">gross / net</div></th>
                                <th style="min-width:120px">Wastage<div style="font-size:9px;color:#94a3b8;font-weight:400">% · g · value</div></th>
                                <th style="min-width:120px">Daily Rate<div style="font-size:9px;color:#94a3b8;font-weight:400">metal value</div></th>
                                <th style="min-width:120px">Metal Price (₹)</th>
                                <th style="min-width:120px">Making (₹)</th>
                                <th style="min-width:100px">Disc (₹)</th>
                                <th style="min-width:80px">CGST%</th>
                                <th style="min-width:80px">SGST%</th>
                                <th style="min-width:120px">Line Total</th>
                                <th style="width:36px"></th>
                            </tr>
                        </thead>
                        <tbody id="cartRows">
                            <tr id="emptyCartRow">
                                <td colspan="14" class="text-center py-4 text-muted fs-13">No items</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="4" class="text-end text-muted fs-12 pe-3">TOTALS →</td>
                                <td id="foot_weight" class="fw-bold text-primary">0.000 g</td>
                                <td id="foot_wastage" class="fw-bold text-warning">—</td>
                                <td>—</td>
                                <td id="foot_price" class="fw-bold">₹0</td>
                                <td id="foot_making">₹0</td>
                                <td id="foot_discount" class="text-danger">₹0</td>
                                <td colspan="2">—</td>
                                <td id="foot_total" class="fw-bold text-success fs-14">₹0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Old Jewellery Toggle --}}
        <div class="d-flex align-items-center gap-3 mb-3">
            <button type="button" id="ojToggleBtn" class="btn btn-outline-warning fw-semibold px-4"
                    onclick="toggleOldJewellery()" style="border-radius:20px;border-width:2px">
                <i class="feather-refresh-cw me-2"></i>Enable Old Jewellery Exchange
            </button>
            <span class="fs-12 text-muted" id="ojToggleHint">
                Customer exchanging old gold/silver? Enable to add &amp; deduct from bill.
            </span>
        </div>

        {{-- Old Jewellery Panel --}}
        <div id="oldJewelleryPanel" class="card stretch stretch-full mb-4 d-none" style="border:2px solid #d97706;">
            <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
                 style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-bottom:2px solid #fde68a;">
                <h6 class="fw-bold mb-0" style="color:#92400e">
                    <i class="feather-refresh-cw me-2 text-warning"></i>Old Jewellery Exchange
                    <span class="badge ms-2 px-2 py-1" style="background:#fde68a;color:#78350f;font-size:11px" id="ojItemBadge">0 items</span>
                </h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-12 fw-semibold" style="color:#92400e">
                        Exchange Value: <span id="ojTotalValueBadge" class="text-success fw-bold">₹0.00</span>
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="addOldJewelleryRow()">
                        <i class="feather-plus me-1"></i>Add Item
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleOldJewellery()">
                        <i class="feather-x me-1"></i>Disable
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="ojTable">
                        <thead style="background:#fef9c3;">
                            <tr style="font-size:11px;color:#78350f;">
                                <th style="width:36px" class="text-center">#</th>
                                <th style="min-width:130px">Description</th>
                                <th style="min-width:110px">Metal / Purity</th>
                                <th style="min-width:100px">Gross Wt (g)<div style="font-size:9px;font-weight:400;color:#a16207">customer provided</div></th>
                                <th style="min-width:100px">Dust / Stone Wt (g)<div style="font-size:9px;font-weight:400;color:#a16207">deductions</div></th>
                                <th style="min-width:100px">Net Wt (g)<div style="font-size:9px;font-weight:400;color:#a16207">auto-calc</div></th>
                                <th style="min-width:120px">Exchange Rate (₹/g)<div style="font-size:9px;font-weight:400;color:#a16207">from daily rate</div></th>
                                <th style="min-width:120px">Exchange Value (₹)<div style="font-size:9px;font-weight:400;color:#a16207">net wt × rate</div></th>
                                <th style="min-width:80px">Condition</th>
                                <th style="min-width:100px">Notes</th>
                                <th style="width:36px"></th>
                            </tr>
                        </thead>
                        <tbody id="ojRows">
                            <tr id="ojEmptyRow">
                                <td colspan="11" class="text-center py-4" style="color:#a16207;background:#fffde7">
                                    <i class="feather-refresh-cw d-block mb-1" style="font-size:28px;opacity:.3"></i>
                                    <span class="fs-13">No old jewellery added yet — click <strong>Add Item</strong></span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr style="background:#fef3c7;font-weight:700;">
                                <td colspan="3" class="text-end fs-12 pe-3" style="color:#92400e">TOTALS →</td>
                                <td id="oj_foot_gross" class="fw-bold" style="color:#92400e">0.000 g</td>
                                <td id="oj_foot_dust" class="fw-bold text-muted">0.000 g</td>
                                <td id="oj_foot_net" class="fw-bold text-success">0.000 g</td>
                                <td>—</td>
                                <td id="oj_foot_value" class="fw-bold text-success fs-14">₹0.00</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            {{-- Exchange summary bar --}}
            <div class="card-footer py-3" style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-top:1px solid #fde68a;">
                <div class="row g-3 align-items-center">
                    <div class="col-auto">
                        <div class="rounded px-4 py-2 text-center" style="background:#fde68a;border:1px solid #f59e0b;min-width:160px">
                            <div class="fs-11 fw-semibold mb-1" style="color:#78350f">Total Exchange Value</div>
                            <div class="fw-bold fs-20" style="color:#92400e" id="oj_exchange_total">₹0.00</div>
                        </div>
                    </div>
                    <div class="col-auto"><i class="feather-minus-circle fs-24 text-danger opacity-60"></i></div>
                    <div class="col-auto">
                        <div class="rounded px-3 py-2 text-center" style="background:white;border:1px solid #d1d5db;min-width:140px">
                            <div class="fs-11 fw-semibold mb-1 text-muted">Cart Grand Total</div>
                            <div class="fw-bold fs-20 text-primary" id="oj_cart_total_ref">₹0.00</div>
                        </div>
                    </div>
                    <div class="col-auto"><span class="fs-24 text-muted opacity-60">=</span></div>
                    <div class="col-auto">
                        <div class="rounded px-4 py-2 text-center" style="background:white;border:2px solid #10b981;min-width:160px">
                            <div class="fs-11 fw-semibold mb-1 text-muted">Balance Payable</div>
                            <div class="fw-bold fs-22" id="oj_balance_payable" style="color:#059669">₹0.00</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="fs-12 text-muted">
                            <i class="feather-info me-1 text-warning"></i>
                            Old jewellery items stored separately for melting/recycling.
                            Exchange value <strong>deducted from bill</strong> — customer pays only the balance.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 3 — Bill Summary --}}
        <div class="card mb-4" style="background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);border:none;">
            <div class="card-header py-3 d-flex align-items-center justify-content-between"
                 style="background:rgba(0,0,0,0.15);border-bottom:1px solid rgba(255,255,255,0.1);">
                <h6 class="fw-bold mb-0 text-white"><i class="feather-file-text me-2 text-warning"></i>Bill Summary</h6>
                <button type="button" class="btn btn-sm btn-outline-light py-1 px-3" onclick="clearCart()">
                    <i class="feather-trash-2 me-1" style="font-size:11px"></i>Clear Cart
                </button>
            </div>
            <div class="card-body py-4 text-white">
                <div class="row g-4">

                    {{-- Col A: Counters --}}
                    <div class="col-lg-2 col-md-4">
                        <div class="text-center rounded p-3 h-100 d-flex flex-column justify-content-center"
                             style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12)">
                            <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-2">Total Items</div>
                            <div class="fw-bold mb-3" style="font-size:42px;line-height:1" id="sum_items">0</div>
                            <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Total Gross Wt</div>
                            <div class="fw-bold fs-18" id="sum_weight">0.000 g</div>
                            <div class="fs-11 opacity-60 mt-2">Net Wt: <span id="sum_net_weight" class="text-warning fw-bold">0.000 g</span></div>
                            <div style="margin-top:10px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.15)">
                                <div class="fs-11 opacity-60 text-uppercase fw-semibold mb-1">Total Wastage</div>
                                <div class="fw-bold fs-14 text-warning" id="sum_wastage_wt">0.000 g</div>
                                <div class="fs-11 opacity-60 mt-1">Value: <span id="sum_wastage_val" class="text-warning fw-bold fs-12">₹0.00</span></div>
                            </div>
                        </div>
                    </div>

                    {{-- Col B: Breakdown --}}
                    <div class="col-lg-3 col-md-8">
                        <div class="rounded p-3 h-100" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12)">
                            <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3">Calculation Breakdown</p>
                            <div class="calc-row"><span class="fs-13 opacity-80">Metal Value <span class="fs-10 opacity-50">(Rate × Net Wt)</span></span><span class="fw-semibold fs-14" id="sum_metal_value">₹0.00</span></div>
                            <div class="calc-row"><span class="fs-13 opacity-80">Wastage Value <span class="fs-10 opacity-50">(Rate × Wastage)</span></span><span class="fw-semibold fs-14 text-warning" id="sum_wastage_value_row">₹0.00</span></div>
                            <div class="calc-row"><span class="fs-13 opacity-80">Making Charges</span><span class="fw-semibold fs-14" id="sum_making">₹0.00</span></div>
                            <div class="calc-row"><span class="fs-13 opacity-80">Item Discounts</span><span class="fw-semibold fs-14 text-warning" id="sum_item_disc">- ₹0.00</span></div>
                            <div class="calc-row"><span class="fs-13 opacity-80">Bill Discount</span><span class="fw-semibold fs-14 text-warning" id="sum_header_disc">- ₹0.00</span></div>
                            {{-- OJ deduction row --}}
                            <div class="calc-row" id="oj_breakdown_row" style="display:none">
                                <span class="fs-13 opacity-80">♻ Old Jewellery <span class="fs-10 opacity-50">(exchange deduction)</span></span>
                                <span class="fw-semibold fs-14" style="color:#fbbf24" id="sum_oj_deduction">- ₹0.00</span>
                            </div>
                            <div class="calc-row"><span class="fs-13 opacity-80">Taxable Amount</span><span class="fw-semibold fs-14" id="sum_taxable">₹0.00</span></div>
                            <div class="calc-row"><span class="fs-12 opacity-60">CGST (1.5%)</span><span class="fs-13" id="sum_cgst">₹0.00</span></div>
                            <div class="calc-row" style="border:none"><span class="fs-12 opacity-60">SGST (1.5%)</span><span class="fs-13" id="sum_sgst">₹0.00</span></div>
                        </div>
                    </div>

                    {{-- Col C: Discount + Grand Total --}}
                    <div class="col-lg-2 col-md-6">
                        <div class="rounded p-3 h-100 d-flex flex-column" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12)">
                            <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3">Bill Discount</p>
                            <div class="mb-2">
                                <label class="fs-12 opacity-70 mb-1">By Percentage</label>
                                <div class="input-group">
                                    <input type="number" id="header_disc_pct" class="form-control border-0 text-white fw-semibold"
                                           style="background:rgba(255,255,255,0.15)" placeholder="0.00" step="0.01" min="0" max="100"
                                           value="{{ $sale->discount_percent ?? 0 }}"
                                           oninput="applyHeaderDiscount('pct')">
                                    <span class="input-group-text border-0 fw-bold" style="background:rgba(255,255,255,0.2);color:white">%</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="fs-12 opacity-70 mb-1">By Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text border-0 fw-bold" style="background:rgba(255,255,255,0.2);color:white">₹</span>
                                    <input type="number" id="header_disc_amt" class="form-control border-0 text-white fw-semibold"
                                           style="background:rgba(255,255,255,0.15)" placeholder="0.00" step="1" min="0"
                                           oninput="applyHeaderDiscount('amt')">
                                </div>
                            </div>
                            <div class="mt-auto rounded p-3 text-center" style="background:rgba(16,185,129,0.2);border:2px solid rgba(16,185,129,0.5)">
                                {{-- Label changes when OJ active --}}
                                <div class="fs-11 opacity-70 text-uppercase fw-semibold mb-1" id="grand_total_label">Grand Total</div>
                                <div class="fw-bold text-success" style="font-size:28px;line-height:1.1" id="sum_total">₹0.00</div>
                            </div>
                        </div>
                    </div>

                    {{-- Col D: Payment Method --}}
                    <div class="col-lg-5 col-md-6">
                        <div class="rounded p-3 h-100 d-flex flex-column" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12)">
                            <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3">
                                <i class="feather-credit-card me-1"></i>Payment Method &amp; Settlement
                            </p>
                            <div class="mb-3">
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="pay-pill {{ $sale->payment_type === 'cash'     ? 'active' : '' }}" data-pay="cash"     onclick="selectPay('cash')">💵 Cash</button>
                                    <button type="button" class="pay-pill {{ $sale->payment_type === 'card'     ? 'active' : '' }}" data-pay="card"     onclick="selectPay('card')">💳 Card</button>
                                    <button type="button" class="pay-pill {{ $sale->payment_type === 'gpay'     ? 'active' : '' }}" data-pay="gpay"     onclick="selectPay('gpay')">📱 GPay/UPI</button>
                                    <button type="button" class="pay-pill {{ $sale->payment_type === 'multiple' ? 'active' : '' }}" data-pay="multiple" onclick="selectPay('multiple')">🔀 Split</button>
                                    <button type="button" class="pay-pill {{ $sale->payment_type === 'credit'   ? 'active' : '' }}" data-pay="credit"   onclick="selectPay('credit')">📋 Credit</button>
                                </div>
                                <input type="hidden" id="payment_type" value="{{ $sale->payment_type }}">
                            </div>

                            {{-- CASH --}}
                            <div id="box_cash" class="{{ $sale->payment_type !== 'cash' ? 'd-none' : '' }}">
                                <label class="fs-12 opacity-70 mb-1">Paid Amount ₹</label>
                                <input type="number" id="paid_amount" class="form-control border-0 fw-bold text-white mb-2"
                                       style="background:rgba(255,255,255,0.15);font-size:22px;height:52px"
                                       placeholder="0.00" step="0.01" value="{{ $sale->paid_amount ?? 0 }}" oninput="onPaidInput()">
                                <div class="d-flex justify-content-between align-items-center mb-2 rounded px-3 py-2" style="background:rgba(255,255,255,0.08)">
                                    <span class="fs-13 opacity-75">Change Return</span>
                                    <span class="fw-bold text-warning fs-18" id="change_amount">₹0.00</span>
                                </div>
                                <button type="button" class="btn btn-outline-light btn-sm w-100" onclick="setExactPaid()">
                                    <i class="feather-check me-1"></i>Set Exact Amount
                                </button>
                            </div>

                            {{-- CARD --}}
                            <div id="box_card" class="{{ $sale->payment_type !== 'card' ? 'd-none' : '' }}">
                                <label class="fs-12 opacity-70 mb-1">Paid Amount ₹</label>
                                <input type="number" id="paid_amount_card" class="form-control border-0 fw-bold text-white mb-2"
                                       style="background:rgba(255,255,255,0.15);font-size:20px;height:48px"
                                       placeholder="0.00" step="0.01" value="{{ $sale->paid_amount ?? 0 }}" oninput="onPaidInput()">
                                <div class="row g-2 mt-1">
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Card Last 4 Digits</label><input type="text" id="card_last4" class="form-control ref-input" maxlength="4" placeholder="1234" value="{{ $sale->card_last4 ?? '' }}" oninput="this.value=this.value.replace(/\D/g,'')"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Bank Name</label><input type="text" id="card_bank" class="form-control ref-input" placeholder="e.g. HDFC, SBI" value="{{ $sale->card_bank ?? '' }}"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Transaction / Approval ID</label><input type="text" id="card_txn_id" class="form-control ref-input" placeholder="Txn ID" value="{{ $sale->card_txn_id ?? '' }}"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Card Holder Name</label><input type="text" id="card_holder_name" class="form-control ref-input" placeholder="Name on card" value="{{ $sale->card_holder_name ?? '' }}"></div>
                                </div>
                            </div>

                            {{-- GPAY/UPI --}}
                            <div id="box_gpay" class="{{ $sale->payment_type !== 'gpay' ? 'd-none' : '' }}">
                                <label class="fs-12 opacity-70 mb-1">Paid Amount ₹</label>
                                <input type="number" id="paid_amount_gpay" class="form-control border-0 fw-bold text-white mb-2"
                                       style="background:rgba(255,255,255,0.15);font-size:20px;height:48px"
                                       placeholder="0.00" step="0.01" value="{{ $sale->paid_amount ?? 0 }}" oninput="onPaidInput()">
                                <div class="row g-2 mt-1">
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">UPI Transaction ID</label><input type="text" id="upi_txn_id" class="form-control ref-input" placeholder="12-digit UPI ref" value="{{ $sale->upi_txn_id ?? '' }}"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">UPI ID</label><input type="text" id="upi_id" class="form-control ref-input" placeholder="9876543210@okaxis" value="{{ $sale->upi_id ?? '' }}"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Payer Name</label><input type="text" id="upi_payer_name" class="form-control ref-input" placeholder="Sender name" value="{{ $sale->upi_payer_name ?? '' }}"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Bank Reference No</label><input type="text" id="upi_bank_ref" class="form-control ref-input" placeholder="Bank ref" value="{{ $sale->upi_bank_ref ?? '' }}"></div>
                                </div>
                            </div>

                            {{-- SPLIT --}}
                            <div id="box_multiple" class="{{ $sale->payment_type !== 'multiple' ? 'd-none' : '' }}">
                                <div class="rounded px-3 py-2 mb-3 d-flex justify-content-between align-items-center" style="background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3)">
                                    <span class="fs-12 opacity-80">Grand Total to settle</span>
                                    <span class="fw-bold fs-16 text-success" id="split_gt_label">₹0.00</span>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">💵</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">Cash</label><button type="button" class="btn-autofill" onclick="autoFill('cash')">↙ fill</button></div>
                                            <input type="number" id="cash_amount" class="form-control form-control-sm pay-split-input" placeholder="0.00" step="0.01" min="0" value="{{ $sale->cash_amount ?? 0 }}" oninput="onSplitInput()">
                                        </div>
                                    </div>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">💳</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">Card</label><button type="button" class="btn-autofill" onclick="autoFill('card')">↙ fill</button></div>
                                            <input type="number" id="card_amount" class="form-control form-control-sm pay-split-input mb-1" placeholder="0.00" step="0.01" min="0" value="{{ $sale->card_amount ?? 0 }}" oninput="onSplitInput()">
                                            <div id="split_card_refs" class="{{ ($sale->card_amount ?? 0) > 0 ? '' : 'd-none' }}">
                                                <div class="row g-1 mt-1">
                                                    <div class="col-6"><input type="text" id="split_card_last4" class="form-control form-control-sm ref-input" maxlength="4" placeholder="Last 4 digits" value="{{ $sale->split_card_last4 ?? '' }}" oninput="this.value=this.value.replace(/\D/g,'')"></div>
                                                    <div class="col-6"><input type="text" id="split_card_txn_id" class="form-control form-control-sm ref-input" placeholder="Txn / Approval ID" value="{{ $sale->split_card_txn_id ?? '' }}"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">📱</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">GPay / UPI</label><button type="button" class="btn-autofill" onclick="autoFill('gpay')">↙ fill</button></div>
                                            <input type="number" id="gpay_amount" class="form-control form-control-sm pay-split-input mb-1" placeholder="0.00" step="0.01" min="0" value="{{ $sale->gpay_amount ?? 0 }}" oninput="onSplitInput()">
                                            <div id="split_upi_refs" class="{{ ($sale->gpay_amount ?? 0) > 0 ? '' : 'd-none' }}">
                                                <div class="row g-1 mt-1">
                                                    <div class="col-6"><input type="text" id="split_upi_txn_id" class="form-control form-control-sm ref-input" placeholder="UPI Transaction ID" value="{{ $sale->split_upi_txn_id ?? '' }}"></div>
                                                    <div class="col-6"><input type="text" id="split_upi_id" class="form-control form-control-sm ref-input" placeholder="UPI ID (9876@okaxis)" value="{{ $sale->split_upi_id ?? '' }}"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="rounded p-2 mt-1" style="background:rgba(0,0,0,0.25);border:1px solid rgba(255,255,255,0.1)">
                                    <div class="d-flex justify-content-between fs-12 mb-1"><span class="opacity-60">Total Entered</span><span class="fw-bold" id="split_entered_total">₹0.00</span></div>
                                    <div class="d-flex justify-content-between align-items-center pt-1" style="border-top:1px solid rgba(255,255,255,0.15)"><span class="fs-12 fw-semibold opacity-80" id="split_bal_label">Balance Due</span><span class="fw-bold fs-15" id="split_balance_due">₹0.00</span></div>
                                </div>
                            </div>

                            {{-- CREDIT --}}
                            <div id="box_credit" class="{{ $sale->payment_type !== 'credit' ? 'd-none' : '' }}">
                                <div class="rounded p-3 text-center" style="background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.4)">
                                    <div class="fs-12 opacity-80 mb-1">📋 Full Credit Sale</div>
                                    <div class="fw-bold fs-24 text-danger" id="credit_display">₹0.00</div>
                                    <div class="fs-11 opacity-60 mt-1">Full amount recorded as credit / pending</div>
                                </div>
                            </div>

                            {{-- Submit --}}
                            <button type="submit" class="btn btn-warning fw-bold mt-3"
                                    id="submitBtn" style="height:52px;font-size:17px;letter-spacing:.4px;color:#1a3558">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-save me-2" id="btnIcon"></i>
                                <span id="btnText">💾 Update Sale</span>
                            </button>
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
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.2);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.search-dropdown{position:absolute;top:calc(100% + 5px);left:0;right:0;z-index:1060;background:#fff;border-radius:10px;box-shadow:0 16px 48px rgba(0,0,0,.18);max-height:380px;overflow-y:auto;border:1px solid #e2e8f0}
.search-item{padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;transition:background .12s}
.search-item:hover,.search-item.active-search{background:#eff6ff}
.search-item:last-child{border-bottom:none}
#cartTable td{vertical-align:middle;padding:6px 7px}
#cartTable .form-control{font-size:12px;padding:5px 7px}
.line-total-cell{background:#f0fdf4!important;font-weight:800;color:#059669;font-size:13px}
.row-num-badge{width:26px;height:26px;background:#e0e7ff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#4f46e5;margin:auto}
.btn-rm{width:26px;height:26px;background:#fee2e2;border:none;border-radius:50%;color:#b91c1c;cursor:pointer;font-size:12px;display:flex;align-items:center;justify-content:center}
.btn-rm:hover{background:#fecaca}
.tag-badge{background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:6px;padding:2px 9px;font-size:11px;font-weight:700;font-family:monospace;white-space:nowrap;flex-shrink:0}
.rate-chip{display:inline-block;background:#fef3c7;color:#92400e;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700}
.making-chip{display:inline-block;background:#ede9fe;color:#7c3aed;border:1px solid #c4b5fd;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700}
.wastage-chip{display:inline-block;background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:600}
.net-wt-chip{display:inline-block;background:#f0fdf4;color:#15803d;border:1px solid #86efac;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700}
.wastage-cell{background:#fffbeb!important}
.wastage-none{color:#cbd5e1;font-size:11px;font-style:italic}
.calc-row{display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid rgba(255,255,255,0.1)}
.pay-pill{padding:7px 16px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid rgba(255,255,255,0.25);background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.7);transition:all .18s;white-space:nowrap}
.pay-pill:hover{background:rgba(255,255,255,0.18);border-color:rgba(255,255,255,0.5);color:#fff}
.pay-pill.active{background:rgba(16,185,129,0.3);border-color:#10b981;color:#fff;box-shadow:0 0 0 3px rgba(16,185,129,0.2)}
.pay-split-row{background:rgba(255,255,255,0.07);border-radius:8px;padding:8px 12px;border:1px solid rgba(255,255,255,0.1)}
.pay-split-icon{font-size:20px;flex-shrink:0;width:28px;text-align:center}
.pay-split-input{background:rgba(255,255,255,0.15)!important;border:none!important;color:#fff!important;font-weight:600;font-size:13px!important}
.pay-split-input::placeholder{color:rgba(255,255,255,0.35)!important}
.pay-split-input:focus{background:rgba(255,255,255,0.22)!important;box-shadow:0 0 0 2px rgba(16,185,129,0.4)!important}
.ref-input{background:rgba(255,255,255,0.13)!important;border:1px solid rgba(255,255,255,0.2)!important;color:#fff!important;font-size:12px!important}
.ref-input::placeholder{color:rgba(255,255,255,0.3)!important}
.ref-input:focus{background:rgba(255,255,255,0.2)!important;border-color:rgba(99,179,237,0.7)!important;box-shadow:0 0 0 2px rgba(99,179,237,0.25)!important}
.btn-autofill{padding:2px 8px;border-radius:12px;border:1px solid rgba(255,255,255,0.25);background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.7);cursor:pointer;font-size:10px;font-weight:600;transition:all .15s;white-space:nowrap}
.btn-autofill:hover{background:rgba(16,185,129,0.3);border-color:#10b981;color:#fff}
.bal-ok{color:#34d399!important}.bal-due{color:#fbbf24!important}.bal-over{color:#f87171!important}
/* Old Jewellery */
.oj-input{font-size:12px!important;padding:5px 7px!important;border:1px solid #fcd34d!important;background:#fffde7!important}
.oj-input:focus{border-color:#f59e0b!important;box-shadow:0 0 0 2px rgba(245,158,11,.2)!important;background:#fff!important}
.oj-select{font-size:12px!important;padding:5px 7px!important;border:1px solid #fcd34d!important;background:#fffde7!important}
.oj-select:focus{border-color:#f59e0b!important;box-shadow:0 0 0 2px rgba(245,158,11,.2)!important}
.oj-net-wt{background:#f0fdf4!important;border:1px solid #86efac!important;color:#15803d!important;font-weight:700!important;font-size:12px!important;padding:5px 7px!important}
.oj-value-cell{background:#f0fdf4!important;font-weight:800;color:#059669;font-size:13px}
.oj-row-num{width:26px;height:26px;background:#fde68a;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#92400e;margin:auto}
.oj-rate-chip{display:inline-block;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700}
#ojToggleBtn.oj-active{background:#fef3c7!important;border-color:#f59e0b!important;color:#92400e!important}
</style>
@endpush

@push('scripts')
<script>
const DAILY_RATES    = @json($dailyRatesJson);
const SALE_ID        = {{ $sale->id }};
const EXISTING_ITEMS = @json($existingItemsJson);
// Pre-load existing OJ items from DB (if any were saved on this sale)
const EXISTING_OJ_ITEMS = @json($existingOjItemsJson ?? []);

let cartItems     = [];
let cartRowIdx    = 0;
let headerDiscAmt = 0;
let toastTimer    = null;
let searchTimer   = null;
let activeIdx     = -1;
let currentPay    = '{{ $sale->payment_type }}';

// ── Toast ──────────────────────────────────────────────────────────────────────
function showToast(m, t='success') {
    const el=document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent=m;
    document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';
    el.className='ajax-toast show '+(t==='success'?'toast-success':'toast-error');
    clearTimeout(toastTimer);
    toastTimer=setTimeout(()=>el.classList.remove('show'),4500);
}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}
function fmt(n){return '₹'+parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
function fmtInt(n){return '₹'+Math.round(n||0).toLocaleString('en-IN');}

// ✅ getGrandTotal — returns effective payable (after OJ deduction if active)
function getGrandTotal() {
    const raw = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    if (typeof ojEnabled !== 'undefined' && ojEnabled && typeof ojExchangeTotal !== 'undefined' && ojExchangeTotal > 0) {
        return Math.max(0, raw - ojExchangeTotal);
    }
    return raw;
}

function getDailyRate(metalType, purity) {
    if (!metalType) return 0;
    let r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metalType.toLowerCase()&&x.purity&&purity&&x.purity.toLowerCase()===purity.toLowerCase());
    if (!r) r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metalType.toLowerCase());
    return r?r.rate:0;
}

// ── Payment ────────────────────────────────────────────────────────────────────
function selectPay(type) {
    currentPay=type;
    document.getElementById('payment_type').value=type;
    document.querySelectorAll('.pay-pill').forEach(b=>b.classList.toggle('active',b.dataset.pay===type));
    ['cash','card','gpay','multiple','credit'].forEach(t=>document.getElementById('box_'+t).classList.toggle('d-none',t!==type));
    const gt=getGrandTotal();
    if(type==='cash'){const el=document.getElementById('paid_amount');if(!el.dataset.manual)el.value=gt.toFixed(2);calcChange();}
    if(type==='card'){const el=document.getElementById('paid_amount_card');if(!el.dataset.manual)el.value=gt.toFixed(2);}
    if(type==='gpay'){const el=document.getElementById('paid_amount_gpay');if(!el.dataset.manual)el.value=gt.toFixed(2);}
    if(type==='multiple')refreshSplitSummary();
    if(type==='credit')document.getElementById('credit_display').textContent=fmt(gt);
}
function onPaidInput(){
    const id=currentPay==='card'?'paid_amount_card':currentPay==='gpay'?'paid_amount_gpay':'paid_amount';
    document.getElementById(id).dataset.manual='1';
    if(currentPay==='cash')calcChange();
}
function calcChange(){
    const paid=parseFloat(document.getElementById('paid_amount').value)||0;
    document.getElementById('change_amount').textContent=fmt(Math.max(0,paid-getGrandTotal()));
}
function setExactPaid(){
    const el=document.getElementById('paid_amount');el.value=getGrandTotal().toFixed(2);delete el.dataset.manual;calcChange();
}
function onSplitInput(){
    document.getElementById('split_card_refs').classList.toggle('d-none',(parseFloat(document.getElementById('card_amount').value)||0)<=0);
    document.getElementById('split_upi_refs').classList.toggle('d-none',(parseFloat(document.getElementById('gpay_amount').value)||0)<=0);
    refreshSplitSummary();
}
function refreshSplitSummary(){
    const gt=getGrandTotal();
    const cash=parseFloat(document.getElementById('cash_amount').value)||0;
    const card=parseFloat(document.getElementById('card_amount').value)||0;
    const gpay=parseFloat(document.getElementById('gpay_amount').value)||0;
    const entered=cash+card+gpay, balance=gt-entered;
    document.getElementById('split_gt_label').textContent=fmt(gt);
    document.getElementById('split_entered_total').textContent=fmt(entered);
    const balEl=document.getElementById('split_balance_due'),labEl=document.getElementById('split_bal_label');
    balEl.className='fw-bold fs-15';
    if(Math.abs(balance)<0.01){balEl.textContent='✓ Fully Settled';labEl.textContent='Status';balEl.classList.add('bal-ok');}
    else if(balance>0){balEl.textContent=fmt(balance)+' still due';labEl.textContent='Balance Due';balEl.classList.add('bal-due');}
    else{balEl.textContent=fmt(Math.abs(balance))+' excess';labEl.textContent='Overpaid';balEl.classList.add('bal-over');}
}
function autoFill(method){
    const gt=getGrandTotal(),cash=parseFloat(document.getElementById('cash_amount').value)||0,card=parseFloat(document.getElementById('card_amount').value)||0,gpay=parseFloat(document.getElementById('gpay_amount').value)||0;
    const rem=method==='cash'?Math.max(0,gt-card-gpay):method==='card'?Math.max(0,gt-cash-gpay):Math.max(0,gt-cash-card);
    document.getElementById(method+'_amount').value=rem.toFixed(2);onSplitInput();
}
function getActivePaidAmount(){
    if(currentPay==='credit')return 0;
    if(currentPay==='multiple')return(parseFloat(document.getElementById('cash_amount').value)||0)+(parseFloat(document.getElementById('card_amount').value)||0)+(parseFloat(document.getElementById('gpay_amount').value)||0);
    if(currentPay==='card')return parseFloat(document.getElementById('paid_amount_card').value)||0;
    if(currentPay==='gpay')return parseFloat(document.getElementById('paid_amount_gpay').value)||0;
    return parseFloat(document.getElementById('paid_amount').value)||0;
}

// ── Preload existing sale items ────────────────────────────────────────────────
function preloadItems() {
    EXISTING_ITEMS.forEach(item => {
        const dr=getDailyRate(item.metal_type,item.purity)||parseFloat(item.daily_rate_used||0);
        const grossWt=parseFloat(item.gross_weight)||0, netWt=parseFloat(item.net_weight)||grossWt;
        const wPct=parseFloat(item.wastage_percent)||0, wWt=parseFloat(item.wastage_weight)||0;
        const wVal=dr>0?parseFloat((dr*wWt).toFixed(2)):0;
        const mCost=parseFloat(item.metal_cost)||(dr>0?parseFloat((dr*netWt).toFixed(2)):0);
        cartRowIdx++;
        const row={
            _idx:cartRowIdx, sale_item_id:item.id, stock_item_id:item.stock_item_id,
            stock_item_ids:[item.stock_item_id], db_tag_nos:[item.tag_no],
            tag_no:item.tag_no, product_name:item.product_name, product_type:item.product_type??'',
            metal_type:item.metal_type??'', purity:item.purity??'', hsn_code:item.hsn_code??'',
            huid_number:item.huid_number??'', gross_weight:grossWt, net_weight:netWt,
            wastage_percent:wPct, wastage_weight:wWt, wastage_value:wVal,
            daily_rate:dr, daily_rate_used:dr, metal_cost:mCost,
            making_charge_type:item.making_charge_type??'per_gram',
            making_charge_rate:parseFloat(item.making_charge_rate)||0,
            unit_price:parseFloat(item.unit_price),
            making_charge:parseFloat(item.making_charge)||0,
            discount:parseFloat(item.discount)||0,
            cgst_rate:parseFloat(item.cgst_rate)||1.5,
            sgst_rate:parseFloat(item.sgst_rate)||1.5,
        };
        cartItems.push(row); appendCartRow(row);
    });

    // Restore bill discount
    const itemDiscSum=cartItems.reduce((a,i)=>a+(i.discount||0),0);
    const billDisc=Math.max(0,parseFloat('{{ $sale->discount_amount ?? 0 }}')-itemDiscSum);
    if(billDisc>0){headerDiscAmt=parseFloat(billDisc.toFixed(2));document.getElementById('header_disc_amt').value=headerDiscAmt.toFixed(2);}

    recalcAll(); updateBadge();

    if(currentPay==='multiple')refreshSplitSummary();
    if(currentPay==='credit')document.getElementById('credit_display').textContent=fmt(getGrandTotal());
    calcChange();

    // ✅ Preload existing OJ items from DB if any
    // NOTE: do NOT set dataset.manual yet — OJ sync needs to update paid amount first
    if (EXISTING_OJ_ITEMS && EXISTING_OJ_ITEMS.length > 0) {
        toggleOldJewellery(); // enable panel (sets ojEnabled=true)
        // Remove auto-added empty row
        ojItems = [];
        document.getElementById('ojRows').innerHTML = '';
        EXISTING_OJ_ITEMS.forEach(oj => preloadOJRow(oj));
        updateOJFooter();  // sets ojExchangeTotal
        updateOJDisplay(); // updates Grand Total box to show balance
        syncPaymentWithOJ(); // ✅ updates paid amount to balance (manual flag NOT set yet)
        updateOJBadge();
    }

    // NOW mark payment fields as manual — after OJ has correctly set the balance
    document.getElementById('paid_amount').dataset.manual='1';
    document.getElementById('paid_amount_card').dataset.manual='1';
    document.getElementById('paid_amount_gpay').dataset.manual='1';
}

// ── Search ─────────────────────────────────────────────────────────────────────
function debounceSearch(val){clearTimeout(searchTimer);activeIdx=-1;if(!val.trim()){hideDropdown();return;}searchTimer=setTimeout(()=>fetchStock(val),240);}
function fetchStock(q){fetch(`{{ route('sales.searchStock') }}?q=${encodeURIComponent(q)}`,{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(renderDropdown).catch(()=>{});}
function renderDropdown(items){
    const dd=document.getElementById('searchDropdown');
    if(!items.length){dd.innerHTML=`<div class="search-item text-muted fs-12 justify-content-center py-3">No matching items found</div>`;dd.classList.remove('d-none');return;}
    dd.innerHTML=items.map((item,i)=>{
        const dr=getDailyRate(item.metal_type,item.purity),grossWt=parseFloat(item.gross_weight)||0;
        const netWt=parseFloat(item.net_weight)||grossWt,wPct=parseFloat(item.wastage_percent)||0;
        const wWt=parseFloat(item.wastage_weight)||0,wVal=dr>0?dr*wWt:0;
        const mVal=dr>0?dr*netWt:0,mcType=item.making_charge_type||'per_gram';
        const mcRate=parseFloat(item.making_charge_rate)||0,mcAmt=mcType==='per_gram'?netWt*mcRate:mcRate;
        const preview=mVal+wVal+mcAmt;
        return `<div class="search-item" data-i="${i}" onclick='addToCart(${JSON.stringify(item).replace(/'/g,"&#39;")})' onmouseenter="activeIdx=${i}">
            <span class="tag-badge">${item.tag_no}</span>
            <div class="flex-grow-1 overflow-hidden">
                <div class="fw-semibold fs-13 text-truncate">${item.product_name}</div>
                <div class="fs-11 text-muted d-flex flex-wrap gap-1 mt-1">
                    <span>${item.metal_type??''} ${item.purity?'· '+item.purity:''}</span>
                    <span>· Gross:<strong>${grossWt.toFixed(3)}g</strong></span><span>· Net:<strong>${netWt.toFixed(3)}g</strong></span>
                    ${wPct>0?`<span class="wastage-chip">Wastage:${wPct}%·${wWt.toFixed(3)}g${wVal>0?'·'+fmt(wVal):''}</span>`:''}
                    ${dr>0?`<span class="rate-chip">₹${Math.round(dr).toLocaleString('en-IN')}/g</span>`:''}
                    ${mcRate>0?`<span class="making-chip">${mcType==='per_gram'?`₹${mcRate}/g`:`₹${mcRate}/pc`} making</span>`:''}
                </div>
            </div>
            <div class="text-end flex-shrink-0"><div class="fw-bold fs-14 text-success">${preview>0?fmt(preview):(item.sale_price>0?fmt(item.sale_price):'—')}</div></div>
        </div>`;
    }).join('');
    dd.classList.remove('d-none');
}
function hideDropdown(){document.getElementById('searchDropdown').classList.add('d-none');activeIdx=-1;}
function clearSearch(){document.getElementById('tagSearch').value='';hideDropdown();}
function handleSearchKey(e){
    const dd=document.getElementById('searchDropdown'),its=dd.querySelectorAll('.search-item[data-i]');
    if(!its.length)return;
    if(e.key==='ArrowDown'){e.preventDefault();activeIdx=Math.min(activeIdx+1,its.length-1);its.forEach((el,i)=>el.classList.toggle('active-search',i===activeIdx));}
    else if(e.key==='ArrowUp'){e.preventDefault();activeIdx=Math.max(activeIdx-1,0);its.forEach((el,i)=>el.classList.toggle('active-search',i===activeIdx));}
    else if(e.key==='Enter'&&activeIdx>=0){e.preventDefault();its[activeIdx]?.click();}
    else if(e.key==='Escape')hideDropdown();
}
document.addEventListener('click',e=>{if(!e.target.closest('#tagSearch')&&!e.target.closest('#searchDropdown'))hideDropdown();});

// ── Add to cart ────────────────────────────────────────────────────────────────
function addToCart(item) {
    const ids=item.stock_item_ids||[item.id];
    const dup=cartItems.find(c=>(c.stock_item_ids||[c.stock_item_id]).some(id=>ids.includes(id)));
    if(dup){showToast('Tag '+item.tag_no+' already in cart!','error');clearSearch();return;}
    const dr=getDailyRate(item.metal_type,item.purity);
    const grossWt=parseFloat(item.gross_weight)||0, netWt=parseFloat(item.net_weight)||grossWt;
    const wPct=parseFloat(item.wastage_percent)||0, wWt=parseFloat(item.wastage_weight)||0;
    const wVal=dr>0?parseFloat((dr*wWt).toFixed(2)):0, mCost=dr>0?parseFloat((dr*netWt).toFixed(2)):0;
    const mcType=item.making_charge_type||'per_gram', mcRate=parseFloat(item.making_charge_rate)||0;
    const mcAmt=parseFloat(item.making_charge_amt)||(mcType==='per_gram'?netWt*mcRate:mcRate);
    const uPrice=mCost+wVal;
    cartRowIdx++;
    const row={
        _idx:cartRowIdx, sale_item_id:null, stock_item_id:item.id,
        stock_item_ids:item.stock_item_ids||[item.id], db_tag_nos:item.db_tag_nos||[item.tag_no],
        tag_no:item.tag_no, product_name:item.product_name, product_type:item.product_type??'',
        metal_type:item.metal_type??'', purity:item.purity??'', hsn_code:item.hsn_code??'',
        huid_number:item.huid_number??'', gross_weight:grossWt, net_weight:netWt,
        wastage_percent:wPct, wastage_weight:wWt, wastage_value:wVal,
        daily_rate:dr, daily_rate_used:dr, metal_cost:mCost,
        making_charge_type:mcType, making_charge_rate:mcRate,
        unit_price:parseFloat(uPrice.toFixed(2)), making_charge:parseFloat(mcAmt.toFixed(2)),
        discount:0, cgst_rate:1.5, sgst_rate:1.5,
    };
    cartItems.push(row); appendCartRow(row); recalcAll(); clearSearch(); updateBadge();
    showToast(item.tag_no+' added ✓','success');
}

// ── Append cart row ───────────────────────────────────────────────────────────
function appendCartRow(row) {
    const idx=row._idx;
    document.getElementById('emptyCartRow')?.remove();
    const wCell=row.wastage_percent>0
        ?`<div class="fw-bold fs-13" style="color:#c2410c">${row.wastage_percent}%</div><div class="fs-11 text-muted mt-1">${row.wastage_weight.toFixed(3)}g</div>${row.wastage_value>0?`<div class="fs-11 fw-bold mt-1" style="color:#d97706">${fmt(row.wastage_value)}</div><div class="fs-10 text-muted">@ ₹${Math.round(row.daily_rate).toLocaleString('en-IN')}/g</div>`:''}`
        :`<span class="wastage-none">No wastage</span>`;
    const rateHtml=row.daily_rate>0
        ?`<span class="rate-chip">₹${Math.round(row.daily_rate).toLocaleString('en-IN')}/g</span><div class="fs-11 text-muted mt-1">Metal:<strong class="text-primary">₹${Math.round(row.metal_cost).toLocaleString('en-IN')}</strong></div>${row.wastage_value>0?`<div class="fs-10" style="color:#d97706">+Wastage:₹${Math.round(row.wastage_value).toLocaleString('en-IN')}</div>`:''}<div class="fs-10 text-muted">${row.net_weight.toFixed(3)}g×₹${Math.round(row.daily_rate)}</div>`
        :`<span class="text-muted fs-11">No rate</span>`;
    const mkBadge=row.making_charge_rate>0?`<div class="mt-1"><span class="making-chip">${row.making_charge_type==='per_gram'?`₹${row.making_charge_rate}/g`:`₹${row.making_charge_rate}/pc`}</span></div>`:'';
    const tr=document.createElement('tr');tr.id=`cart_row_${idx}`;tr.dataset.idx=idx;
    tr.innerHTML=`
        <td><div class="row-num-badge">${cartItems.length}</div></td>
        <td><span class="tag-badge">${row.tag_no}</span>${row.huid_number?`<div class="fs-10 text-muted mt-1" style="word-break:break-all">${row.huid_number}</div>`:''}<div class="fs-10 mt-1" style="color:${row.sale_item_id?'#94a3b8':'#10b981'}">${row.sale_item_id?'existing':'new'}</div></td>
        <td><div class="fw-semibold fs-12">${row.product_name}</div><div class="fs-10 text-muted">${row.product_type}</div>${row.hsn_code?`<div class="fs-10 text-muted">HSN:${row.hsn_code}</div>`:''}</td>
        <td><span class="badge bg-soft-warning text-warning" style="font-size:10px">${row.metal_type}</span><div class="fs-10 text-muted mt-1">${row.purity}</div></td>
        <td><div class="fw-semibold fs-12">${row.gross_weight.toFixed(3)} <span class="text-muted fs-10">g gross</span></div><div class="mt-1"><span class="net-wt-chip">Net:${row.net_weight.toFixed(3)}g</span></div></td>
        <td class="wastage-cell">${wCell}</td>
        <td>${rateHtml}</td>
        <td><input type="number" class="form-control" id="price_${idx}" value="${row.unit_price.toFixed(2)}" step="0.01" min="0" style="width:110px" oninput="updateField(${idx},'unit_price',this.value)"><div class="fs-10 text-muted mt-1">metal+wastage</div></td>
        <td><input type="number" class="form-control" id="making_${idx}" value="${row.making_charge.toFixed(2)}" step="0.01" min="0" style="width:105px" oninput="updateField(${idx},'making_charge',this.value)">${mkBadge}</td>
        <td><input type="number" class="form-control" id="disc_${idx}" value="${row.discount}" step="0.01" min="0" style="width:90px" oninput="updateField(${idx},'discount',this.value)"></td>
        <td><div class="input-group" style="width:78px"><input type="number" class="form-control" id="cgst_${idx}" value="${row.cgst_rate}" step="0.01" min="0" oninput="updateField(${idx},'cgst_rate',this.value)"><span class="input-group-text px-1 fs-10">%</span></div></td>
        <td><div class="input-group" style="width:78px"><input type="number" class="form-control" id="sgst_${idx}" value="${row.sgst_rate}" step="0.01" min="0" oninput="updateField(${idx},'sgst_rate',this.value)"><span class="input-group-text px-1 fs-10">%</span></div></td>
        <td><input type="text" class="form-control line-total-cell" id="line_total_${idx}" readonly style="width:110px"></td>
        <td><button type="button" class="btn-rm" onclick="removeFromCart(${idx})">✕</button></td>`;
    document.getElementById('cartRows').appendChild(tr);
    calcLineTotal(idx);
}

function updateField(idx,field,val){const item=cartItems.find(c=>c._idx===idx);if(!item)return;item[field]=parseFloat(val)||0;calcLineTotal(idx);recalcAll();}
function calcLineTotal(idx){
    const item=cartItems.find(c=>c._idx===idx);if(!item)return;
    const base=(item.unit_price||0)+(item.making_charge||0),ad=Math.max(0,base-(item.discount||0));
    const el=document.getElementById(`line_total_${idx}`);
    if(el)el.value=fmt(ad+ad*(item.cgst_rate||0)/100+ad*(item.sgst_rate||0)/100);
}
function removeFromCart(idx){
    cartItems=cartItems.filter(c=>c._idx!==idx);
    document.getElementById(`cart_row_${idx}`)?.remove();
    if(!cartItems.length)document.getElementById('cartRows').innerHTML=`<tr id="emptyCartRow"><td colspan="14" class="text-center py-4 text-muted fs-13">No items</td></tr>`;
    renumberRows();recalcAll();updateBadge();
}
function clearCart(){
    if(cartItems.length&&!confirm('Clear all items?'))return;
    cartItems=[];cartRowIdx=0;headerDiscAmt=0;
    document.getElementById('cartRows').innerHTML=`<tr id="emptyCartRow"><td colspan="14" class="text-center py-4 text-muted fs-13">No items</td></tr>`;
    document.getElementById('header_disc_pct').value='';document.getElementById('header_disc_amt').value='';
    recalcAll();updateBadge();
}
function renumberRows(){document.querySelectorAll('#cartRows tr[data-idx]').forEach((tr,i)=>{const nb=tr.querySelector('.row-num-badge');if(nb)nb.textContent=i+1;});}
function applyHeaderDiscount(source){
    const base=calcSubtotalBeforeHD();
    if(source==='pct'){const pct=parseFloat(document.getElementById('header_disc_pct').value)||0;headerDiscAmt=parseFloat(((base*pct)/100).toFixed(2));document.getElementById('header_disc_amt').value=headerDiscAmt.toFixed(2);}
    else{headerDiscAmt=parseFloat(document.getElementById('header_disc_amt').value)||0;document.getElementById('header_disc_pct').value=(base>0?(headerDiscAmt/base*100):0).toFixed(2);}
    recalcAll();
}
function calcSubtotalBeforeHD(){return cartItems.reduce((a,i)=>a+Math.max(0,(i.unit_price||0)+(i.making_charge||0)-(i.discount||0)),0);}

// ── Master recalc ──────────────────────────────────────────────────────────────
function recalcAll(){
    let tGW=0,tNW=0,tWW=0,tWV=0,sMV=0,sP=0,sMk=0,sD=0,sCg=0,sSg=0;
    cartItems.forEach(item=>{
        tGW+=item.gross_weight||0;tNW+=item.net_weight||0;tWW+=item.wastage_weight||0;tWV+=item.wastage_value||0;
        sMV+=(item.daily_rate||0)*(item.net_weight||0);sP+=item.unit_price||0;sMk+=item.making_charge||0;sD+=item.discount||0;
        const base=(item.unit_price||0)+(item.making_charge||0),ad=Math.max(0,base-(item.discount||0));
        sCg+=ad*(item.cgst_rate||0)/100;sSg+=ad*(item.sgst_rate||0)/100;
    });
    const sub=calcSubtotalBeforeHD(),tax=Math.max(0,sub-headerDiscAmt);
    let fCg=sCg,fSg=sSg;
    if(headerDiscAmt>0&&sub>0){const r=tax/sub;fCg=sCg*r;fSg=sSg*r;}
    const rawGT=tax+fCg+fSg;

    document.getElementById('foot_weight').textContent=tGW.toFixed(3)+' g';
    document.getElementById('foot_price').textContent=fmtInt(sP);
    document.getElementById('foot_making').textContent=fmtInt(sMk);
    document.getElementById('foot_discount').textContent=sD>0?'- '+fmt(sD):'₹0';
    document.getElementById('foot_total').textContent=fmt(rawGT);
    if(tWW>0)document.getElementById('foot_wastage').innerHTML=`<span class="wastage-chip">${tWW.toFixed(3)}g</span>${tWV>0?`<div class="fs-10 text-muted mt-1">${fmt(tWV)}</div>`:''}`;
    else document.getElementById('foot_wastage').textContent='—';

    document.getElementById('sum_items').textContent=cartItems.length;
    document.getElementById('sum_weight').textContent=tGW.toFixed(3)+' g';
    document.getElementById('sum_net_weight').textContent=tNW.toFixed(3)+' g';
    document.getElementById('sum_metal_value').textContent=fmt(sMV);
    document.getElementById('sum_wastage_value_row').textContent=fmt(tWV);
    document.getElementById('sum_making').textContent=fmt(sMk);
    document.getElementById('sum_item_disc').textContent='- '+fmt(sD);
    document.getElementById('sum_header_disc').textContent='- '+fmt(headerDiscAmt);
    document.getElementById('sum_taxable').textContent=fmt(tax);
    document.getElementById('sum_cgst').textContent=fmt(fCg);
    document.getElementById('sum_sgst').textContent=fmt(fSg);
    document.getElementById('sum_wastage_wt').textContent=tWW.toFixed(3)+' g';
    document.getElementById('sum_wastage_val').textContent=fmt(tWV);

    // ✅ Store raw GT in data-raw — OJ reads this
    const sumTotalEl=document.getElementById('sum_total');
    sumTotalEl.dataset.raw=rawGT;
    if(typeof ojEnabled==='undefined'||!ojEnabled){
        sumTotalEl.textContent=fmt(rawGT);
        sumTotalEl.style.color='';
    } else {
        updateOJDisplay();
    }

    const gt=getGrandTotal();
    if(currentPay==='cash'){const el=document.getElementById('paid_amount');if(!el.dataset.manual)el.value=gt.toFixed(2);calcChange();}
    if(currentPay==='card'){const el=document.getElementById('paid_amount_card');if(!el.dataset.manual)el.value=gt.toFixed(2);}
    if(currentPay==='gpay'){const el=document.getElementById('paid_amount_gpay');if(!el.dataset.manual)el.value=gt.toFixed(2);}
    if(currentPay==='multiple')refreshSplitSummary();
    if(currentPay==='credit')document.getElementById('credit_display').textContent=fmt(gt);
}

function updateBadge(){const n=cartItems.length;document.getElementById('itemCountBadge').textContent=n+' item'+(n!==1?'s':'');}

// ── Build payload ──────────────────────────────────────────────────────────────
function buildPayload(){
    return{
        _token:document.querySelector('[name="_token"]').value,
        contact_id:document.getElementById('contact_id').value,
        sale_date:document.getElementById('sale_date').value,
        sale_time:new Date().toTimeString().slice(0,8),
        payment_type:currentPay,
        sales_person_id:document.getElementById('sales_person_id').value,
        discount_percent:parseFloat(document.getElementById('header_disc_pct').value)||0,
        discount_amount:headerDiscAmt,
        paid_amount:getActivePaidAmount(),
        cash_amount:parseFloat(document.getElementById('cash_amount')?.value)||0,
        card_amount:parseFloat(document.getElementById(currentPay==='card'?'paid_amount_card':'card_amount')?.value)||0,
        gpay_amount:parseFloat(document.getElementById(currentPay==='gpay'?'paid_amount_gpay':'gpay_amount')?.value)||0,
        card_last4:document.getElementById('card_last4')?.value||'',
        card_bank:document.getElementById('card_bank')?.value||'',
        card_txn_id:document.getElementById('card_txn_id')?.value||'',
        card_holder_name:document.getElementById('card_holder_name')?.value||'',
        upi_txn_id:document.getElementById('upi_txn_id')?.value||'',
        upi_id:document.getElementById('upi_id')?.value||'',
        upi_payer_name:document.getElementById('upi_payer_name')?.value||'',
        upi_bank_ref:document.getElementById('upi_bank_ref')?.value||'',
        split_card_last4:document.getElementById('split_card_last4')?.value||'',
        split_card_txn_id:document.getElementById('split_card_txn_id')?.value||'',
        split_upi_txn_id:document.getElementById('split_upi_txn_id')?.value||'',
        split_upi_id:document.getElementById('split_upi_id')?.value||'',
        notes:document.getElementById('notes').value.trim(),
        // OJ fields appended by OJ module patch below
        items:cartItems.map(item=>({
            sale_item_id:item.sale_item_id??null,
            stock_item_id:item.stock_item_id,
            stock_item_ids:item.stock_item_ids||[item.stock_item_id],
            db_tag_nos:item.db_tag_nos||[item.tag_no],
            tag_no:item.tag_no, product_name:item.product_name,
            product_type:item.product_type??'', metal_type:item.metal_type??'',
            purity:item.purity??'', huid_number:item.huid_number??'', pieces:1,
            gross_weight:item.gross_weight, net_weight:item.net_weight,
            wastage_percent:item.wastage_percent||0, wastage_weight:item.wastage_weight||0,
            daily_rate_used:item.daily_rate_used||0, metal_cost:item.metal_cost||0,
            making_charge_type:item.making_charge_type, making_charge_rate:item.making_charge_rate||0,
            unit_price:item.unit_price, making_charge:item.making_charge||0,
            discount:item.discount||0, cgst_rate:item.cgst_rate||1.5, sgst_rate:item.sgst_rate||1.5,
        })),
    };
}

// ── Submit ─────────────────────────────────────────────────────────────────────
document.getElementById('saleForm').addEventListener('submit',function(e){
    e.preventDefault();
    if(!cartItems.length){showToast('Add at least one item!','error');return;}
    if(currentPay==='multiple'){
        const entered=getActivePaidAmount();
        if(Math.abs(entered-getGrandTotal())>1){showToast(`Split total ${fmt(entered)} ≠ Grand Total ${fmt(getGrandTotal())}. Use "↙ fill" to fix.`,'error');return;}
    }
    const btn=document.getElementById('submitBtn'),sp=document.getElementById('btnSpinner'),bi=document.getElementById('btnIcon'),bt=document.getElementById('btnText');
    btn.disabled=true;sp.classList.remove('d-none');bi.classList.add('d-none');bt.textContent='Updating...';
    fetch('{{ route("sales.update", $sale) }}',{
        method:'PUT',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('[name="_token"]').value,'Accept':'application/json'},
        body:JSON.stringify(buildPayload()),
    })
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({data})=>{
        btn.disabled=false;sp.classList.add('d-none');bi.classList.remove('d-none');bt.textContent='💾 Update Sale';
        if(data.status==='success'){showToast(data.message,'success');setTimeout(()=>window.location.href=data.redirect,1500);}
        else if(data.errors)showToast(Object.values(data.errors)[0][0],'error');
        else showToast(data.message||'Something went wrong!','error');
    })
    .catch(()=>{btn.disabled=false;sp.classList.add('d-none');bi.classList.remove('d-none');bt.textContent='💾 Update Sale';showToast('Network error. Try again.','error');});
});

document.addEventListener('DOMContentLoaded',()=>preloadItems());
</script>

{{-- ════════════════════════════════════════════════
     OLD JEWELLERY EXCHANGE MODULE
     Same as create page — fully isolated from cart
     Extra: preloadOJRow() to restore saved OJ items
     ════════════════════════════════════════════════ --}}
<script>
let ojEnabled       = false;
let ojItems         = [];
let ojRowIdx        = 0;
let ojExchangeTotal = 0;

const OJ_PURITIES = {
    gold:     ['24K (99.9%)','22K (91.6%)','18K (75%)','14K (58.5%)','Other'],
    silver:   ['99.9%','92.5% (Sterling)','80%','Other'],
    platinum: ['95%','90%','Other'],
};

// ── Toggle panel ───────────────────────────────────────────────────────────────
function toggleOldJewellery(){
    ojEnabled=!ojEnabled;
    const panel=document.getElementById('oldJewelleryPanel');
    const btn=document.getElementById('ojToggleBtn');
    const hint=document.getElementById('ojToggleHint');
    if(ojEnabled){
        panel.classList.remove('d-none');
        btn.innerHTML='<i class="feather-refresh-cw me-2"></i>Old Jewellery: ON';
        btn.classList.add('oj-active');
        hint.textContent='Add old jewellery items below. Exchange value deducted from bill.';
        if(ojItems.length===0)addOldJewelleryRow();
    } else {
        panel.classList.add('d-none');
        btn.innerHTML='<i class="feather-refresh-cw me-2"></i>Enable Old Jewellery Exchange';
        btn.classList.remove('oj-active');
        hint.textContent='Customer exchanging old gold/silver? Enable to add & deduct from bill.';
        ojExchangeTotal=0;
        updateOJDisplay();
    }
    syncPaymentWithOJ();
}

// ── Add new OJ row ─────────────────────────────────────────────────────────────
function addOldJewelleryRow(){
    ojRowIdx++;
    const idx=ojRowIdx;
    document.getElementById('ojEmptyRow')?.remove();
    const purityOptions=OJ_PURITIES.gold.map(p=>`<option value="${p}">${p}</option>`).join('');
    const tr=document.createElement('tr');
    tr.id=`oj_row_${idx}`;tr.dataset.ojIdx=idx;tr.style.background='#fffde7';
    tr.innerHTML=`
        <td><div class="oj-row-num" id="oj_rn_${idx}">${ojItems.length+1}</div></td>
        <td><input type="text" class="form-control oj-input" id="oj_desc_${idx}" placeholder="e.g. Gold Necklace, Ring..." style="min-width:120px"></td>
        <td>
            <select class="form-select oj-select mb-1" id="oj_metal_${idx}" style="min-width:90px" onchange="ojMetalChanged(${idx})">
                <option value="gold">Gold</option><option value="silver">Silver</option><option value="platinum">Platinum</option>
            </select>
            <select class="form-select oj-select" id="oj_purity_${idx}" style="min-width:90px" onchange="ojRecalcRow(${idx})">${purityOptions}</select>
        </td>
        <td><input type="number" class="form-control oj-input" id="oj_gross_${idx}" placeholder="0.000" step="0.001" min="0" style="min-width:90px" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted mt-1">grams</div></td>
        <td><input type="number" class="form-control oj-input" id="oj_dust_${idx}" placeholder="0.000" step="0.001" min="0" style="min-width:90px" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted mt-1">stone / dust</div></td>
        <td><input type="text" class="form-control oj-net-wt" id="oj_net_${idx}" readonly placeholder="0.000 g"></td>
        <td>
            <div><span class="oj-rate-chip" id="oj_rate_chip_${idx}">${getOJRate('gold')>0?'₹'+Math.round(getOJRate('gold')).toLocaleString('en-IN')+'/g':'No rate'}</span><div class="fs-10 text-muted mt-1">daily rate</div></div>
            <input type="number" class="form-control oj-input mt-1" id="oj_custom_rate_${idx}" placeholder="Override rate" step="1" min="0" style="min-width:90px" oninput="ojRecalcRow(${idx})">
            <div class="fs-10 text-muted">custom (optional)</div>
        </td>
        <td class="oj-value-cell"><div class="fw-bold fs-13" id="oj_value_${idx}">₹0.00</div><div class="fs-10 text-muted mt-1" id="oj_value_detail_${idx}"></div></td>
        <td><select class="form-select oj-select" id="oj_condition_${idx}" style="min-width:80px;font-size:11px"><option value="good">Good</option><option value="fair">Fair</option><option value="melting" selected>For Melting</option><option value="broken">Broken</option></select></td>
        <td><input type="text" class="form-control oj-input" id="oj_notes_${idx}" placeholder="Notes..." style="min-width:80px;font-size:11px"></td>
        <td><button type="button" class="btn-rm" onclick="removeOJRow(${idx})">✕</button></td>`;
    document.getElementById('ojRows').appendChild(tr);
    ojItems.push({_idx:idx,description:'',metal:'gold',purity:OJ_PURITIES.gold[0],gross_weight:0,dust_weight:0,net_weight:0,exchange_rate:0,exchange_value:0,condition:'melting',notes:''});
    ojRecalcRow(idx);ojRenumber();updateOJBadge();
}

// ✅ Preload OJ row from existing DB data (edit mode)
function preloadOJRow(oj) {
    ojRowIdx++;
    const idx = ojRowIdx;
    const metal  = oj.metal_type || 'gold';
    const purity = oj.purity || OJ_PURITIES[metal]?.[0] || '';
    const purityOptions = (OJ_PURITIES[metal] || ['Other']).map(p =>
        `<option value="${p}" ${p === purity ? 'selected' : ''}>${p}</option>`
    ).join('');

    const tr = document.createElement('tr');
    tr.id = `oj_row_${idx}`; tr.dataset.ojIdx = idx; tr.style.background = '#fffde7';
    tr.innerHTML = `
        <td><div class="oj-row-num" id="oj_rn_${idx}">${ojItems.length + 1}</div></td>
        <td><input type="text" class="form-control oj-input" id="oj_desc_${idx}" placeholder="e.g. Gold Necklace..." style="min-width:120px" value="${oj.description || ''}"></td>
        <td>
            <select class="form-select oj-select mb-1" id="oj_metal_${idx}" style="min-width:90px" onchange="ojMetalChanged(${idx})">
                <option value="gold" ${metal==='gold'?'selected':''}>Gold</option>
                <option value="silver" ${metal==='silver'?'selected':''}>Silver</option>
                <option value="platinum" ${metal==='platinum'?'selected':''}>Platinum</option>
            </select>
            <select class="form-select oj-select" id="oj_purity_${idx}" style="min-width:90px" onchange="ojRecalcRow(${idx})">${purityOptions}</select>
        </td>
        <td><input type="number" class="form-control oj-input" id="oj_gross_${idx}" placeholder="0.000" step="0.001" min="0" style="min-width:90px" value="${oj.gross_weight || 0}" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted mt-1">grams</div></td>
        <td><input type="number" class="form-control oj-input" id="oj_dust_${idx}" placeholder="0.000" step="0.001" min="0" style="min-width:90px" value="${oj.dust_weight || 0}" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted mt-1">stone / dust</div></td>
        <td><input type="text" class="form-control oj-net-wt" id="oj_net_${idx}" readonly placeholder="0.000 g" value="${parseFloat(oj.net_weight || 0).toFixed(3)} g"></td>
        <td>
            <div><span class="oj-rate-chip" id="oj_rate_chip_${idx}">${getOJRate(metal, purity) > 0 ? '₹' + Math.round(getOJRate(metal, purity)).toLocaleString('en-IN') + '/g' : 'No rate'}</span><div class="fs-10 text-muted mt-1">daily rate</div></div>
            <input type="number" class="form-control oj-input mt-1" id="oj_custom_rate_${idx}" placeholder="Override rate" step="1" min="0" style="min-width:90px"
                   value="${oj.exchange_rate && oj.exchange_rate !== getOJRate(metal, purity) ? oj.exchange_rate : ''}"
                   oninput="ojRecalcRow(${idx})">
            <div class="fs-10 text-muted">custom (optional)</div>
        </td>
        <td class="oj-value-cell">
            <div class="fw-bold fs-13" id="oj_value_${idx}">${fmt(oj.exchange_value || 0)}</div>
            <div class="fs-10 text-muted mt-1" id="oj_value_detail_${idx}"></div>
        </td>
        <td>
            <select class="form-select oj-select" id="oj_condition_${idx}" style="min-width:80px;font-size:11px">
                <option value="good" ${oj.condition==='good'?'selected':''}>Good</option>
                <option value="fair" ${oj.condition==='fair'?'selected':''}>Fair</option>
                <option value="melting" ${oj.condition==='melting'?'selected':''}>For Melting</option>
                <option value="broken" ${oj.condition==='broken'?'selected':''}>Broken</option>
            </select>
        </td>
        <td><input type="text" class="form-control oj-input" id="oj_notes_${idx}" placeholder="Notes..." style="min-width:80px;font-size:11px" value="${oj.notes || ''}"></td>
        <td><button type="button" class="btn-rm" onclick="removeOJRow(${idx})">✕</button></td>`;

    document.getElementById('ojRows').appendChild(tr);
    ojItems.push({
        _idx: idx, description: oj.description || '', metal, purity,
        gross_weight: parseFloat(oj.gross_weight || 0),
        dust_weight:  parseFloat(oj.dust_weight  || 0),
        net_weight:   parseFloat(oj.net_weight   || 0),
        exchange_rate:  parseFloat(oj.exchange_rate  || 0),
        exchange_value: parseFloat(oj.exchange_value || 0),
        condition: oj.condition || 'melting', notes: oj.notes || '',
    });
    ojRenumber(); updateOJBadge();
}

function ojMetalChanged(idx){
    const metal=document.getElementById(`oj_metal_${idx}`).value;
    const purSel=document.getElementById(`oj_purity_${idx}`);
    purSel.innerHTML=(OJ_PURITIES[metal]||['Other']).map(p=>`<option value="${p}">${p}</option>`).join('');
    ojRecalcRow(idx);
}

function getOJRate(metal, purity){
    if(!metal)return 0;
    let r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metal.toLowerCase()&&purity&&x.purity&&x.purity.toLowerCase()===purity.toLowerCase());
    if(!r)r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metal.toLowerCase());
    return r?r.rate:0;
}

function ojRecalcRow(idx){
    const item=ojItems.find(x=>x._idx===idx);if(!item)return;
    const metal=document.getElementById(`oj_metal_${idx}`)?.value||'gold';
    const purity=document.getElementById(`oj_purity_${idx}`)?.value||'';
    const grossWt=parseFloat(document.getElementById(`oj_gross_${idx}`)?.value)||0;
    const dustWt=parseFloat(document.getElementById(`oj_dust_${idx}`)?.value)||0;
    const customRate=parseFloat(document.getElementById(`oj_custom_rate_${idx}`)?.value)||0;
    const netWt=Math.max(0,grossWt-dustWt);
    const dailyRate=getOJRate(metal,purity);
    const rateToUse=customRate>0?customRate:dailyRate;
    const exchVal=parseFloat((netWt*rateToUse).toFixed(2));
    const chip=document.getElementById(`oj_rate_chip_${idx}`);
    if(chip){chip.textContent=dailyRate>0?'₹'+Math.round(dailyRate).toLocaleString('en-IN')+'/g':'No rate';chip.style.background=dailyRate>0?'#fef3c7':'#fee2e2';chip.style.color=dailyRate>0?'#92400e':'#b91c1c';}
    const netEl=document.getElementById(`oj_net_${idx}`);if(netEl)netEl.value=netWt.toFixed(3)+' g';
    const valEl=document.getElementById(`oj_value_${idx}`),detailEl=document.getElementById(`oj_value_detail_${idx}`);
    if(valEl)valEl.textContent=fmt(exchVal);
    if(detailEl)detailEl.textContent=(rateToUse>0&&netWt>0)?`${netWt.toFixed(3)}g × ₹${Math.round(rateToUse).toLocaleString('en-IN')}${customRate>0?' (custom)':' (daily)'}` :'';
    item.metal=metal;item.purity=purity;item.gross_weight=grossWt;item.dust_weight=dustWt;item.net_weight=netWt;
    item.exchange_rate=rateToUse;item.exchange_value=exchVal;
    item.description=document.getElementById(`oj_desc_${idx}`)?.value||'';
    item.condition=document.getElementById(`oj_condition_${idx}`)?.value||'melting';
    item.notes=document.getElementById(`oj_notes_${idx}`)?.value||'';
    updateOJFooter();updateOJDisplay();syncPaymentWithOJ();
}

function removeOJRow(idx){
    ojItems=ojItems.filter(x=>x._idx!==idx);
    document.getElementById(`oj_row_${idx}`)?.remove();
    if(ojItems.length===0){
        document.getElementById('ojRows').innerHTML=`<tr id="ojEmptyRow"><td colspan="11" class="text-center py-4" style="color:#a16207;background:#fffde7"><i class="feather-refresh-cw d-block mb-1" style="font-size:28px;opacity:.3"></i><span class="fs-13">No old jewellery added yet — click <strong>Add Item</strong></span></td></tr>`;
    }
    ojRenumber();updateOJFooter();updateOJDisplay();syncPaymentWithOJ();updateOJBadge();
}
function ojRenumber(){document.querySelectorAll('#ojRows tr[data-oj-idx]').forEach((tr,i)=>{const nb=tr.querySelector('[id^="oj_rn_"]');if(nb)nb.textContent=i+1;});}
function updateOJFooter(){
    const tGross=ojItems.reduce((a,x)=>a+(x.gross_weight||0),0);
    const tDust=ojItems.reduce((a,x)=>a+(x.dust_weight||0),0);
    const tNet=ojItems.reduce((a,x)=>a+(x.net_weight||0),0);
    const tVal=ojItems.reduce((a,x)=>a+(x.exchange_value||0),0);
    document.getElementById('oj_foot_gross').textContent=tGross.toFixed(3)+' g';
    document.getElementById('oj_foot_dust').textContent=tDust.toFixed(3)+' g';
    document.getElementById('oj_foot_net').textContent=tNet.toFixed(3)+' g';
    document.getElementById('oj_foot_value').textContent=fmt(tVal);
    ojExchangeTotal=tVal;
}
function updateOJBadge(){const n=ojItems.length;document.getElementById('ojItemBadge').textContent=n+' item'+(n!==1?'s':'');}

// ✅ THE CORE FIX — Grand Total box shows balance when OJ is active
function updateOJDisplay(){
    const exchVal=ojEnabled?ojExchangeTotal:0;
    const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
    const balance=Math.max(0,rawGT-exchVal);
    document.getElementById('oj_exchange_total').textContent=fmt(exchVal);
    document.getElementById('oj_cart_total_ref').textContent=fmt(rawGT);
    document.getElementById('oj_balance_payable').textContent=fmt(balance);
    document.getElementById('ojTotalValueBadge').textContent=fmt(exchVal);
    document.getElementById('oj_balance_payable').style.color=balance<=0?'#dc2626':'#059669';
    const sumTotalEl=document.getElementById('sum_total');
    const gtLabelEl=document.getElementById('grand_total_label');
    const ojBreakdown=document.getElementById('oj_breakdown_row');
    const ojDeductEl=document.getElementById('sum_oj_deduction');
    if(ojEnabled&&exchVal>0){
        sumTotalEl.textContent=fmt(balance);
        sumTotalEl.style.color='#fbbf24';
        if(gtLabelEl)gtLabelEl.textContent='Payable (after exchange)';
        if(ojBreakdown)ojBreakdown.style.display='flex';
        if(ojDeductEl)ojDeductEl.textContent='- '+fmt(exchVal);
    } else {
        sumTotalEl.textContent=fmt(rawGT);
        sumTotalEl.style.color='';
        if(gtLabelEl)gtLabelEl.textContent='Grand Total';
        if(ojBreakdown)ojBreakdown.style.display='none';
        if(ojDeductEl)ojDeductEl.textContent='- ₹0.00';
    }
}

function syncPaymentWithOJ(){
    const exchVal=ojEnabled?ojExchangeTotal:0;
    const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
    const balance=exchVal>0?Math.max(0,rawGT-exchVal):rawGT;
    if(currentPay==='cash'){const el=document.getElementById('paid_amount');if(!el.dataset.manual){el.value=balance.toFixed(2);calcChange();}}
    if(currentPay==='card'){const el=document.getElementById('paid_amount_card');if(!el.dataset.manual)el.value=balance.toFixed(2);}
    if(currentPay==='gpay'){const el=document.getElementById('paid_amount_gpay');if(!el.dataset.manual)el.value=balance.toFixed(2);}
    if(currentPay==='credit')document.getElementById('credit_display').textContent=fmt(balance);
    if(currentPay==='multiple'){document.getElementById('split_gt_label').textContent=fmt(balance);refreshSplitSummary();}
}

function buildOJPayload(){
    if(!ojEnabled||ojItems.length===0)return[];
    return ojItems.map(item=>({
        description:document.getElementById(`oj_desc_${item._idx}`)?.value.trim()||'',
        metal_type:item.metal, purity:item.purity,
        gross_weight:item.gross_weight, dust_weight:item.dust_weight, net_weight:item.net_weight,
        exchange_rate:item.exchange_rate, exchange_value:item.exchange_value,
        condition:document.getElementById(`oj_condition_${item._idx}`)?.value||'melting',
        notes:document.getElementById(`oj_notes_${item._idx}`)?.value.trim()||'',
    }));
}

// Patch buildPayload to include OJ data
(function(){
    const _orig=buildPayload;
    buildPayload=function(){
        const base=_orig();
        base.old_jewellery_enabled=ojEnabled;
        base.old_jewellery_items=buildOJPayload();
        base.old_jewellery_exchange=ojEnabled?ojExchangeTotal:0;
        if(ojEnabled&&ojExchangeTotal>0)base.old_jewellery_exchange_total=ojExchangeTotal;
        return base;
    };
})();

// Warn if exchange > cart total
(function(){
    document.getElementById('saleForm').addEventListener('submit',function(){
        if(!ojEnabled||ojItems.length===0)return;
        const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
        if(ojExchangeTotal>rawGT)showToast(`⚠ Exchange value exceeds cart total by ${fmt(ojExchangeTotal-rawGT)}. Verify before confirming.`,'error');
    },true);
})();
</script>
@endpush