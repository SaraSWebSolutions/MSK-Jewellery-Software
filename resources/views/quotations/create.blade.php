{{-- resources/views/quotations/create.blade.php --}}
@extends('layouts.app')
@section('title', 'New Quotation')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">New Quotation</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('quotations.index') }}">Quotations</a></li>
            <li class="breadcrumb-item">New</li>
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
            <a href="{{ route('quotations.index') }}" class="btn btn-light-brand">
                <i class="feather-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

<div class="main-content">
<form id="quotForm" novalidate>
@csrf

{{-- ══ SECTION 1 — Customer & Quotation Details ══ --}}
<div class="card stretch stretch-full mb-4">
    <div class="card-header py-3">
        <h6 class="fw-bold mb-0"><i class="feather-user me-2 text-primary"></i>Customer & Quotation Details</h6>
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
        <button type="button" class="btn btn-primary" id="btnAddCustomer"
                onclick="openNewCustomerCanvas()"
                title="Add New Customer"
                style="border-radius:0 0.375rem 0.375rem 0;padding:0 12px">
            <i class="feather-user-plus"></i>
        </button>
    </div>
</div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label fw-semibold fs-12">Quotation Date <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-calendar"></i></div>
                    <input type="date" id="quotation_date" class="form-control" value="{{ date('Y-m-d') }}">
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label fw-semibold fs-12">Valid Until</label>
                <div class="input-group">
                    <div class="input-group-text"><i class="feather-clock"></i></div>
                    <input type="date" id="valid_until" class="form-control" value="{{ date('Y-m-d', strtotime('+30 days')) }}">
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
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
            <div class="col-lg-1 col-md-6">
                <label class="form-label fw-semibold fs-12">Status</label>
                <select id="quot_status" class="form-control">
                    <option value="draft">Draft</option>
                    <option value="sent">Sent</option>
                </select>
            </div>
            <div class="col-lg-1 col-md-6">
                <label class="form-label fw-semibold fs-12">Notes</label>
                <input type="text" id="notes" class="form-control" placeholder="Any notes...">
            </div>
        </div>
    </div>
</div>

{{-- ══ SECTION 2 — Cart ══ --}}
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
                       <th style="min-width:130px">Wastage<div style="font-size:9px;color:#94a3b8;font-weight:400">% · grams · value ✏️ editable</div></th>
                        <th style="min-width:120px">Rate<div style="font-size:9px;color:#94a3b8;font-weight:400">metal value</div></th>
                        <th style="min-width:120px">Price (₹)</th>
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
                        <td colspan="14" class="text-center py-5 text-muted">
                            <i class="feather-file-text d-block mb-2" style="font-size:36px;opacity:.2"></i>
                            <span class="fs-14">Scan or search items above to add to quotation</span>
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
    <button type="button" id="ojToggleBtn" class="btn btn-outline-warning fw-semibold px-4"
            onclick="toggleOldJewellery()" style="border-radius:20px;border-width:2px">
        <i class="feather-refresh-cw me-2"></i>Enable Old Jewellery Exchange
    </button>
    <span class="fs-12 text-muted" id="ojToggleHint">
        Customer exchanging old gold/silver? Enable to add &amp; deduct from quotation.
    </span>
</div>

{{-- Old Jewellery Panel --}}
<div id="oldJewelleryPanel" class="card stretch stretch-full mb-4 d-none" style="border:2px solid #d97706;">
    <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
         style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-bottom:2px solid #fde68a;">
        <h6 class="fw-bold mb-0" style="color:#92400e">
            <i class="feather-refresh-cw me-2 text-warning"></i>Old Jewellery Exchange
            <span class="badge ms-2 px-2 py-1"
                  style="background:#fde68a;color:#78350f;font-size:11px" id="ojItemBadge">0 items</span>
        </h6>
        <div class="d-flex align-items-center gap-2">
            <span class="fs-12 fw-semibold" style="color:#92400e">
                Exchange Value: <span id="ojTotalValueBadge" class="text-success fw-bold">₹0.00</span>
            </span>
            <button type="button" class="btn btn-sm btn-outline-danger"
                    onclick="addOldJewelleryRow()"><i class="feather-plus me-1"></i>Add Item</button>
            <button type="button" class="btn btn-sm btn-outline-secondary"
                    onclick="toggleOldJewellery()"><i class="feather-x me-1"></i>Disable</button>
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
                        <th style="min-width:100px">Gross Wt (g)
                            <div style="font-size:9px;font-weight:400;color:#a16207">customer provided</div>
                        </th>
                        <th style="min-width:100px">Dust / Stone Wt (g)
                            <div style="font-size:9px;font-weight:400;color:#a16207">deductions</div>
                        </th>
                        <th style="min-width:100px">Net Wt (g)
                            <div style="font-size:9px;font-weight:400;color:#a16207">auto-calc</div>
                        </th>
                        <th style="min-width:120px">Exchange Rate (₹/g)
                            <div style="font-size:9px;font-weight:400;color:#a16207">from daily rate</div>
                        </th>
                        <th style="min-width:120px">Exchange Value (₹)
                            <div style="font-size:9px;font-weight:400;color:#a16207">net wt × rate</div>
                        </th>
                        <th style="width:36px"></th>
                    </tr>
                </thead>
                <tbody id="ojRows">
                    <tr id="ojEmptyRow">
                        <td colspan="9" class="text-center py-4"
                            style="color:#a16207;background:#fffde7">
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
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="card-footer py-3"
         style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border-top:1px solid #fde68a;">
        <div class="row g-3 align-items-center">
            <div class="col-auto">
                <div class="rounded px-4 py-2 text-center"
                     style="background:#fde68a;border:1px solid #f59e0b;min-width:160px">
                    <div class="fs-11 fw-semibold mb-1" style="color:#78350f">Total Exchange Value</div>
                    <div class="fw-bold fs-20" style="color:#92400e" id="oj_exchange_total">₹0.00</div>
                </div>
            </div>
            <div class="col-auto"><i class="feather-minus-circle fs-24 text-danger opacity-60"></i></div>
            <div class="col-auto">
                <div class="rounded px-3 py-2 text-center"
                     style="background:white;border:1px solid #d1d5db;min-width:140px">
                    <div class="fs-11 fw-semibold mb-1 text-muted">Cart Quoted Total</div>
                    <div class="fw-bold fs-20 text-primary" id="oj_cart_total_ref">₹0.00</div>
                </div>
            </div>
            <div class="col-auto"><span class="fs-24 text-muted opacity-60">=</span></div>
            <div class="col-auto">
                <div class="rounded px-4 py-2 text-center"
                     style="background:white;border:2px solid #10b981;min-width:160px">
                    <div class="fs-11 fw-semibold mb-1 text-muted">Balance Quoted</div>
                    <div class="fw-bold fs-22" id="oj_balance_payable" style="color:#059669">₹0.00</div>
                </div>
            </div>
            <div class="col">
                <div class="fs-12 text-muted">
                    <i class="feather-info me-1 text-warning"></i>
                    Old jewellery exchange value <strong>deducted from quoted total</strong>.
                    Customer pays only the balance when converting to sale.
                </div>
            </div>
        </div>
    </div>
</div>
{{-- ════ QUOTATION SPLIT PANEL (Quoted Total > ₹2,00,000) ════ --}}
<div id="quotSplitWarning" class="d-none mb-4"
     style="border:2px solid #7c3aed;border-radius:12px;overflow:hidden">
    <div style="background:#7c3aed;padding:10px 16px;display:flex;align-items:center;
                justify-content:space-between;flex-wrap:wrap;gap:8px">
        <div class="d-flex align-items-center gap-2">
            <i class="feather-alert-triangle text-white"></i>
            <span class="fw-bold text-white fs-14">
                Quoted Total Exceeds ₹2,00,000 — Split Quotation Available
            </span>
        </div>
        <button type="button" class="btn btn-sm btn-light fw-semibold"
                onclick="openQuotSplitUI()">
            <i class="feather-scissors me-1"></i>Split Quotation
        </button>
    </div>
    <div style="background:#f5f3ff;padding:10px 16px;font-size:12px;color:#4c1d95">
        <i class="feather-info me-1"></i>
        Split this quotation into multiple sub-quotations with different weights per tag.
        Each sub-quotation gets its own quotation number (e.g. QT-001-A, QT-001-B).
        <strong>Each tag will be renamed with a suffix (TAG-A, TAG-B) on save.</strong>
    </div>
</div>

{{-- ══ SECTION 3 — Summary & Actions ══ --}}
<div class="card mb-4" style="background:linear-gradient(135deg,#1a3558 0%,#25527e 100%);border:none;">
    <div class="card-header py-3 d-flex align-items-center justify-content-between"
         style="background:rgba(0,0,0,0.15);border-bottom:1px solid rgba(255,255,255,0.1);">
        <h6 class="fw-bold mb-0 text-white"><i class="feather-file-text me-2 text-warning"></i>Quotation Summary</h6>
        <button type="button" class="btn btn-sm btn-outline-light py-1 px-3" onclick="clearCart()">
            <i class="feather-trash-2 me-1" style="font-size:11px"></i>Clear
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
                    <div class="calc-row"><span class="fs-13 opacity-80">Metal Value</span><span class="fw-semibold fs-14" id="sum_metal_value">₹0.00</span></div>
                    <div class="calc-row"><span class="fs-13 opacity-80">Wastage Value</span><span class="fw-semibold fs-14 text-warning" id="sum_wastage_value_row">₹0.00</span></div>
                    <div class="calc-row"><span class="fs-13 opacity-80">Making Charges</span><span class="fw-semibold fs-14" id="sum_making">₹0.00</span></div>
                    <div class="calc-row"><span class="fs-13 opacity-80">Item Discounts</span><span class="fw-semibold fs-14 text-warning" id="sum_item_disc">- ₹0.00</span></div>
                    <div class="calc-row"><span class="fs-13 opacity-80">Bill Discount</span><span class="fw-semibold fs-14 text-warning" id="sum_header_disc">- ₹0.00</span></div>
                    {{-- OJ deduction row --}}
<div class="calc-row" id="oj_breakdown_row" style="display:none">
    <span class="fs-13 opacity-80">♻ Old Jewellery
        <span class="fs-10 opacity-50">(exchange deduction)</span>
    </span>
    <span class="fw-semibold fs-14" style="color:#fbbf24" id="sum_oj_deduction">- ₹0.00</span>
</div>
                    <div class="calc-row"><span class="fs-13 opacity-80">Taxable Amount</span><span class="fw-semibold fs-14" id="sum_taxable">₹0.00</span></div>
                    <div class="calc-row"><span class="fs-12 opacity-60">CGST (1.5%)</span><span class="fs-13" id="sum_cgst">₹0.00</span></div>
                    <div class="calc-row" style="border:none"><span class="fs-12 opacity-60">SGST (1.5%)</span><span class="fs-13" id="sum_sgst">₹0.00</span></div>
                </div>
            </div>

            {{-- Col C: Bill Discount + Grand Total --}}
            <div class="col-lg-2 col-md-6">
                <div class="rounded p-3 h-100 d-flex flex-column" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12)">
                    <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3">Bill Discount</p>
                    <div class="mb-2">
                        <label class="fs-12 opacity-70 mb-1">By Percentage</label>
                        <div class="input-group">
                            <input type="number" id="header_disc_pct" class="form-control border-0 text-white fw-semibold"
                                   style="background:rgba(255,255,255,0.15)" placeholder="0.00" step="0.01" min="0" max="100"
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
                    <div class="mt-auto rounded p-3 text-center"
                         style="background:rgba(16,185,129,0.2);border:2px solid rgba(16,185,129,0.5)">
                        <div class="fs-11 opacity-70 text-uppercase fw-semibold mb-1">Quoted Total</div>
                        <div class="fw-bold text-success" style="font-size:28px;line-height:1.1" id="sum_total">₹0.00</div>
                    </div>
                </div>
            </div>

            {{-- Col D: Submit Actions --}}
            <div class="col-lg-5 col-md-6">
                <div class="rounded p-3 h-100 d-flex flex-column" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12)">
                    <p class="fs-11 text-uppercase fw-semibold opacity-60 mb-3">
                        <i class="feather-send me-1"></i>Save Quotation
                    </p>
                    <div class="flex-grow-1 d-flex flex-column justify-content-end gap-3">
                        <div class="rounded p-3" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1)">
                            <div class="fs-12 opacity-70 mb-2">📋 Quotation Summary</div>
                            <div class="d-flex justify-content-between fs-13 mb-1">
                                <span class="opacity-70">Items</span>
                                <span class="fw-bold" id="act_items">0</span>
                            </div>
                            <div class="d-flex justify-content-between fs-13 mb-1">
                                <span class="opacity-70">Gross Weight</span>
                                <span class="fw-bold" id="act_weight">0.000 g</span>
                            </div>
                            <div class="d-flex justify-content-between fs-13">
                                <span class="opacity-70">Quoted Total</span>
                                <span class="fw-bold text-success fs-16" id="act_total">₹0.00</span>
                            </div>
                        </div>

                        {{-- <button type="submit" name="save_as" value="draft"
                                class="btn btn-outline-light fw-bold"
                                id="submitDraftBtn" style="height:48px;font-size:15px"
                                onclick="document.getElementById('quot_status').value='draft'">
                            <span class="spinner-border spinner-border-sm me-2 d-none" id="draftSpinner"></span>
                            <i class="feather-save me-2"></i>Save
                        </button> --}}

                        <button type="submit" name="save_as" value="sent"
                                class="btn btn-primary fw-bold"
                                id="submitBtn" style="height:52px;font-size:17px;letter-spacing:.4px"
                                onclick="document.getElementById('quot_status').value='sent'">
                            <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                            <i class="feather-send me-2" id="btnIcon"></i>
                            <span id="btnText">Save Quotation</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

