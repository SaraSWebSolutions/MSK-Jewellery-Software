{{-- resources/views/sales/create.blade.php --}}
@extends('layouts.app')
@section('title', 'New Sale — POS')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">New Sale — POS Billing</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Sales</a></li>
            <li class="breadcrumb-item">New Sale</li>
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
            <a href="{{ route('sales.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
    <form id="saleForm" novalidate>
        @csrf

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
                            <select id="contact_id" class="form-control select2-customer" style="flex:1;min-width:0">
                                <option value="">Walk-in Customer</option>
                                @foreach($contacts as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}@if($c->phone) ({{ $c->phone }})@endif</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary" onclick="openNewCustomerCanvas()"
                                    title="Add New Customer" style="border-radius:0 0.375rem 0.375rem 0;padding:0 12px">
                                <i class="feather-user-plus"></i>
                            </button>
                        </div>
                        <div id="customerCreditBadgeInline"></div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold fs-12">Sale Date <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-text"><i class="feather-calendar"></i></div>
                            <input type="date" id="sale_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold fs-12">Sales Person</label>
                        <div class="input-group">
                            <div class="input-group-text"><i class="feather-briefcase"></i></div>
                            <select id="sales_person_id" class="form-control">
                                <option value="">— Select —</option>
                                @foreach($salesPersons as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold fs-12">Notes</label>
                        <input type="text" id="notes" class="form-control" placeholder="Any notes...">
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4" id="customerPanelsRow">
            <div class="col-lg-8" id="customerPanelsLeft">
                <div id="customerAdvancePanel" class="d-none mb-3" style="border:1.5px solid #7F77DD;border-radius:12px;overflow:hidden;">
                    <div style="background:#534AB7;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div class="d-flex align-items-center gap-2">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" fill="#AFA9EC" opacity="0.4"/><circle cx="8" cy="8" r="4" fill="#CECBF6"/></svg>
                            <span class="fw-semibold text-white fs-14">Customer Advance Available</span>
                            <span id="advVoucherBadge" style="font-size:11px;background:rgba(255,255,255,0.15);color:#CECBF6;border:0.5px solid rgba(255,255,255,0.25);border-radius:20px;padding:2px 10px;">🎫 —</span>
                        </div>
                        <button type="button" onclick="clearAdvanceApplied()" style="font-size:11px;background:rgba(255,255,255,0.1);color:#CECBF6;border:0.5px solid rgba(255,255,255,0.2);border-radius:20px;padding:3px 12px;cursor:pointer;">✕ Remove</button>
                    </div>
                    <div style="background:#EEEDFE;padding:14px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:stretch;">
                        <div style="background:#fff;border:0.5px solid #AFA9EC;border-radius:8px;padding:10px 16px;flex:1;min-width:120px;text-align:center;">
                            <div style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#534AB7;font-weight:600;margin-bottom:4px;">Total Advance</div>
                            <div class="fw-bold fs-20" style="color:#7F77DD;" id="advTotalDisplay">₹0.00</div>
                        </div>
                        <div style="background:#fff;border:0.5px solid #AFA9EC;border-radius:8px;padding:10px 16px;flex:1;min-width:120px;text-align:center;">
                            <div style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#534AB7;font-weight:600;margin-bottom:4px;">Already Used</div>
                            <div class="fw-bold fs-20" style="color:#BA7517;" id="advUsedDisplay">₹0.00</div>
                        </div>
                        <div style="background:#EEEDFE;border:1.5px solid #534AB7;border-radius:8px;padding:10px 16px;flex:1;min-width:140px;text-align:center;">
                            <div style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#534AB7;font-weight:600;margin-bottom:4px;">Available Balance</div>
                            <div class="fw-bold fs-20" style="color:#3C3489;" id="advBalanceDisplay">₹0.00</div>
                            <div style="font-size:10px;color:#534AB7;margin-top:2px;">max you can apply</div>
                        </div>
                        <div style="flex-basis:100%;font-size:11px;color:#534AB7;display:flex;align-items:center;gap:4px;margin-top:2px;">
                            <i class="feather-info" style="font-size:12px;"></i>
                            Available balance is read-only. Enter the amount to apply in the <strong>Bill Summary</strong> section below.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4" id="customerPanelsRight"></div>
        </div>

        {{-- SECTION 2 — Cart --}}
        <div class="card stretch stretch-full mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="fw-bold mb-0">
                    <i class="feather-tag me-2 text-warning"></i>Scan / Search Item
                    <span class="badge bg-soft-warning text-warning ms-2" id="itemCountBadge">0 items</span>
                </h6>
                <div style="position:relative;width:100%;max-width:100%;">
                    <div class="input-group">
                        <div class="input-group-text bg-primary text-white border-0"><i class="feather-search"></i></div>
                        <input type="text" id="tagSearch" class="form-control border-primary"
                               placeholder="Scan tag no / search by product name or HUID..."
                               autocomplete="off"
                               oninput="debounceSearch(this.value)"
                               onkeydown="handleSearchKey(event)"
                               onkeypress="if(event.key==='Enter') event.preventDefault()">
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
                                <th style="min-width:130px">Wastage<div style="font-size:9px;color:#94a3b8;font-weight:400">% · grams · value ✏️ editable</div></th>
                                <th style="min-width:120px">Rate<div style="font-size:9px;color:#94a3b8;font-weight:400">metal value</div></th>
                                <th style="min-width:120px">Price (₹)<div style="font-size:9px;color:#94a3b8;font-weight:400">rate × net wt</div></th>
                                <th style="min-width:120px">Making (₹)<div style="font-size:9px;color:#94a3b8;font-weight:400">from stock config</div></th>
                                <th style="min-width:100px">Disc (₹)</th>
                                <th style="min-width:70px">Qty<div style="font-size:9px;color:#94a3b8;font-weight:400">pieces</div></th>
                                <th style="min-width:80px">CGST%</th>
                                <th style="min-width:80px">SGST%</th>
                                <th style="min-width:120px">Line Total</th>
                                <th style="width:36px"></th>
                            </tr>
                        </thead>
                        <tbody id="cartRows">
                            <tr id="emptyCartRow">
                                <td colspan="14" class="text-center py-5 text-muted">
                                    <i class="feather-shopping-cart d-block mb-2" style="font-size:36px;opacity:.2"></i>
                                    <span class="fs-14">Scan or search items above to add to cart</span>
                                </td>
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
            <button type="button" id="ojToggleBtn" class="btn btn-outline-warning fw-semibold px-4" onclick="toggleOldJewellery()" style="border-radius:20px;border-width:2px">
                <i class="feather-refresh-cw me-2"></i>Enable Old Jewellery Exchange
            </button>
            <span class="fs-12 text-muted" id="ojToggleHint">Customer exchanging old gold/silver? Enable to add &amp; deduct from bill.</span>
        </div>

        {{-- Old Jewellery Panel --}}
        <div id="oldJewelleryPanel" class="card stretch stretch-full mb-4 d-none" style="border:2px solid #d97706;">
            <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-bottom:2px solid #fde68a;">
                <h6 class="fw-bold mb-0" style="color:#92400e">
                    <i class="feather-refresh-cw me-2 text-warning"></i>Old Jewellery Exchange
                    <span class="badge ms-2 px-2 py-1" style="background:#fde68a;color:#78350f;font-size:11px" id="ojItemBadge">0 items</span>
                </h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-12 fw-semibold" style="color:#92400e">Exchange Value: <span id="ojTotalValueBadge" class="text-success fw-bold">₹0.00</span></span>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="addOldJewelleryRow()"><i class="feather-plus me-1"></i>Add Item</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleOldJewellery()"><i class="feather-x me-1"></i>Disable</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="ojTable">
                        <thead style="background:#fef9c3;">
                            <tr style="font-size:11px;color:#78350f;">
                                <th style="width:36px" class="text-center">#</th>
                                <th style="min-width:110px">Metal / Purity</th>
                                <th style="min-width:100px">Gross Wt (g)<div style="font-size:9px;font-weight:400;color:#a16207">customer provided</div></th>
                                <th style="min-width:100px">Dust / Stone Wt (g)<div style="font-size:9px;font-weight:400;color:#a16207">deductions</div></th>
                                <th style="min-width:100px">Net Wt (g)<div style="font-size:9px;font-weight:400;color:#a16207">auto-calc</div></th>
                                <th style="min-width:120px">Exchange Rate (₹/g)<div style="font-size:9px;font-weight:400;color:#a16207">from daily rate</div></th>
                                <th style="min-width:120px">Exchange Value (₹)<div style="font-size:9px;font-weight:400;color:#a16207">net wt × rate</div></th>
                                <th style="width:36px"></th>
                            </tr>
                        </thead>
                        <tbody id="ojRows">
                            <tr id="ojEmptyRow">
                                <td colspan="8" class="text-center py-4" style="color:#a16207;background:#fffde7">
                                    <i class="feather-refresh-cw d-block mb-1" style="font-size:28px;opacity:.3"></i>
                                    <span class="fs-13">No old jewellery added yet — click <strong>Add Item</strong></span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr style="background:#fef3c7;font-weight:700;">
                                <td colspan="2" class="text-end fs-12 pe-3" style="color:#92400e">TOTALS →</td>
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
                            Old jewellery items stored separately for melting/recycling. Exchange value <strong>deducted from bill</strong> — customer pays only the balance.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 3 — Bill Summary --}}
        <div class="card mb-4" style="background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);border:none;">
            <div class="card-header py-3 d-flex align-items-center justify-content-between" style="background:rgba(0,0,0,0.15);border-bottom:1px solid rgba(255,255,255,0.1);">
                <h6 class="fw-bold mb-0 text-white"><i class="feather-file-text me-2 text-warning"></i>Bill Summary</h6>
                <button type="button" class="btn btn-sm btn-outline-light py-1 px-3" onclick="clearCart()">
                    <i class="feather-trash-2 me-1" style="font-size:11px"></i>Clear Cart
                </button>
            </div>
            <div class="card-body py-4 text-white">
                <div class="row g-4">

                    {{-- Col A: Counters --}}
                    <div class="col-lg-2 col-md-4">
                        <div class="text-center rounded p-3 h-100 d-flex flex-column justify-content-center" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12)">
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
                            <div class="calc-row" id="oj_breakdown_row" style="display:none">
                                <span class="fs-13 opacity-80">♻ Old Jewellery <span class="fs-10 opacity-50">(exchange deduction)</span></span>
                                <span class="fw-semibold fs-14" style="color:#fbbf24" id="sum_oj_deduction">- ₹0.00</span>
                            </div>
                            <div class="calc-row" id="adv_breakdown_row" style="display:none">
                                <span class="fs-13 opacity-80">💜 Advance <span class="fs-10 opacity-50">(customer advance deduction)</span></span>
                                <span class="fw-semibold fs-14" style="color:#AFA9EC" id="sum_adv_deduction">- ₹0.00</span>
                            </div>
                            <div class="calc-row" id="scheme_breakdown_row" style="display:none">
                                <span class="fs-13 opacity-80">🪙 Scheme <span class="fs-10 opacity-50">(scheme balance deduction)</span></span>
                                <span class="fw-semibold fs-14" style="color:#34d399" id="sum_scheme_deduction">- ₹0.00</span>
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
                                    <input type="number" id="header_disc_pct" class="form-control border-0 text-white fw-semibold" style="background:rgba(255,255,255,0.15)" placeholder="0.00" step="0.01" min="0" max="100" oninput="applyHeaderDiscount('pct')">
                                    <span class="input-group-text border-0 fw-bold" style="background:rgba(255,255,255,0.2);color:white">%</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="fs-12 opacity-70 mb-1">By Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text border-0 fw-bold" style="background:rgba(255,255,255,0.2);color:white">₹</span>
                                    <input type="number" id="header_disc_amt" class="form-control border-0 text-white fw-semibold" style="background:rgba(255,255,255,0.15)" placeholder="0.00" step="1" min="0" oninput="applyHeaderDiscount('amt')">
                                </div>
                            </div>

                            <div id="advApplyBlock" class="d-none mb-3">
                                <div style="border-top:1px solid rgba(255,255,255,0.15);padding-top:12px;margin-bottom:8px;">
                                    <p class="fs-11 text-uppercase fw-semibold mb-2" style="color:#AFA9EC;letter-spacing:.5px;">Apply Customer Advance</p>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fs-11 opacity-60">Available</span>
                                        <span class="fw-bold fs-13" style="color:#AFA9EC;" id="advApplyMaxHint">₹0.00</span>
                                    </div>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text border-0 fw-bold" style="background:rgba(127,119,221,0.3);color:#CECBF6;">₹</span>
                                        <input type="number" id="advanceApplyInput" class="form-control border-0 fw-bold text-white" style="background:rgba(127,119,221,0.2);font-size:16px;height:44px;text-align:center;" placeholder="0.00" step="0.01" min="0" oninput="onAdvanceInput()">
                                    </div>
                                    <div class="d-flex gap-2 mb-2">
                                        <button type="button" style="flex:1;border:none;background:rgba(83,74,183,0.7);color:#EEEDFE;border-radius:6px;padding:5px 8px;font-size:11px;font-weight:600;cursor:pointer;" onclick="applyMaxAdvance()">↙ Max</button>
                                        <button type="button" style="flex:1;border:none;background:rgba(29,158,117,0.7);color:#E1F5EE;border-radius:6px;padding:5px 8px;font-size:11px;font-weight:600;cursor:pointer;" onclick="applyFullAdvance()">✓ Full Bill</button>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center rounded px-2 py-1" style="background:rgba(127,119,221,0.15);border:1px solid rgba(127,119,221,0.3);">
                                        <span class="fs-11 opacity-70">Deduction</span>
                                        <span class="fw-bold fs-13" style="color:#AFA9EC;" id="advDeductDisplay">₹0.00</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-auto rounded p-3 text-center" style="background:rgba(16,185,129,0.2);border:2px solid rgba(16,185,129,0.5)">
                                <div class="fs-11 opacity-70 text-uppercase fw-semibold mb-1" id="grand_total_label">Grand Total</div>
                                <div class="fw-bold text-success" style="font-size:28px;line-height:1.1" id="sum_total">₹0.00</div>
                                <div id="advBalancePayableRow" class="d-none mt-2 pt-2" style="border-top:1px solid rgba(255,255,255,0.15);">
                                    <div class="fs-10 opacity-60 mb-1">Balance Payable</div>
                                    <div class="fw-bold fs-18" style="color:#5DCAA5;" id="advBalancePayableDisplay">₹0.00</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Col D: Payment Method --}}
                    <div class="col-lg-5 col-md-6">
                        <div class="rounded p-3 h-100 d-flex flex-column" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12)">
                            <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3"><i class="feather-credit-card me-1"></i>Payment Method &amp; Settlement</p>

                            {{-- FINAL AMOUNT FIELD --}}
                            <div class="mb-3 rounded p-3" style="background:rgba(255,255,255,0.08);border:1.5px solid rgba(16,185,129,0.5);">
                                <label class="fs-11 text-uppercase fw-semibold opacity-70 mb-1 d-block" style="letter-spacing:.5px;">Final Bill Amount</label>
                                <div class="input-group mb-1">
                                    <span class="input-group-text border-0 fw-bold" style="background:rgba(16,185,129,0.25);color:#34d399;font-size:16px;">₹</span>
                                    <input type="number" id="final_bill_amount" class="form-control border-0 fw-bold text-white"
                                           style="background:rgba(255,255,255,0.12);font-size:22px;height:52px;letter-spacing:.5px;"
                                           placeholder="0.00" step="1" min="0" oninput="onFinalAmountInput()">
                                    <button type="button" class="btn border-0 fw-bold px-3"
                                            style="background:rgba(16,185,129,0.25);color:#34d399;font-size:11px;white-space:nowrap;"
                                            onclick="resetFinalAmount()" title="Reset to Grand Total">↺ Reset</button>
                                </div>
                                <div class="d-flex justify-content-between align-items-center" style="font-size:11px;">
                                    <span class="opacity-50">Grand Total</span>
                                    <span class="fw-semibold" style="color:#34d399;" id="final_gt_ref">₹0.00</span>
                                </div>
                                <div id="final_amount_diff" class="d-none mt-1 rounded px-2 py-1 text-center"
                                     style="background:rgba(251,191,36,0.2);border:1px solid rgba(251,191,36,0.4);font-size:11px;color:#fbbf24;">
                                    ⚡ Adjusted: <span id="final_diff_text"></span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="pay-pill active" data-pay="cash"     onclick="selectPay('cash')">💵 Cash</button>
                                    <button type="button" class="pay-pill"        data-pay="card"     onclick="selectPay('card')">💳 Card</button>
                                    <button type="button" class="pay-pill"        data-pay="gpay"     onclick="selectPay('gpay')">📱 GPay/UPI</button>
                                    <button type="button" class="pay-pill"        data-pay="multiple" onclick="selectPay('multiple')">🔀 Split</button>
                                    <button type="button" class="pay-pill"        data-pay="credit"   onclick="selectPay('credit')">📋 Credit</button>
                                </div>
                                <input type="hidden" id="payment_type" value="cash">
                            </div>

                            {{-- CASH --}}
                            <div id="box_cash">
                                <label class="fs-12 opacity-70 mb-1">Paid Amount ₹</label>
                                <input type="number" id="paid_amount" class="form-control border-0 fw-bold text-white mb-2" style="background:rgba(255,255,255,0.15);font-size:22px;height:52px" placeholder="0.00" step="0.01" oninput="onPaidInput()">
                                <div class="d-flex justify-content-between align-items-center mb-2 rounded px-3 py-2" style="background:rgba(255,255,255,0.08)">
                                    <span class="fs-13 opacity-75">Change Return</span>
                                    <span class="fw-bold text-warning fs-18" id="change_amount">₹0.00</span>
                                </div>
                                <button type="button" class="btn btn-outline-light btn-sm w-100" onclick="setExactPaid()"><i class="feather-check me-1"></i>Set Exact Amount</button>
                            </div>

                            {{-- CARD --}}
                            <div id="box_card" class="d-none">
                                <label class="fs-12 opacity-70 mb-1">Paid Amount ₹</label>
                                <input type="number" id="paid_amount_card" class="form-control border-0 fw-bold text-white mb-2" style="background:rgba(255,255,255,0.15);font-size:20px;height:48px" placeholder="0.00" step="0.01" oninput="onPaidInput()">
                                <div class="row g-2 mt-1">
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Card Last 4 Digits</label><input type="text" id="card_last4" class="form-control ref-input" maxlength="4" placeholder="1234" oninput="this.value=this.value.replace(/\D/g,'')"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Bank Name</label><input type="text" id="card_bank" class="form-control ref-input" placeholder="e.g. HDFC, SBI"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Transaction / Approval ID</label><input type="text" id="card_txn_id" class="form-control ref-input" placeholder="Txn ID"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Card Holder Name</label><input type="text" id="card_holder_name" class="form-control ref-input" placeholder="Name on card"></div>
                                </div>
                            </div>

                            {{-- GPAY/UPI --}}
                            <div id="box_gpay" class="d-none">
                                <label class="fs-12 opacity-70 mb-1">Paid Amount ₹</label>
                                <input type="number" id="paid_amount_gpay" class="form-control border-0 fw-bold text-white mb-2" style="background:rgba(255,255,255,0.15);font-size:20px;height:48px" placeholder="0.00" step="0.01" oninput="onPaidInput()">
                                <div class="row g-2 mt-1">
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">UPI Transaction ID</label><input type="text" id="upi_txn_id" class="form-control ref-input" placeholder="12-digit UPI ref"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">UPI ID</label><input type="text" id="upi_id" class="form-control ref-input" placeholder="9876543210@okaxis"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Payer Name</label><input type="text" id="upi_payer_name" class="form-control ref-input" placeholder="Sender name"></div>
                                    <div class="col-6"><label class="fs-11 opacity-60 mb-1 d-block">Bank Reference No</label><input type="text" id="upi_bank_ref" class="form-control ref-input" placeholder="Bank ref"></div>
                                </div>
                            </div>

                            {{-- SPLIT --}}
                            <div id="box_multiple" class="d-none">
                                <div class="rounded px-3 py-2 mb-3 d-flex justify-content-between align-items-center" style="background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3)">
                                    <span class="fs-12 opacity-80">Grand Total to settle</span>
                                    <span class="fw-bold fs-16 text-success" id="split_gt_label">₹0.00</span>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">💵</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">Cash</label><button type="button" class="btn-autofill" onclick="autoFill('cash')">↙ fill</button></div>
                                            <input type="number" id="cash_amount" class="form-control form-control-sm pay-split-input" placeholder="0.00" step="0.01" min="0" oninput="onSplitInput()">
                                        </div>
                                    </div>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">💳</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">Card</label><button type="button" class="btn-autofill" onclick="autoFill('card')">↙ fill</button></div>
                                            <input type="number" id="card_amount" class="form-control form-control-sm pay-split-input mb-1" placeholder="0.00" step="0.01" min="0" oninput="onSplitInput()">
                                            <div id="split_card_refs" class="d-none">
                                                <div class="row g-1 mt-1">
                                                    <div class="col-6"><input type="text" id="split_card_last4" class="form-control form-control-sm ref-input" maxlength="4" placeholder="Last 4 digits" oninput="this.value=this.value.replace(/\D/g,'')"></div>
                                                    <div class="col-6"><input type="text" id="split_card_txn_id" class="form-control form-control-sm ref-input" placeholder="Txn / Approval ID"></div>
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
                                            <input type="number" id="gpay_amount" class="form-control form-control-sm pay-split-input mb-1" placeholder="0.00" step="0.01" min="0" oninput="onSplitInput()">
                                            <div id="split_upi_refs" class="d-none">
                                                <div class="row g-1 mt-1">
                                                    <div class="col-6"><input type="text" id="split_upi_txn_id" class="form-control form-control-sm ref-input" placeholder="UPI Transaction ID"></div>
                                                    <div class="col-6"><input type="text" id="split_upi_id" class="form-control form-control-sm ref-input" placeholder="UPI ID (9876@okaxis)"></div>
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
                            <div id="box_credit" class="d-none">
                                <div class="rounded p-2 mb-3 d-flex justify-content-between align-items-center" style="background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3)">
                                    <span class="fs-12 opacity-80">Total Bill</span>
                                    <span class="fw-bold fs-16 text-success" id="credit_display">₹0.00</span>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">💵</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">Cash Collected Now</label><button type="button" class="btn-autofill" onclick="creditAutoFill('cash')">↙ fill</button></div>
                                            <input type="number" id="credit_cash_amount" class="form-control form-control-sm pay-split-input" placeholder="0.00" step="0.01" min="0" oninput="onCreditSplitInput()">
                                        </div>
                                    </div>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">📱</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">GPay / UPI Collected Now</label><button type="button" class="btn-autofill" onclick="creditAutoFill('gpay')">↙ fill</button></div>
                                            <input type="number" id="credit_gpay_amount" class="form-control form-control-sm pay-split-input mb-1" placeholder="0.00" step="0.01" min="0" oninput="onCreditSplitInput()">
                                            <div id="credit_upi_refs" class="d-none">
                                                <div class="row g-1 mt-1">
                                                    <div class="col-6"><input type="text" id="credit_upi_txn_id" class="form-control form-control-sm ref-input" placeholder="UPI Transaction ID"></div>
                                                    <div class="col-6"><input type="text" id="credit_upi_id" class="form-control form-control-sm ref-input" placeholder="UPI ID"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="pay-split-row mb-2">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="pay-split-icon mt-2">💳</div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 mb-1"><label class="fs-11 opacity-60 mb-0 flex-grow-1">Card Collected Now</label><button type="button" class="btn-autofill" onclick="creditAutoFill('card')">↙ fill</button></div>
                                            <input type="number" id="credit_card_amount" class="form-control form-control-sm pay-split-input mb-1" placeholder="0.00" step="0.01" min="0" oninput="onCreditSplitInput()">
                                            <div id="credit_card_refs" class="d-none">
                                                <div class="row g-1 mt-1">
                                                    <div class="col-6"><input type="text" id="credit_card_last4" class="form-control form-control-sm ref-input" maxlength="4" placeholder="Last 4 digits" oninput="this.value=this.value.replace(/\D/g,'')"></div>
                                                    <div class="col-6"><input type="text" id="credit_card_txn_id" class="form-control form-control-sm ref-input" placeholder="Txn / Approval ID"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="rounded p-2 mt-1 mb-2" style="background:rgba(0,0,0,0.25);border:1px solid rgba(255,255,255,0.1)">
                                    <div class="d-flex justify-content-between fs-12 mb-1"><span class="opacity-60">Total Collected Now</span><span class="fw-bold" id="credit_collected_total">₹0.00</span></div>
                                    <div class="d-flex justify-content-between align-items-center pt-1" style="border-top:1px solid rgba(255,255,255,0.15)">
                                        <span class="fs-12 fw-semibold opacity-80">📋 Balance on Credit</span>
                                        <span class="fw-bold fs-15 text-danger" id="credit_balance_display">₹0.00</span>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="fs-12 opacity-70 mb-1">Expected Payment Date (Optional)</label>
                                    <div class="input-group">
                                        <div class="input-group-text border-0" style="background:rgba(255,255,255,0.15)"><i class="feather-calendar text-white"></i></div>
                                        <input type="date" id="credit_due_date" class="form-control border-0 text-white" style="background:rgba(255,255,255,0.15)" min="{{ date('Y-m-d') }}">
                                    </div>
                                </div>
                                <div id="existingCreditWarning" class="d-none rounded p-2 mt-2" style="background:rgba(239,68,68,0.2);border:1px solid rgba(239,68,68,0.4)">
                                    <div class="fs-11 fw-semibold text-danger mb-1">⚠ Customer has existing credit balance</div>
                                    <div class="fs-11 opacity-80" id="existingCreditDetail">Outstanding: ₹0.00</div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success fw-bold mt-3" id="submitBtn" style="height:52px;font-size:17px;letter-spacing:.4px;">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                                <i class="feather-check-circle me-2" id="btnIcon"></i>
                                <span id="btnText">✅ Confirm Sale</span>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </form>