</form>
</div>


{{-- ══ New Customer Offcanvas ══ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="newCustomerCanvas" style="width:380px"
     data-bs-backdrop="false">
    <div class="offcanvas-header border-bottom py-3"
         style="background:linear-gradient(135deg,#1a3558,#25527e)">
        <h6 class="offcanvas-title text-white fw-bold mb-0">
            <i class="feather-user-plus me-2 text-warning"></i>Add New Customer
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-4">

        <div id="customerFormAlert" class="d-none mb-3"></div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Full Name <span class="text-danger">*</span></label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-user"></i></div>
                <input type="text" id="nc_name" class="form-control" placeholder="Customer full name">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Mobile Number <span class="text-danger">*</span></label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-phone"></i></div>
                <input type="tel" id="nc_phone" class="form-control" placeholder="10-digit mobile">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">WhatsApp Number</label>
            <div class="input-group">
                <div class="input-group-text" style="background:#25d366;border-color:#25d366">
                    <i class="feather-message-circle text-white"></i>
                </div>
                <input type="tel" id="nc_whatsapp" class="form-control" placeholder="Same as mobile?">
                <button type="button" class="btn btn-outline-secondary fs-11 px-2"
                        onclick="document.getElementById('nc_whatsapp').value=document.getElementById('nc_phone').value">
                    Copy
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold fs-12">Email</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-mail"></i></div>
                <input type="email" id="nc_email" class="form-control" placeholder="email@example.com">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold fs-12">City</label>
            <div class="input-group">
                <div class="input-group-text"><i class="feather-map-pin"></i></div>
                <input type="text" id="nc_city" class="form-control" placeholder="City">
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="button" class="btn btn-primary fw-bold" id="saveCustomerBtn"
                    onclick="saveNewCustomer()" style="height:46px">
                <span class="spinner-border spinner-border-sm me-2 d-none" id="customerSaveSpinner"></span>
                <i class="feather-save me-2" id="customerSaveIcon"></i>
                <span id="customerSaveTxt">Save Customer</span>
            </button>
            <button type="button" class="btn btn-light" data-bs-dismiss="offcanvas">Cancel</button>
        </div>

    </div>
</div>



{{-- ════ QUOTATION SPLIT OFFCANVAS ════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="quotSplitOffcanvas"
     data-bs-backdrop="false" data-bs-scroll="true" style="width:min(720px,100vw)">

    <div class="offcanvas-header py-3 border-0"
         style="background:linear-gradient(135deg,#4c1d95,#7c3aed)">
        <div>
            <h6 class="fw-bold text-white mb-0">
                <i class="feather-scissors me-2"></i>Split Quotation
            </h6>
            <div class="fs-11 text-white opacity-70 mt-1">
                Enter weight per item per sub-quotation · weights must total original · each gets its own tag suffix
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto"
                onclick="closeQuotSplitModal()"></button>
    </div>

    <div class="px-3 py-2 border-bottom d-flex align-items-center flex-wrap gap-2"
         style="background:#f5f3ff;">
        <span class="fs-13 fw-semibold">
            Total: <span id="quotSplitTotalDisplay" class="fw-bold" style="color:#7c3aed;">₹0.00</span>
        </span>
        <span class="text-muted">|</span>
        <span class="fs-12 text-muted">Sub-quotations: <span id="quotSplitCount" class="fw-bold">2</span></span>
        <button type="button" class="btn btn-sm btn-outline-secondary"
                onclick="addQuotSplitBill()"
                style="border-color:#7c3aed;color:#7c3aed;">
            <i class="feather-plus me-1"></i>Add Sub-Quotation
        </button>
        <div id="quotSplitValidStatus" class="ms-auto fs-12"></div>
    </div>

    <div class="offcanvas-body p-3" style="overflow-y:auto;">
        <div id="quotSplitContainer" class="d-flex flex-column gap-3"></div>
    </div>

    <div class="border-top px-3 py-3 d-flex gap-2 align-items-center"
         style="background:#fff;">
        <button type="button" class="btn btn-light fw-semibold"
                onclick="closeQuotSplitModal()">
            <i class="feather-x me-1"></i>Cancel
        </button>
        <button type="button" class="btn fw-bold flex-grow-1"
                id="confirmQuotSplitBtn" onclick="confirmQuotSplit()"
                style="height:46px;font-size:15px;background:#7c3aed;color:#fff;border:none;"
                disabled>
            <i class="feather-check-circle me-2"></i>Save Split Quotations
        </button>
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.2);transform:translateX(130%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.search-dropdown{position:absolute;top:calc(100% + 5px);left:0;right:0;z-index:1060;background:#fff;border-radius:10px;box-shadow:0 16px 48px rgba(0,0,0,.18);max-height:380px;overflow-y:auto;border:1px solid #e2e8f0}
.search-item{padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;transition:background .12s}
.search-item:hover,.search-item.active-search{background:#eff6ff}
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

/* ── Select2 overrides ─────────────────────────────────── */
.select2-container--default .select2-selection--single{height:38px;border:1px solid #dee2e6;border-radius:0.375rem;display:flex;align-items:center;padding:0 8px}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:normal;padding:0;color:#212529;font-size:14px}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;top:0}
.select2-container--default .select2-selection--single .select2-selection__placeholder{color:#6c757d}
.select2-dropdown{border:1px solid #dee2e6;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.12);overflow:hidden}
.select2-container--default .select2-results__option--highlighted{background:#eff6ff;color:#1d4ed8}
.select2-container--default .select2-results__option[aria-selected=true]{background:#f0fdf4;color:#15803d}
.select2-search--dropdown .select2-search__field{border-radius:6px;border:1px solid #dee2e6;padding:6px 10px;font-size:13px}
.select2-container{width:100%!important}

/* ── Old Jewellery ─────────────────────────────────────── */
.oj-input{font-size:12px!important;padding:5px 7px!important;border:1px solid #fcd34d!important;background:#fffde7!important}
.oj-input:focus{border-color:#f59e0b!important;box-shadow:0 0 0 2px rgba(245,158,11,.2)!important;background:#fff!important}
.oj-select{font-size:12px!important;padding:5px 7px!important;border:1px solid #fcd34d!important;background:#fffde7!important}
.oj-select:focus{border-color:#f59e0b!important;box-shadow:0 0 0 2px rgba(245,158,11,.2)!important}
.oj-net-wt{background:#f0fdf4!important;border:1px solid #86efac!important;color:#15803d!important;font-weight:700!important;font-size:12px!important;padding:5px 7px!important}
.oj-value-cell{background:#f0fdf4!important;font-weight:800;color:#059669;font-size:13px}
.oj-row-num{width:26px;height:26px;background:#fde68a;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#92400e;margin:auto}
.oj-rate-chip{display:inline-block;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:700}
#ojToggleBtn.oj-active{background:#fef3c7!important;border-color:#f59e0b!important;color:#92400e!important}


/* ── Quotation Split ─────────────────────────────────── */
.split-assign-btn {
    padding: 2px 8px;
    font-size: 10px;
    font-weight: 600;
    border-radius: 12px;
    cursor: pointer;
    border: 1px solid;
    background: transparent;
    white-space: nowrap;
    transition: all .15s ease;
}
.split-assign-btn:hover {
    opacity: .8;
}

/* ── Split bill card states ──────────────────────────── */
.split-bill-card {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    transition: border-color .2s;
    background: #fff;
}
.split-bill-card.valid-bill  { border-color: #10b981; }
.split-bill-card.over-limit  { border-color: #ef4444; }

/* ── Quotation split item pool ───────────────────────── */
.qs-item-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    margin-bottom: 6px;
    transition: background .12s, border-color .12s;
}
.qs-item-row:hover {
    background: #f5f3ff;
    border-color: #c4b5fd;
}
</style>
@endpush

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

function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast show '+(t==='success'?'toast-success':'toast-error');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4500);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}
function fmt(n){return '₹'+parseFloat(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
function fmtInt(n){return '₹'+Math.round(n||0).toLocaleString('en-IN');}

function getDailyRate(metalType,purity){
    if(!metalType)return 0;
    let r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metalType.toLowerCase()&&x.purity&&purity&&x.purity.toLowerCase()===purity.toLowerCase());
    if(!r)r=DAILY_RATES.find(x=>x.metal.toLowerCase()===metalType.toLowerCase());
    return r?r.rate:0;
}

// Search
function debounceSearch(val){clearTimeout(searchTimer);activeIdx=-1;if(!val.trim()){hideDropdown();return;}searchTimer=setTimeout(()=>fetchStock(val),240);}
function fetchStock(q) {
    fetch(`{{ route('quotations.searchStock') }}?q=${encodeURIComponent(q)}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(items => {
        if (items.length === 1 && items[0].tag_no.toLowerCase() === q.trim().toLowerCase()) {
            addToCart(items[0]);
            clearSearch();
            return;
        }
        renderDropdown(items);
    })
    .catch(() => {});
}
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
                <div class="fw-semibold fs-13 text-truncate">${item.product_name}${item.pieces>1?` <span class="badge bg-soft-primary text-primary ms-1" style="font-size:10px">${item.pieces} pcs</span>`:''}</div>
                <div class="fs-11 text-muted d-flex flex-wrap gap-1 mt-1">
                    <span>${item.metal_type??''} ${item.purity?'· '+item.purity:''}</span>
                      ${item.sub_type_name?`<span style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;border-radius:4px;padding:1px 6px;font-size:10px;font-weight:600;">${item.sub_type_name}</span>`:''}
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
function handleSearchKey(e) {
    // Always block Enter from submitting the form
    if (e.key === 'Enter') {
        e.preventDefault();
    }

    const dd  = document.getElementById('searchDropdown');
    const its = dd.querySelectorAll('.search-item[data-i]');
    if (!its.length) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeIdx = Math.min(activeIdx + 1, its.length - 1);
        its.forEach((el, i) => el.classList.toggle('active-search', i === activeIdx));
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeIdx = Math.max(activeIdx - 1, 0);
        its.forEach((el, i) => el.classList.toggle('active-search', i === activeIdx));
    } else if (e.key === 'Enter' && activeIdx >= 0) {
        its[activeIdx]?.click();
    } else if (e.key === 'Escape') {
        hideDropdown();
    }
}
document.addEventListener('click',e=>{if(!e.target.closest('#tagSearch')&&!e.target.closest('#searchDropdown'))hideDropdown();});

function addToCart(item){
    const ids=item.stock_item_ids||[item.id];
    const dup=cartItems.find(c=>(c.stock_item_ids||[c.stock_item_id]).some(id=>ids.includes(id)));
    if(dup){showToast('Tag '+item.tag_no+' already added!','error');clearSearch();return;}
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
        _idx:cartRowIdx,stock_item_id:item.id,stock_item_ids:item.stock_item_ids||[item.id],
        db_tag_nos:item.db_tag_nos||[item.tag_no],product_master_id: item.product_master_id ?? null, tag_no:item.tag_no,
        product_name:item.product_name,product_type:item.product_type??'',sub_type_name:item.sub_type_name??'',
        metal_type:item.metal_type??'',purity:item.purity??'',
        hsn_code:item.hsn_code??'',huid_number:item.huid_number??'',pieces,
        gross_weight:grossWt,net_weight:netWt,wastage_percent:wPct,
        wastage_weight:wWt,wastage_value:wVal,daily_rate:dr,daily_rate_used:dr,
        metal_cost:metalCost,making_charge_type:mcType,making_charge_rate:mcRate,
        unit_price:unitPrice,making_charge:parseFloat(mcAmt.toFixed(2)),
        discount:0,cgst_rate:1.5,sgst_rate:1.5,
    };
    cartItems.push(row);appendCartRow(row);recalcAll();clearSearch();updateBadge();
    showToast(item.tag_no+(pieces>1?' ('+pieces+' pcs)':'')+' added ✓','success');
}

function appendCartRow(row){
    const idx=row._idx;
    document.getElementById('emptyCartRow')?.remove();
   const wCell = `
    <div class="d-flex align-items-center gap-1 mb-1">
        <input type="number" class="form-control form-control-sm" id="wast_pct_${idx}"
               value="${row.wastage_percent}" step="0.01" min="0" max="100"
               style="width:58px;font-size:11px;padding:3px 5px;border-color:#fcd34d;background:#fffde7;"
               oninput="updateWastage(${idx},'pct',this.value)"
               title="Edit wastage %">
        <span style="font-size:10px;color:#92400e;font-weight:700;">%</span>
    </div>
    <div class="fs-11 text-muted" id="wast_wt_${idx}">${row.wastage_weight.toFixed(3)}g</div>
    <div class="d-flex align-items-center gap-1 mt-1">
        <span style="font-size:10px;color:#d97706;">₹</span>
        <input type="number" class="form-control form-control-sm" id="wast_val_${idx}"
               value="${row.wastage_value.toFixed(2)}" step="1" min="0"
               style="width:72px;font-size:11px;padding:3px 5px;border-color:#fcd34d;background:#fffde7;"
               oninput="updateWastage(${idx},'val',this.value)"
               title="Edit wastage value directly">
    </div>
    ${row.daily_rate>0?`<div class="fs-10 text-muted mt-1">@ ₹${Math.round(row.daily_rate).toLocaleString('en-IN')}/g</div>`:''}
`;
    const rateHtml=row.daily_rate>0
        ?`<span class="rate-chip">₹${Math.round(row.daily_rate).toLocaleString('en-IN')}/g</span><div class="fs-11 text-muted mt-1">Metal:<strong class="text-primary">₹${Math.round(row.metal_cost).toLocaleString('en-IN')}</strong></div>${row.wastage_value>0?`<div class="fs-10" style="color:#d97706">+Wastage:₹${Math.round(row.wastage_value).toLocaleString('en-IN')}</div>`:''}`
        :`<span class="text-muted fs-11">No rate</span>`;
    const mkBadge=row.making_charge_rate>0?`<div class="mt-1"><span class="making-chip">${row.making_charge_type==='per_gram'?`₹${row.making_charge_rate}/g`:`₹${row.making_charge_rate}/pc`}</span></div>`:'';
    const pcBadge=row.pieces>1?`<div class="mt-1"><span class="badge bg-soft-primary text-primary" style="font-size:10px">📦 ${row.pieces} pcs</span></div>`:'';
    const tr=document.createElement('tr');
    tr.id=`cart_row_${idx}`;tr.dataset.idx=idx;
    tr.innerHTML=`
        <td><div class="row-num-badge">${cartItems.length}</div></td>
        <td><span class="tag-badge">${row.tag_no}</span>${pcBadge}${row.huid_number?`<div class="fs-10 text-muted mt-1">${row.huid_number}</div>`:''}</td>
       <td><div class="fw-semibold fs-12">${row.product_name}</div>${row.sub_type_name?`<span class="badge mt-1" style="background:#fdf4ff;color:#7c3aed;border:1px solid #e9d5ff;font-size:9px;">${row.sub_type_name}</span>`:''}<div class="fs-10 text-muted">${row.hsn_code?`HSN:${row.hsn_code}`:''}</div></td>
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
function updateWastage(idx, source, val) {
    const item = cartItems.find(c => c._idx === idx);
    if (!item) return;

    const rate = item.daily_rate || 0;
    const netWt = item.net_weight || item.gross_weight || 0;

    if (source === 'pct') {
        // User edited % → recalculate weight and value
        const newPct = parseFloat(val) || 0;
        const newWt  = parseFloat((netWt * newPct / 100).toFixed(3));
        const newVal = rate > 0 ? parseFloat((rate * newWt).toFixed(2)) : 0;

        item.wastage_percent = newPct;
        item.wastage_weight  = newWt;
        item.wastage_value   = newVal;

        const wtEl  = document.getElementById(`wast_wt_${idx}`);
        const valEl = document.getElementById(`wast_val_${idx}`);
        if (wtEl)  wtEl.textContent = newWt.toFixed(3) + 'g';
        if (valEl) valEl.value = newVal.toFixed(2);

    } else {
        // User edited value directly → back-calculate % and weight
        const newVal = parseFloat(val) || 0;
        const newWt  = rate > 0 ? parseFloat((newVal / rate).toFixed(3)) : 0;
        const newPct = netWt > 0 ? parseFloat(((newWt / netWt) * 100).toFixed(2)) : 0;

        item.wastage_value   = newVal;
        item.wastage_weight  = newWt;
        item.wastage_percent = newPct;

        const wtEl  = document.getElementById(`wast_wt_${idx}`);
        const pctEl = document.getElementById(`wast_pct_${idx}`);
        if (wtEl)  wtEl.textContent = newWt.toFixed(3) + 'g';
        if (pctEl) pctEl.value = newPct.toFixed(2);
    }

    // unit_price = metal cost (stays fixed) + wastage value (adjusted)
    item.unit_price = parseFloat((item.metal_cost + item.wastage_value).toFixed(2));

    // Update price input in cart row
    const priceEl = document.getElementById(`price_${idx}`);
    if (priceEl) priceEl.value = item.unit_price.toFixed(2);

    calcLineTotal(idx);
    recalcAll();
}

function calcLineTotal(idx) {
    const item = cartItems.find(c => c._idx === idx);
    if (!item) return;
 
    const base      = (item.unit_price||0) + (item.making_charge||0);
    const afterDisc = Math.round(Math.max(0, base - (item.discount||0)));
    const cgst      = Math.round(afterDisc * (item.cgst_rate||0) / 100);
    const sgst      = Math.round(afterDisc * (item.sgst_rate||0) / 100);
    const lineTotal = afterDisc + cgst + sgst;
 
    const el = document.getElementById(`line_total_${idx}`);
    if (el) el.value = '₹' + lineTotal.toLocaleString('en-IN');
}
function removeFromCart(idx){
    cartItems=cartItems.filter(c=>c._idx!==idx);
    document.getElementById(`cart_row_${idx}`)?.remove();
    if(!cartItems.length)document.getElementById('cartRows').innerHTML=`<tr id="emptyCartRow"><td colspan="14" class="text-center py-5 text-muted"><i class="feather-file-text d-block mb-2" style="font-size:36px;opacity:.2"></i><span class="fs-14">Scan or search items above to add to quotation</span></td></tr>`;
    renumberRows();recalcAll();updateBadge();
}
function clearCart(){
    if(cartItems.length&&!confirm('Clear all items?'))return;
    cartItems=[];cartRowIdx=0;headerDiscAmt=0;
    document.getElementById('cartRows').innerHTML=`<tr id="emptyCartRow"><td colspan="14" class="text-center py-5 text-muted"><i class="feather-file-text d-block mb-2" style="font-size:36px;opacity:.2"></i><span class="fs-14">Scan or search items above to add to quotation</span></td></tr>`;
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

function recalcAll(){
    let tGW=0, tNW=0, tWW=0, tWV=0, sMV=0, sP=0, sMk=0, sD=0, sCg=0, sSg=0;
 
    cartItems.forEach(item => {
        tGW += item.gross_weight  || 0;
        tNW += item.net_weight    || 0;
        tWW += item.wastage_weight|| 0;
        tWV += item.wastage_value || 0;
        sMV += (item.daily_rate||0) * (item.net_weight||0);
        sP  += item.unit_price    || 0;
        sMk += item.making_charge || 0;
        sD  += item.discount      || 0;
 
        // ── Discount BEFORE GST ───────────────────────────────────────
        const base      = (item.unit_price||0) + (item.making_charge||0);
        const afterDisc = Math.round(Math.max(0, base - (item.discount||0)));
 
        sCg += Math.round(afterDisc * (item.cgst_rate||0) / 100);
        sSg += Math.round(afterDisc * (item.sgst_rate||0) / 100);
    });
 
    // ── Subtotal after item discounts ─────────────────────────────────
    const sub = cartItems.reduce((a, i) =>
        a + Math.round(Math.max(0, (i.unit_price||0) + (i.making_charge||0) - (i.discount||0))), 0);
 
    // ── Header discount applied BEFORE GST ───────────────────────────
    const taxable = Math.round(Math.max(0, sub - headerDiscAmt));
 
    // ── Recalculate GST on taxable amount (after header discount) ─────
    let fCg = 0, fSg = 0;
    cartItems.forEach(item => {
        const base      = (item.unit_price||0) + (item.making_charge||0);
        const afterDisc = Math.round(Math.max(0, base - (item.discount||0)));
        const ratio     = sub > 0 ? taxable / sub : 1;
        const taxItem   = Math.round(afterDisc * ratio);
        fCg += Math.round(taxItem * (item.cgst_rate||0) / 100);
        fSg += Math.round(taxItem * (item.sgst_rate||0) / 100);
    });
 
    // ── Grand total — whole number ────────────────────────────────────
    const gt = taxable + fCg + fSg;
 
    // ── Footer ────────────────────────────────────────────────────────
    document.getElementById('foot_weight').textContent   = tGW.toFixed(3) + ' g';
    document.getElementById('foot_price').textContent    = '₹' + Math.round(sP).toLocaleString('en-IN');
    document.getElementById('foot_making').textContent   = '₹' + Math.round(sMk).toLocaleString('en-IN');
    document.getElementById('foot_discount').textContent = sD > 0 ? '- ₹' + Math.round(sD).toLocaleString('en-IN') : '₹0';
    document.getElementById('foot_total').textContent    = '₹' + Math.round(gt).toLocaleString('en-IN');
 
    if (tWW > 0) {
        document.getElementById('foot_wastage').innerHTML =
            `<span class="wastage-chip">${tWW.toFixed(3)}g</span>` +
            (tWV > 0 ? `<div class="fs-10 text-muted mt-1">₹${Math.round(tWV).toLocaleString('en-IN')}</div>` : '');
    } else {
        document.getElementById('foot_wastage').textContent = '—';
    }
 
    // ── Summary panel ─────────────────────────────────────────────────
    document.getElementById('sum_items').textContent             = cartItems.length;
    document.getElementById('sum_weight').textContent            = tGW.toFixed(3) + ' g';
    document.getElementById('sum_net_weight').textContent        = tNW.toFixed(3) + ' g';
    document.getElementById('sum_metal_value').textContent       = '₹' + Math.round(sMV).toLocaleString('en-IN');
    document.getElementById('sum_wastage_value_row').textContent = '₹' + Math.round(tWV).toLocaleString('en-IN');
    document.getElementById('sum_making').textContent            = '₹' + Math.round(sMk).toLocaleString('en-IN');
    document.getElementById('sum_item_disc').textContent         = '- ₹' + Math.round(sD).toLocaleString('en-IN');
    document.getElementById('sum_header_disc').textContent       = '- ₹' + Math.round(headerDiscAmt).toLocaleString('en-IN');
    document.getElementById('sum_taxable').textContent           = '₹' + Math.round(taxable).toLocaleString('en-IN');
    document.getElementById('sum_cgst').textContent              = '₹' + Math.round(fCg).toLocaleString('en-IN');
    document.getElementById('sum_sgst').textContent              = '₹' + Math.round(fSg).toLocaleString('en-IN');
    document.getElementById('sum_wastage_wt').textContent        = tWW.toFixed(3) + ' g';
    document.getElementById('sum_wastage_val').textContent       = '₹' + Math.round(tWV).toLocaleString('en-IN');
 
    // ── Store raw GT for OJ/advance/scheme modules ────────────────────
    const sumTotalEl = document.getElementById('sum_total');
    sumTotalEl.dataset.raw = gt;
    sumTotalEl.textContent = '₹' + Math.round(gt).toLocaleString('en-IN');
    sumTotalEl.style.color = '';
 
    // ── Action panel ──────────────────────────────────────────────────
    document.getElementById('act_items').textContent  = cartItems.length;
    document.getElementById('act_weight').textContent = tGW.toFixed(3) + ' g';
    document.getElementById('act_total').textContent  = '₹' + Math.round(gt).toLocaleString('en-IN');
}
 

function updateBadge(){const n=cartItems.length;document.getElementById('itemCountBadge').textContent=n+' item'+(n!==1?'s':'');}

function buildPayload(){
    return{
        _token:document.querySelector('[name="_token"]').value,
        contact_id:document.getElementById('contact_id').value,
        quotation_date:document.getElementById('quotation_date').value,
        valid_until:document.getElementById('valid_until').value,
        status:document.getElementById('quot_status').value,
        sales_person_id:document.getElementById('sales_person_id').value,
        discount_percent:parseFloat(document.getElementById('header_disc_pct').value)||0,
        discount_amount:headerDiscAmt,
        notes:document.getElementById('notes').value.trim(),
        items:cartItems.map(item=>({
            stock_item_id:item.stock_item_id,
            stock_item_ids:item.stock_item_ids||[item.stock_item_id],
            db_tag_nos:item.db_tag_nos||[item.tag_no],
             product_master_id:item.product_master_id??null,   
            tag_no:item.tag_no,product_name:item.product_name,
            product_type:item.product_type??'',metal_type:item.metal_type??'',
            purity:item.purity??'',huid_number:item.huid_number??'',pieces:item.pieces||1,
            gross_weight:item.gross_weight,net_weight:item.net_weight,
            wastage_percent:item.wastage_percent||0,wastage_weight:item.wastage_weight||0,
            daily_rate_used:item.daily_rate_used||0,metal_cost:item.metal_cost||0,
            making_charge_type:item.making_charge_type,making_charge_rate:item.making_charge_rate||0,
            unit_price:item.unit_price,making_charge:item.making_charge||0,
            discount:item.discount||0,cgst_rate:item.cgst_rate||1.5,sgst_rate:item.sgst_rate||1.5,
        })),
    };
}

document.getElementById('quotForm').addEventListener('submit',function(e){
    e.preventDefault();
    if(!cartItems.length){showToast('Add at least one item!','error');return;}
    const isDraft = document.getElementById('quot_status').value === 'draft';
    const btn=isDraft?document.getElementById('submitDraftBtn'):document.getElementById('submitBtn');
    const sp=isDraft?document.getElementById('draftSpinner'):document.getElementById('btnSpinner');
    btn.disabled=true;sp.classList.remove('d-none');
    fetch('{{ route("quotations.store") }}',{
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('[name="_token"]').value,'Accept':'application/json'},
        body:JSON.stringify(buildPayload()),
    })
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({data})=>{
        btn.disabled=false;sp.classList.add('d-none');
        if(data.status==='success'){showToast(data.message,'success');setTimeout(()=>window.location.href=data.redirect,1500);}
        else if(data.errors)showToast(Object.values(data.errors)[0][0],'error');
        else showToast(data.message||'Something went wrong!','error');
    })
    .catch(()=>{btn.disabled=false;sp.classList.add('d-none');showToast('Network error!','error');});
});

// Init Select2 for customer
$(document).ready(function(){
    $('.select2-customer').select2({
        placeholder: 'Walk-in Customer',
        allowClear: true,
        dropdownParent: $('body'),
        templateResult: formatCustomer,
        templateSelection: formatCustomerSelected,
    });
});

function formatCustomer(opt){
    if(!opt.id) return opt.text;
    return $(`<span><i class="feather-user me-1 text-primary" style="font-size:12px"></i>${opt.text}</span>`);
}
function formatCustomerSelected(opt){
    if(!opt.id) return $(`<span class="text-muted">Walk-in Customer</span>`);
    return $(`<span><i class="feather-user me-1 text-primary" style="font-size:12px"></i>${opt.text}</span>`);
}
// ── New Customer Offcanvas ──────────────────────────────
function openNewCustomerCanvas(){
    // clear form
    ['nc_name','nc_phone','nc_whatsapp','nc_email','nc_city'].forEach(id=>{
        document.getElementById(id).value='';
    });
    document.getElementById('customerFormAlert').className='d-none mb-3';
    const canvas=new bootstrap.Offcanvas(document.getElementById('newCustomerCanvas'));
    canvas.show();
}

function saveNewCustomer(){
    const name=document.getElementById('nc_name').value.trim();
    const phone=document.getElementById('nc_phone').value.trim();
    const alertEl=document.getElementById('customerFormAlert');

    // Validate
    if(!name){
        alertEl.className='alert alert-danger mb-3 fs-13 py-2';
        alertEl.textContent='⚠ Customer name is required.';
        return;
    }
    if(!phone||!/^\d{10}$/.test(phone)){
        alertEl.className='alert alert-danger mb-3 fs-13 py-2';
        alertEl.textContent='⚠ Enter a valid 10-digit mobile number.';
        return;
    }
    alertEl.className='d-none mb-3';

    const btn=document.getElementById('saveCustomerBtn');
    const sp=document.getElementById('customerSaveSpinner');
    const icon=document.getElementById('customerSaveIcon');
    const txt=document.getElementById('customerSaveTxt');
    btn.disabled=true;sp.classList.remove('d-none');icon.classList.add('d-none');txt.textContent='Saving...';

    fetch('{{ route("contacts.store") }}',{
        method:'POST',
        headers:{
            'Content-Type':'application/json',
            'X-CSRF-TOKEN':document.querySelector('[name="_token"]').value,
            'Accept':'application/json'
        },
        body:JSON.stringify({
            name:name,
            phone:phone,
            whatsapp:document.getElementById('nc_whatsapp').value.trim()||null,
            email:document.getElementById('nc_email').value.trim()||null,
            city:document.getElementById('nc_city').value.trim()||null,
            type:'customer',
            status:'active',
        })
    })
    .then(r=>r.json().then(d=>({ok:r.ok,d})))
    .then(({ok,d})=>{
        btn.disabled=false;sp.classList.add('d-none');icon.classList.remove('d-none');txt.textContent='Save Customer';
        if(ok && (d.status==='success'||d.id)){
            const contact=d.contact||d;
            // Add option to Select2 and auto-select
            const label=contact.name+(contact.phone?' ('+contact.phone+')':'');
            const opt=new Option(label,contact.id,true,true);
            $('#contact_id').append(opt).trigger('change');
            // Close canvas
            bootstrap.Offcanvas.getInstance(document.getElementById('newCustomerCanvas')).hide();
            showToast('Customer "'+contact.name+'" created & selected ✓','success');
        } else {
            alertEl.className='alert alert-danger mb-3 fs-13 py-2';
            alertEl.textContent='⚠ '+(d.message||(d.errors?Object.values(d.errors)[0][0]:'Failed to save customer.'));
        }
    })
    .catch(()=>{
        btn.disabled=false;sp.classList.add('d-none');icon.classList.remove('d-none');txt.textContent='Save Customer';
        alertEl.className='alert alert-danger mb-3 fs-13 py-2';
        alertEl.textContent='⚠ Network error. Please try again.';
    });
}

let ojEnabled       = false;
let ojItems         = [];
let ojRowIdx        = 0;
let ojExchangeTotal = 0;

const OJ_PURITIES = {
    gold:     ['24K (99.9%)','22K (91.6%)','18K (75%)','14K (58.5%)','Other'],
    silver:   ['99.9%','92.5% (Sterling)','80%','Other'],
    platinum: ['95%','90%','Other'],
};

function toggleOldJewellery() {
    ojEnabled = !ojEnabled;
    const panel = document.getElementById('oldJewelleryPanel');
    const btn   = document.getElementById('ojToggleBtn');
    const hint  = document.getElementById('ojToggleHint');
    if (ojEnabled) {
        panel.classList.remove('d-none');
        btn.innerHTML = '<i class="feather-refresh-cw me-2"></i>Old Jewellery: ON';
        btn.classList.add('oj-active');
        hint.textContent = 'Add old jewellery items below. Exchange value deducted from quotation total.';
        if (ojItems.length === 0) addOldJewelleryRow();
    } else {
        panel.classList.add('d-none');
        btn.innerHTML = '<i class="feather-refresh-cw me-2"></i>Enable Old Jewellery Exchange';
        btn.classList.remove('oj-active');
        hint.textContent = 'Customer exchanging old gold/silver? Enable to add & deduct from quotation.';
        ojExchangeTotal = 0;
        updateOJDisplay();
    }
}

function addOldJewelleryRow() {
    ojRowIdx++;
    const idx = ojRowIdx;
    document.getElementById('ojEmptyRow')?.remove();
    const purityOptions = OJ_PURITIES.gold.map(p => `<option value="${p}">${p}</option>`).join('');
    const tr = document.createElement('tr');
    tr.id = `oj_row_${idx}`; tr.dataset.ojIdx = idx; tr.style.background = '#fffde7';
    tr.innerHTML = `
        <td><div class="oj-row-num" id="oj_rn_${idx}">${ojItems.length + 1}</div></td>
        <td><input type="text" class="form-control oj-input" id="oj_desc_${idx}"
             placeholder="e.g. Gold Necklace, Ring..." style="min-width:120px"></td>
        <td>
            <select class="form-select oj-select mb-1" id="oj_metal_${idx}"
                    style="min-width:90px" onchange="ojMetalChanged(${idx})">
                <option value="gold">Gold</option>
                <option value="silver">Silver</option>
                <option value="platinum">Platinum</option>
            </select>
            <select class="form-select oj-select" id="oj_purity_${idx}"
                    style="min-width:90px" onchange="ojRecalcRow(${idx})">${purityOptions}</select>
        </td>
        <td>
            <input type="number" class="form-control oj-input" id="oj_gross_${idx}"
                   placeholder="0.000" step="0.001" min="0" style="min-width:90px"
                   oninput="ojRecalcRow(${idx})">
            <div class="fs-10 text-muted mt-1">grams</div>
        </td>
        <td>
            <input type="number" class="form-control oj-input" id="oj_dust_${idx}"
                   placeholder="0.000" step="0.001" min="0" style="min-width:90px"
                   oninput="ojRecalcRow(${idx})">
            <div class="fs-10 text-muted mt-1">stone / dust</div>
        </td>
        <td><input type="text" class="form-control oj-net-wt" id="oj_net_${idx}" readonly placeholder="0.000 g"></td>
        <td>
            <div>
                <span class="oj-rate-chip" id="oj_rate_chip_${idx}">
                    ${getOJRate('gold') > 0 ? '₹' + Math.round(getOJRate('gold')).toLocaleString('en-IN') + '/g' : 'No rate'}
                </span>
                <div class="fs-10 text-muted mt-1">daily rate</div>
            </div>
            <input type="number" class="form-control oj-input mt-1" id="oj_custom_rate_${idx}"
                   placeholder="Override rate" step="1" min="0" style="min-width:90px"
                   oninput="ojRecalcRow(${idx})">
            <div class="fs-10 text-muted">custom (optional)</div>
        </td>
        <td class="oj-value-cell">
            <div class="fw-bold fs-13" id="oj_value_${idx}">₹0.00</div>
            <div class="fs-10 text-muted mt-1" id="oj_value_detail_${idx}"></div>
        </td>
        <td><button type="button" class="btn-rm" onclick="removeOJRow(${idx})">✕</button></td>`;
    document.getElementById('ojRows').appendChild(tr);
    ojItems.push({
        _idx: idx, description: '', metal: 'gold', purity: OJ_PURITIES.gold[0],
        gross_weight: 0, dust_weight: 0, net_weight: 0,
        exchange_rate: 0, exchange_value: 0,
    });
    ojRecalcRow(idx); ojRenumber(); updateOJBadge();
}

function ojMetalChanged(idx) {
    const metal  = document.getElementById(`oj_metal_${idx}`).value;
    const purSel = document.getElementById(`oj_purity_${idx}`);
    purSel.innerHTML = (OJ_PURITIES[metal] || ['Other'])
        .map(p => `<option value="${p}">${p}</option>`).join('');
    ojRecalcRow(idx);
}

function getOJRate(metal, purity) {
    if (!metal) return 0;
    let r = DAILY_RATES.find(x =>
        x.metal.toLowerCase() === metal.toLowerCase() &&
        purity && x.purity && x.purity.toLowerCase() === purity.toLowerCase());
    if (!r) r = DAILY_RATES.find(x => x.metal.toLowerCase() === metal.toLowerCase());
    return r ? r.rate : 0;
}

function ojRecalcRow(idx) {
    const item = ojItems.find(x => x._idx === idx); if (!item) return;
    const metal      = document.getElementById(`oj_metal_${idx}`)?.value || 'gold';
    const purity     = document.getElementById(`oj_purity_${idx}`)?.value || '';
    const grossWt    = parseFloat(document.getElementById(`oj_gross_${idx}`)?.value) || 0;
    const dustWt     = parseFloat(document.getElementById(`oj_dust_${idx}`)?.value)  || 0;
    const customRate = parseFloat(document.getElementById(`oj_custom_rate_${idx}`)?.value) || 0;
    const netWt      = Math.max(0, grossWt - dustWt);
    const dailyRate  = getOJRate(metal, purity);
    const rateToUse  = customRate > 0 ? customRate : dailyRate;
    const exchVal    = parseFloat((netWt * rateToUse).toFixed(2));

    const chip = document.getElementById(`oj_rate_chip_${idx}`);
    if (chip) {
        chip.textContent = dailyRate > 0
            ? '₹' + Math.round(dailyRate).toLocaleString('en-IN') + '/g' : 'No rate';
        chip.style.background = dailyRate > 0 ? '#fef3c7' : '#fee2e2';
        chip.style.color      = dailyRate > 0 ? '#92400e' : '#b91c1c';
    }
    const netEl = document.getElementById(`oj_net_${idx}`);
    if (netEl) netEl.value = netWt.toFixed(3) + ' g';
    const valEl    = document.getElementById(`oj_value_${idx}`);
    const detailEl = document.getElementById(`oj_value_detail_${idx}`);
    if (valEl) valEl.textContent = fmt(exchVal);
    if (detailEl) detailEl.textContent = (rateToUse > 0 && netWt > 0)
        ? `${netWt.toFixed(3)}g × ₹${Math.round(rateToUse).toLocaleString('en-IN')}${customRate > 0 ? ' (custom)' : ' (daily)'}` : '';

    item.metal = metal; item.purity = purity;
    item.gross_weight = grossWt; item.dust_weight = dustWt; item.net_weight = netWt;
    item.exchange_rate = rateToUse; item.exchange_value = exchVal;
    item.description = document.getElementById(`oj_desc_${idx}`)?.value || '';

    updateOJFooter(); updateOJDisplay();
}

function removeOJRow(idx) {
    ojItems = ojItems.filter(x => x._idx !== idx);
    document.getElementById(`oj_row_${idx}`)?.remove();
    if (ojItems.length === 0) {
        document.getElementById('ojRows').innerHTML = `<tr id="ojEmptyRow">
            <td colspan="9" class="text-center py-4" style="color:#a16207;background:#fffde7">
                <i class="feather-refresh-cw d-block mb-1" style="font-size:28px;opacity:.3"></i>
                <span class="fs-13">No old jewellery added yet — click <strong>Add Item</strong></span>
            </td></tr>`;
    }
    ojRenumber(); updateOJFooter(); updateOJDisplay(); updateOJBadge();
}

function ojRenumber() {
    document.querySelectorAll('#ojRows tr[data-oj-idx]').forEach((tr, i) => {
        const nb = tr.querySelector('[id^="oj_rn_"]'); if (nb) nb.textContent = i + 1;
    });
}

function updateOJFooter() {
    const tGross = ojItems.reduce((a, x) => a + (x.gross_weight  || 0), 0);
    const tDust  = ojItems.reduce((a, x) => a + (x.dust_weight   || 0), 0);
    const tNet   = ojItems.reduce((a, x) => a + (x.net_weight    || 0), 0);
    const tVal   = ojItems.reduce((a, x) => a + (x.exchange_value || 0), 0);
    document.getElementById('oj_foot_gross').textContent = tGross.toFixed(3) + ' g';
    document.getElementById('oj_foot_dust').textContent  = tDust.toFixed(3)  + ' g';
    document.getElementById('oj_foot_net').textContent   = tNet.toFixed(3)   + ' g';
    document.getElementById('oj_foot_value').textContent = fmt(tVal);
    ojExchangeTotal = tVal;
}

function updateOJBadge() {
    const n = ojItems.length;
    document.getElementById('ojItemBadge').textContent = n + ' item' + (n !== 1 ? 's' : '');
}

function updateOJDisplay() {
    const ojVal  = ojEnabled ? ojExchangeTotal : 0;
    const rawGT  = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    const balance = Math.max(0, rawGT - ojVal);

    document.getElementById('oj_exchange_total').textContent  = fmt(ojVal);
    document.getElementById('oj_cart_total_ref').textContent  = fmt(rawGT);
    document.getElementById('oj_balance_payable').textContent = fmt(balance);
    document.getElementById('ojTotalValueBadge').textContent  = fmt(ojVal);
    document.getElementById('oj_balance_payable').style.color = balance <= 0 ? '#dc2626' : '#059669';

    const sumTotalEl   = document.getElementById('sum_total');
    const ojBreakdown  = document.getElementById('oj_breakdown_row');
    const ojDeductEl   = document.getElementById('sum_oj_deduction');

    if (ojEnabled && ojVal > 0) {
        sumTotalEl.textContent = fmt(balance);
        sumTotalEl.style.color = '#fbbf24';
        if (ojBreakdown) ojBreakdown.style.display = 'flex';
        if (ojDeductEl)  ojDeductEl.textContent = '- ' + fmt(ojVal);
    } else {
        sumTotalEl.textContent = fmt(rawGT);
        sumTotalEl.style.color = '';
        if (ojBreakdown) ojBreakdown.style.display = 'none';
    }

    // Sync action panel quoted total
    document.getElementById('act_total').textContent = fmt(ojEnabled && ojVal > 0 ? balance : rawGT);
}

// ── Patch buildPayload to include OJ data ──────────────────────────────────
(function () {
    const _orig = buildPayload;
    buildPayload = function () {
        const base = _orig();
        base.old_jewellery_enabled      = ojEnabled;
        base.old_jewellery_exchange     = ojEnabled ? ojExchangeTotal : 0;
        base.old_jewellery_items        = ojEnabled && ojItems.length > 0
            ? ojItems.map(item => ({
                description:    document.getElementById(`oj_desc_${item._idx}`)?.value.trim() || '',
                metal_type:     item.metal,
                purity:         item.purity,
                gross_weight:   item.gross_weight,
                dust_weight:    item.dust_weight,
                net_weight:     item.net_weight,
                exchange_rate:  item.exchange_rate,
                exchange_value: item.exchange_value,
            }))
            : [];
        return base;
    };
})();

// ── Patch recalcAll to call updateOJDisplay after each recalc ──────────────
(function () {
    const _origRecalc = recalcAll;
    recalcAll = function () {
        _origRecalc();
        // Store raw GT on sum_total for OJ module to read
        const sumTotalEl = document.getElementById('sum_total');
        if (!sumTotalEl.dataset.raw) {
            // Already set inside recalcAll via gt variable — but we patch here as safety
        }
        if (typeof updateOJDisplay === 'function') updateOJDisplay();
    };
})();

// ── Submit guard: warn if exchange > quoted total ──────────────────────────
(function () {
    document.getElementById('quotForm').addEventListener('submit', function () {
        if (!ojEnabled || ojItems.length === 0) return;
        const rawGT = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
        if (ojExchangeTotal > rawGT) {
            showToast(
                `⚠ Exchange value exceeds quoted total by ${fmt(ojExchangeTotal - rawGT)}. Verify before confirming.`,
                'error'
            );
        }
    }, true);
})();


// ════ QUOTATION SPLIT MODULE ════
let quotSplitBills   = [];
let quotSplitCounter = 0;

// ── Show/hide warning banner ──
function checkQuotSplitWarning() {
    const rawGT = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    const ojVal = (typeof ojEnabled !== 'undefined' && ojEnabled)
        ? (typeof ojExchangeTotal !== 'undefined' ? ojExchangeTotal : 0) : 0;
    const gt = Math.max(0, rawGT - ojVal);
    document.getElementById('quotSplitWarning')
            .classList.toggle('d-none', gt < 200000);
}

// Hook into existing recalcAll
(function() {
    const _orig = recalcAll;
    recalcAll = function() {
        _orig();
        checkQuotSplitWarning();
    };
})();

// ── Open offcanvas ──
function openQuotSplitUI() {
    const rawGT = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    document.getElementById('quotSplitTotalDisplay').textContent = fmt(rawGT);
    quotSplitBills   = [];
    quotSplitCounter = 0;
    addQuotSplitBill(false);
    addQuotSplitBill(false);
    renderQuotSplit();
    new bootstrap.Offcanvas(document.getElementById('quotSplitOffcanvas'), {
        backdrop: false, scroll: true
    }).show();
}

function closeQuotSplitModal() {
    bootstrap.Offcanvas.getInstance(document.getElementById('quotSplitOffcanvas'))?.hide();
}

function addQuotSplitBill(doRender = true) {
    quotSplitCounter++;
    const label = String.fromCharCode(64 + quotSplitCounter); // A, B, C …
    quotSplitBills.push({ id: quotSplitCounter, label });
    if (doRender) renderQuotSplit();
}

// ── Get entered weight ──
function getQSWeight(tagNo, billLabel) {
    const safeTag = tagNo.replace(/[^a-zA-Z0-9_-]/g, '_');
    const inp     = document.getElementById(`qs_wt_${safeTag}_${billLabel}`);
    return inp ? (parseFloat(inp.value) || 0) : 0;
}

// ── Bill total scaled by entered weights ──
function calcQSBillTotal(bill) {
    return cartItems.reduce((sum, item) => {
        const enteredWt = getQSWeight(item.tag_no, bill.label);
        if (enteredWt <= 0) return sum;
        const origWt = item.gross_weight || 1;
        const ratio  = enteredWt / origWt;
        const base   = ((item.unit_price || 0) + (item.making_charge || 0) - (item.discount || 0)) * ratio;
        return sum + base + base * ((item.cgst_rate || 1.5) + (item.sgst_rate || 1.5)) / 100;
    }, 0);
}

function calcQSItemTotal(item) {
    const base = (item.unit_price || 0) + (item.making_charge || 0) - (item.discount || 0);
    return base + base * ((item.cgst_rate || 1.5) + (item.sgst_rate || 1.5)) / 100;
}

// ── Auto split equally ──
function autoQuotSplitWeights() {
    const count = quotSplitBills.length;
    cartItems.forEach(item => {
        const perBill = item.gross_weight / count;
        quotSplitBills.forEach(bill => {
            const safeTag = item.tag_no.replace(/[^a-zA-Z0-9_-]/g, '_');
            const inp     = document.getElementById(`qs_wt_${safeTag}_${bill.label}`);
            if (inp) inp.value = perBill.toFixed(3);
        });
    });
    renderQuotSplit();
}

// ── Main render ──
function renderQuotSplit() {
    const container = document.getElementById('quotSplitContainer');
    document.getElementById('quotSplitCount').textContent = quotSplitBills.length;

    // ── Validate weights ──
    let weightValid = true;
    let weightMsgs  = [];
    cartItems.forEach(item => {
        const origWt = item.gross_weight || 0;
        let sumWt    = 0;
        quotSplitBills.forEach(bill => { sumWt += getQSWeight(item.tag_no, bill.label); });
        if (sumWt <= 0) {
            weightValid = false;
            weightMsgs.push(`${item.tag_no}: enter weights`);
        } else if (Math.abs(sumWt - origWt) > 0.001) {
            weightValid = false;
            weightMsgs.push(`${item.tag_no}: total ${sumWt.toFixed(3)}g ≠ ${origWt.toFixed(3)}g`);
        }
    });

    const allHaveWt = quotSplitBills.every(b =>
        cartItems.every(item => getQSWeight(item.tag_no, b.label) > 0)
    );

    // ── Info banner ──
    const infoBanner = `
    <div style="background:#f5f3ff;border:1.5px solid #c4b5fd;border-radius:10px;
                padding:12px 14px;margin-bottom:4px;">
        <div class="fw-semibold fs-13 mb-2" style="color:#5b21b6;">
            <i class="feather-info me-1"></i>How quotation splitting works
        </div>
        <div class="fs-12" style="color:#6d28d9;line-height:1.6;">
            • Enter the weight for <strong>each item in each sub-quotation</strong><br>
            • Weights per item must <strong>add up to the original weight</strong><br>
            • Each sub-quotation gets its own number (e.g. <code>QT-001-A</code>, <code>QT-001-B</code>)<br>
            • Tags are renamed with suffix: <code>TAG-003-A</code>, <code>TAG-003-B</code>
        </div>
        <button type="button" onclick="autoQuotSplitWeights()"
                class="btn btn-sm mt-2"
                style="background:#ede9fe;color:#6d28d9;border:1px solid #c4b5fd;font-weight:600;">
            <i class="feather-shuffle me-1"></i>Auto Split Equally
        </button>
    </div>`;

    // ── Sub-quotation cards ──
    const billsHtml = quotSplitBills.map(bill => {
        const total   = calcQSBillTotal(bill);
        const scol    = total > 0 ? '#7c3aed' : '#94a3b8';
        const hdrBg   = total > 0 ? '#f5f3ff' : '#f8fafc';
        const borderC = total > 0 ? '#7c3aed' : '#e2e8f0';

        const itemsHtml = cartItems.map(item => {
            const safeTag   = item.tag_no.replace(/[^a-zA-Z0-9_-]/g, '_');
            const wtInputId = `qs_wt_${safeTag}_${bill.label}`;
            const newTag    = `${item.tag_no}-${bill.label}`;
            const enteredWt = getQSWeight(item.tag_no, bill.label);
            const origWt    = item.gross_weight || 1;
            const ratio     = enteredWt > 0 ? enteredWt / origWt : 0;
            const billVal   = calcQSItemTotal(item) * ratio;

            // Weight balance status
            let sumWt = 0;
            quotSplitBills.forEach(b => { sumWt += getQSWeight(item.tag_no, b.label); });
            const wtOk    = sumWt > 0 && Math.abs(sumWt - origWt) <= 0.001;
            const wtOver  = sumWt > origWt + 0.001;
            const wtUnder = sumWt > 0 && sumWt < origWt - 0.001;
            const wtStatus = wtOk
                ? `<span style="color:#10b981;font-size:10px;font-weight:700;">✓ ${sumWt.toFixed(3)}g balanced</span>`
                : wtOver
                    ? `<span style="color:#ef4444;font-size:10px;font-weight:700;">⚠ Over by ${(sumWt-origWt).toFixed(3)}g</span>`
                    : wtUnder
                        ? `<span style="color:#f59e0b;font-size:10px;font-weight:700;">${(origWt-sumWt).toFixed(3)}g remaining</span>`
                        : `<span style="color:#94a3b8;font-size:10px;">Enter weight</span>`;

            return `
            <div style="padding:10px 14px;border-bottom:1px solid #f1f5f9;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                    <span class="tag-badge" style="font-size:10px;">${item.tag_no}</span>
                    <div style="flex:1;">
                        <div class="fw-semibold fs-12">${item.product_name}</div>
                        <div class="fs-11 text-muted">
                            Original: ${origWt.toFixed(3)}g &nbsp;·&nbsp; Full value: ${fmt(calcQSItemTotal(item))}
                        </div>
                    </div>
                </div>
                <div style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;
                            background:#faf5ff;border:1px solid #e9d5ff;
                            border-radius:8px;padding:10px 12px;">
                    <div>
                        <label style="font-size:10px;color:#6d28d9;font-weight:700;
                                      display:block;margin-bottom:4px;text-transform:uppercase;
                                      letter-spacing:.4px;">
                            Weight for Sub-${bill.label}
                        </label>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <input type="number"
                                   id="${wtInputId}"
                                   class="form-control form-control-sm"
                                   style="width:110px;font-weight:700;font-size:15px;
                                          border-color:${enteredWt > 0 ? '#7c3aed' : '#e2e8f0'};"
                                   placeholder="0.000"
                                   value="${enteredWt > 0 ? enteredWt.toFixed(3) : ''}"
                                   step="0.001" min="0.001" max="${origWt}"
                                   oninput="renderQuotSplit()">
                            <span style="font-size:12px;color:#6d28d9;font-weight:600;">g</span>
                        </div>
                        <div style="margin-top:4px;">${wtStatus}</div>
                    </div>
                    <div>
                        <div style="font-size:10px;color:#6d28d9;font-weight:700;
                                    margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px;">
                            New tag
                        </div>
                        <span style="background:#ede9fe;border:1px solid #c4b5fd;color:#6d28d9;
                                     border-radius:6px;padding:4px 10px;font-size:12px;
                                     font-weight:700;font-family:monospace;display:inline-block;">
                            ${newTag}
                        </span>
                    </div>
                    ${enteredWt > 0 ? `
                    <div style="margin-left:auto;text-align:right;">
                        <div style="font-size:10px;color:#6d28d9;font-weight:700;
                                    margin-bottom:2px;text-transform:uppercase;letter-spacing:.4px;">
                            Sub-quot value
                        </div>
                        <div style="font-size:18px;font-weight:800;color:#7c3aed;line-height:1;">
                            ${fmt(billVal)}
                        </div>
                        <div style="font-size:10px;color:#94a3b8;">
                            ${((enteredWt/origWt)*100).toFixed(1)}% of item
                        </div>
                    </div>` : ''}
                </div>
            </div>`;
        }).join('');

        return `
        <div style="border:2px solid ${borderC};border-radius:10px;overflow:hidden;background:#fff;">
            <div style="display:flex;align-items:center;justify-content:space-between;
                        padding:10px 16px;background:${hdrBg};">
                <div>
                    <span style="font-size:16px;font-weight:800;color:${scol};">
                        Sub-Quotation ${bill.label}
                    </span>
                    <span style="font-size:11px;color:#64748b;margin-left:6px;">
                        ${cartItems.length} item(s)
                    </span>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:16px;font-weight:800;color:${scol};">${fmt(total)}</div>
                    ${total > 0
                        ? `<div style="font-size:10px;color:#7c3aed;font-weight:600;">
                               Quotation ${bill.label}
                           </div>`
                        : ''}
                </div>
            </div>
            <div>${itemsHtml}</div>
        </div>`;
    }).join('');

    container.innerHTML = infoBanner + billsHtml;

    // ── Button state ──
    const confirmBtn = document.getElementById('confirmQuotSplitBtn');
    const statusEl   = document.getElementById('quotSplitValidStatus');

    if (!allHaveWt || weightMsgs.length > 0) {
        confirmBtn.disabled = true;
        statusEl.innerHTML  = weightMsgs.length > 0
            ? `<span class="badge bg-warning text-dark" title="${weightMsgs.join(' | ')}">
                   ⚖ ${weightMsgs.length} weight issue(s)
               </span>`
            : `<span class="badge bg-secondary">Enter weights for all items</span>`;
    } else {
        confirmBtn.disabled = false;
        statusEl.innerHTML  = `<span class="badge" style="background:#7c3aed;color:#fff;">
                                   ✓ Ready — ${quotSplitBills.length} sub-quotations
                               </span>`;
    }
}

// ── Confirm: submit one quotation per label ──
function confirmQuotSplit() {

    const btn = document.getElementById('confirmQuotSplitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving…';

    const base  = buildPayload();
    const rawGT = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;

    // Build payloads for each sub quotation
    const payloads = quotSplitBills.map((bill, idx) => {

        const billTotal = calcQSBillTotal(bill);
        const ratio     = rawGT > 0 ? billTotal / rawGT : 1 / quotSplitBills.length;

        // Split tag weights
        const splitTagWeights = cartItems.map(item => {

            const wt = getQSWeight(item.tag_no, bill.label);

            return {
                original_tag_no : item.tag_no,
                new_tag_no      : `${item.tag_no}-${bill.label}`,
                weight          : wt
            };

        });

        // Item values scaled by weight
        const billItems = cartItems.map(item => {

            const enteredWt = getQSWeight(item.tag_no, bill.label);
            const origWt    = item.gross_weight || 1;
            const wtRatio   = enteredWt > 0 ? enteredWt / origWt : 1;

            return {
                stock_item_id      : item.stock_item_id,
                stock_item_ids     : item.stock_item_ids || [item.stock_item_id],
                db_tag_nos         : item.db_tag_nos || [item.tag_no],
                tag_no             : item.tag_no,
                product_name       : item.product_name,
                product_type       : item.product_type ?? '',
                metal_type         : item.metal_type ?? '',
                purity             : item.purity ?? '',
                huid_number        : item.huid_number ?? '',

                gross_weight       : enteredWt,
                net_weight         : (item.net_weight || item.gross_weight) * wtRatio,

                pieces             : item.pieces || 1,
                wastage_percent    : item.wastage_percent || 0,
                wastage_weight     : (item.wastage_weight || 0) * wtRatio,

                daily_rate_used    : item.daily_rate_used || 0,
                metal_cost         : (item.metal_cost || 0) * wtRatio,

                making_charge_type : item.making_charge_type,
                making_charge_rate : item.making_charge_rate || 0,

                unit_price         : (item.unit_price || 0) * wtRatio,
                making_charge      : (item.making_charge || 0) * wtRatio,
                discount           : (item.discount || 0) * wtRatio,

                cgst_rate          : item.cgst_rate || 1.5,
                sgst_rate          : item.sgst_rate || 1.5,
            };

        });

        return {
            ...base,
            split_quotation_label : bill.label,
            split_quotation_index : idx,
            split_quotation_total : quotSplitBills.length,
            split_tag_weights     : splitTagWeights,
            items                 : billItems
        };

    });

    console.log("Split payloads:", payloads);

    const quotNos = [];

    // Sequential request sender
    const sendRequest = async () => {

        try {

            for (let i = 0; i < payloads.length; i++) {

                const response = await fetch('{{ route("quotations.store") }}', {

                    method : 'POST',

                    headers : {
                        'Content-Type' : 'application/json',
                        'X-CSRF-TOKEN' : payloads[i]._token,
                        'Accept'       : 'application/json'
                    },

                    body : JSON.stringify(payloads[i])

                });

                const data = await response.json();

                if (data.status === 'success') {

                    quotNos.push(data.quotation_no);

                } else {

                    throw new Error(data.message || 'Failed');

                }

            }

            showToast(`${quotNos.length} quotations saved! ${quotNos.join(', ')}`, 'success');

            setTimeout(() => {
                window.location.href = '{{ route("quotations.index") }}';
            }, 1400);

        }
        catch (err) {

            console.error(err);

            btn.disabled = false;
            btn.innerHTML = '<i class="feather-check-circle me-2"></i>Save Split Quotations';

            showToast(err.message || 'Save failed', 'error');

        }

    };

    sendRequest();

}
</script>
{{-- ════ CUSTOMER ADVANCE MODULE (Quotation) ════ --}}
<script>
let advanceData    = null;
let advanceApplied = 0;

$(document).ready(function () {
    $('.select2-customer').on('change', function () {
        const contactId = $(this).val();
        if (contactId) {
            fetchCustomerAdvance(contactId);
            fetchCustomerSchemes(contactId);
        } else {
            hideAdvancePanel();
            hideSchemePanel();
        }
    });
});

function fetchCustomerAdvance(contactId) {
    fetch(`/api/customer-advance-balance?contact_id=${contactId}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data && parseFloat(data.balance) > 0) {
            advanceData = data;
            showAdvancePanel(data);
        } else {
            advanceData = null;
            advanceApplied = 0;
            hideAdvancePanel();
        }
    })
    .catch(() => hideAdvancePanel());
}

function showAdvancePanel(data) {
    document.getElementById('quotAdvancePanel')?.remove();

    const panel = document.createElement('div');
    panel.id = 'quotAdvancePanel';
    panel.className = 'mb-4';
    panel.style.cssText = 'border:1.5px solid #7F77DD;border-radius:12px;overflow:hidden;';
    panel.innerHTML = `
        <div style="background:#534AB7;padding:10px 16px;display:flex;align-items:center;
                    justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold text-white fs-14">💜 Customer Advance Available</span>
                <span style="font-size:11px;background:rgba(255,255,255,0.15);color:#CECBF6;
                             border:0.5px solid rgba(255,255,255,0.25);border-radius:20px;
                             padding:2px 10px;" id="quotAdvVoucherBadge">🎫 ${data.voucher_no}</span>
            </div>
            <button type="button" onclick="clearAdvanceApplied()"
                style="font-size:11px;background:rgba(255,255,255,0.1);color:#CECBF6;
                       border:0.5px solid rgba(255,255,255,0.2);border-radius:20px;
                       padding:3px 12px;cursor:pointer;">✕ Remove</button>
        </div>
        <div style="background:#EEEDFE;padding:14px 16px;display:flex;gap:10px;flex-wrap:wrap;">
            <div style="background:#fff;border:0.5px solid #AFA9EC;border-radius:8px;
                        padding:10px 16px;flex:1;min-width:120px;text-align:center;">
                <div style="font-size:10px;text-transform:uppercase;color:#534AB7;font-weight:600;margin-bottom:4px;">Total Advance</div>
                <div class="fw-bold fs-20" style="color:#7F77DD;">₹${parseFloat(data.total_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</div>
            </div>
            <div style="background:#fff;border:0.5px solid #AFA9EC;border-radius:8px;
                        padding:10px 16px;flex:1;min-width:120px;text-align:center;">
                <div style="font-size:10px;text-transform:uppercase;color:#534AB7;font-weight:600;margin-bottom:4px;">Already Used</div>
                <div class="fw-bold fs-20" style="color:#BA7517;">₹${parseFloat(data.used_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}</div>
            </div>
            <div style="background:#EEEDFE;border:1.5px solid #534AB7;border-radius:8px;
                        padding:10px 16px;flex:1;min-width:140px;text-align:center;">
                <div style="font-size:10px;text-transform:uppercase;color:#534AB7;font-weight:600;margin-bottom:4px;">Available Balance</div>
                <div class="fw-bold fs-20" style="color:#3C3489;" id="quotAdvBalanceDisplay">₹${parseFloat(data.balance).toLocaleString('en-IN',{minimumFractionDigits:2})}</div>
            </div>

            {{-- Apply input --}}
            <div style="flex-basis:100%;margin-top:8px;">
                <div style="background:#fff;border:1.5px solid #534AB7;border-radius:10px;padding:14px 16px;">
                    <div class="fw-semibold fs-13 mb-2" style="color:#534AB7;">Apply Advance to Quotation</div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fs-12 text-muted">Available:</span>
                        <span class="fw-bold fs-13" style="color:#7F77DD;" id="quotAdvApplyMaxHint">₹${parseFloat(data.balance).toLocaleString('en-IN',{minimumFractionDigits:2})}</span>
                    </div>
                    <div class="input-group mb-2" style="max-width:300px;">
                        <span class="input-group-text" style="background:#EEEDFE;border-color:#7F77DD;color:#534AB7;font-weight:700;">₹</span>
                        <input type="number" id="quotAdvanceApplyInput"
                               class="form-control fw-bold"
                               style="border-color:#7F77DD;font-size:16px;height:44px;"
                               placeholder="0.00" step="0.01" min="0"
                               max="${data.balance}"
                               oninput="onQuotAdvanceInput()">
                        <button type="button" class="btn fw-bold px-3"
                                style="background:#534AB7;color:#fff;border:none;"
                                onclick="applyMaxQuotAdvance()">Max</button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center rounded px-2 py-1"
                         style="background:#EEEDFE;border:1px solid #AFA9EC;max-width:300px;">
                        <span class="fs-12 text-muted">Deduction</span>
                        <span class="fw-bold fs-13" style="color:#534AB7;" id="quotAdvDeductDisplay">₹0.00</span>
                    </div>
                    <div class="fs-11 mt-2" style="color:#534AB7;">
                        <i class="feather-info me-1"></i>
                        Advance will be deducted when this quotation is converted to a sale.
                    </div>
                </div>
            </div>
        </div>`;

    // Insert before the summary card
    const summaryCard = document.querySelector('.main-content .card:last-of-type');
    summaryCard?.parentNode?.insertBefore(panel, summaryCard);
}

function hideAdvancePanel() {
    advanceApplied = 0;
    advanceData    = null;
    document.getElementById('quotAdvancePanel')?.remove();
    document.getElementById('quotAdvanceApplyInput') && (document.getElementById('quotAdvanceApplyInput').value = '');
    updateQuotOJDisplay();
}

function clearAdvanceApplied() {
    hideAdvancePanel();
}

function onQuotAdvanceInput() {
    let val = parseFloat(document.getElementById('quotAdvanceApplyInput').value) || 0;
    if (advanceData && val > parseFloat(advanceData.balance)) {
        val = parseFloat(advanceData.balance);
        document.getElementById('quotAdvanceApplyInput').value = val.toFixed(2);
    }
    advanceApplied = val;
    const dd = document.getElementById('quotAdvDeductDisplay');
    if (dd) dd.textContent = '₹' + val.toLocaleString('en-IN', {minimumFractionDigits:2});
    updateQuotOJDisplay();
}

function applyMaxQuotAdvance() {
    if (!advanceData) return;
    const rawGT  = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    const ojVal  = (typeof ojEnabled !== 'undefined' && ojEnabled) ? (ojExchangeTotal || 0) : 0;
    const schVal = typeof schemeApplied !== 'undefined' ? schemeApplied : 0;
    const remaining = Math.max(0, rawGT - ojVal - schVal);
    const apply  = Math.min(parseFloat(advanceData.balance), remaining);
    document.getElementById('quotAdvanceApplyInput').value = apply.toFixed(2);
    advanceApplied = apply;
    const dd = document.getElementById('quotAdvDeductDisplay');
    if (dd) dd.textContent = '₹' + apply.toLocaleString('en-IN', {minimumFractionDigits:2});
    updateQuotOJDisplay();
}

// ── Patch buildPayload ───────────────────────────────────
(function () {
    const _orig = buildPayload;
    buildPayload = function () {
        const base = _orig();
        base.advance_id         = advanceData?.id             || null;
        base.advance_voucher_no = advanceData?.voucher_no     || null;
        base.advance_applied    = advanceApplied              || 0;
        return base;
    };
})();
</script>

{{-- ════ CUSTOMER SCHEME MODULE (Quotation) ════ --}}
<script>
let schemeData    = null;
let schemeApplied = 0;

function fetchCustomerSchemes(contactId) {
    fetch(`/api/customer-schemes?contact_id=${contactId}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.length > 0) {
            showQuotSchemePanel(data);
        } else {
            hideSchemePanel();
        }
    })
    .catch(() => hideSchemePanel());
}

function showQuotSchemePanel(schemes) {
    document.getElementById('quotSchemePanel')?.remove();

    const totalRedeemable = schemes.reduce((a, s) => a + s.total_paid_amount, 0);

    const schemeRows = schemes.map(s => `
        <div style="background:#fff;border:1px solid #d1fae5;border-radius:8px;padding:10px 14px;
                    display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;
                    cursor:pointer;transition:border .15s;"
             onclick="selectQuotScheme(${s.id}, ${JSON.stringify(s).replace(/"/g,'&quot;')})"
             id="quot_scheme_card_${s.id}">
            <div>
                <div class="fw-bold fs-13" style="color:#065f46;">
                    🪙 ${s.enrollment_no} — ${s.scheme_name}
                </div>
                <div class="fs-11 text-muted mt-1">
                    ${s.total_paid_count} installments &nbsp;·&nbsp;
                    ${s.start_date ?? ''}${s.actual_end_date ? ' → ' + s.actual_end_date : ''}
                </div>
            </div>
            <div style="text-align:right;">
                <span style="background:${s.status === 'completed' ? '#d1fae5' : '#fef3c7'};
                             color:${s.status === 'completed' ? '#065f46' : '#92400e'};
                             border-radius:20px;padding:2px 10px;font-size:11px;font-weight:600;">
                    ${s.status_label}
                </span>
                <div class="fw-bold fs-14 mt-1" style="color:#059669;">
                    ₹${parseFloat(s.total_paid_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}
                </div>
            </div>
        </div>`).join('');

    const panel = document.createElement('div');
    panel.id = 'quotSchemePanel';
    panel.className = 'mb-4';
    panel.style.cssText = 'border:1.5px solid #34d399;border-radius:12px;overflow:hidden;';
    panel.innerHTML = `
        <div style="background:#059669;padding:10px 16px;display:flex;align-items:center;
                    justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold text-white fs-14">🪙 Customer Gold Scheme Balance</span>
                <span style="font-size:11px;background:rgba(255,255,255,0.15);color:#d1fae5;
                             border:0.5px solid rgba(255,255,255,0.25);border-radius:20px;
                             padding:2px 10px;margin-left:8px;">
                    ${schemes.length} scheme(s)
                </span>
            </div>
            <button type="button" onclick="clearQuotScheme()"
                style="font-size:11px;background:rgba(255,255,255,0.1);color:#d1fae5;
                       border:0.5px solid rgba(255,255,255,0.2);border-radius:20px;
                       padding:3px 12px;cursor:pointer;">✕ Remove</button>
        </div>
        <div style="background:#ecfdf5;padding:14px 16px;">
            <div class="fs-12 text-muted mb-3">
                <i class="feather-info me-1 text-success"></i>
                Click a scheme to apply as deduction. Actual deduction happens on convert to sale.
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;" id="quotSchemeCardsList">
                ${schemeRows}
            </div>

            <div id="quotSchemeApplyBlock" class="d-none mt-3"
                 style="background:#fff;border:1.5px solid #059669;border-radius:10px;padding:14px 16px;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold fs-13" style="color:#065f46;">
                        Selected: <span id="quotSelectedSchemeName">—</span>
                    </span>
                    <span class="fw-bold fs-14" style="color:#059669;" id="quotSelectedSchemeTotal">₹0.00</span>
                </div>
                <div class="mb-2">
                    <label class="fs-12 text-muted mb-1 d-block">Amount to Apply (₹)</label>
                    <div class="input-group" style="max-width:300px;">
                        <span class="input-group-text" style="background:#d1fae5;border-color:#34d399;color:#065f46;font-weight:700;">₹</span>
                        <input type="number" id="quotSchemeApplyInput"
                               class="form-control fw-bold"
                               style="border-color:#34d399;font-size:16px;height:44px;"
                               placeholder="0.00" step="0.01" min="0"
                               oninput="onQuotSchemeInput()">
                        <button type="button" class="btn btn-success btn-sm px-3 fw-bold"
                                onclick="applyFullQuotScheme()">Full</button>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center rounded px-2 py-1"
                     style="background:#d1fae5;border:1px solid #34d399;max-width:300px;">
                    <span class="fs-12 text-muted">Deduction Applied</span>
                    <span class="fw-bold fs-13" style="color:#065f46;" id="quotSchemeDeductDisplay">₹0.00</span>
                </div>
                <div class="fs-11 mt-2" style="color:#059669;">
                    <i class="feather-info me-1"></i>
                    Scheme will be marked as redeemed when this quotation is converted to a sale.
                </div>
            </div>

            <div class="mt-3 d-flex align-items-center justify-content-between rounded px-3 py-2"
                 style="background:#d1fae5;border:1px solid #34d399;">
                <span class="fs-12 fw-semibold" style="color:#065f46;">Total Redeemable</span>
                <span class="fw-bold fs-16" style="color:#059669;">
                    ₹${totalRedeemable.toLocaleString('en-IN',{minimumFractionDigits:2})}
                </span>
            </div>
        </div>`;

    // Insert before summary card
    const advPanel = document.getElementById('quotAdvancePanel');
    const summaryCard = document.querySelector('.main-content .card:last-of-type');
    const insertBefore = advPanel ? advPanel.nextSibling : summaryCard;
    summaryCard?.parentNode?.insertBefore(panel, insertBefore);
}

function selectQuotScheme(id, schemeObj) {
    document.querySelectorAll('[id^="quot_scheme_card_"]').forEach(el => {
        el.style.border = '1px solid #d1fae5';
        el.style.background = '#fff';
    });
    const card = document.getElementById(`quot_scheme_card_${id}`);
    if (card) {
        card.style.border = '2px solid #059669';
        card.style.background = '#f0fdf4';
    }
    schemeData    = schemeObj;
    schemeApplied = 0;

    document.getElementById('quotSelectedSchemeName').textContent =
        schemeObj.enrollment_no + ' — ' + schemeObj.scheme_name;
    document.getElementById('quotSelectedSchemeTotal').textContent =
        '₹' + parseFloat(schemeObj.total_paid_amount).toLocaleString('en-IN',{minimumFractionDigits:2});

    const inp = document.getElementById('quotSchemeApplyInput');
    inp.value = '';
    inp.max   = schemeObj.total_paid_amount;

    document.getElementById('quotSchemeApplyBlock').classList.remove('d-none');
    document.getElementById('quotSchemeDeductDisplay').textContent = '₹0.00';
    updateQuotOJDisplay();
}

function onQuotSchemeInput() {
    let val = parseFloat(document.getElementById('quotSchemeApplyInput').value) || 0;
    if (schemeData && val > parseFloat(schemeData.total_paid_amount)) {
        val = parseFloat(schemeData.total_paid_amount);
        document.getElementById('quotSchemeApplyInput').value = val.toFixed(2);
    }
    schemeApplied = val;
    document.getElementById('quotSchemeDeductDisplay').textContent =
        '₹' + val.toLocaleString('en-IN',{minimumFractionDigits:2});
    updateQuotOJDisplay();
}

function applyFullQuotScheme() {
    if (!schemeData) return;
    const rawGT  = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    const ojVal  = (typeof ojEnabled !== 'undefined' && ojEnabled) ? (ojExchangeTotal || 0) : 0;
    const advVal = typeof advanceApplied !== 'undefined' ? advanceApplied : 0;
    const remaining = Math.max(0, rawGT - ojVal - advVal);
    const apply  = Math.min(parseFloat(schemeData.total_paid_amount), remaining);
    document.getElementById('quotSchemeApplyInput').value = apply.toFixed(2);
    schemeApplied = apply;
    document.getElementById('quotSchemeDeductDisplay').textContent =
        '₹' + apply.toLocaleString('en-IN',{minimumFractionDigits:2});
    updateQuotOJDisplay();
}

function clearQuotScheme() {
    schemeData    = null;
    schemeApplied = 0;
    document.getElementById('quotSchemePanel')?.remove();
    updateQuotOJDisplay();
}

function hideSchemePanel() {
    schemeData    = null;
    schemeApplied = 0;
    document.getElementById('quotSchemePanel')?.remove();
}

// ── Override updateOJDisplay for quotation (includes advance + scheme) ──
function updateQuotOJDisplay() {
    const ojVal  = (typeof ojEnabled !== 'undefined' && ojEnabled) ? (ojExchangeTotal || 0) : 0;
    const advVal = advanceApplied || 0;
    const schVal = schemeApplied  || 0;
    const rawGT  = parseFloat(document.getElementById('sum_total').dataset.raw || 0) || 0;
    const balance = Math.max(0, rawGT - ojVal - advVal - schVal);

    const sumTotalEl  = document.getElementById('sum_total');
    const actTotalEl  = document.getElementById('act_total');
    const ojBreakdown = document.getElementById('oj_breakdown_row');
    const ojDeductEl  = document.getElementById('sum_oj_deduction');

    const hasDeductions = ojVal > 0 || advVal > 0 || schVal > 0;

    if (hasDeductions) {
        sumTotalEl.textContent = fmt(balance);
        sumTotalEl.style.color = '#fbbf24';
    } else {
        sumTotalEl.textContent = fmt(rawGT);
        sumTotalEl.style.color = '';
    }

    if (actTotalEl) actTotalEl.textContent = fmt(hasDeductions ? balance : rawGT);

    // OJ breakdown row
    if (ojBreakdown) ojBreakdown.style.display = ojVal > 0 ? 'flex' : 'none';
    if (ojDeductEl)  ojDeductEl.textContent = '- ' + fmt(ojVal);

    // Inject advance breakdown row
    if (!document.getElementById('quot_adv_breakdown_row')) {
        const ojRow = document.getElementById('oj_breakdown_row');
        if (ojRow) {
            const row = document.createElement('div');
            row.id = 'quot_adv_breakdown_row';
            row.className = 'calc-row';
            row.style.display = 'none';
            row.innerHTML = `
                <span class="fs-13 opacity-80">💜 Advance <span class="fs-10 opacity-50">(deducted on convert)</span></span>
                <span class="fw-semibold fs-14" style="color:#AFA9EC" id="quot_sum_adv_deduction">- ₹0.00</span>`;
            ojRow.parentNode.insertBefore(row, ojRow.nextSibling);
        }
    }

    // Inject scheme breakdown row
    if (!document.getElementById('quot_scheme_breakdown_row')) {
        const advRow = document.getElementById('quot_adv_breakdown_row');
        if (advRow) {
            const row = document.createElement('div');
            row.id = 'quot_scheme_breakdown_row';
            row.className = 'calc-row';
            row.style.display = 'none';
            row.innerHTML = `
                <span class="fs-13 opacity-80">🪙 Scheme <span class="fs-10 opacity-50">(deducted on convert)</span></span>
                <span class="fw-semibold fs-14" style="color:#34d399" id="quot_sum_scheme_deduction">- ₹0.00</span>`;
            advRow.parentNode.insertBefore(row, advRow.nextSibling);
        }
    }

    const advRow    = document.getElementById('quot_adv_breakdown_row');
    const advDeduct = document.getElementById('quot_sum_adv_deduction');
    if (advRow)    advRow.style.display    = advVal > 0 ? 'flex' : 'none';
    if (advDeduct) advDeduct.textContent   = '- ' + fmt(advVal);

    const schRow    = document.getElementById('quot_scheme_breakdown_row');
    const schDeduct = document.getElementById('quot_sum_scheme_deduction');
    if (schRow)    schRow.style.display    = schVal > 0 ? 'flex' : 'none';
    if (schDeduct) schDeduct.textContent   = '- ' + fmt(schVal);

    // OJ panel refs
    const ojCart    = document.getElementById('oj_cart_total_ref');
    const ojBalance = document.getElementById('oj_balance_payable');
    const ojTotal   = document.getElementById('oj_exchange_total');
    if (ojCart)    ojCart.textContent    = fmt(rawGT);
    if (ojBalance) ojBalance.textContent = fmt(Math.max(0, rawGT - ojVal - advVal - schVal));
    if (ojTotal)   ojTotal.textContent   = fmt(ojVal);
}

// ── Hook recalcAll to call updateQuotOJDisplay ───────────────
(function () {
    const _orig = recalcAll;
    recalcAll = function () {
        _orig();
        updateQuotOJDisplay();
    };
})();

// ── Patch buildPayload for scheme ────────────────────────────
(function () {
    const _orig = buildPayload;
    buildPayload = function () {
        const base = _orig();
        base.scheme_id             = schemeData?.id             || null;
        base.scheme_applied        = schemeApplied              || 0;
        base.scheme_enrollment_no  = schemeData?.enrollment_no  || null;
        return base;
    };
})();
</script>

{{-- ════ CUSTOMER CREDIT DISPLAY MODULE (Quotation) ════ --}}
<script>
$(document).ready(function () {
    $('#contact_id').on('change', function () {
        const contactId = $(this).val();
        if (contactId) {
            fetchQuotCustomerCredits(contactId);
        } else {
            hideQuotCreditPanel();
        }
    });
});

function fetchQuotCustomerCredits(contactId) {
    fetch(`/api/customer-credits?contact_id=${contactId}`, {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.length > 0) {
            showQuotCreditPanel(data);
        } else {
            hideQuotCreditPanel();
        }
    })
    .catch(() => hideQuotCreditPanel());
}

function showQuotCreditPanel(credits) {
    document.getElementById('quotCreditPanel')?.remove();

    const totalBalance = credits.reduce((a, c) => a + parseFloat(c.balance_amount), 0);
    const hasOverdue   = credits.some(c => c.is_overdue);

    const rows = credits.map(c => {
        const statusColor = c.is_overdue ? '#dc2626' : '#d97706';
        const statusBg    = c.is_overdue ? '#fee2e2' : '#fef3c7';
        const rowBorder   = c.is_overdue ? '#fca5a5' : '#fde68a';

        return `
        <div style="display:flex;align-items:center;justify-content:space-between;
                    padding:10px 14px;background:#fff;border:1px solid ${rowBorder};
                    border-radius:8px;gap:12px;flex-wrap:wrap;">

            {{-- Left: Invoice + status --}}
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span style="background:#dbeafe;border:1px solid #93c5fd;color:#1d4ed8;
                                 border-radius:5px;padding:3px 10px;font-size:12px;
                                 font-weight:700;font-family:monospace;">
                        📄 ${c.invoice_no}
                    </span>
                    <span style="background:${statusBg};color:${statusColor};
                                 border-radius:20px;padding:2px 8px;
                                 font-size:10px;font-weight:700;">
                        ${c.is_overdue ? '⚠ Overdue' : '⏳ Pending'}
                    </span>
                </div>
                <div style="font-size:11px;color:#6b7280;">
                    Sale Date: <strong>${c.sale_date}</strong>
                    ${c.due_date
                        ? ` &nbsp;·&nbsp; Due: <strong style="color:${c.is_overdue ? '#dc2626' : '#374151'}">${c.due_date}</strong>`
                        : ''}
                </div>
            </div>

            {{-- Right: Amounts --}}
            <div style="text-align:right;">
                <div style="font-size:11px;color:#9ca3af;margin-bottom:2px;">
                    Bill Total: ₹${parseFloat(c.total_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}
                    &nbsp;·&nbsp;
                    Collected: ₹${parseFloat(c.paid_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}
                </div>
                <div style="font-size:16px;font-weight:800;color:${statusColor};">
                    ₹${parseFloat(c.balance_amount).toLocaleString('en-IN',{minimumFractionDigits:2})}
                    <span style="font-size:10px;font-weight:500;color:#9ca3af;">pending</span>
                </div>
            </div>

        </div>`;
    }).join('');

    const panel = document.createElement('div');
    panel.id = 'quotCreditPanel';
    panel.className = 'mb-4';
    panel.style.cssText = 'border:1.5px solid #fca5a5;border-radius:12px;overflow:hidden;';
    panel.innerHTML = `
        {{-- Header --}}
        <div style="background:#dc2626;padding:10px 16px;display:flex;
                    align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div class="d-flex align-items-center gap-2">
                <i class="feather-alert-triangle text-white"></i>
                <span class="fw-semibold text-white fs-14">
                    ⚠ Customer has Pending Credit Bills
                </span>
                <span style="font-size:11px;background:rgba(255,255,255,0.15);
                             color:#fecaca;border-radius:20px;padding:2px 10px;">
                    ${credits.length} bill(s)
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="fw-bold text-white fs-14">
                    Total Pending: ₹${totalBalance.toLocaleString('en-IN',{minimumFractionDigits:2})}
                </span>
                <button type="button" onclick="hideQuotCreditPanel()"
                    style="font-size:11px;background:rgba(255,255,255,0.1);color:#fecaca;
                           border:0.5px solid rgba(255,255,255,0.2);border-radius:20px;
                           padding:3px 12px;cursor:pointer;">
                    ✕ Dismiss
                </button>
            </div>
        </div>

        {{-- Bills list --}}
        <div style="background:#fff9f9;padding:12px 16px;
                    display:flex;flex-direction:column;gap:8px;">
            ${rows}
        </div>

        {{-- Footer --}}
        <div style="background:#fee2e2;padding:8px 16px;font-size:11px;
                    color:#b91c1c;border-top:1px solid #fca5a5;">
            <i class="feather-info me-1"></i>
            Informational only — collect pending dues before issuing new quotation.
        </div>`;

    // Insert before last summary card
    const summaryCard = document.querySelector('.main-content form > .card:last-of-type');
    summaryCard?.parentNode?.insertBefore(panel, summaryCard);
}

function hideQuotCreditPanel() {
    document.getElementById('quotCreditPanel')?.remove();
}
</script>

@endpush