</div>

{{-- New Customer Offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="newCustomerCanvas" style="width:380px" data-bs-backdrop="false">
    <div class="offcanvas-header border-bottom py-3" style="background:linear-gradient(135deg,#1a3558,#25527e)">
        <h6 class="offcanvas-title text-white fw-bold mb-0"><i class="feather-user-plus me-2 text-warning"></i>Add New Customer</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-4">
        <div id="customerFormAlert" class="d-none mb-3"></div>
        <div class="mb-3"><label class="form-label fw-semibold fs-12">Full Name <span class="text-danger">*</span></label><div class="input-group"><div class="input-group-text"><i class="feather-user"></i></div><input type="text" id="nc_name" class="form-control" placeholder="Customer full name"></div></div>
        <div class="mb-3"><label class="form-label fw-semibold fs-12">Mobile Number </label><div class="input-group"><div class="input-group-text"><i class="feather-phone"></i></div><input type="tel" id="nc_phone" class="form-control" placeholder="10-digit mobile"></div></div>
        <div class="mb-3"><label class="form-label fw-semibold fs-12">WhatsApp Number</label><div class="input-group"><div class="input-group-text" style="background:#25d366;border-color:#25d366"><i class="feather-message-circle text-white"></i></div><input type="tel" id="nc_whatsapp" class="form-control" placeholder="Same as mobile?"><button type="button" class="btn btn-outline-secondary fs-11 px-2" onclick="document.getElementById('nc_whatsapp').value=document.getElementById('nc_phone').value">Copy</button></div></div>
        <div class="mb-3"><label class="form-label fw-semibold fs-12">Email</label><div class="input-group"><div class="input-group-text"><i class="feather-mail"></i></div><input type="email" id="nc_email" class="form-control" placeholder="email@example.com"></div></div>
        <div class="mb-3"><label class="form-label fw-semibold fs-12">City</label><div class="input-group"><div class="input-group-text"><i class="feather-map-pin"></i></div><input type="text" id="nc_city" class="form-control" placeholder="City"></div></div>
<div class="mb-4"><label class="form-label fw-semibold fs-12">Address</label><div class="input-group"><div class="input-group-text"><i class="feather-home"></i></div><textarea id="nc_address" class="form-control" placeholder="Full address..." rows="2"></textarea></div></div>
        <div class="d-grid gap-2">
            <button type="button" class="btn btn-primary fw-bold" id="saveCustomerBtn" onclick="saveNewCustomer()" style="height:46px"><span class="spinner-border spinner-border-sm me-2 d-none" id="customerSaveSpinner"></span><i class="feather-save me-2" id="customerSaveIcon"></i><span id="customerSaveTxt">Save Customer</span></button>
            <button type="button" class="btn btn-light" data-bs-dismiss="offcanvas">Cancel</button>
        </div>
    </div>
</div>

{{-- KYC OFFCANVAS --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="kycModal" data-bs-backdrop="true" data-bs-keyboard="false" style="width:420px">
    <div class="offcanvas-header py-3" style="background:linear-gradient(135deg,#1a3558,#25527e);border:none">
        <div>
            <h6 class="offcanvas-title fw-bold text-white mb-0"><i class="feather-shield me-2 text-warning"></i>KYC Document Required</h6>
            <div class="fs-11 text-white opacity-60 mt-1">Bill above ₹2,00,000 — Identity document mandatory as per govt. regulations</div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-3" onclick="cancelKyc()"></button>
    </div>
    <div class="offcanvas-body p-4">
        <div class="rounded p-3 mb-4" style="background:#fef3c7;border:1px solid #fde68a">
            <div class="d-flex align-items-center gap-2"><i class="feather-alert-circle text-warning"></i><span class="fs-12 fw-semibold" style="color:#92400e">Bill Total: <span id="kycBillDisplay" class="fs-14">₹0.00</span></span></div>
            <div class="fs-11 mt-1" style="color:#78350f">As per Income Tax rules, transactions above ₹2,00,000 require PAN/Aadhaar.</div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">Document Type <span class="text-danger">*</span></label>
            <div class="d-flex gap-2">
                <button type="button" class="kyc-doc-btn active" data-doc="pan" onclick="selectKycDoc('pan')">PAN Card</button>
                <button type="button" class="kyc-doc-btn" data-doc="aadhaar" onclick="selectKycDoc('aadhaar')">Aadhaar</button>
                <button type="button" class="kyc-doc-btn" data-doc="both" onclick="selectKycDoc('both')">Both</button>
            </div>
            <input type="hidden" id="kyc_doc_type" value="pan">
        </div>
        <div id="kycPanBlock" class="mb-4">
            <label class="form-label fw-semibold fs-12">PAN Number <span class="text-danger">*</span></label>
            <input type="text" id="kyc_pan" class="form-control" placeholder="ABCDE1234F" maxlength="10" oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')" style="font-family:monospace;font-size:18px;letter-spacing:3px;font-weight:700;height:52px">
            <div class="fs-11 text-muted mt-1">Format: 5 letters + 4 digits + 1 letter</div>
            <div class="fs-11 text-danger mt-1 d-none" id="kycPanErr"></div>
        </div>
        <div id="kycAadhaarBlock" class="mb-4 d-none">
            <label class="form-label fw-semibold fs-12">Aadhaar Number <span class="text-danger">*</span></label>
            <input type="text" id="kyc_aadhaar" class="form-control" placeholder="XXXX XXXX XXXX" maxlength="14" oninput="formatAadhaar(this)" style="font-family:monospace;font-size:18px;letter-spacing:3px;font-weight:700;height:52px">
            <div class="fs-11 text-muted mt-1">12-digit Aadhaar number</div>
            <div class="fs-11 text-danger mt-1 d-none" id="kycAadhaarErr"></div>
        </div>
        <div class="mb-4"><label class="form-label fw-semibold fs-12">Customer Name on Document</label><input type="text" id="kyc_doc_name" class="form-control" placeholder="As per PAN / Aadhaar"></div>
        <div class="d-grid gap-2 mt-auto">
            <button type="button" class="btn btn-success fw-bold" id="kycProceedBtn" onclick="proceedWithKyc()" style="height:52px;font-size:16px"><i class="feather-check-circle me-2"></i>Verified — Proceed to Sale</button>
            <button type="button" class="btn btn-light" onclick="cancelKyc()"><i class="feather-x me-1"></i>Cancel</button>
        </div>
    </div>
</div>

{{-- SPLIT BILL OFFCANVAS --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="splitBillOffcanvas" data-bs-backdrop="false" data-bs-scroll="true" style="width:min(720px,100vw)">
    <div class="offcanvas-header py-3 border-0" style="background:linear-gradient(135deg,#7f1d1d,#dc2626)">
        <div>
            <h6 class="fw-bold text-white mb-0"><i class="feather-scissors me-2"></i>Split Bill — Cash ₹2L Limit</h6>
            <div class="fs-11 text-white opacity-70 mt-1">Each item appears in all bills · enter weight per bill · total weights must equal original</div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeSplitModal()"></button>
    </div>
    <div class="px-3 py-2 border-bottom d-flex align-items-center flex-wrap gap-2" style="background:#f8fafc;">
        <span class="fs-13 fw-semibold">Total: <span id="splitTotalDisplay" class="text-danger fw-bold">₹0.00</span></span>
        <span class="text-muted">|</span>
        <span class="fs-12 text-muted">Bills: <span id="splitBillCount" class="fw-bold">2</span></span>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="addSplitBill()"><i class="feather-plus me-1"></i>Add Sub-Bill</button>
        <div id="splitValidStatus" class="ms-auto fs-12"></div>
    </div>
    <div class="offcanvas-body p-3" style="overflow-y:auto;"><div id="splitBillsContainer" class="d-flex flex-column gap-3"></div></div>
    <div class="border-top px-3 py-3 d-flex gap-2 align-items-center" style="background:#fff;">
        <button type="button" class="btn btn-light fw-semibold" onclick="closeSplitModal()"><i class="feather-x me-1"></i>Cancel</button>
        <button type="button" class="btn btn-success fw-bold flex-grow-1" id="confirmSplitBtn" onclick="confirmSplitBills()" style="height:46px;font-size:15px" disabled><i class="feather-check-circle me-2"></i>Confirm &amp; Save All Bills</button>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="mrpWeightOffcanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:400px">
    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#92400e,#d97706)">
        <div>
            <h6 class="offcanvas-title fw-bold text-white mb-0" id="mrpOffcanvasTitle">MRP Item</h6>
            <div class="fs-11 text-white opacity-75 mt-1">
                Pool Available: <strong id="mrpPoolAvailOC">0g</strong>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-3"
                onclick="closeMrpOffcanvas()"></button>
    </div>
    <div class="offcanvas-body p-4">
        <input type="hidden" id="mrpItemDataOC">

        {{-- Pool info card --}}
        <div class="rounded p-3 mb-4" style="background:#fff7ed;border:1.5px solid #fed7aa;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fs-12 fw-semibold" style="color:#92400e;">Available in Pool</span>
                <span class="fw-bold fs-18" style="color:#d97706;" id="mrpPoolBigDisplay">0.000 g</span>
            </div>
            <div class="fs-11" style="color:#a16207;" id="mrpPoolMetalInfo">—</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Weight to Sell (g)
                <span class="text-danger">*</span>
            </label>
            <div class="input-group mb-1">
                <input type="number" id="mrpWeightOC" class="form-control fw-bold"
                       style="font-size:20px;height:52px"
                       step="0.001" min="0.001" placeholder="0.000"
                       oninput="onMrpWeightInput(this)">
                <span class="input-group-text fw-bold">g</span>
            </div>
            {{-- Live warning bar --}}
            <div id="mrpWeightWarning" class="d-none rounded px-3 py-2 mt-1"
                 style="background:#fee2e2;border:1px solid #fca5a5;font-size:12px;color:#b91c1c;font-weight:600;">
            </div>
            <div class="fs-11 text-muted mt-1" id="mrpMaxHintOC"></div>
        </div>

        {{-- Live preview --}}
        <div id="mrpPreviewOC" class="d-none rounded p-3 mb-4"
             style="background:#f0fdf4;border:1px solid #86efac">
            <div class="d-flex justify-content-between fs-13 mb-1">
                <span class="text-muted">Metal Value</span>
                <span class="fw-bold text-primary" id="mrpMetalValOC">₹0</span>
            </div>
            <div class="d-flex justify-content-between fs-13 mb-1">
                <span class="text-muted">Wastage Value</span>
                <span class="fw-bold text-warning" id="mrpWastageValOC">₹0</span>
            </div>
            <div class="d-flex justify-content-between fs-13 mb-1">
                <span class="text-muted">Making Charge</span>
                <span class="fw-bold" id="mrpMakingValOC">₹0</span>
            </div>
            <div class="d-flex justify-content-between fs-14 fw-bold pt-2"
                 style="border-top:1px solid #86efac">
                <span>Estimated Total</span>
                <span class="text-success" id="mrpTotalValOC">₹0</span>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="button" class="btn btn-warning fw-bold"
                    style="height:52px;font-size:16px"
                    id="mrpAddBtn" onclick="confirmMrpAdd()">
                <i class="feather-shopping-cart me-2"></i>Add to Cart →
            </button>
            <button type="button" class="btn btn-light" onclick="closeMrpOffcanvas()">
                Cancel
            </button>
        </div>
    </div>
</div>


@endsection

    {{-- MRP Weight Entry Modal --}}
{{-- MRP Weight Entry Offcanvas --}}


@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.2);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
#customerPanelsRow .col-lg-8,#customerPanelsRow .col-lg-4{display:flex;flex-direction:column}
#customerPanelsLeft{gap:12px}
#customerAdvancePanel{flex-shrink:0}
#customerPanelsRight>div{flex:1;height:100%}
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
.oj-input{font-size:12px!important;padding:5px 7px!important;border:1px solid #fcd34d!important;background:#fffde7!important}
.oj-input:focus{border-color:#f59e0b!important;box-shadow:0 0 0 2px rgba(245,158,11,.2)!important;background:#fff!important}
.oj-select{font-size:12px!important;padding:5px 7px!important;border:1px solid #fcd34d!important;background:#fffde7!important}
.oj-select:focus{border-color:#f59e0b!important;box-shadow:0 0 0 2px rgba(245,158,11,.2)!important}
.oj-net-wt{background:#f0fdf4!important;border:1px solid #86efac!important;color:#15803d!important;font-weight:700!important;font-size:12px!important;padding:5px 7px!important}
.oj-value-cell{background:#f0fdf4!important;font-weight:800;color:#059669;font-size:13px}
.oj-row-num{width:26px;height:26px;background:#fde68a;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#92400e;margin:auto}
.oj-rate-chip{display:inline-block;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700}
#ojToggleBtn.oj-active{background:#fef3c7!important;border-color:#f59e0b!important;color:#92400e!important}
.select2-container--default .select2-selection--single{height:38px;border:1px solid #dee2e6;border-radius:0.375rem;display:flex;align-items:center;padding:0 8px}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:normal;padding:0;color:#212529;font-size:14px}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;top:0}
.select2-container--default .select2-selection--single .select2-selection__placeholder{color:#6c757d}
.select2-dropdown{border:1px solid #dee2e6;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.12);overflow:hidden}
.select2-container--default .select2-results__option--highlighted{background:#eff6ff;color:#1d4ed8}
.select2-container--default .select2-results__option[aria-selected=true]{background:#f0fdf4;color:#15803d}
.select2-search--dropdown .select2-search__field{border-radius:6px;border:1px solid #dee2e6;padding:6px 10px;font-size:13px}
.select2-container{width:100%!important}
.kyc-doc-btn{padding:7px 16px;border-radius:20px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid #dee2e6;background:#fff;color:#6c757d;transition:all .18s}
.kyc-doc-btn.active{background:#1a3558;border-color:#1a3558;color:#fff}
.kyc-doc-btn:hover:not(.active){background:#f8fafc;border-color:#94a3b8}
.credit-upfront-pill{padding:5px 12px;border-radius:20px;font-size:11px;font-weight:600;cursor:pointer;border:1.5px solid rgba(255,255,255,0.25);background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.7);transition:all .18s}
.credit-upfront-pill.active{background:rgba(16,185,129,0.3);border-color:#10b981;color:#fff}
</style>
@endpush
{{-- REPLACE YOUR ENTIRE @push('scripts') ... @endpush SECTION WITH THIS --}}

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
const DAILY_RATES = @json($dailyRatesJson);

let cartItems     = [];
let cartRowIdx    = 0;
let headerDiscAmt = 0;
let toastTimer    = null;
let searchTimer   = null;
let activeIdx     = -1;
let currentPay    = 'cash';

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

// ── getGrandTotal ──────────────────────────────────────────────────────────────
function getGrandTotal() {
    const raw = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    let deduct = 0;
    if (typeof ojEnabled !== 'undefined' && ojEnabled && typeof ojExchangeTotal !== 'undefined') deduct += ojExchangeTotal;
    if (typeof advanceApplied !== 'undefined') deduct += advanceApplied;
    if (typeof schemeApplied  !== 'undefined') deduct += schemeApplied;
    return Math.round(Math.max(0, raw - deduct));
}

// ── syncFinalBillAmount — THE KEY FIX ─────────────────────────────────────────
// Call this ANY time grand total changes (OJ, advance, scheme, cart recalc)
function syncFinalBillAmount() {
    const faEl    = document.getElementById('final_bill_amount');
    const faRefEl = document.getElementById('final_gt_ref');
    const gtNow   = getGrandTotal();
    if (faEl && finalAmountOverride === null) {
        faEl.value = gtNow;
    }
    if (faRefEl) faRefEl.textContent = fmt(gtNow);
}

// ── Payment ────────────────────────────────────────────────────────────────────
function selectPay(type) {
    currentPay = type;
    document.getElementById('payment_type').value = type;
    document.querySelectorAll('.pay-pill').forEach(b => b.classList.toggle('active', b.dataset.pay === type));
    ['cash','card','gpay','multiple','credit'].forEach(k =>
        document.getElementById('box_' + k).classList.toggle('d-none', k !== type)
    );
    if (type === 'multiple') {
        document.getElementById('cash_amount').value = '';
        document.getElementById('card_amount').value = '';
        document.getElementById('gpay_amount').value = '';
        document.getElementById('split_card_refs').classList.add('d-none');
        document.getElementById('split_upi_refs').classList.add('d-none');
    }
    syncFinalAmountToPayment();
    checkCashSplitWarning();
}

function onPaidInput(){
    const id = currentPay==='card' ? 'paid_amount_card' : currentPay==='gpay' ? 'paid_amount_gpay' : 'paid_amount';
    document.getElementById(id).dataset.manual = '1';
    if (currentPay === 'cash') calcChange();
    const paid = parseFloat(document.getElementById(id).value) || 0;
    updateCreditBalanceDisplay(paid);
}

function calcChange(){
    const paid = parseFloat(document.getElementById('paid_amount').value) || 0;
    const gt   = getGrandTotal();
    document.getElementById('change_amount').textContent = fmt(Math.max(0, paid - gt));
    updateCreditBalanceDisplay(paid);
}

function updateCreditBalanceDisplay(paidNow) {
    const gt = getGrandTotal();
    const collected = parseFloat(paidNow) || 0;
    const balance = Math.max(0, gt - collected);
    const block = document.getElementById('creditBalanceToggleBlock');
    const balEl = document.getElementById('creditBalanceAmount');
    if (!block) return;
    if (currentPay !== 'credit' && balance > 0.50 && collected > 0) {
        block.style.display = 'block';
        if (balEl) balEl.textContent = fmt(balance);
    } else {
        block.style.display = 'none';
    }
}

function setExactPaid(){
    const el=document.getElementById('paid_amount');
    el.value=getGrandTotal();
    delete el.dataset.manual;
    calcChange();
}

function onSplitInput(){
    const ca=parseFloat(document.getElementById('card_amount').value)||0;
    const ga=parseFloat(document.getElementById('gpay_amount').value)||0;
    document.getElementById('split_card_refs').classList.toggle('d-none',ca<=0);
    document.getElementById('split_upi_refs').classList.toggle('d-none',ga<=0);
    refreshSplitSummary();
    const total=(parseFloat(document.getElementById('cash_amount').value)||0)+(parseFloat(document.getElementById('card_amount').value)||0)+(parseFloat(document.getElementById('gpay_amount').value)||0);
    updateCreditBalanceDisplay(total);
}

function refreshSplitSummary(){
    const gt=getGrandTotal();
    const cash=parseFloat(document.getElementById('cash_amount').value)||0;
    const card=parseFloat(document.getElementById('card_amount').value)||0;
    const gpay=parseFloat(document.getElementById('gpay_amount').value)||0;
    const entered=cash+card+gpay, balance=gt-entered;
    document.getElementById('split_gt_label').textContent=fmt(gt);
    document.getElementById('split_entered_total').textContent=fmt(entered);
    const balEl=document.getElementById('split_balance_due'), labEl=document.getElementById('split_bal_label');
    balEl.className='fw-bold fs-15';
    if(Math.abs(balance)<0.01){balEl.textContent='✓ Fully Settled';labEl.textContent='Status';balEl.classList.add('bal-ok');}
    else if(balance>0){balEl.textContent=fmt(balance)+' still due';labEl.textContent='Balance Due';balEl.classList.add('bal-due');}
    else{balEl.textContent=fmt(Math.abs(balance))+' excess';labEl.textContent='Overpaid';balEl.classList.add('bal-over');}
}

function autoFill(method){
    const gt=getGrandTotal();
    const cash=parseFloat(document.getElementById('cash_amount').value)||0;
    const card=parseFloat(document.getElementById('card_amount').value)||0;
    const gpay=parseFloat(document.getElementById('gpay_amount').value)||0;
    let rem=0;
    if(method==='cash')rem=Math.max(0,gt-card-gpay);
    if(method==='card')rem=Math.max(0,gt-cash-gpay);
    if(method==='gpay')rem=Math.max(0,gt-cash-card);
    document.getElementById(method+'_amount').value=rem.toFixed(2);
    onSplitInput();
}

function getActivePaidAmount(){
    if(currentPay==='credit')return 0;
    if(currentPay==='multiple')return(parseFloat(document.getElementById('cash_amount').value)||0)+(parseFloat(document.getElementById('card_amount').value)||0)+(parseFloat(document.getElementById('gpay_amount').value)||0);
    if(currentPay==='card')return parseFloat(document.getElementById('paid_amount_card').value)||0;
    if(currentPay==='gpay')return parseFloat(document.getElementById('paid_amount_gpay').value)||0;
    return parseFloat(document.getElementById('paid_amount').value)||0;
}

function getDailyRate(metalType,purity){
    if(!metalType)return 0;
    let r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metalType.toLowerCase()&&x.purity&&purity&&x.purity.toLowerCase()===purity.toLowerCase());
    if(!r)r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metalType.toLowerCase());
    return r?r.rate:0;
}

// ── Search ─────────────────────────────────────────────────────────────────────
function debounceSearch(val){clearTimeout(searchTimer);activeIdx=-1;if(!val.trim()){hideDropdown();return;}searchTimer=setTimeout(()=>fetchStock(val),240);}
function fetchStock(q) {
    fetch(`{{ route('sales.searchStock') }}?q=${encodeURIComponent(q)}`,{headers:{'Accept':'application/json'}})
    .then(r=>r.json())
    .then(items=>{
        if(items.length===1&&items[0].tag_no.toLowerCase()===q.trim().toLowerCase()){addToCart(items[0]);clearSearch();return;}
        renderDropdown(items);
    }).catch(()=>{});
}
function renderDropdown(items) {
    const dd = document.getElementById('searchDropdown');

    // Store items globally so onclick can reference by index safely
    window._dropdownItems = items;

    if (!items.length) {
        dd.innerHTML = `<div class="search-item text-muted fs-12 justify-content-center py-3">No matching items found</div>`;
        dd.classList.remove('d-none');
        return;
    }

    dd.innerHTML = items.map((item, i) => {
        if (item.ornament_type === 'mrp') {
 
            // ★ pool_available now = product-specific balance (entered − used)
            //   NOT the total pool available weight
            const productBalance = parseFloat(item.pool_available) || 0;
            const poolColor      = productBalance > 0 ? '#059669' : '#dc2626';
            const isDisabled     = productBalance <= 0;
 
            // Show entered vs used breakdown if available
            const entered = parseFloat(item.pool_product_entered) || 0;
            const used    = parseFloat(item.pool_product_used)    || 0;
            const hasBreakdown = entered > 0;
 
            return `<div class="search-item${isDisabled ? ' opacity-50' : ''}" data-i="${i}"
                ${isDisabled
                    ? `onclick="showToast('No stock available for ${item.product_name}!', 'error')"
                       style="cursor:not-allowed;background:#fff5f5"`
                    : `onclick="openMrpWeightModal(window._dropdownItems[${i}])"`
                }
                onmouseenter="activeIdx=${i}">
 
                <span style="background:#fef3c7;border:1px solid #f59e0b;color:#92400e;
                             border-radius:6px;padding:2px 9px;font-size:10px;
                             font-weight:700;white-space:nowrap;flex-shrink:0;">MRP</span>
 
                <div class="flex-grow-1 overflow-hidden">
                    <div class="fw-semibold fs-13 text-truncate">${item.product_name}</div>
                    <div class="fs-11 d-flex flex-wrap gap-2 mt-1">
                        <span class="text-muted">${item.metal_type}${item.purity ? ' · ' + item.purity : ''}</span>
                        <span style="color:${poolColor};font-weight:700;">
                            ${isDisabled
                                ? '⚠ No stock for this product'
                                : '⬤ ' + productBalance.toFixed(3) + 'g available'
                            }
                        </span>
                        ${hasBreakdown && !isDisabled
                            ? `<span style="color:#94a3b8;font-size:10px;">
                                (in: ${entered.toFixed(3)}g · used: ${used.toFixed(3)}g)
                               </span>`
                            : ''
                        }
                    </div>
                </div>
 
                <div class="text-end flex-shrink-0">
                    <div style="font-size:10px;font-weight:600;
                                color:${isDisabled ? '#dc2626' : '#6366f1'};">
                        ${isDisabled ? 'Out of stock' : 'Click to enter weight →'}
                    </div>
                    ${!isDisabled
                        ? `<div style="font-size:10px;color:#94a3b8;margin-top:2px;">
                               max ${productBalance.toFixed(3)}g
                           </div>`
                        : ''
                    }
                </div>
            </div>`;
        }
        const dr = getDailyRate(item.metal_type, item.purity);
        const grossWt = parseFloat(item.gross_weight) || 0;
        const estVal = dr > 0 ? Math.round(dr * grossWt) : null;

        return `<div class="search-item" data-i="${i}"
            onclick="addToCart(window._dropdownItems[${i}])"
            onmouseenter="activeIdx=${i}">
            <span class="tag-badge">${item.tag_no}</span>
            <div class="flex-grow-1 overflow-hidden">
                <div class="fw-semibold fs-13 text-truncate">${item.product_name}</div>
                <div class="fs-11 text-muted d-flex flex-wrap gap-1 mt-1">
                    <span>${item.metal_type}${item.purity ? ' · ' + item.purity : ''}</span>
                    <span>${grossWt.toFixed(3)}g</span>
                    ${item.huid_number ? `<span>HUID: ${item.huid_number}</span>` : ''}
                </div>
            </div>
            <div class="text-end flex-shrink-0">
                ${estVal !== null ? `<div class="fw-semibold fs-13 text-primary">~₹${estVal.toLocaleString('en-IN')}</div>` : ''}
                ${item.pieces > 1 ? `<div class="fs-10 text-muted">${item.pieces} pcs</div>` : ''}
            </div>
        </div>`;
    }).join('');

    dd.classList.remove('d-none');
}
function hideDropdown(){document.getElementById('searchDropdown').classList.add('d-none');activeIdx=-1;}
function clearSearch(){document.getElementById('tagSearch').value='';hideDropdown();}
function handleSearchKey(e) {
    if (e.key === 'Enter') e.preventDefault();
    const dd=document.getElementById('searchDropdown');
    const its=dd.querySelectorAll('.search-item[data-i]');
    if(!its.length)return;
    if(e.key==='ArrowDown'){e.preventDefault();activeIdx=Math.min(activeIdx+1,its.length-1);its.forEach((el,i)=>el.classList.toggle('active-search',i===activeIdx));}
    else if(e.key==='ArrowUp'){e.preventDefault();activeIdx=Math.max(activeIdx-1,0);its.forEach((el,i)=>el.classList.toggle('active-search',i===activeIdx));}
    else if(e.key==='Enter'&&activeIdx>=0)its[activeIdx]?.click();
    else if(e.key==='Escape')hideDropdown();
}
document.addEventListener('click',e=>{if(!e.target.closest('#tagSearch')&&!e.target.closest('#searchDropdown'))hideDropdown();});

// ── Add to cart ────────────────────────────────────────────────────────────────
function addToCart(item){
    const ids=item.stock_item_ids||[item.id];
    const dup=cartItems.find(c=>(c.stock_item_ids||[c.stock_item_id]).some(id=>ids.includes(id)));
    if(dup){showToast('Tag '+item.tag_no+' already in cart!','error');clearSearch();return;}
    const dr=getDailyRate(item.metal_type,item.purity),grossWt=parseFloat(item.gross_weight)||0;
    const netWt=parseFloat(item.net_weight)||grossWt,wPct=parseFloat(item.wastage_percent)||0;
    const wWt=parseFloat(item.wastage_weight)||0,pieces=parseInt(item.pieces)||1;
    const wVal=dr>0?parseFloat((dr*wWt).toFixed(2)):0;
    const metalCost=dr>0?parseFloat((dr*netWt).toFixed(2)):0;
    const mcType=item.making_charge_type||'per_gram',mcRate=parseFloat(item.making_charge_rate)||0;
    const mcAmt=parseFloat(item.making_charge_amt)||(mcType==='per_gram'?netWt*mcRate:pieces*mcRate);
    const unitPrice=metalCost+wVal;
    cartRowIdx++;
    const row={
        _idx:cartRowIdx,
        stock_item_id:item.id,
        stock_item_ids:item.stock_item_ids||[item.id],
        db_tag_nos:item.db_tag_nos||[item.tag_no],
        product_master_id:item.product_master_id??null,
        tag_no:item.tag_no,product_name:item.product_name,
        product_type:item.product_type??'',sub_type_name:item.sub_type_name??'',
        metal_type:item.metal_type??'',purity:item.purity??'',
        hsn_code:item.hsn_code??'',huid_number:item.huid_number??'',
        pieces,gross_weight:grossWt,net_weight:netWt,
        wastage_percent:wPct,
        wastage_percent_original:wPct,
        wastage_weight:wWt,wastage_value:wVal,
        daily_rate:dr,daily_rate_used:dr,metal_cost:metalCost,
        making_charge_type:mcType,making_charge_rate:mcRate,
        unit_price:unitPrice,making_charge:parseFloat(mcAmt.toFixed(2)),
        discount:0,cgst_rate:1.5,sgst_rate:1.5,ornament_type:item.ornament_type||'tag',
        pool_id:item.pool_id||null,
        qty:parseInt(item.pieces)||1,
    };
    cartItems.push(row);appendCartRow(row);recalcAll();clearSearch();updateBadge();
    showToast(item.tag_no+(pieces>1?' ('+pieces+' pcs)':'')+' added ✓','success');
}

function appendCartRow(row){
    const idx=row._idx;
    document.getElementById('emptyCartRow')?.remove();
    const wCell=`
    <div class="d-flex align-items-center gap-1 mb-1">
        <input type="number" class="form-control form-control-sm" id="wast_pct_${idx}"
               value="${row.wastage_percent}" step="0.01" min="0" max="100"
               style="width:58px;font-size:11px;padding:3px 5px;border-color:#fcd34d;background:#fffde7;"
               oninput="updateWastage(${idx},'pct',this.value)" title="Edit wastage %">
        <span style="font-size:10px;color:#92400e;font-weight:700;">%</span>
    </div>
    <div class="fs-11 text-muted" id="wast_wt_${idx}">${row.wastage_weight.toFixed(3)}g</div>
    <div class="d-flex align-items-center gap-1 mt-1">
        <span style="font-size:10px;color:#d97706;">₹</span>
        <input type="number" class="form-control form-control-sm" id="wast_val_${idx}"
               value="${row.wastage_value.toFixed(2)}" step="1" min="0"
               style="width:72px;font-size:11px;padding:3px 5px;border-color:#fcd34d;background:#fffde7;"
               oninput="updateWastage(${idx},'val',this.value)" title="Edit wastage value directly">
    </div>
    ${row.daily_rate>0?`<div class="fs-10 text-muted mt-1">@ ₹${Math.round(row.daily_rate).toLocaleString('en-IN')}/g</div>`:''}`;
    const rateHtml=row.daily_rate>0?`<span class="rate-chip">₹${Math.round(row.daily_rate).toLocaleString('en-IN')}/g</span><div class="fs-11 text-muted mt-1">Metal:<strong class="text-primary">₹${Math.round(row.metal_cost).toLocaleString('en-IN')}</strong></div>${row.wastage_value>0?`<div class="fs-10" style="color:#d97706">+Wastage:₹${Math.round(row.wastage_value).toLocaleString('en-IN')}</div>`:''}<div class="fs-10 text-muted">${row.net_weight.toFixed(3)}g×₹${Math.round(row.daily_rate)}</div>`:`<span class="text-muted fs-11">No rate</span>`;
    const mkBadge=row.making_charge_rate>0?`<div class="mt-1"><span class="making-chip">${row.making_charge_type==='per_gram'?`₹${row.making_charge_rate}/g`:`₹${row.making_charge_rate}/pc`}</span></div>`:'';
    const pcBadge=row.pieces>1?`<div class="mt-1"><span class="badge bg-soft-primary text-primary" style="font-size:10px">📦 ${row.pieces} pcs</span></div>`:'';
    const tr=document.createElement('tr');tr.id=`cart_row_${idx}`;tr.dataset.idx=idx;
    tr.innerHTML=`<td><div class="row-num-badge">${cartItems.length}</div></td><td><span class="tag-badge">${row.tag_no}</span>${pcBadge}${row.huid_number?`<div class="fs-10 text-muted mt-1" style="word-break:break-all">${row.huid_number}</div>`:''}</td><td><div class="fw-semibold fs-12">${row.product_name}</div>${row.sub_type_name?`<span class="badge mt-1" style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:9px;">${row.sub_type_name}</span>`:''}<div class="fs-10 text-muted">${row.hsn_code?`HSN:${row.hsn_code}`:''}</div></td><td><span class="badge bg-soft-warning text-warning" style="font-size:10px">${row.metal_type}</span><div class="fs-10 text-muted mt-1">${row.purity}</div></td><td><div class="fw-semibold fs-12">${row.gross_weight.toFixed(3)} <span class="text-muted fs-10">g gross</span></div><div class="mt-1"><span class="net-wt-chip">Net:${row.net_weight.toFixed(3)}g</span></div>${row.pieces>1?`<div class="fs-10 text-muted">${row.pieces} pcs</div>`:''}</td><td class="wastage-cell">${wCell}</td><td>${rateHtml}</td><td><input type="number" class="form-control" id="price_${idx}" value="${row.unit_price.toFixed(2)}" step="0.01" min="0" style="width:110px" oninput="updateField(${idx},'unit_price',this.value)"><div class="fs-10 text-muted mt-1">metal+wastage</div></td><td><input type="number" class="form-control" id="making_${idx}" value="${row.making_charge.toFixed(2)}" step="0.01" min="0" style="width:105px" oninput="updateField(${idx},'making_charge',this.value)">${mkBadge}</td><td><input type="number" class="form-control" id="disc_${idx}" value="${row.discount}" step="0.01" min="0" style="width:90px" oninput="updateField(${idx},'discount',this.value)"></td><td><input type="number" class="form-control" id="qty_${idx}" value="${row.qty||1}" step="1" min="1" style="width:70px" oninput="updateField(${idx},'qty',this.value)"></td><td><div class="input-group" style="width:78px"><input type="number" class="form-control" id="cgst_${idx}" value="${row.cgst_rate}" step="0.01" min="0" oninput="updateField(${idx},'cgst_rate',this.value)"><span class="input-group-text px-1 fs-10">%</span></div></td><td><div class="input-group" style="width:78px"><input type="number" class="form-control" id="sgst_${idx}" value="${row.sgst_rate}" step="0.01" min="0" oninput="updateField(${idx},'sgst_rate',this.value)"><span class="input-group-text px-1 fs-10">%</span></div></td><td><input type="text" class="form-control line-total-cell" id="line_total_${idx}" readonly style="width:110px"></td><td><button type="button" class="btn-rm" onclick="removeFromCart(${idx})">✕</button></td>`;
    document.getElementById('cartRows').appendChild(tr);calcLineTotal(idx);
}

function updateField(idx,field,val){
    const item=cartItems.find(c=>c._idx===idx);
    if(!item)return;
    // if qty field, just store it, don't recalc anything
    if(field==='qty'){
        item[field]=parseInt(val)||1;
        return;  // ← stop here, no calcLineTotal, no recalcAll
    }
    item[field]=parseFloat(val)||0;
    calcLineTotal(idx);
    recalcAll();
}

function updateWastage(idx, source, val) {
    const item=cartItems.find(c=>c._idx===idx);
    if(!item)return;
    const rate=item.daily_rate||0;
    const netWt=item.net_weight||item.gross_weight||0;
    if(source==='pct'){
        const newPct=parseFloat(val)||0;
        const newWt=parseFloat((netWt*newPct/100).toFixed(3));
        const newVal=rate>0?parseFloat((rate*newWt).toFixed(2)):0;
        item.wastage_percent=newPct;item.wastage_weight=newWt;item.wastage_value=newVal;
        const wtEl=document.getElementById(`wast_wt_${idx}`);
        const valEl=document.getElementById(`wast_val_${idx}`);
        if(wtEl)wtEl.textContent=newWt.toFixed(3)+'g';
        if(valEl)valEl.value=newVal.toFixed(2);
    } else {
        const newVal=parseFloat(val)||0;
        const newWt=rate>0?parseFloat((newVal/rate).toFixed(3)):0;
        const newPct=netWt>0?parseFloat(((newWt/netWt)*100).toFixed(2)):0;
        item.wastage_value=newVal;item.wastage_weight=newWt;item.wastage_percent=newPct;
        const wtEl=document.getElementById(`wast_wt_${idx}`);
        const pctEl=document.getElementById(`wast_pct_${idx}`);
        if(wtEl)wtEl.textContent=newWt.toFixed(3)+'g';
        if(pctEl)pctEl.value=newPct.toFixed(2);
    }
    item.unit_price=parseFloat((item.metal_cost+item.wastage_value).toFixed(2));
    const priceEl=document.getElementById(`price_${idx}`);
    if(priceEl)priceEl.value=item.unit_price.toFixed(2);
    calcLineTotal(idx);recalcAll();
}

function calcLineTotal(idx) {
    const item=cartItems.find(c=>c._idx===idx);
    if(!item)return;
    const unitPrice = Math.round(item.unit_price  || 0);
    const making    = Math.round(item.making_charge || 0);
    const disc      = Math.round(item.discount     || 0);
    const base      = (unitPrice + making);  // ← no qty
    const afterDisc = Math.max(0, base - disc);
    const gst       = Math.round(afterDisc * (item.cgst_rate || 0) / 100);
    const lineTotal = afterDisc + gst + gst;
    const el=document.getElementById(`line_total_${idx}`);
    if(el)el.value='₹'+lineTotal.toLocaleString('en-IN');
}

function removeFromCart(idx){
    cartItems=cartItems.filter(c=>c._idx!==idx);
    document.getElementById(`cart_row_${idx}`)?.remove();
    if(!cartItems.length)document.getElementById('cartRows').innerHTML=`<tr id="emptyCartRow"><td colspan="14" class="text-center py-5 text-muted"><i class="feather-shopping-cart d-block mb-2" style="font-size:36px;opacity:.2"></i><span class="fs-14">Scan or search items above to add to cart</span></td></tr>`;
    renumberRows();recalcAll();updateBadge();
}
function clearCart(){
    if(cartItems.length&&!confirm('Clear all items from cart?'))return;
    cartItems=[];cartRowIdx=0;headerDiscAmt=0;
    document.getElementById('cartRows').innerHTML=`<tr id="emptyCartRow"><td colspan="14" class="text-center py-5 text-muted"><i class="feather-shopping-cart d-block mb-2" style="font-size:36px;opacity:.2"></i><span class="fs-14">Scan or search items above to add to cart</span></td></tr>`;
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

// ── Master recalc ─────────────────────────────────────────────────────────────
function recalcAll(){
    let tGW=0,tNW=0,tWW=0,tWV=0,sMV=0,sP=0,sMk=0,sD=0;

   cartItems.forEach(item=>{
    tGW+=(item.gross_weight||0);
    tNW+=(item.net_weight||0);
    tWW+=(item.wastage_weight||0);
    tWV+=(item.wastage_value||0);
    sMV+=(item.daily_rate||0)*(item.net_weight||0);
    sP+=(item.unit_price||0);
    sMk+=(item.making_charge||0);
    sD+=item.discount||0;
});
    const sub=Math.round(cartItems.reduce((a,i)=>{
    return a+Math.max(0,(i.unit_price||0)+(i.making_charge||0)-(i.discount||0));
},0));
    const taxable=Math.round(Math.max(0,sub-headerDiscAmt));

    let fCg=0,fSg=0;
cartItems.forEach(item=>{
    const base=Math.round((item.unit_price||0)+(item.making_charge||0)-(item.discount||0));
    const afterDisc=Math.max(0,base);
    const ratio=sub>0?taxable/sub:1;
    const taxableItem=Math.round(afterDisc*ratio);
    const itemCgst=Math.round(taxableItem*(item.cgst_rate||0)/100);
    const itemSgst=Math.round(taxableItem*(item.sgst_rate||0)/100);
    fCg+=itemCgst;
    fSg+=itemSgst;
});

    const rawGT=taxable+fCg+fSg;

    // Footer
    document.getElementById('foot_weight').textContent=tGW.toFixed(3)+' g';
    document.getElementById('foot_price').textContent='₹'+Math.round(sP).toLocaleString('en-IN');
    document.getElementById('foot_making').textContent='₹'+Math.round(sMk).toLocaleString('en-IN');
    document.getElementById('foot_discount').textContent=sD>0?'- ₹'+Math.round(sD).toLocaleString('en-IN'):'₹0';
    document.getElementById('foot_total').textContent='₹'+Math.round(rawGT).toLocaleString('en-IN');
    if(tWW>0){
        document.getElementById('foot_wastage').innerHTML=`<span class="wastage-chip">${tWW.toFixed(3)}g</span>`+(tWV>0?`<div class="fs-10 text-muted mt-1">₹${Math.round(tWV).toLocaleString('en-IN')}</div>`:'');
    } else {
        document.getElementById('foot_wastage').textContent='—';
    }

    // Summary
    document.getElementById('sum_items').textContent=cartItems.length;
    document.getElementById('sum_weight').textContent=tGW.toFixed(3)+' g';
    document.getElementById('sum_net_weight').textContent=tNW.toFixed(3)+' g';
    document.getElementById('sum_metal_value').textContent='₹'+Math.round(sMV).toLocaleString('en-IN');
    document.getElementById('sum_wastage_value_row').textContent='₹'+Math.round(tWV).toLocaleString('en-IN');
    document.getElementById('sum_making').textContent='₹'+Math.round(sMk).toLocaleString('en-IN');
    document.getElementById('sum_item_disc').textContent='- ₹'+Math.round(sD).toLocaleString('en-IN');
    document.getElementById('sum_header_disc').textContent='- ₹'+Math.round(headerDiscAmt).toLocaleString('en-IN');
    document.getElementById('sum_taxable').textContent='₹'+Math.round(taxable).toLocaleString('en-IN');
    document.getElementById('sum_cgst').textContent='₹'+Math.round(fCg).toLocaleString('en-IN');
    document.getElementById('sum_sgst').textContent='₹'+Math.round(fSg).toLocaleString('en-IN');
    document.getElementById('sum_wastage_wt').textContent=tWW.toFixed(3)+' g';
    document.getElementById('sum_wastage_val').textContent='₹'+Math.round(tWV).toLocaleString('en-IN');

    const sumTotalEl=document.getElementById('sum_total');
    sumTotalEl.dataset.raw=rawGT;

    if(typeof updateOJDisplay==='function') {
        updateOJDisplay();
    } else if(typeof updateAdvanceDisplay==='function'){
        sumTotalEl.textContent='₹'+Math.round(rawGT).toLocaleString('en-IN');
        sumTotalEl.style.color='';
        updateAdvanceDisplay();
        // ── SYNC final bill amount after advance recalc ─────────────
        syncFinalBillAmount();
        syncFinalAmountToPayment();
    } else {
        sumTotalEl.textContent='₹'+Math.round(rawGT).toLocaleString('en-IN');
        sumTotalEl.style.color='';
        // ── SYNC final bill amount (no deductions) ──────────────────
        syncFinalBillAmount();
        syncFinalAmountToPayment();
    }

    checkCashSplitWarning();
}

// ── Final Amount ──────────────────────────────────────────────────────────────
let finalAmountOverride=null;

function getFinalAmount(){return finalAmountOverride!==null?finalAmountOverride:getGrandTotal();}

function onFinalAmountInput(){
    const val=parseFloat(document.getElementById('final_bill_amount').value);
    if(isNaN(val)||val<=0){
        finalAmountOverride=null;
        resetFinalAmount();
        document.getElementById('final_amount_diff').classList.add('d-none');
        return;
    }
    finalAmountOverride=val;
    const gt=getGrandTotal();
    const diff=gt-val;
    const diffEl=document.getElementById('final_amount_diff');
    const diffTxt=document.getElementById('final_diff_text');
    if(Math.abs(diff)>0.5){
        diffEl.classList.remove('d-none');
        diffTxt.textContent=diff>0?`₹${Math.round(diff).toLocaleString('en-IN')} reduced`:`₹${Math.round(Math.abs(diff)).toLocaleString('en-IN')} increased`;
        diffEl.style.background=diff>0?'rgba(251,191,36,0.2)':'rgba(239,68,68,0.2)';
    } else {
        diffEl.classList.add('d-none');
    }
    distributeWastageForFinalAmount(val);
    syncFinalAmountToPayment();
}

function resetFinalAmount(){
    finalAmountOverride=null;
    cartItems.forEach(item=>{
        const rate=item.daily_rate||0;
        const netWt=item.net_weight||item.gross_weight||0;
        const origPct=item.wastage_percent_original??item.wastage_percent;
        const wWt=parseFloat((netWt*origPct/100).toFixed(3));
        const wVal=rate>0?parseFloat((rate*wWt).toFixed(2)):0;
        item.wastage_weight=wWt;
        item.wastage_value=wVal;
        item.wastage_percent=origPct;
        item.unit_price=parseFloat((item.metal_cost+wVal).toFixed(2));
        const pctEl=document.getElementById(`wast_pct_${item._idx}`);
        const wtEl=document.getElementById(`wast_wt_${item._idx}`);
        const valEl=document.getElementById(`wast_val_${item._idx}`);
        const prEl=document.getElementById(`price_${item._idx}`);
        if(pctEl)pctEl.value=origPct.toFixed(2);
        if(wtEl)wtEl.textContent=wWt.toFixed(3)+'g';
        if(valEl)valEl.value=wVal.toFixed(2);
        if(prEl)prEl.value=item.unit_price.toFixed(2);
        calcLineTotal(item._idx);
    });
    recalcAll();
    document.getElementById('final_amount_diff').classList.add('d-none');
    // After recalcAll, syncFinalBillAmount will set correct value
}

function distributeWastageForFinalAmount(targetFinal) {
    if (!cartItems.length) return;

    const ojVal     = (typeof ojEnabled !== 'undefined' && ojEnabled) ? (ojExchangeTotal || 0) : 0;
    const advVal    = typeof advanceApplied !== 'undefined' ? advanceApplied : 0;
    const schemeVal = typeof schemeApplied  !== 'undefined' ? schemeApplied  : 0;
    const totalDeductions = ojVal + advVal + schemeVal;

    // Current payable = current cart grand total - deductions
    // User wants targetFinal as the new payable
    // So new cart total must be: targetFinal + totalDeductions
    const targetCartGrandTotal = targetFinal + totalDeductions;

    const totalMetal  = cartItems.reduce((a, i) => a + (i.metal_cost    || 0), 0);
    const totalMaking = cartItems.reduce((a, i) => a + (i.making_charge || 0), 0);
    const totalDisc   = cartItems.reduce((a, i) => a + (i.discount      || 0), 0);

    // targetCartGrandTotal includes GST (3% on taxable)
    // taxable = metal + wastage + making - disc - headerDisc
    // grandTotal = taxable * 1.03
    const targetTaxable   = targetCartGrandTotal / 1.03;
    const totalNewWastage = targetTaxable - totalMetal - totalMaking + totalDisc + headerDiscAmt;

    if (totalNewWastage < 0) {
        // Minimum payable = (metal + making - disc) * 1.03 - deductions, at 0% wastage
        const minPayable = Math.round((totalMetal + totalMaking - totalDisc) * 1.03 - totalDeductions);
        showToast(
            `⚠ Minimum payable is ₹${minPayable.toLocaleString('en-IN')} at 0% wastage.`,
            'error'
        );
        // Set all wastage to zero
        cartItems.forEach(item => {
            item.wastage_value   = 0;
            item.wastage_weight  = 0;
            item.wastage_percent = 0;
            item.unit_price      = parseFloat(item.metal_cost.toFixed(2));
            const pctEl = document.getElementById(`wast_pct_${item._idx}`);
            const wtEl  = document.getElementById(`wast_wt_${item._idx}`);
            const valEl = document.getElementById(`wast_val_${item._idx}`);
            const prEl  = document.getElementById(`price_${item._idx}`);
            if (pctEl) pctEl.value      = '0.00';
            if (wtEl)  wtEl.textContent = '0.000g';
            if (valEl) valEl.value      = '0.00';
            if (prEl)  prEl.value       = item.unit_price.toFixed(2);
            calcLineTotal(item._idx);
        });
        recalcAll();
        return;
    }

    // Distribute new wastage proportionally by each item's metal cost share
    cartItems.forEach(item => {
        const rate      = item.daily_rate || 0;
        const netWt     = item.net_weight || item.gross_weight || 0;
        const metalCost = item.metal_cost || 0;
        const share     = totalMetal > 0 ? (metalCost / totalMetal) : (1 / cartItems.length);

        const newWastageVal = parseFloat((totalNewWastage * share).toFixed(2));
        const newWastageWt  = rate > 0 ? parseFloat((newWastageVal / rate).toFixed(3)) : 0;
        const newWastagePct = netWt > 0 ? parseFloat(((newWastageWt / netWt) * 100).toFixed(4)) : 0;

        item.wastage_value   = Math.max(0, newWastageVal);
        item.wastage_weight  = Math.max(0, newWastageWt);
        item.wastage_percent = Math.max(0, newWastagePct);
        item.unit_price      = parseFloat((metalCost + item.wastage_value).toFixed(2));

        const pctEl = document.getElementById(`wast_pct_${item._idx}`);
        const wtEl  = document.getElementById(`wast_wt_${item._idx}`);
        const valEl = document.getElementById(`wast_val_${item._idx}`);
        const prEl  = document.getElementById(`price_${item._idx}`);
        if (pctEl) pctEl.value      = item.wastage_percent.toFixed(2);
        if (wtEl)  wtEl.textContent = item.wastage_weight.toFixed(3) + 'g';
        if (valEl) valEl.value      = item.wastage_value.toFixed(2);
        if (prEl)  prEl.value       = item.unit_price.toFixed(2);
        calcLineTotal(item._idx);
    });

    recalcAll();
}

// ── FIXED syncFinalAmountToPayment — also syncs final_bill_amount ─────────────
function syncFinalAmountToPayment(){
    const fa=getFinalAmount();
    const gtNow=getGrandTotal();

    // ── KEY FIX: always keep final_bill_amount in sync with grand total
    //    (which already includes OJ / advance / scheme deductions)
    //    unless owner manually overrode it
    const faEl=document.getElementById('final_bill_amount');
    const faRefEl=document.getElementById('final_gt_ref');
    if(faEl && finalAmountOverride===null) faEl.value=gtNow;
    if(faRefEl) faRefEl.textContent=fmt(gtNow);

    const amountToUse=finalAmountOverride!==null?fa:gtNow;

    if(currentPay==='cash'){const el=document.getElementById('paid_amount');if(!el.dataset.manual){el.value=amountToUse;calcChange();}}
    if(currentPay==='card'){const el=document.getElementById('paid_amount_card');if(!el.dataset.manual)el.value=amountToUse;}
    if(currentPay==='gpay'){const el=document.getElementById('paid_amount_gpay');if(!el.dataset.manual)el.value=amountToUse;}
    if(currentPay==='multiple'){document.getElementById('split_gt_label').textContent=fmt(amountToUse);refreshSplitSummary();}
    if(currentPay==='credit'){document.getElementById('credit_display').textContent=fmt(amountToUse);onCreditSplitInput();}
}

function updateBadge(){const n=cartItems.length;document.getElementById('itemCountBadge').textContent=n+' item'+(n!==1?'s':'');}

// ── Build payload ──────────────────────────────────────────────────────────────
function buildPayload(){
    return {
        _token:document.querySelector('[name="_token"]').value,
        contact_id:document.getElementById('contact_id').value,
        sale_date:document.getElementById('sale_date').value,
        sale_time:new Date().toTimeString().slice(0,8),
        final_amount:getFinalAmount(),
        payment_type:currentPay,
        sales_person_id:document.getElementById('sales_person_id').value,
        discount_percent:parseFloat(document.getElementById('header_disc_pct').value)||0,
        discount_amount:headerDiscAmt,
        paid_amount:getActivePaidAmount(),
        credit_balance_from_payment:(function(){
            const gt=getGrandTotal();const paid=getActivePaidAmount();
            const bal=Math.max(0,gt-paid);
            return(currentPay!=='credit'&&bal>0.50&&paid>0)?bal:0;
        })(),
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
        items:cartItems.map(item=>({
            stock_item_id:item.stock_item_id,stock_item_ids:item.stock_item_ids||[item.stock_item_id],
            db_tag_nos:item.db_tag_nos||[item.tag_no],tag_no:item.tag_no,product_name:item.product_name,
            product_master_id:item.product_master_id??null,
            product_type:item.product_type??'',metal_type:item.metal_type??'',purity:item.purity??'',
            huid_number:item.huid_number??'',gross_weight:item.gross_weight,net_weight:item.net_weight,
            pieces:Math.max(1,parseInt(item.qty)||1),
            qty:Math.max(1,parseInt(item.qty)||1),
            wastage_percent:item.wastage_percent||0,wastage_weight:item.wastage_weight||0,
            daily_rate_used:item.daily_rate_used||0,metal_cost:item.metal_cost||0,
            making_charge_type:item.making_charge_type,making_charge_rate:item.making_charge_rate||0,
            unit_price:item.unit_price,making_charge:item.making_charge||0,discount:item.discount||0,
            cgst_rate:item.cgst_rate||1.5,sgst_rate:item.sgst_rate||1.5,
            ornament_type:item.ornament_type||'tag',pool_id:item.pool_id||null,
        })),
    };
}

// Prevent Enter key from submitting form
document.getElementById('saleForm').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && e.target.type !== 'submit') {
        e.preventDefault();
        return false;
    }
});

// ── Submit ─────────────────────────────────────────────────────────────────────
document.getElementById('saleForm').addEventListener('submit',function(e){
    e.preventDefault();
    if(!cartItems.length){showToast('Add at least one item to the cart!','error');return;}

    const kycCheckAmount = (parseFloat(document.getElementById('sum_total').dataset.raw||0)||0) 
    + (typeof ojEnabled!=='undefined' && ojEnabled ? (ojExchangeTotal||0) : 0);

   if(kycCheckAmount>=200000&&!kycVerified){
    document.getElementById('kycBillDisplay').textContent=fmt(kycCheckAmount);
        kycPendingSubmit=true;
        new bootstrap.Offcanvas(document.getElementById('kycModal'),{backdrop:true,keyboard:false}).show();
        return;
    }
    doSubmitSale();
});

function doSubmitSale(){
    const btn=document.getElementById('submitBtn'),sp=document.getElementById('btnSpinner'),bi=document.getElementById('btnIcon'),bt=document.getElementById('btnText');
    btn.disabled=true;sp.classList.remove('d-none');bi.classList.add('d-none');bt.textContent='Processing...';
    const payload=buildPayload();
    fetch('{{ route("sales.store") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':payload._token,'Accept':'application/json'},body:JSON.stringify(payload)})
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({data})=>{
        btn.disabled=false;sp.classList.add('d-none');bi.classList.remove('d-none');bt.textContent='✅ Confirm Sale';
        if(data.status==='success'){showToast(data.message,'success');setTimeout(()=>window.location.href=data.redirect,1500);}
        else if(data.errors)showToast(Object.values(data.errors)[0][0],'error');
        else showToast(data.message||'Something went wrong!','error');
    })
    .catch(()=>{btn.disabled=false;sp.classList.add('d-none');bi.classList.remove('d-none');bt.textContent='✅ Confirm Sale';showToast('Network error. Try again.','error');});
}
</script>

{{-- ════ OLD JEWELLERY EXCHANGE MODULE ════ --}}
<script>
let ojEnabled=false,ojItems=[],ojRowIdx=0,ojExchangeTotal=0;
const OJ_PURITIES={gold:['24K (99.9%)','22K (91.6%)','18K (75%)','14K (58.5%)','Other'],silver:['99.9%','92.5% (Sterling)','80%','Other'],platinum:['95%','90%','Other']};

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
    syncPaymentWithDeductions();
}

function addOldJewelleryRow(){
    ojRowIdx++;const idx=ojRowIdx;
    document.getElementById('ojEmptyRow')?.remove();
    const purityOptions=OJ_PURITIES.gold.map(p=>`<option value="${p}">${p}</option>`).join('');
    const tr=document.createElement('tr');tr.id=`oj_row_${idx}`;tr.dataset.ojIdx=idx;tr.style.background='#fffde7';
    tr.innerHTML=`<td><div class="oj-row-num" id="oj_rn_${idx}">${ojItems.length+1}</div></td><td><select class="form-select oj-select mb-1" id="oj_metal_${idx}" style="min-width:90px" onchange="ojMetalChanged(${idx})"><option value="gold">Gold</option><option value="silver">Silver</option><option value="platinum">Platinum</option></select><select class="form-select oj-select" id="oj_purity_${idx}" style="min-width:90px" onchange="ojRecalcRow(${idx})">${purityOptions}</select></td><td><input type="number" class="form-control oj-input" id="oj_gross_${idx}" placeholder="0.000" step="0.001" min="0" style="min-width:90px" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted mt-1">grams</div></td><td><input type="number" class="form-control oj-input" id="oj_dust_${idx}" placeholder="0.000" step="0.001" min="0" style="min-width:90px" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted mt-1">stone / dust</div></td><td><input type="text" class="form-control oj-net-wt" id="oj_net_${idx}" readonly placeholder="0.000 g"></td><td><div><span class="oj-rate-chip" id="oj_rate_chip_${idx}">${getOJRate('gold')>0?'₹'+Math.round(getOJRate('gold')).toLocaleString('en-IN')+'/g':'No rate'}</span><div class="fs-10 text-muted mt-1">daily rate</div></div><input type="number" class="form-control oj-input mt-1" id="oj_custom_rate_${idx}" placeholder="Override rate" step="1" min="0" style="min-width:90px" oninput="ojRecalcRow(${idx})"><div class="fs-10 text-muted">custom (optional)</div></td><td class="oj-value-cell"><div class="fw-bold fs-13" id="oj_value_${idx}">₹0.00</div><div class="fs-10 text-muted mt-1" id="oj_value_detail_${idx}"></div></td><td><button type="button" class="btn-rm" onclick="removeOJRow(${idx})">✕</button></td>`;
    document.getElementById('ojRows').appendChild(tr);
    ojItems.push({_idx:idx,metal:'gold',purity:OJ_PURITIES.gold[0],gross_weight:0,dust_weight:0,net_weight:0,exchange_rate:0,exchange_value:0});
    ojRecalcRow(idx);ojRenumber();updateOJBadge();
}

function ojMetalChanged(idx){
    const metal=document.getElementById(`oj_metal_${idx}`).value;
    const purSel=document.getElementById(`oj_purity_${idx}`);
    purSel.innerHTML=(OJ_PURITIES[metal]||['Other']).map(p=>`<option value="${p}">${p}</option>`).join('');
    ojRecalcRow(idx);
}

function getOJRate(metal,purity){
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
    const valEl=document.getElementById(`oj_value_${idx}`);const detailEl=document.getElementById(`oj_value_detail_${idx}`);
    if(valEl)valEl.textContent=fmt(exchVal);
    if(detailEl)detailEl.textContent=(rateToUse>0&&netWt>0)?`${netWt.toFixed(3)}g × ₹${Math.round(rateToUse).toLocaleString('en-IN')}${customRate>0?' (custom)':' (daily)'}` :'';
    item.metal=metal;item.purity=purity;item.gross_weight=grossWt;item.dust_weight=dustWt;item.net_weight=netWt;item.exchange_rate=rateToUse;item.exchange_value=exchVal;
    updateOJFooter();
    updateOJDisplay();
    syncPaymentWithDeductions();
}

function removeOJRow(idx){
    ojItems=ojItems.filter(x=>x._idx!==idx);
    document.getElementById(`oj_row_${idx}`)?.remove();
    if(ojItems.length===0){document.getElementById('ojRows').innerHTML=`<tr id="ojEmptyRow"><td colspan="8" class="text-center py-4" style="color:#a16207;background:#fffde7"><i class="feather-refresh-cw d-block mb-1" style="font-size:28px;opacity:.3"></i><span class="fs-13">No old jewellery added yet — click <strong>Add Item</strong></span></td></tr>`;}
    ojRenumber();updateOJFooter();updateOJDisplay();syncPaymentWithDeductions();updateOJBadge();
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

// ── FIXED updateOJDisplay — now syncs final_bill_amount ───────────────────────
function updateOJDisplay(){
    const ojVal=ojEnabled?ojExchangeTotal:0;
    const advVal=typeof advanceApplied!=='undefined'?advanceApplied:0;
    const schemeVal=typeof schemeApplied!=='undefined'?schemeApplied:0;
    const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
    const balance=Math.max(0,rawGT-ojVal-advVal-schemeVal);

    document.getElementById('oj_exchange_total').textContent=fmt(ojVal);
    document.getElementById('oj_cart_total_ref').textContent=fmt(rawGT);
    document.getElementById('oj_balance_payable').textContent=fmt(balance);
    document.getElementById('ojTotalValueBadge').textContent=fmt(ojVal);
    document.getElementById('oj_balance_payable').style.color=balance<=0?'#dc2626':'#059669';

    const sumTotalEl=document.getElementById('sum_total');
    const gtLabelEl=document.getElementById('grand_total_label');
    const ojBreakdown=document.getElementById('oj_breakdown_row');
    const ojDeductEl=document.getElementById('sum_oj_deduction');
    const advBreakdown=document.getElementById('adv_breakdown_row');
    const advDeductEl=document.getElementById('sum_adv_deduction');
    const schemeRow=document.getElementById('scheme_breakdown_row');
    const schemeDeductEl=document.getElementById('sum_scheme_deduction');
    const hasDeductions=(ojEnabled&&ojVal>0)||advVal>0||schemeVal>0;

    if(hasDeductions){
        sumTotalEl.textContent=fmt(balance);
        sumTotalEl.style.color='#fbbf24';
        if(gtLabelEl)gtLabelEl.textContent='Payable (after deductions)';
    } else {
        sumTotalEl.textContent=fmt(rawGT);
        sumTotalEl.style.color='';
        if(gtLabelEl)gtLabelEl.textContent='Grand Total';
    }

    if(ojBreakdown)ojBreakdown.style.display=(ojEnabled&&ojVal>0)?'flex':'none';
    if(ojDeductEl)ojDeductEl.textContent='- '+fmt(ojVal);
    if(advBreakdown)advBreakdown.style.display=advVal>0?'flex':'none';
    if(advDeductEl)advDeductEl.textContent='- '+fmt(advVal);
    if(schemeRow)schemeRow.style.display=schemeVal>0?'flex':'none';
    if(schemeDeductEl)schemeDeductEl.textContent='- '+fmt(schemeVal);

    if(typeof updateAdvanceDisplay==='function')updateAdvanceDisplay();

    // ── KEY FIX: sync final_bill_amount to the balance payable ───────────────
    // getGrandTotal() already returns (rawGT - ojVal - advVal - schemeVal)
    syncFinalBillAmount();
    syncFinalAmountToPayment();
}

// ── FIXED syncPaymentWithDeductions — also syncs final_bill_amount ────────────
function syncPaymentWithDeductions(){
    // ── KEY FIX: sync final_bill_amount FIRST ────────────────────────────────
    syncFinalBillAmount();

    const gt=getGrandTotal();
    if(currentPay==='cash'){const el=document.getElementById('paid_amount');if(!el.dataset.manual){el.value=gt;calcChange();}}
    if(currentPay==='card'){const el=document.getElementById('paid_amount_card');if(!el.dataset.manual)el.value=gt;}
    if(currentPay==='gpay'){const el=document.getElementById('paid_amount_gpay');if(!el.dataset.manual)el.value=gt;}
    if(currentPay==='credit'){
        document.getElementById('credit_display').textContent=fmt(gt);
        const upfront=parseFloat(document.getElementById('credit_upfront_payment')?.value)||0;
        if(document.getElementById('credit_balance_display'))
            document.getElementById('credit_balance_display').textContent=fmt(Math.max(0,gt-upfront));
    }
    if(currentPay==='multiple'){document.getElementById('split_gt_label').textContent=fmt(gt);refreshSplitSummary();}
}

function buildOJPayload(){
    if(!ojEnabled||ojItems.length===0)return[];
    return ojItems.map(item=>({metal_type:item.metal,purity:item.purity,gross_weight:item.gross_weight,dust_weight:item.dust_weight,net_weight:item.net_weight,exchange_rate:item.exchange_rate,exchange_value:item.exchange_value}));
}

(function(){const _orig=buildPayload;buildPayload=function(){const base=_orig();base.old_jewellery_enabled=ojEnabled;base.old_jewellery_items=buildOJPayload();base.old_jewellery_exchange=ojEnabled?ojExchangeTotal:0;if(ojEnabled&&ojExchangeTotal>0)base.old_jewellery_exchange_total=ojExchangeTotal;return base;};})();
(function(){document.getElementById('saleForm').addEventListener('submit',function(){if(!ojEnabled||ojItems.length===0)return;const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;if(ojExchangeTotal>rawGT)showToast(`⚠ Exchange value exceeds cart total by ${fmt(ojExchangeTotal-rawGT)}. Verify before confirming.`,'error');},true);})();
</script>

{{-- ════ CUSTOMER ADVANCE MODULE ════ --}}
<script>
let advanceData=null,advanceApplied=0;

$(document).ready(function(){
    $('#contact_id').select2({placeholder:'Walk-in Customer',allowClear:true,width:'100%'})
    .on('change',function(){
        const contactId=$(this).val();
        if(contactId){fetchCustomerAdvance(contactId);}
        else{hideAdvancePanel();}
    });
});

function fetchCustomerAdvance(contactId){
    fetch(`/api/customer-advance-balance?contact_id=${contactId}`,{headers:{'Accept':'application/json'}})
    .then(r=>r.json())
    .then(data=>{if(data&&parseFloat(data.balance)>0){advanceData=data;showAdvancePanel(data);}else{advanceData=null;advanceApplied=0;hideAdvancePanel();}})
    .catch(()=>hideAdvancePanel());
}

function showAdvancePanel(data){
    const panel=document.getElementById('customerAdvancePanel');panel.classList.remove('d-none');
    document.getElementById('advVoucherBadge').textContent='🎫 '+data.voucher_no;
    document.getElementById('advTotalDisplay').textContent=fmt(data.total_amount);
    document.getElementById('advUsedDisplay').textContent=fmt(data.used_amount);
    document.getElementById('advBalanceDisplay').textContent=fmt(data.balance);
    const applyBlock=document.getElementById('advApplyBlock');applyBlock.classList.remove('d-none');
    const hintEl=document.getElementById('advApplyMaxHint');if(hintEl)hintEl.textContent=fmt(data.balance);
    const inp=document.getElementById('advanceApplyInput');inp.max=parseFloat(data.balance);inp.value='';
    advanceApplied=0;
    document.getElementById('advBalancePayableRow').classList.add('d-none');
    updateAdvanceDisplay();
    if(typeof updateOJDisplay==='function')updateOJDisplay();
    syncPaymentWithDeductions();
}

function hideAdvancePanel(){
    advanceApplied=0;
    document.getElementById('customerAdvancePanel').classList.add('d-none');
    document.getElementById('advApplyBlock').classList.add('d-none');
    document.getElementById('advBalancePayableRow').classList.add('d-none');
    document.getElementById('advanceApplyInput').value='';
    if(typeof updateOJDisplay==='function')updateOJDisplay();else recalcAll();
    syncPaymentWithDeductions();
}

function clearAdvanceApplied(){finalAmountOverride=null;advanceApplied=0;advanceData=null;
    
    
    document.getElementById('advanceApplyInput').value='';hideAdvancePanel();}

function onAdvanceInput(){
     finalAmountOverride = null; 
    const inp=document.getElementById('advanceApplyInput');
    let val=parseFloat(inp.value)||0;
    if(advanceData&&val>parseFloat(advanceData.balance)){val=parseFloat(advanceData.balance);inp.value=val.toFixed(2);}
    advanceApplied=val;
    const balRow=document.getElementById('advBalancePayableRow');if(balRow)balRow.classList.toggle('d-none',val<=0);
    updateAdvanceDisplay();
    if(typeof updateOJDisplay==='function')updateOJDisplay();
    syncPaymentWithDeductions();
}

function applyMaxAdvance(){
    finalAmountOverride = null; 
    if(!advanceData)return;
    const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
    const ojVal=(typeof ojEnabled!=='undefined'&&ojEnabled)?(ojExchangeTotal||0):0;
    const schemeVal=typeof schemeApplied!=='undefined'?schemeApplied:0;
    const remaining=Math.max(0,rawGT-ojVal-schemeVal);
    const apply=Math.min(parseFloat(advanceData.balance),remaining);
    document.getElementById('advanceApplyInput').value=apply.toFixed(2);advanceApplied=apply;
    const balRow=document.getElementById('advBalancePayableRow');if(balRow)balRow.classList.toggle('d-none',apply<=0);
    updateAdvanceDisplay();if(typeof updateOJDisplay==='function')updateOJDisplay();syncPaymentWithDeductions();
}

function applyFullAdvance(){
      finalAmountOverride = null;
    if(!advanceData)return;
    const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
    const ojVal=(typeof ojEnabled!=='undefined'&&ojEnabled)?(ojExchangeTotal||0):0;
    const schemeVal=typeof schemeApplied!=='undefined'?schemeApplied:0;
    const afterDeductions=Math.max(0,rawGT-ojVal-schemeVal);
    const apply=Math.min(parseFloat(advanceData.balance),afterDeductions);
    document.getElementById('advanceApplyInput').value=apply.toFixed(2);advanceApplied=apply;
    const balRow=document.getElementById('advBalancePayableRow');if(balRow)balRow.classList.toggle('d-none',apply<=0);
    updateAdvanceDisplay();if(typeof updateOJDisplay==='function')updateOJDisplay();syncPaymentWithDeductions();
}

function updateAdvanceDisplay(){
    const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;
    const ojVal=(typeof ojEnabled!=='undefined'&&ojEnabled)?(ojExchangeTotal||0):0;
    const schemeVal=typeof schemeApplied!=='undefined'?schemeApplied:0;
    const deduct=advanceApplied||0;
    const balance=Math.max(0,rawGT-ojVal-schemeVal-deduct);
    const dd=document.getElementById('advDeductDisplay');if(dd)dd.textContent=fmt(deduct);
    const bd=document.getElementById('advBalancePayableDisplay');if(bd)bd.textContent=fmt(balance);
    // sync final bill amount whenever advance changes
    syncFinalBillAmount();
}

(function(){const _orig=buildPayload;buildPayload=function(){const base=_orig();base.advance_id=advanceData?.id||null;base.advance_voucher_no=advanceData?.voucher_no||null;base.advance_applied=advanceApplied||0;return base;};})();
(function(){document.getElementById('saleForm').addEventListener('submit',function(){if(!advanceApplied)return;const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;const ojVal=(typeof ojEnabled!=='undefined'&&ojEnabled)?(ojExchangeTotal||0):0;if((advanceApplied+ojVal)>rawGT)showToast('⚠ Total deductions exceed cart amount. Please reduce advance or exchange value.','error');},true);})();

function openNewCustomerCanvas(){
    ['nc_name','nc_phone','nc_whatsapp','nc_email','nc_city','nc_address'].forEach(id=>{
        document.getElementById(id).value='';
    });
    document.getElementById('customerFormAlert').className='d-none mb-3';
    new bootstrap.Offcanvas(document.getElementById('newCustomerCanvas')).show();
}
function saveNewCustomer(){
    const name=document.getElementById('nc_name').value.trim();const phone=document.getElementById('nc_phone').value.trim();const alertEl=document.getElementById('customerFormAlert');
    if(!name){alertEl.className='alert alert-danger mb-3 fs-13 py-2';alertEl.textContent='⚠ Customer name is required.';return;}
  if(phone&&!/^\d{10}$/.test(phone)){alertEl.className='alert alert-danger mb-3 fs-13 py-2';alertEl.textContent='⚠ Enter a valid 10-digit mobile number.';return;}
    alertEl.className='d-none mb-3';
    const btn=document.getElementById('saveCustomerBtn'),sp=document.getElementById('customerSaveSpinner'),icon=document.getElementById('customerSaveIcon'),txt=document.getElementById('customerSaveTxt');
    btn.disabled=true;sp.classList.remove('d-none');icon.classList.add('d-none');txt.textContent='Saving...';
    fetch('{{ route("contacts.store") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('[name="_token"]').value,'Accept':'application/json'},body:JSON.stringify({name,phone,whatsapp:document.getElementById('nc_whatsapp').value.trim()||null,email:document.getElementById('nc_email').value.trim()||null,city:document.getElementById('nc_city').value.trim()||null,address: document.getElementById('nc_address').value.trim() || null,type:'customer',status:'active'})})
    .then(r=>r.json().then(d=>({ok:r.ok,d})))
    .then(({ok,d})=>{
        btn.disabled=false;sp.classList.add('d-none');icon.classList.remove('d-none');txt.textContent='Save Customer';
        if(ok&&(d.status==='success'||d.id)){const c=d.contact||d;const opt=new Option(c.name+(c.phone?' ('+c.phone+')':''),c.id,true,true);$('#contact_id').append(opt).trigger('change');bootstrap.Offcanvas.getInstance(document.getElementById('newCustomerCanvas')).hide();showToast('Customer "'+c.name+'" created & selected ✓','success');}
        else{alertEl.className='alert alert-danger mb-3 fs-13 py-2';alertEl.textContent='⚠ '+(d.message||(d.errors?Object.values(d.errors)[0][0]:'Failed to save.'));}
    })
    .catch(()=>{btn.disabled=false;sp.classList.add('d-none');icon.classList.remove('d-none');txt.textContent='Save Customer';alertEl.className='alert alert-danger mb-3 fs-13 py-2';alertEl.textContent='⚠ Network error.';});
}

let kycVerified=false,kycPendingSubmit=false;
function selectKycDoc(type){document.getElementById('kyc_doc_type').value=type;document.querySelectorAll('.kyc-doc-btn').forEach(b=>b.classList.toggle('active',b.dataset.doc===type));document.getElementById('kycPanBlock').classList.toggle('d-none',type==='aadhaar');document.getElementById('kycAadhaarBlock').classList.toggle('d-none',type==='pan');if(type==='both'){document.getElementById('kycPanBlock').classList.remove('d-none');document.getElementById('kycAadhaarBlock').classList.remove('d-none');}}
function formatAadhaar(input){let v=input.value.replace(/\D/g,'').slice(0,12);input.value=v.replace(/(\d{4})(?=\d)/g,'$1 ').trim();}
function cancelKyc(){kycPendingSubmit=false;bootstrap.Offcanvas.getInstance(document.getElementById('kycModal'))?.hide();}
function proceedWithKyc(){
    const docType=document.getElementById('kyc_doc_type').value;let valid=true;
    if(docType!=='aadhaar'){const pan=document.getElementById('kyc_pan').value.trim();const panErr=document.getElementById('kycPanErr');if(!/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(pan)){panErr.textContent='Enter a valid 10-character PAN (e.g. ABCDE1234F)';panErr.classList.remove('d-none');valid=false;}else{panErr.classList.add('d-none');}}
    if(docType!=='pan'){const aadhaar=document.getElementById('kyc_aadhaar').value.replace(/\s/g,'');const aadhaarErr=document.getElementById('kycAadhaarErr');if(!/^\d{12}$/.test(aadhaar)){aadhaarErr.textContent='Enter a valid 12-digit Aadhaar number';aadhaarErr.classList.remove('d-none');valid=false;}else{aadhaarErr.classList.add('d-none');}}
    if(!valid)return;
    kycVerified=true;bootstrap.Offcanvas.getInstance(document.getElementById('kycModal'))?.hide();
    if(kycPendingSubmit){kycPendingSubmit=false;doSubmitSale();}
}
(function()
{
    const _orig=buildPayload;buildPayload=function()
    {
        const base=_orig();const docType=document.getElementById('kyc_doc_type').value;
        const _kycAmt=(parseFloat(document.getElementById('sum_total').dataset.raw||0)||0)
    +(typeof ojEnabled!=='undefined'&&ojEnabled?(ojExchangeTotal||0):0);
       base.kyc_required=_kycAmt>=200000;
        base.kyc_doc_type=docType;base.kyc_pan=docType!=='aadhaar'?document.getElementById('kyc_pan').value.trim():null;base.kyc_aadhaar=docType!=='pan'?document.getElementById('kyc_aadhaar').value.replace(/\s/g,''):null;base.kyc_doc_name=document.getElementById('kyc_doc_name').value.trim();return base;};})();

let splitBills=[],splitBillCounter=0;
function checkCashSplitWarning(){const gt=getGrandTotal();const isCash=currentPay==='cash'||currentPay==='multiple';const el=document.getElementById('cashSplitWarning');if(!el)return;el.classList.toggle('d-none',!(isCash&&gt>=200000));}
function openSplitBillUI(){document.getElementById('splitTotalDisplay').textContent=fmt(getGrandTotal());splitBills=[];splitBillCounter=0;addSplitBill(false);addSplitBill(false);renderSplitBills();new bootstrap.Offcanvas(document.getElementById('splitBillOffcanvas'),{backdrop:false,scroll:true}).show();}
function closeSplitModal(){bootstrap.Offcanvas.getInstance(document.getElementById('splitBillOffcanvas'))?.hide();}
function addSplitBill(doRender=true){splitBillCounter++;const label=String.fromCharCode(64+splitBillCounter);splitBills.push({id:splitBillCounter,label});if(doRender)renderSplitBills();}
function getEnteredWeight(tagNo,billLabel){const safeTag=tagNo.replace(/[^a-zA-Z0-9_-]/g,'_');const inp=document.getElementById(`split_wt_${safeTag}_${billLabel}`);return inp?(parseFloat(inp.value)||0):0;}
function calcBillTotal(bill){return cartItems.reduce((sum,item)=>{const enteredWt=getEnteredWeight(item.tag_no,bill.label);if(enteredWt<=0)return sum;const origWt=item.gross_weight||1,ratio=enteredWt/origWt;const base=((item.unit_price||0)+(item.making_charge||0)-(item.discount||0))*ratio;return sum+base+base*((item.cgst_rate||1.5)+(item.sgst_rate||1.5))/100;},0);}
function calcItemTotal(item){const base=(item.unit_price||0)+(item.making_charge||0)-(item.discount||0);return base+base*((item.cgst_rate||1.5)+(item.sgst_rate||1.5))/100;}
function autoDistributeWeights(){const count=splitBills.length;cartItems.forEach(item=>{const perBill=(item.gross_weight/count);splitBills.forEach(bill=>{const safeTag=item.tag_no.replace(/[^a-zA-Z0-9_-]/g,'_');const inp=document.getElementById(`split_wt_${safeTag}_${bill.label}`);if(inp)inp.value=perBill.toFixed(3);});});renderSplitBills();}
function renderSplitBills(){
    const container=document.getElementById('splitBillsContainer');document.getElementById('splitBillCount').textContent=splitBills.length;
    let weightValid=true,weightMsgs=[];
    cartItems.forEach(item=>{const origWt=item.gross_weight||0;let sumWt=0;splitBills.forEach(bill=>{sumWt+=getEnteredWeight(item.tag_no,bill.label);});if(sumWt<=0){weightValid=false;weightMsgs.push(`${item.tag_no}: enter weights`);}else if(Math.abs(sumWt-origWt)>0.001){weightValid=false;weightMsgs.push(`${item.tag_no}: total ${sumWt.toFixed(3)}g ≠ ${origWt.toFixed(3)}g`);}});
    const allUnder2L=splitBills.every(b=>calcBillTotal(b)<=200000);const allHaveWt=splitBills.every(b=>cartItems.every(item=>getEnteredWeight(item.tag_no,b.label)>0));
    let infoBanner=`<div style="background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:10px;padding:12px 14px;margin-bottom:4px;"><div class="fw-semibold fs-13" style="color:#1e40af;margin-bottom:4px;"><i class="feather-info me-1"></i>How to split</div><div class="fs-12" style="color:#1d4ed8;line-height:1.6;">• Enter weight for each item in each bill<br>• Weights per item must add up to original<br>• Each bill must be under ₹2,00,000</div><button type="button" onclick="autoDistributeWeights()" class="btn btn-sm mt-2" style="background:#dbeafe;color:#1d4ed8;border:1px solid #93c5fd;font-weight:600;"><i class="feather-shuffle me-1"></i>Auto Split Equally</button></div>`;
    const billsHtml=splitBills.map(bill=>{const total=calcBillTotal(bill),isOver=total>200000;const scol=isOver?'#ef4444':total>0?'#10b981':'#94a3b8';const hdrBg=isOver?'#fee2e2':total>0?'#f0fdf4':'#f8fafc';const borderC=isOver?'#ef4444':total>0?'#10b981':'#e2e8f0';const itemsHtml=cartItems.map(item=>{const safeTag=item.tag_no.replace(/[^a-zA-Z0-9_-]/g,'_');const wtInputId=`split_wt_${safeTag}_${bill.label}`;const newTag=`${item.tag_no}-${bill.label}`;const enteredWt=getEnteredWeight(item.tag_no,bill.label);const origWt=item.gross_weight||1,ratio=enteredWt>0?enteredWt/origWt:0;const billVal=calcItemTotal(item)*ratio;let sumWt=0;splitBills.forEach(b=>{sumWt+=getEnteredWeight(item.tag_no,b.label);});const wtOk=sumWt>0&&Math.abs(sumWt-origWt)<=0.001;const wtOver=sumWt>origWt+0.001;const wtUnder=sumWt>0&&sumWt<origWt-0.001;const wtStatus=wtOk?`<span style="color:#10b981;font-size:10px;font-weight:700;">✓ ${sumWt.toFixed(3)}g balanced</span>`:wtOver?`<span style="color:#ef4444;font-size:10px;font-weight:700;">⚠ Over by ${(sumWt-origWt).toFixed(3)}g</span>`:wtUnder?`<span style="color:#f59e0b;font-size:10px;font-weight:700;">${(origWt-sumWt).toFixed(3)}g remaining</span>`:`<span style="color:#94a3b8;font-size:10px;">Enter weight</span>`;return `<div style="padding:10px 14px;border-bottom:1px solid #f1f5f9;"><div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;"><span class="tag-badge" style="font-size:10px;">${item.tag_no}</span><div style="flex:1;"><div class="fw-semibold fs-12">${item.product_name}</div><div class="fs-11 text-muted">Original: ${origWt.toFixed(3)}g · Full value: ${fmt(calcItemTotal(item))}</div></div></div><div style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;"><div><label style="font-size:10px;color:#64748b;font-weight:700;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px;">Weight for Bill-${bill.label}</label><div style="display:flex;align-items:center;gap:6px;"><input type="number" id="${wtInputId}" class="form-control form-control-sm" style="width:110px;font-weight:700;font-size:15px;border-color:${enteredWt>0?'#10b981':'#e2e8f0'};" placeholder="0.000" value="${enteredWt>0?enteredWt.toFixed(3):''}" step="0.001" min="0.001" max="${origWt}" oninput="renderSplitBills()"><span style="font-size:12px;color:#64748b;font-weight:600;">g</span></div><div style="margin-top:4px;">${wtStatus}</div></div><div><div style="font-size:10px;color:#64748b;font-weight:700;margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px;">New tag</div><span style="background:#ede9fe;border:1px solid #c4b5fd;color:#6d28d9;border-radius:6px;padding:4px 10px;font-size:12px;font-weight:700;font-family:monospace;display:inline-block;">${newTag}</span></div>${enteredWt>0?`<div style="margin-left:auto;text-align:right;"><div style="font-size:10px;color:#64748b;font-weight:700;margin-bottom:2px;text-transform:uppercase;letter-spacing:.4px;">Bill value</div><div style="font-size:18px;font-weight:800;color:#7c3aed;line-height:1;">${fmt(billVal)}</div><div style="font-size:10px;color:#94a3b8;">${((enteredWt/origWt)*100).toFixed(1)}% of item</div></div>`:''}</div></div>`;}).join('');return `<div style="border:2px solid ${borderC};border-radius:10px;overflow:hidden;background:#fff;"><div style="display:flex;align-items:center;justify-content:space-between;padding:10px 16px;background:${hdrBg};"><div><span style="font-size:16px;font-weight:800;color:${scol};">Bill-${bill.label}</span><span style="font-size:11px;color:#64748b;margin-left:6px;">${cartItems.length} item(s)</span></div><div style="text-align:right;"><div style="font-size:16px;font-weight:800;color:${scol};">${fmt(total)}</div>${isOver?`<div style="font-size:10px;color:#ef4444;font-weight:600;">⚠ Over ₹2L by ${fmt(total-200000)}</div>`:total>0?`<div style="font-size:10px;color:#10b981;font-weight:600;">✓ Under ₹2L</div>`:''}</div></div><div>${itemsHtml}</div></div>`;}).join('');
    container.innerHTML=infoBanner+billsHtml;
    const confirmBtn=document.getElementById('confirmSplitBtn');const statusEl=document.getElementById('splitValidStatus');
    if(!allHaveWt||weightMsgs.length>0){confirmBtn.disabled=true;statusEl.innerHTML=weightMsgs.length>0?`<span class="badge bg-warning text-dark" title="${weightMsgs.join(' | ')}">⚖ ${weightMsgs.length} weight issue(s)</span>`:`<span class="badge bg-secondary">Enter weights for all items</span>`;}
    else if(!allUnder2L){confirmBtn.disabled=true;statusEl.innerHTML=`<span class="badge bg-danger">Some bills exceed ₹2L</span>`;}
    else{confirmBtn.disabled=false;statusEl.innerHTML=`<span class="badge bg-success">✓ Ready — ${splitBills.length} bills</span>`;}
}
function confirmSplitBills(){
    const btn=document.getElementById('confirmSplitBtn');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Saving…';
    const base=buildPayload(),totalGT=getGrandTotal();
    const payloads=splitBills.map((bill,idx)=>{const billTotal=calcBillTotal(bill),ratio=totalGT>0?billTotal/totalGT:1/splitBills.length;const splitTagWeights=cartItems.map(item=>({original_tag_no:item.tag_no,new_tag_no:`${item.tag_no}-${bill.label}`,weight:getEnteredWeight(item.tag_no,bill.label)}));const billItems=cartItems.map(item=>{const enteredWt=getEnteredWeight(item.tag_no,bill.label),origWt=item.gross_weight||1,wtRatio=enteredWt>0?enteredWt/origWt:1;return{stock_item_id:item.stock_item_id,stock_item_ids:item.stock_item_ids||[item.stock_item_id],db_tag_nos:item.db_tag_nos||[item.tag_no],tag_no:item.tag_no,product_name:item.product_name,product_type:item.product_type??'',metal_type:item.metal_type??'',purity:item.purity??'',huid_number:item.huid_number??'',gross_weight:enteredWt,net_weight:(item.net_weight||item.gross_weight)*wtRatio,pieces:item.pieces||1,wastage_percent:item.wastage_percent||0,wastage_weight:(item.wastage_weight||0)*wtRatio,daily_rate_used:item.daily_rate_used||0,metal_cost:(item.metal_cost||0)*wtRatio,making_charge_type:item.making_charge_type,making_charge_rate:item.making_charge_rate||0,unit_price:(item.unit_price||0)*wtRatio,making_charge:(item.making_charge||0)*wtRatio,discount:(item.discount||0)*wtRatio,cgst_rate:item.cgst_rate||1.5,sgst_rate:item.sgst_rate||1.5};});return{...base,split_bill_label:bill.label,split_bill_index:idx,split_bill_total:splitBills.length,split_tag_weights:splitTagWeights,items:billItems,paid_amount:parseFloat((base.paid_amount*ratio).toFixed(2)),cash_amount:parseFloat(((base.cash_amount||0)*ratio).toFixed(2))};});
    const invoices=[];
    const submitBill=(i)=>{if(i>=payloads.length){showToast(`${invoices.length} bills saved! ${invoices.join(', ')} 🎉`,'success');setTimeout(()=>{window.location.href=payloads._tagRedirect||'{{ route("sales.index") }}';}
    ,1400);return;}fetch('{{ route("sales.store") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':payloads[i]._token,'Accept':'application/json'},body:JSON.stringify(payloads[i])}).then(r=>r.json()).then(data=>{if(data.status==='success'){invoices.push(data.invoice_no);if(data.tag_redirect)payloads._tagRedirect=data.tag_redirect;submitBill(i+1);}else{btn.disabled=false;btn.innerHTML='<i class="feather-check-circle me-2"></i>Confirm &amp; Save All Bills';showToast(data.message||`Failed on bill ${i+1}`,'error');}}).catch(()=>{btn.disabled=false;btn.innerHTML='<i class="feather-check-circle me-2"></i>Confirm &amp; Save All Bills';showToast(`Network error on bill ${i+1}`,'error');});};
    submitBill(0);
}
</script>

{{-- ════ CUSTOMER SCHEME MODULE ════ --}}
<script>
let schemeData=null,schemeApplied=0;

$(document).ready(function(){$('#contact_id').on('change',function(){const contactId=$(this).val();if(contactId)fetchCustomerSchemes(contactId);else hideSchemePanel();});});

function fetchCustomerSchemes(contactId){fetch(`/api/customer-schemes?contact_id=${contactId}`,{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(data=>{if(data&&data.length>0)showSchemePanel(data);else hideSchemePanel();}).catch(()=>hideSchemePanel());}

function showSchemePanel(schemes){
    document.getElementById('customerSchemePanel')?.remove();
    const totalRedeemable=schemes.reduce((a,s)=>a+s.total_paid_amount,0);
    const schemeRows=schemes.map(s=>`<div style="background:#fff;border:1px solid #d1fae5;border-radius:8px;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;cursor:pointer;transition:border-color .15s;" onclick="selectScheme(${s.id})" id="scheme_card_${s.id}" onmouseenter="this.style.borderColor='#059669'" onmouseleave="this.style.borderColor=this.classList.contains('selected')?'#059669':'#d1fae5'"><div><div class="fw-bold fs-13" style="color:#065f46;">🪙 ${s.enrollment_no} — ${s.scheme_name}</div><div class="fs-11 text-muted mt-1">${s.total_paid_count} installments ${s.start_date??''}${s.actual_end_date?' → '+s.actual_end_date:''}</div></div><div style="text-align:right;"><span style="background:${s.status==='completed'?'#d1fae5':'#fef3c7'};color:${s.status==='completed'?'#065f46':'#92400e'};border-radius:20px;padding:2px 10px;font-size:11px;font-weight:600;">${s.status_label}</span><div class="fw-bold fs-14 mt-1" style="color:#059669;">₹${parseFloat(s.total_paid_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</div></div></div>`).join('');
    const panel=document.createElement('div');panel.id='customerSchemePanel';panel.style.cssText='border:1.5px solid #34d399;border-radius:12px;overflow:hidden;';
    panel.innerHTML=`<div style="background:#059669;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;"><div class="d-flex align-items-center gap-2"><span class="fw-semibold text-white fs-14">🪙 Gold Scheme Balance Available</span><span style="font-size:11px;background:rgba(255,255,255,0.15);color:#d1fae5;border:0.5px solid rgba(255,255,255,0.25);border-radius:20px;padding:2px 10px;margin-left:4px;">${schemes.length} scheme(s)</span></div><button type="button" onclick="clearSchemeApplied()" style="font-size:11px;background:rgba(255,255,255,0.1);color:#d1fae5;border:0.5px solid rgba(255,255,255,0.2);border-radius:20px;padding:3px 12px;cursor:pointer;">✕ Remove</button></div><div style="background:#ecfdf5;padding:14px 16px;"><div class="fs-12 text-muted mb-3"><i class="feather-info me-1 text-success"></i>Click a scheme below to apply it as a bill deduction.</div><div style="display:flex;flex-direction:column;gap:8px;" id="schemeCardsList">${schemeRows}</div><div id="schemeApplyBlock" class="d-none mt-3" style="background:#fff;border:1.5px solid #059669;border-radius:10px;padding:14px 16px;"><div class="d-flex align-items-center justify-content-between mb-2"><span class="fw-semibold fs-13" style="color:#065f46;">Selected: <span id="selectedSchemeName">—</span></span><span class="fw-bold fs-14" style="color:#059669;" id="selectedSchemeTotal">₹0.00</span></div><div class="mb-2"><label class="fs-12 text-muted mb-1 d-block">Amount to Apply (₹)</label><div class="input-group"><span class="input-group-text" style="background:#d1fae5;border-color:#34d399;color:#065f46;font-weight:700;">₹</span><input type="number" id="schemeApplyInput" class="form-control fw-bold" style="border-color:#34d399;font-size:16px;height:44px;" placeholder="0.00" step="0.01" min="0" oninput="onSchemeInput()"><button type="button" class="btn btn-success btn-sm px-3 fw-bold" onclick="applyFullScheme()">Full</button></div></div><div class="d-flex justify-content-between align-items-center rounded px-2 py-1 mt-1" style="background:#d1fae5;border:1px solid #34d399;"><span class="fs-12 text-muted">Deduction Applied</span><span class="fw-bold fs-13" style="color:#065f46;" id="schemeDeductDisplay">₹0.00</span></div></div><div class="mt-3 d-flex align-items-center justify-content-between rounded px-3 py-2" style="background:#d1fae5;border:1px solid #34d399;"><span class="fs-12 fw-semibold" style="color:#065f46;">Total Redeemable</span><span class="fw-bold fs-16" style="color:#059669;">₹${totalRedeemable.toLocaleString('en-IN',{minimumFractionDigits:2})}</span></div></div>`;
    document.getElementById('customerPanelsLeft').appendChild(panel);
}

function selectScheme(id){
    document.querySelectorAll('[id^="scheme_card_"]').forEach(el=>{el.style.border='1px solid #d1fae5';el.classList.remove('selected');});
    const card=document.getElementById(`scheme_card_${id}`);if(card){card.style.border='2px solid #059669';card.classList.add('selected');}
    const contactId=document.getElementById('contact_id').value;
    fetch(`/api/customer-schemes?contact_id=${contactId}`,{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(schemes=>{
        const s=schemes.find(x=>x.id===id);if(!s)return;
        schemeData=s;schemeApplied=0;
        document.getElementById('selectedSchemeName').textContent=s.enrollment_no+' — '+s.scheme_name;
        document.getElementById('selectedSchemeTotal').textContent='₹'+parseFloat(s.total_paid_amount).toLocaleString('en-IN',{minimumFractionDigits:2});
        const inp=document.getElementById('schemeApplyInput');inp.value='';inp.max=s.total_paid_amount;
        document.getElementById('schemeApplyBlock').classList.remove('d-none');
        document.getElementById('schemeDeductDisplay').textContent='₹0.00';
        if(typeof updateOJDisplay==='function')updateOJDisplay();syncPaymentWithDeductions();
    });
}
function onSchemeInput(){let val=parseFloat(document.getElementById('schemeApplyInput').value)||0;if(schemeData&&val>parseFloat(schemeData.total_paid_amount)){val=parseFloat(schemeData.total_paid_amount);document.getElementById('schemeApplyInput').value=val.toFixed(2);}schemeApplied=val;document.getElementById('schemeDeductDisplay').textContent='₹'+val.toLocaleString('en-IN',{minimumFractionDigits:2});if(typeof updateOJDisplay==='function')updateOJDisplay();syncPaymentWithDeductions();}
function applyFullScheme(){if(!schemeData)return;const rawGT=parseFloat(document.getElementById('sum_total').dataset.raw||0)||0;const ojVal=(typeof ojEnabled!=='undefined'&&ojEnabled)?(ojExchangeTotal||0):0;const advVal=typeof advanceApplied!=='undefined'?advanceApplied:0;const remaining=Math.max(0,rawGT-ojVal-advVal);const apply=Math.min(parseFloat(schemeData.total_paid_amount),remaining);document.getElementById('schemeApplyInput').value=apply.toFixed(2);schemeApplied=apply;document.getElementById('schemeDeductDisplay').textContent='₹'+apply.toLocaleString('en-IN',{minimumFractionDigits:2});if(typeof updateOJDisplay==='function')updateOJDisplay();syncPaymentWithDeductions();}
function clearSchemeApplied(){schemeData=null;schemeApplied=0;document.getElementById('customerSchemePanel')?.remove();if(typeof updateOJDisplay==='function')updateOJDisplay();else syncPaymentWithDeductions();}
function hideSchemePanel(){schemeData=null;schemeApplied=0;document.getElementById('customerSchemePanel')?.remove();if(typeof updateOJDisplay==='function')updateOJDisplay();}
(function(){const _orig=buildPayload;buildPayload=function(){const base=_orig();base.scheme_id=schemeData?.id||null;base.scheme_applied=schemeApplied||0;base.scheme_enrollment_no=schemeData?.enrollment_no||null;return base;};})();
</script>

{{-- ════ CUSTOMER CREDIT DISPLAY MODULE ════ --}}
<script>
$(document).ready(function(){$('#contact_id').on('change',function(){const contactId=$(this).val();if(contactId){fetchCustomerCreditSummary(contactId);fetchSaleCustomerCredits(contactId);}else{hideCreditWarning();hideSaleCreditPanel();}});});

function fetchCustomerCreditSummary(contactId){fetch(`/api/customer-credit-summary?contact_id=${contactId}`,{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(data=>{if(data&&parseFloat(data.total_outstanding)>0)showCreditWarning(data);else hideCreditWarning();}).catch(()=>hideCreditWarning());}
function showCreditWarning(data){const warn=document.getElementById('existingCreditWarning');const detail=document.getElementById('existingCreditDetail');if(!warn||!detail)return;let msg=`Outstanding: ₹${parseFloat(data.total_outstanding).toLocaleString('en-IN',{minimumFractionDigits:2})}`;if(data.overdue_amount>0)msg+=` &nbsp;|&nbsp; <strong class="text-danger">Overdue: ₹${parseFloat(data.overdue_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</strong>`;if(data.count>1)msg+=` (${data.count} open bills)`;detail.innerHTML=msg;warn.classList.remove('d-none');}
function hideCreditWarning(){document.getElementById('existingCreditWarning')?.classList.add('d-none');document.getElementById('customerCreditBadgeInline')?.replaceChildren();}

function fetchSaleCustomerCredits(contactId){fetch(`/api/customer-credits?contact_id=${contactId}`,{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(data=>{if(data&&data.length>0)showSaleCreditPanel(data);else hideSaleCreditPanel();}).catch(()=>hideSaleCreditPanel());}

function showSaleCreditPanel(credits){
    const right=document.getElementById('customerPanelsRight');right.innerHTML='';
    const totalBalance=credits.reduce((a,c)=>a+parseFloat(c.balance_amount),0);
    const overdueCount=credits.filter(c=>c.is_overdue).length;
    const overdueTotal=credits.filter(c=>c.is_overdue).reduce((a,c)=>a+parseFloat(c.balance_amount),0);
    const rows=credits.map(c=>{const isOverdue=c.is_overdue;const statusColor=isOverdue?'#dc2626':'#d97706';const statusBg=isOverdue?'#fee2e2':'#fef3c7';const rowBorder=isOverdue?'#fca5a5':'#fde68a';return `<div style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;background:#fff;border:1px solid ${rowBorder};border-radius:8px;gap:10px;flex-wrap:wrap;margin-bottom:6px;"><div style="flex:1;min-width:140px;"><div class="d-flex align-items-center gap-2 flex-wrap mb-1"><span style="background:#dbeafe;border:1px solid #93c5fd;color:#1d4ed8;border-radius:5px;padding:2px 8px;font-size:11px;font-weight:700;font-family:monospace;">📄 ${c.invoice_no}</span><span style="background:${statusBg};color:${statusColor};border-radius:20px;padding:2px 8px;font-size:10px;font-weight:700;white-space:nowrap;">${isOverdue?'🔴 Overdue':'🟡 Pending'}</span></div><div style="font-size:11px;color:#6b7280;margin-top:2px;">${c.sale_date}${c.due_date?` · Due: <strong style="color:${isOverdue?'#dc2626':'#374151'}">${c.due_date}</strong>`:''}</div></div><div style="text-align:right;min-width:90px;"><div style="font-size:10px;color:#9ca3af;margin-bottom:2px;">Balance Due</div><div style="font-size:18px;font-weight:700;color:${statusColor};line-height:1.1;">₹${parseFloat(c.balance_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</div></div></div>`;}).join('');
    const panel=document.createElement('div');panel.id='saleCreditPanel';panel.style.cssText='border:2px solid #fca5a5;border-radius:12px;overflow:hidden;height:100%;display:flex;flex-direction:column;';
    panel.innerHTML=`<div style="background:linear-gradient(135deg,#b91c1c,#dc2626);padding:10px 16px;flex-shrink:0;"><div class="d-flex align-items-start justify-content-between gap-2 flex-wrap"><div><div class="d-flex align-items-center gap-2 flex-wrap mb-1"><i class="feather-alert-triangle text-white" style="font-size:14px;"></i><span class="fw-bold text-white fs-14">Pending Credit Bills</span><span style="font-size:11px;background:rgba(255,255,255,0.15);color:#fecaca;border:0.5px solid rgba(255,255,255,0.25);border-radius:20px;padding:2px 8px;">${credits.length} bill(s)</span>${overdueCount>0?`<span style="font-size:11px;background:#7f1d1d;color:#fca5a5;border-radius:20px;padding:2px 8px;font-weight:700;">${overdueCount} overdue</span>`:''}</div><div class="d-flex gap-3 flex-wrap"><div><div style="font-size:10px;color:rgba(255,255,255,0.6);text-transform:uppercase;letter-spacing:.4px;">Total Pending</div><div class="fw-bold text-white fs-16">₹${totalBalance.toLocaleString('en-IN',{minimumFractionDigits:2})}</div></div>${overdueTotal>0?`<div><div style="font-size:10px;color:rgba(255,255,255,0.6);text-transform:uppercase;letter-spacing:.4px;">Overdue</div><div class="fw-bold fs-16" style="color:#fca5a5;">₹${overdueTotal.toLocaleString('en-IN',{minimumFractionDigits:2})}</div></div>`:''}</div></div><button type="button" onclick="hideSaleCreditPanel()" style="font-size:11px;background:rgba(255,255,255,0.12);color:#fecaca;border:0.5px solid rgba(255,255,255,0.25);border-radius:20px;padding:4px 12px;cursor:pointer;white-space:nowrap;flex-shrink:0;">✕ Dismiss</button></div></div><div style="background:#fff9f9;padding:12px 14px;flex:1;overflow-y:auto;">${rows}</div><div style="background:#fee2e2;padding:8px 14px;border-top:1px solid #fca5a5;font-size:11px;color:#991b1b;flex-shrink:0;"><i class="feather-info me-1" style="font-size:11px;"></i>${overdueCount>0?`<strong>${overdueCount} bill(s) overdue — immediate collection recommended.</strong>`:'Collect pending amounts before processing a new sale.'}</div>`;
    right.appendChild(panel);
}
function hideSaleCreditPanel(){document.getElementById('customerPanelsRight').innerHTML='';}

(function(){const _orig=buildPayload;buildPayload=function(){const base=_orig();if(currentPay==='credit'){base.credit_due_date=document.getElementById('credit_due_date')?.value||null;}return base;};})();

function onCreditSplitInput(){
    const gt=getGrandTotal();
    const cash=parseFloat(document.getElementById('credit_cash_amount').value)||0;
    const gpay=parseFloat(document.getElementById('credit_gpay_amount').value)||0;
    const card=parseFloat(document.getElementById('credit_card_amount').value)||0;
    document.getElementById('credit_upi_refs').classList.toggle('d-none',gpay<=0);
    document.getElementById('credit_card_refs').classList.toggle('d-none',card<=0);
    const collected=cash+gpay+card;
    const balance=Math.max(0,gt-collected);
    document.getElementById('credit_collected_total').textContent=fmt(collected);
    document.getElementById('credit_balance_display').textContent=fmt(balance);
    document.getElementById('credit_balance_display').style.color=balance>0?'#f87171':'#34d399';
}

function creditAutoFill(method){
    const gt=getGrandTotal();
    const cash=parseFloat(document.getElementById('credit_cash_amount').value)||0;
    const gpay=parseFloat(document.getElementById('credit_gpay_amount').value)||0;
    const card=parseFloat(document.getElementById('credit_card_amount').value)||0;
    let rem=0;
    if(method==='cash')rem=Math.max(0,gt-gpay-card);
    if(method==='gpay')rem=Math.max(0,gt-cash-card);
    if(method==='card')rem=Math.max(0,gt-cash-gpay);
    document.getElementById(`credit_${method}_amount`).value=rem.toFixed(2);
    onCreditSplitInput();
}

// ── MRP Ornament Pool Item Handling ───────────────────────────────────────────
let currentMrpItem = null;
let mrpOffcanvasInstance = null;

function openMrpWeightModal(item) {
    currentMrpItem = item;
    clearSearch();
    document.getElementById('mrpOffcanvasTitle').textContent    = item.product_name;
    document.getElementById('mrpPoolAvailOC').textContent       = (item.pool_available || 0).toFixed(3) + 'g';
    document.getElementById('mrpPoolBigDisplay').textContent    = (item.pool_available || 0).toFixed(3) + ' g';
    document.getElementById('mrpMaxHintOC').textContent         = 'Max allowed: ' + (item.pool_available || 0).toFixed(3) + 'g';
    document.getElementById('mrpPoolMetalInfo').textContent     =
        (item.pool_metal || item.metal_type || '') +
        (item.pool_purity || item.purity ? ' · ' + (item.pool_purity || item.purity) : '') +
        ' pool';
    const wtEl = document.getElementById('mrpWeightOC');
    wtEl.value = '';
    wtEl.max   = item.pool_available || 0;
    document.getElementById('mrpPreviewOC').classList.add('d-none');
    document.getElementById('mrpWeightWarning').classList.add('d-none');
    document.getElementById('mrpAddBtn').disabled = false;
    mrpOffcanvasInstance = new bootstrap.Offcanvas(
        document.getElementById('mrpWeightOffcanvas'),
        { backdrop: false, scroll: true }
    );
    mrpOffcanvasInstance.show();
    document.getElementById('mrpWeightOffcanvas').addEventListener(
        'shown.bs.offcanvas',
        () => document.getElementById('mrpWeightOC').focus(),
        { once: true }
    );
}

function onMrpWeightInput(input) {
    const val      = parseFloat(input.value) || 0;
    const maxAvail = parseFloat(currentMrpItem?.pool_available || 0);
    const warnEl   = document.getElementById('mrpWeightWarning');
    const addBtn   = document.getElementById('mrpAddBtn');
    if (val > maxAvail && maxAvail > 0) {
        input.value = maxAvail.toFixed(3);
        warnEl.textContent = '⚠ Maximum pool weight is ' + maxAvail.toFixed(3) + 'g — value has been capped.';
        warnEl.classList.remove('d-none');
        addBtn.disabled = false;
    } else if (val <= 0 && input.value !== '') {
        warnEl.textContent = '⚠ Weight must be greater than 0.';
        warnEl.classList.remove('d-none');
        addBtn.disabled = true;
    } else {
        warnEl.classList.add('d-none');
        addBtn.disabled = false;
    }
    calcMrpPreviewOC();
}

function calcMrpPreviewOC() {
    if (!currentMrpItem) return;
    const wt = parseFloat(document.getElementById('mrpWeightOC').value) || 0;
    if (wt <= 0) { document.getElementById('mrpPreviewOC').classList.add('d-none'); return; }
    const dr     = getDailyRate(currentMrpItem.metal_type, currentMrpItem.purity);
    const wPct   = parseFloat(currentMrpItem.wastage_percent) || 0;
    const wWt    = parseFloat((wt * wPct / 100).toFixed(3));
    const wVal   = dr > 0 ? dr * wWt : 0;
    const mCost  = dr > 0 ? dr * wt  : 0;
    const mcType = currentMrpItem.making_charge_type || 'per_gram';
    const mcRate = parseFloat(currentMrpItem.making_charge_rate) || 0;
    const mcAmt  = mcType === 'per_gram' ? wt * mcRate : mcRate;
    const total  = mCost + wVal + mcAmt;
    document.getElementById('mrpMetalValOC').textContent   = fmt(mCost);
    document.getElementById('mrpWastageValOC').textContent = fmt(wVal);
    document.getElementById('mrpMakingValOC').textContent  = fmt(mcAmt);
    document.getElementById('mrpTotalValOC').textContent   = fmt(total);
    document.getElementById('mrpPreviewOC').classList.remove('d-none');
}

function closeMrpOffcanvas() {
    mrpOffcanvasInstance?.hide();
    currentMrpItem = null;
}

function confirmMrpAdd() {
    if (!currentMrpItem) return;
    const wt = parseFloat(document.getElementById('mrpWeightOC').value) || 0;
    if (wt <= 0) { showToast('Enter a valid weight!', 'error'); return; }
    if (wt > (currentMrpItem.pool_available || 0) + 0.0005) {
        showToast('Only ' + currentMrpItem.pool_available.toFixed(3) + 'g available in pool!', 'error'); return;
    }
    const dr    = getDailyRate(currentMrpItem.metal_type, currentMrpItem.purity);
    const wPct  = parseFloat(currentMrpItem.wastage_percent) || 0;
    const wWt   = parseFloat((wt * wPct / 100).toFixed(3));
    const wVal  = dr > 0 ? parseFloat((dr * wWt).toFixed(2)) : 0;
    const mCost = dr > 0 ? parseFloat((dr * wt).toFixed(2))  : 0;
    const mcType= currentMrpItem.making_charge_type || 'per_gram';
    const mcRate= parseFloat(currentMrpItem.making_charge_rate) || 0;
    const mcAmt = parseFloat((mcType === 'per_gram' ? wt * mcRate : mcRate).toFixed(2));
    const syntheticItem = {
        id: null, stock_item_ids: [], db_tag_nos: [],
        tag_no:             'MRP-' + currentMrpItem.product_master_id,
        ornament_type:      'mrp',
        product_master_id:  currentMrpItem.product_master_id,
        product_name:       currentMrpItem.product_name,
        product_type:       currentMrpItem.product_type,
        metal_type:         currentMrpItem.metal_type,
        purity:             currentMrpItem.purity,
        hsn_code:           currentMrpItem.hsn_code || '71131910',
        huid_number:        '',
        pieces:             1,
        gross_weight:       wt, net_weight: wt,
        wastage_percent:    wPct, wastage_weight: wWt,
        making_charge_type: mcType, making_charge_rate: mcRate, making_charge_amt: mcAmt,
        pool_id:            currentMrpItem.pool_id,
        pool_available:     currentMrpItem.pool_available,
    };
    closeMrpOffcanvas();
    addToCart(syntheticItem);
}


// Prevent scroll on specific amount input fields
const scrollProtectedIds = [
    'paid_amount', 'paid_amount_card', 'paid_amount_gpay',
    'final_bill_amount', 'cash_amount', 'card_amount', 'gpay_amount',
    'credit_cash_amount', 'credit_gpay_amount', 'credit_card_amount',
    'advanceApplyInput', 'schemeApplyInput', 'header_disc_amt', 'header_disc_pct'
];

scrollProtectedIds.forEach(id => {
    const el = document.getElementById(id);
    if (el) {
        el.addEventListener('wheel', function(e) {
            e.preventDefault();
            this.blur();
        }, { passive: false });
    }
});
</script>
@endpush