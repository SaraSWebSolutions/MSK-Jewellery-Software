{{-- resources/views/gold_schemes/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Gold Saving Schemes')

@section('content')

{{-- ── Toast ──────────────────────────────────────────────── --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ── Page Header ─────────────────────────────────────────── --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Gold Saving Schemes</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Gold Schemes</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Filter">
                    <i class="feather-filter"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end" style="min-width:210px;">
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Status</p>
                    @foreach(['all'=>'All','active'=>'Active','inactive'=>'Inactive','draft'=>'Draft'] as $val=>$lbl)
                    <a href="javascript:void(0);" class="dropdown-item filter-status" data-status="{{ $val }}">
                        <span class="wd-7 ht-7 rounded-circle d-inline-block me-3
                            {{ $val==='active'?'bg-success':($val==='inactive'?'bg-danger':($val==='draft'?'bg-warning':'bg-secondary')) }}"></span>{{ $lbl }}
                    </a>
                    @endforeach
                    <div class="dropdown-divider"></div>
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Scheme Type</p>
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="all">All Types</a>
                    @foreach($schemeTypes as $val=>$lbl)
                    <a href="javascript:void(0);" class="dropdown-item filter-type" data-type="{{ $val }}">{{ $lbl }}</a>
                    @endforeach
                    <div class="dropdown-divider"></div>
                    <p class="dropdown-header fs-11 text-muted text-uppercase fw-semibold mb-1">Accumulation</p>
                    <a href="javascript:void(0);" class="dropdown-item filter-acc" data-acc="all">All</a>
                    @foreach($accumulationModes as $val=>$lbl)
                    <a href="javascript:void(0);" class="dropdown-item filter-acc" data-acc="{{ $val }}">{{ $lbl }}</a>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown" title="Export">
                    <i class="feather-paperclip"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <a href="javascript:void(0);" class="dropdown-item" onclick="exportCSV()">
                        <i class="bi bi-filetype-csv me-3"></i>Export CSV
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="javascript:void(0);" class="dropdown-item" onclick="window.print()">
                        <i class="bi bi-printer me-3"></i>Print
                    </a>
                </div>
            </div>

            {{-- @can('create gold_schemes')
            <button class="btn btn-primary" onclick="openAddCanvas()">
                <i class="feather-plus me-2"></i> Add Scheme
            </button>
            @endcan --}}
        </div>
    </div>
</div>

{{-- ── Table ───────────────────────────────────────────────── --}}
<div class="main-content">
    <div class="row">
        <div class="col-lg-12">
            <div class="card stretch stretch-full">

                <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-12">Show</span>
                        <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                            <option value="10">10</option><option value="25">25</option><option value="50">50</option>
                        </select>
                        <span class="text-muted fs-12">entries</span>
                    </div>
                    <div class="input-group" style="max-width:280px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search schemes...">
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th class="wd-30"><input type="checkbox" id="checkAll"></th>
                                    <th>#</th>
                                    <th>Scheme</th>
                                    <th>Type</th>
                                    <th>Duration</th>
                                    <th>Min. Installment</th>
                                    <th>Accumulation</th>
                                    <th>Benefits</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="schemeTableBody">
                                @forelse($schemes as $i => $scheme)
                                <tr class="scheme-row"
                                    id="scheme-row-{{ $scheme->id }}"
                                    data-status="{{ $scheme->status }}"
                                    data-type="{{ $scheme->scheme_type }}"
                                    data-acc="{{ $scheme->accumulation_mode }}">
                                    <td><input type="checkbox" class="checkbox"></td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>
                                    <td>
                                        <div class="hstack gap-3">
                                            <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                                                 style="width:38px;height:38px;border-radius:10px;font-size:14px;flex-shrink:0;background:{{ $scheme->type_color }};">
                                                {{ strtoupper(substr($scheme->scheme_name, 0, 2)) }}
                                            </div>
                                            <div>
                                                <div class="fw-semibold">{{ $scheme->scheme_name }}</div>
                                                <div class="fs-11 text-muted">{{ $scheme->scheme_code }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge
                                            @if($scheme->scheme_type==='fixed_installment') bg-soft-warning text-warning
                                            @elseif($scheme->scheme_type==='flexible_installment') bg-soft-success text-success
                                            @elseif($scheme->scheme_type==='weight_accumulation') bg-soft-primary text-primary
                                            @else bg-soft-info text-info @endif">
                                            {{ $scheme->scheme_type_label }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $scheme->duration_months }}M</span>
                                        @if($scheme->bonus_months > 0)
                                        <span class="badge bg-soft-success text-success ms-1">+{{ $scheme->bonus_months }}M</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">₹{{ number_format($scheme->min_installment, 2) }}</span>
                                        <div class="fs-11 text-muted">{{ $scheme->payment_mode_label }}</div>
                                    </td>
                                    <td>
                                        @if($scheme->accumulation_mode === 'none')
                                            <span class="text-muted fs-12">—</span>
                                        @else
                                            <div class="vstack gap-1">
                                                @if($scheme->accumulates_gold)
                                                <span class="fs-11">
                                                    <span class="me-1">🪙</span>
                                                    Gold Weight
                                                    @if($scheme->gold_purity)
                                                    <span class="badge bg-soft-warning text-warning ms-1">{{ $scheme->gold_purity }}</span>
                                                    @endif
                                                </span>
                                                @endif
                                                @if($scheme->accumulates_cash)
                                                <span class="fs-11">
                                                    <span class="me-1">💰</span>
                                                    {{ $scheme->cash_account_label ?? 'Cash Amount' }}
                                                </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="vstack gap-1">
                                            @if($scheme->wastage_discount_pct > 0)
                                            <span class="fs-11"><i class="feather-tag text-success me-1"></i>{{ $scheme->wastage_discount_pct }}% Wastage</span>
                                            @endif
                                            @if($scheme->making_discount_pct > 0)
                                            <span class="fs-11"><i class="feather-scissors text-primary me-1"></i>{{ $scheme->making_discount_pct }}% Making</span>
                                            @endif
                                            @if($scheme->bonus_type !== 'none')
                                            <span class="fs-11"><i class="feather-gift text-warning me-1"></i>{{ $scheme->bonus_type_label }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0);" onclick="toggleStatus({{ $scheme->id }}, this)" title="Click to toggle">
                                            <span class="badge {{ $scheme->status_badge_class }} status-badge">{{ ucfirst($scheme->status) }}</span>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            @can('edit gold_schemes')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md" onclick="openEditCanvas({{ $scheme->id }})" title="Edit">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete gold_schemes')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger" onclick="deleteScheme({{ $scheme->id }})" title="Delete">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="feather-layers fs-30 d-block mb-2"></i>
                                        No schemes found. <a href="javascript:void(0);" onclick="openAddCanvas()">Add one now</a>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <div class="text-muted fs-12">
                        Showing <span id="showFrom">1</span>–<span id="showTo">10</span> of <span id="totalRows">{{ $schemes->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

{{-- ══════════════════════════════════════════════════════════
     OFFCANVAS — RIGHT SIDE FORM
══════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="schemeOffcanvas"
     aria-labelledby="schemeOffcanvasLabel"
     data-bs-backdrop="true"
     style="width: min(600px, 98vw);">

    {{-- Header --}}
    <div class="offcanvas-header" style="border-bottom:1px solid #e9ecef; padding: 1rem 1.5rem; flex-shrink:0;">
        <div class="d-flex align-items-center gap-3">
            <div id="canvasIconBadge" style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#7c3aed,#4f46e5);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="feather-award" style="color:#fff;font-size:16px;"></i>
            </div>
            <div>
                <h5 class="offcanvas-title fw-bold mb-0" id="schemeOffcanvasLabel">Add Gold Scheme</h5>
                <p class="text-muted fs-11 mb-0" id="canvasSubtitle">Fill in the details below to create a new scheme</p>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    {{-- Body (scrollable) --}}
    <div class="offcanvas-body" style="padding: 1.25rem 1.5rem; overflow-y: auto;">
        <form id="schemeForm" novalidate>
            @csrf
            <input type="hidden" id="schemeId" value="">

            {{-- Section: Basic Info --}}
            <div class="canvas-section-label">
                <i class="feather-info"></i> Basic Information
            </div>

            {{-- Name / Code --}}
            <div class="sm-grid" style="grid-template-columns: 2fr 1fr;">
                <div class="sm-cell">
                    <label class="sm-label">Scheme Name <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-award"></i></span>
                        <input type="text" id="f_scheme_name" class="sm-fc" placeholder="e.g. Gold Advantage">
                    </div>
                    <div class="sm-err" id="err_scheme_name"></div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Scheme Code <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-hash"></i></span>
                        <input type="text" id="f_scheme_code" class="sm-fc" placeholder="e.g. GA001">
                    </div>
                    <div class="sm-err" id="err_scheme_code"></div>
                </div>
            </div>

            {{-- Type / Payment Mode / Status --}}
            <div class="sm-grid" style="grid-template-columns: 1fr 1fr 1fr;">
                <div class="sm-cell">
                    <label class="sm-label">Scheme Type <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-tag"></i></span>
                        <select id="f_scheme_type" class="sm-fc">
                            <option value="">-- Select Type --</option>
                            @foreach(\App\Models\GoldScheme::schemeTypes() as $val=>$lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm-err" id="err_scheme_type"></div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Payment Mode <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-credit-card"></i></span>
                        <select id="f_payment_mode" class="sm-fc">
                            @foreach(\App\Models\GoldScheme::paymentModes() as $val=>$lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Status <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-toggle-right"></i></span>
                        <select id="f_status" class="sm-fc">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Section: Duration & Settings --}}
            <div class="canvas-section-label">
                <i class="feather-settings"></i> Duration & Settings
            </div>

            {{-- Duration / Bonus / Sort / Toggles --}}
            <div class="sm-grid" style="grid-template-columns: 1fr 1fr 1fr;">
                <div class="sm-cell">
                    <label class="sm-label">Duration (Months) <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-calendar"></i></span>
                        <input type="number" id="f_duration_months" class="sm-fc" value="11" min="1">
                    </div>
                    <div class="sm-err" id="err_duration_months"></div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Bonus Months</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-gift"></i></span>
                        <input type="number" id="f_bonus_months" class="sm-fc" value="0" min="0">
                    </div>
                    <small style="font-size:11px;color:#6c757d;">Free months given by shop</small>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Sort Order</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-sort-desc"></i></span>
                        <input type="number" id="f_sort_order" class="sm-fc" value="0" min="0">
                    </div>
                </div>
            </div>

            {{-- Toggles --}}
            <div class="d-flex gap-4 mb-3">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="f_is_featured">
                    <label class="form-check-label fw-semibold" for="f_is_featured" style="font-size:13px;">Featured</label>
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="f_kyc_required" checked>
                    <label class="form-check-label fw-semibold" for="f_kyc_required" style="font-size:13px;">KYC Required</label>
                </div>
            </div>

            {{-- Section: Installment --}}
            <div class="canvas-section-label">
                <i class="feather-dollar-sign"></i> Installment
            </div>

            <div class="sm-grid" style="grid-template-columns: 1fr 1fr 1fr;">
                <div class="sm-cell">
                    <label class="sm-label">Min. Installment (₹) <span class="text-danger">*</span></label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="f_min_installment" class="sm-fc" placeholder="530" min="1" step="0.01">
                    </div>
                    <div class="sm-err" id="err_min_installment"></div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Max. Installment (₹)</label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="f_max_installment" class="sm-fc" placeholder="No limit" min="0" step="0.01">
                    </div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Installment Step (₹)</label>
                    <div class="sm-ig">
                        <span class="sm-igt">₹</span>
                        <input type="number" id="f_installment_step" class="sm-fc" value="1" min="1" step="0.01">
                    </div>
                </div>
            </div>

            {{-- Section: Discounts & Bonus --}}
            <div class="canvas-section-label">
                <i class="feather-percent"></i> Discounts & Bonus
            </div>

            <div class="sm-grid" style="grid-template-columns: 1fr 1fr;">
                <div class="sm-cell">
                    <label class="sm-label">Wastage Discount (%)</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-tag"></i></span>
                        <input type="number" id="f_wastage_discount_pct" class="sm-fc" value="0" min="0" max="100" step="0.01">
                        <span class="sm-igt sm-igt-end">%</span>
                    </div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Making Charge Discount (%)</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-scissors"></i></span>
                        <input type="number" id="f_making_discount_pct" class="sm-fc" value="0" min="0" max="100" step="0.01">
                        <span class="sm-igt sm-igt-end">%</span>
                    </div>
                </div>
            </div>

            <div class="sm-grid" style="grid-template-columns: 1fr 1fr;">
                <div class="sm-cell">
                    <label class="sm-label">Bonus Type</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-gift"></i></span>
                        <select id="f_bonus_type" class="sm-fc" onchange="toggleBonusValue()">
                            @foreach(\App\Models\GoldScheme::bonusTypes() as $val=>$lbl)
                            <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="sm-cell" id="bonusValueWrap" style="display:none;">
                    <label class="sm-label">Bonus Value</label>
                    <div class="sm-ig">
                        <span class="sm-igt"><i class="feather-star"></i></span>
                        <input type="number" id="f_bonus_value" class="sm-fc" value="0" min="0" step="0.0001">
                    </div>
                </div>
            </div>

            {{-- Section: Accumulation Mode --}}
            <div class="canvas-section-label">
                <i class="feather-layers"></i> Accumulation Mode
            </div>

            <div style="background:#f8f9ff;border:1px solid #e0e7ff;border-radius:10px;padding:16px;margin-bottom:16px;">
                <p style="font-size:11px;color:#6366f1;margin-bottom:12px;">How does the customer's money accumulate?</p>

                {{-- Mode selector as radio cards --}}
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px;" id="accModeCards">
                    <label class="acc-card" data-mode="none">
                        <input type="radio" name="accumulation_mode" id="acc_none" value="none" checked style="display:none;">
                        <div class="acc-card-inner">
                            <div style="font-size:22px;">🚫</div>
                            <div class="acc-card-title">No Accumulation</div>
                            <div class="acc-card-desc">Pure discount scheme</div>
                        </div>
                    </label>
                    <label class="acc-card" data-mode="gold_weight">
                        <input type="radio" name="accumulation_mode" id="acc_gold" value="gold_weight" style="display:none;">
                        <div class="acc-card-inner">
                            <div style="font-size:22px;">🪙</div>
                            <div class="acc-card-title">Gold Weight</div>
                            <div class="acc-card-desc">Accumulate in grams</div>
                        </div>
                    </label>
                    <label class="acc-card" data-mode="cash_amount">
                        <input type="radio" name="accumulation_mode" id="acc_cash" value="cash_amount" style="display:none;">
                        <div class="acc-card-inner">
                            <div style="font-size:22px;">💰</div>
                            <div class="acc-card-title">Cash / Wallet</div>
                            <div class="acc-card-desc">Accumulate in ₹ amount</div>
                        </div>
                    </label>
                    <label class="acc-card" data-mode="both">
                        <input type="radio" name="accumulation_mode" id="acc_both" value="both" style="display:none;">
                        <div class="acc-card-inner">
                            <div style="font-size:22px;">🪙+💰</div>
                            <div class="acc-card-title">Both</div>
                            <div class="acc-card-desc">Gold weight + Cash credit</div>
                        </div>
                    </label>
                </div>

                {{-- Gold settings --}}
                <div id="goldSettingsWrap" style="display:none;">
                    <div style="font-size:12px;font-weight:600;color:#92400e;background:#fef3c7;border-radius:6px;padding:6px 10px;margin-bottom:10px;">
                        🪙 Gold Accumulation Settings
                    </div>
                    <div class="sm-grid" style="grid-template-columns:1fr 1fr;margin-bottom:0;">
                        <div class="sm-cell">
                            <label class="sm-label">Gold Purity</label>
                            <div class="sm-ig">
                                <span class="sm-igt"><i class="feather-circle"></i></span>
                                <select id="f_gold_purity" class="sm-fc">
                                    @foreach(\App\Models\GoldScheme::goldPurities() as $val=>$lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="sm-cell" style="display:flex;align-items:center;padding-top:22px;">
                            <small style="color:#6b7280;font-size:11px;">
                                Each installment will be converted to gold grams at live market rate.
                            </small>
                        </div>
                    </div>
                </div>

                {{-- Cash settings --}}
                <div id="cashSettingsWrap" style="display:none;margin-top:10px;">
                    <div style="font-size:12px;font-weight:600;color:#065f46;background:#d1fae5;border-radius:6px;padding:6px 10px;margin-bottom:10px;">
                        💰 Cash / Wallet Accumulation Settings
                    </div>
                    <div class="sm-grid" style="grid-template-columns:1fr 1fr;margin-bottom:0;">
                        <div class="sm-cell">
                            <label class="sm-label">Account / Wallet Label</label>
                            <div class="sm-ig">
                                <span class="sm-igt"><i class="feather-tag"></i></span>
                                <input type="text" id="f_cash_account_label" class="sm-fc" placeholder="e.g. Wallet Balance, Store Credit">
                            </div>
                            <small style="font-size:11px;color:#6b7280;">Label shown on customer passbook/statement</small>
                        </div>
                        <div class="sm-cell" style="display:flex;align-items:center;padding-top:22px;">
                            <small style="color:#6b7280;font-size:11px;">
                                The rupee amount of each installment is credited directly to the customer's account.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section: Eligibility & Closure --}}
            <div class="canvas-section-label">
                <i class="feather-shield"></i> Eligibility & Early Closure
            </div>

            <div class="sm-grid" style="grid-template-columns: 1fr 1fr 1fr 1fr; align-items:flex-end;">
                <div class="sm-cell" style="padding-bottom:10px;">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="f_early_closure_allowed" onchange="togglePenalty()">
                        <label class="form-check-label fw-semibold" for="f_early_closure_allowed" style="font-size:13px;">Early Closure</label>
                    </div>
                </div>
                <div class="sm-cell" id="penaltyWrap" style="display:none;">
                    <label class="sm-label">Penalty (%)</label>
                    <div class="sm-ig">
                        <input type="number" id="f_early_closure_penalty_pct" class="sm-fc" value="0" min="0" max="100" step="0.01" style="border-radius:6px 0 0 6px;">
                        <span class="sm-igt sm-igt-end">%</span>
                    </div>
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Min. Age (years)</label>
                    <input type="number" id="f_min_age" class="sm-fc" style="border-radius:6px;border:1px solid #d0d5dd;padding:8px 10px;font-size:13px;width:100%;" placeholder="No restriction" min="0">
                </div>
                <div class="sm-cell">
                    <label class="sm-label">Max. Age (years)</label>
                    <input type="number" id="f_max_age" class="sm-fc" style="border-radius:6px;border:1px solid #d0d5dd;padding:8px 10px;font-size:13px;width:100%;" placeholder="No restriction" min="0">
                </div>
            </div>

            {{-- Section: Notes --}}
            <div class="canvas-section-label">
                <i class="feather-file-text"></i> Description & Terms
            </div>

            <div class="sm-cell mb-3">
                <label class="sm-label">Description</label>
                <textarea id="f_description" class="sm-fc" style="border:1px solid #d0d5dd;border-radius:6px;resize:vertical;width:100%;padding:8px 10px;font-size:13px;" rows="2" placeholder="Short description shown to customers..."></textarea>
            </div>
            <div class="sm-cell mb-3">
                <label class="sm-label">Terms &amp; Conditions</label>
                <textarea id="f_terms_conditions" class="sm-fc" style="border:1px solid #d0d5dd;border-radius:6px;resize:vertical;width:100%;padding:8px 10px;font-size:13px;" rows="3" placeholder="Detailed T&C..."></textarea>
            </div>

        </form>
    </div>{{-- /offcanvas-body --}}

    {{-- Footer --}}
    <div class="offcanvas-footer" style="flex-shrink:0;padding:1rem 1.5rem;border-top:1px solid #e9ecef;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:10px;">
        <button type="button" class="btn btn-light-brand" data-bs-dismiss="offcanvas">
            <i class="feather-x me-2"></i>Cancel
        </button>
        <button type="button" class="btn btn-primary px-4" id="saveSchemeBtn" onclick="saveScheme()">
            <span class="spinner-border spinner-border-sm me-2 d-none" id="modalSpinner"></span>
            <i class="feather-save me-2" id="modalIcon"></i>
            <span id="modalBtnText">Save Scheme</span>
        </button>
    </div>

</div>{{-- /offcanvas --}}

@push('styles')
<style>
/* Toast */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:99999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}

/* Field errors */
.sm-err{font-size:12px;color:#ef4444;margin-top:3px;display:none;}
.sm-err.show{display:block;}
.sm-fc.input-error{border-color:#ef4444!important;}

/* Grid */
.sm-grid{display:grid;gap:0 16px;margin-bottom:16px;}
.sm-cell{min-width:0;}
.sm-label{display:block;font-size:13px;font-weight:600;margin-bottom:5px;color:#344054;}

/* Input group */
.sm-ig{display:flex;flex-direction:row;align-items:stretch;width:100%;border:1px solid #d0d5dd;border-radius:6px;overflow:hidden;background:#fff;}
.sm-ig:focus-within{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.12);}
.sm-igt{display:flex;align-items:center;justify-content:center;padding:0 10px;background:#f9fafb;border-right:1px solid #d0d5dd;color:#667085;font-size:13px;flex-shrink:0;white-space:nowrap;}
.sm-igt-end{border-right:none;border-left:1px solid #d0d5dd;}
.sm-fc{flex:1 1 auto;min-width:0;width:100%;border:none!important;outline:none!important;box-shadow:none!important;padding:8px 10px;font-size:13px;color:#101828;background:#fff;appearance:auto;-webkit-appearance:auto;}
.sm-fc::placeholder{color:#98a2b3;}

/* Offcanvas section labels */
.canvas-section-label{display:flex;align-items:center;gap:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#7c3aed;margin:20px 0 12px;padding-bottom:6px;border-bottom:1px solid #ede9fe;}
.canvas-section-label i{font-size:13px;}

/* Offcanvas footer */
.offcanvas-footer{position:sticky;bottom:0;}

/* Accumulation radio cards */
.acc-card{cursor:pointer;user-select:none;display:block;}
.acc-card-inner{border:2px solid #e5e7eb;border-radius:10px;padding:12px 10px;text-align:center;transition:all .2s;background:#fff;}
.acc-card:hover .acc-card-inner{border-color:#a5b4fc;background:#f5f3ff;}
.acc-card input:checked + .acc-card-inner{border-color:#7c3aed;background:#ede9fe;box-shadow:0 0 0 3px rgba(124,58,237,.15);}
.acc-card-title{font-size:12px;font-weight:700;color:#374151;margin-top:6px;}
.acc-card-desc{font-size:10px;color:#6b7280;margin-top:2px;}

/* Offcanvas animation */
.offcanvas.offcanvas-end{transition:transform .3s cubic-bezier(.4,0,.2,1);}

@media(max-width:640px){
    .sm-grid{grid-template-columns:1fr!important;}
    #accModeCards{grid-template-columns:1fr 1fr!important;}
}
</style>
@endpush

@push('scripts')
<script>
const CSRF     = document.querySelector('meta[name="csrf-token"]').content;
const BASE_URL = '/gold-schemes';
let toastTimer=null, currentPage=1, activeStatus='all', activeType='all', activeAcc='all';

/* ── Toast ─────────────────────────────────────────────── */
function showToast(msg,type='success'){
    const el=document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent=msg;
    document.getElementById('toastIcon').textContent=type==='success'?'✅':'❌';
    el.className='ajax-toast '+(type==='success'?'toast-success':'toast-error');
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer=setTimeout(()=>el.classList.remove('show'),4000);
}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

/* ── Offcanvas helpers ──────────────────────────────────── */
function getOffcanvas(){
    return bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('schemeOffcanvas'));
}

function openAddCanvas(){
    document.getElementById('schemeOffcanvasLabel').textContent='Add Gold Scheme';
    document.getElementById('canvasSubtitle').textContent='Fill in the details below to create a new scheme';
    document.getElementById('modalBtnText').textContent='Save Scheme';
    document.getElementById('schemeId').value='';
    clearForm();
    getOffcanvas().show();
}

function openEditCanvas(id){
    document.getElementById('schemeOffcanvasLabel').textContent='Edit Gold Scheme';
    document.getElementById('canvasSubtitle').textContent='Update the details for this scheme';
    document.getElementById('modalBtnText').textContent='Update Scheme';
    document.getElementById('schemeId').value=id;
    clearForm(); clearErrors();
    fetch(`${BASE_URL}/${id}`,{headers:{'Accept':'application/json'}})
    .then(r=>r.json())
    .then(({scheme})=>{
        Object.keys(scheme).forEach(k=>{
            const el=document.getElementById('f_'+k);
            if(!el) return;
            if(el.type==='checkbox') el.checked=!!scheme[k];
            else el.value=scheme[k]??'';
        });
        setAccumulationMode(scheme.accumulation_mode||'none');
        toggleBonusValue(); togglePenalty();
        getOffcanvas().show();
    })
    .catch(()=>showToast('Could not load scheme data.','error'));
}

/* ── Accumulation mode cards ────────────────────────────── */
function initAccCards(){
    document.querySelectorAll('.acc-card').forEach(card=>{
        card.addEventListener('click',()=>{
            const mode=card.dataset.mode;
            document.querySelectorAll('.acc-card input[type=radio]').forEach(r=>r.checked=false);
            card.querySelector('input[type=radio]').checked=true;
            updateAccSettingsVisibility(mode);
        });
    });
}
function updateAccSettingsVisibility(mode){
    document.getElementById('goldSettingsWrap').style.display=(mode==='gold_weight'||mode==='both')?'':'none';
    document.getElementById('cashSettingsWrap').style.display=(mode==='cash_amount'||mode==='both')?'':'none';
}
function getAccumulationMode(){
    const checked=document.querySelector('input[name="accumulation_mode"]:checked');
    return checked?checked.value:'none';
}
function setAccumulationMode(mode){
    const radio=document.querySelector(`input[name="accumulation_mode"][value="${mode}"]`);
    if(radio) radio.checked=true;
    updateAccSettingsVisibility(mode||'none');
}

/* ── Form helpers ───────────────────────────────────────── */
function clearForm(){
    document.getElementById('f_scheme_name').value='';
    document.getElementById('f_scheme_code').value='';
    document.getElementById('f_description').value='';
    document.getElementById('f_terms_conditions').value='';
    document.getElementById('f_cash_account_label').value='';
    ['scheme_type','payment_mode'].forEach(k=>{const el=document.getElementById('f_'+k);if(el)el.selectedIndex=0;});
    document.getElementById('f_status').value='active';
    document.getElementById('f_duration_months').value='11';
    document.getElementById('f_bonus_months').value='0';
    document.getElementById('f_sort_order').value='0';
    document.getElementById('f_min_installment').value='';
    document.getElementById('f_max_installment').value='';
    document.getElementById('f_installment_step').value='1';
    document.getElementById('f_wastage_discount_pct').value='0';
    document.getElementById('f_making_discount_pct').value='0';
    document.getElementById('f_bonus_type').value='none';
    document.getElementById('f_bonus_value').value='0';
    document.getElementById('f_min_age').value='';
    document.getElementById('f_max_age').value='';
    document.getElementById('f_early_closure_penalty_pct').value='0';
    document.getElementById('f_is_featured').checked=false;
    document.getElementById('f_kyc_required').checked=true;
    document.getElementById('f_early_closure_allowed').checked=false;
    setAccumulationMode('none');
    toggleBonusValue(); togglePenalty();
    clearErrors();
}
function toggleBonusValue(){
    const v=document.getElementById('f_bonus_type').value;
    document.getElementById('bonusValueWrap').style.display=(v&&v!=='none')?'':'none';
}
function togglePenalty(){
    document.getElementById('penaltyWrap').style.display=document.getElementById('f_early_closure_allowed').checked?'':'none';
}

/* ── Errors ─────────────────────────────────────────────── */
function clearErrors(){
    document.querySelectorAll('.sm-err').forEach(el=>{el.textContent='';el.classList.remove('show');});
    document.querySelectorAll('.sm-fc').forEach(el=>el.classList.remove('input-error'));
}
function showFieldError(field,msg){
    document.getElementById('f_'+field)?.classList.add('input-error');
    const err=document.getElementById('err_'+field);
    if(err){err.textContent=msg;err.classList.add('show');}
}

/* ── Save ───────────────────────────────────────────────── */
function saveScheme(){
    clearErrors();
    const id=document.getElementById('schemeId').value;
    const btn=document.getElementById('saveSchemeBtn');
    const spinner=document.getElementById('modalSpinner');
    const icon=document.getElementById('modalIcon');
    const btnText=document.getElementById('modalBtnText');
    btn.disabled=true;spinner.classList.remove('d-none');icon.classList.add('d-none');
    btnText.textContent=id?'Updating...':'Saving...';

    const payload={
        scheme_name:               document.getElementById('f_scheme_name').value.trim(),
        scheme_code:               document.getElementById('f_scheme_code').value.trim().toUpperCase(),
        scheme_type:               document.getElementById('f_scheme_type').value,
        payment_mode:              document.getElementById('f_payment_mode').value,
        status:                    document.getElementById('f_status').value,
        duration_months:           document.getElementById('f_duration_months').value,
        bonus_months:              document.getElementById('f_bonus_months').value,
        sort_order:                document.getElementById('f_sort_order').value,
        min_installment:           document.getElementById('f_min_installment').value,
        max_installment:           document.getElementById('f_max_installment').value||null,
        installment_step:          document.getElementById('f_installment_step').value,
        wastage_discount_pct:      document.getElementById('f_wastage_discount_pct').value,
        making_discount_pct:       document.getElementById('f_making_discount_pct').value,
        bonus_type:                document.getElementById('f_bonus_type').value,
        bonus_value:               document.getElementById('f_bonus_value').value,
        accumulation_mode:         getAccumulationMode(),
        gold_purity:               document.getElementById('f_gold_purity').value||null,
        cash_account_label:        document.getElementById('f_cash_account_label').value.trim()||null,
        min_age:                   document.getElementById('f_min_age').value||null,
        max_age:                   document.getElementById('f_max_age').value||null,
        early_closure_penalty_pct: document.getElementById('f_early_closure_penalty_pct').value,
        description:               document.getElementById('f_description').value.trim(),
        terms_conditions:          document.getElementById('f_terms_conditions').value.trim(),
        kyc_required:              document.getElementById('f_kyc_required').checked?1:0,
        is_featured:               document.getElementById('f_is_featured').checked?1:0,
        early_closure_allowed:     document.getElementById('f_early_closure_allowed').checked?1:0,
        _token: CSRF,
    };

    const url=id?`${BASE_URL}/${id}`:BASE_URL;
    const method=id?'PUT':'POST';

    fetch(url,{method,headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:JSON.stringify(payload)})
    .then(r=>r.json().then(data=>({status:r.status,data})))
    .then(({status,data})=>{
        btn.disabled=false;spinner.classList.add('d-none');icon.classList.remove('d-none');
        btnText.textContent=id?'Update Scheme':'Save Scheme';
        if(data.status==='success'){
            showToast(data.message,'success');
            getOffcanvas().hide();
            updateTableRow(data.scheme,!!id);
        } else if(data.errors){
            Object.keys(data.errors).forEach(f=>showFieldError(f,data.errors[f][0]));
            showToast('Please fix the errors below.','error');
        } else showToast(data.message||'Something went wrong!','error');
    })
    .catch(()=>{
        btn.disabled=false;spinner.classList.add('d-none');icon.classList.remove('d-none');
        btnText.textContent=id?'Update Scheme':'Save Scheme';
        showToast('Network error. Please try again.','error');
    });
}

/* ── DOM row update ─────────────────────────────────────── */
function updateTableRow(s,isEdit){
    const tbody=document.getElementById('schemeTableBody');
    const nd=document.getElementById('noDataRow');
    if(nd) nd.style.display='none';

    const typeClass={
        fixed_installment:'bg-soft-warning text-warning',
        flexible_installment:'bg-soft-success text-success',
        weight_accumulation:'bg-soft-primary text-primary',
        digi_gold:'bg-soft-info text-info',
    }[s.scheme_type]??'bg-soft-secondary text-secondary';

    const bonusHtml=s.bonus_months>0?`<span class="badge bg-soft-success text-success ms-1">+${s.bonus_months}M</span>`:'';

    let accHtml='<span class="text-muted fs-12">—</span>';
    if(s.accumulation_mode!=='none'){
        accHtml='<div class="vstack gap-1">';
        if(s.accumulates_gold) accHtml+=`<span class="fs-11">🪙 Gold Weight${s.gold_purity?` <span class="badge bg-soft-warning text-warning">${s.gold_purity}</span>`:''}</span>`;
        if(s.accumulates_cash) accHtml+=`<span class="fs-11">💰 ${s.cash_account_label||'Cash Amount'}</span>`;
        accHtml+='</div>';
    }

    const html=`
    <tr class="scheme-row" id="scheme-row-${s.id}" data-status="${s.status}" data-type="${s.scheme_type}" data-acc="${s.accumulation_mode}">
        <td><input type="checkbox" class="checkbox"></td>
        <td class="text-muted fs-12">—</td>
        <td>
            <div class="hstack gap-3">
                <div style="width:38px;height:38px;border-radius:10px;background:${s.type_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px;flex-shrink:0;">
                    ${s.scheme_name.substring(0,2).toUpperCase()}
                </div>
                <div>
                    <div class="fw-semibold">${s.scheme_name}</div>
                    <div class="fs-11 text-muted">${s.scheme_code}</div>
                </div>
            </div>
        </td>
        <td><span class="badge ${typeClass}">${s.scheme_type_label}</span></td>
        <td><span class="fw-semibold">${s.duration_months}M</span>${bonusHtml}</td>
        <td><span class="fw-semibold text-dark">₹${parseFloat(s.min_installment).toFixed(2)}</span><div class="fs-11 text-muted">${s.payment_mode_label}</div></td>
        <td>${accHtml}</td>
        <td>
            ${s.wastage_discount_pct>0?`<div class="fs-11"><i class="feather-tag text-success me-1"></i>${s.wastage_discount_pct}% Wastage</div>`:''}
            ${s.making_discount_pct>0?`<div class="fs-11"><i class="feather-scissors text-primary me-1"></i>${s.making_discount_pct}% Making</div>`:''}
            ${s.bonus_type_label!=='None'?`<div class="fs-11"><i class="feather-gift text-warning me-1"></i>${s.bonus_type_label}</div>`:''}
        </td>
        <td>
            <a href="javascript:void(0);" onclick="toggleStatus(${s.id},this)" title="Click to toggle">
                <span class="badge ${s.status_badge_class} status-badge">${s.status.charAt(0).toUpperCase()+s.status.slice(1)}</span>
            </a>
        </td>
        <td>
            <div class="hstack gap-2 justify-content-end">
                <a href="javascript:void(0);" class="avatar-text avatar-md" onclick="openEditCanvas(${s.id})" title="Edit"><i class="feather feather-edit-3"></i></a>
                <a href="javascript:void(0);" class="avatar-text avatar-md text-danger" onclick="deleteScheme(${s.id})" title="Delete"><i class="feather feather-trash-2"></i></a>
            </div>
        </td>
    </tr>`;

    if(isEdit){const ex=document.getElementById(`scheme-row-${s.id}`);if(ex)ex.outerHTML=html;}
    else tbody.insertAdjacentHTML('afterbegin',html);
    filterAndPaginate();
}

/* ── Delete ─────────────────────────────────────────────── */
function deleteScheme(id){
    if(!confirm('Are you sure you want to delete this scheme?'))return;
    fetch(`${BASE_URL}/${id}`,{method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){document.getElementById(`scheme-row-${id}`)?.remove();showToast(data.message,'success');filterAndPaginate();}
        else showToast(data.message,'error');
    }).catch(()=>showToast('Something went wrong!','error'));
}

/* ── Toggle status ──────────────────────────────────────── */
function toggleStatus(id,el){
    fetch(`${BASE_URL}/${id}/toggle-status`,{method:'PATCH',headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}})
    .then(r=>r.json()).then(data=>{
        if(data.status==='success'){
            const badge=el.querySelector('.status-badge');
            const row=document.getElementById(`scheme-row-${id}`);
            const ns=data.new_status;
            const cls=ns==='active'?'bg-soft-success text-success':ns==='draft'?'bg-soft-warning text-warning':'bg-soft-danger text-danger';
            badge.className=`badge ${cls} status-badge`;
            badge.textContent=ns.charAt(0).toUpperCase()+ns.slice(1);
            row.dataset.status=ns;
            showToast(data.message,'success');
        }
    }).catch(()=>showToast('Something went wrong!','error'));
}

/* ── Checkbox all ───────────────────────────────────────── */
document.getElementById('checkAll').addEventListener('change',function(){
    document.querySelectorAll('.checkbox').forEach(cb=>cb.checked=this.checked);
});

/* ── Filter + pagination ────────────────────────────────── */
function getAllRows(){return Array.from(document.querySelectorAll('.scheme-row'));}
function filterAndPaginate(){
    const search=document.getElementById('searchInput').value.toLowerCase();
    const perPage=parseInt(document.getElementById('perPageSelect').value);
    const allRows=getAllRows();
    const filtered=allRows.filter(row=>
        (!search||row.textContent.toLowerCase().includes(search))&&
        (activeStatus==='all'||row.dataset.status===activeStatus)&&
        (activeType==='all'||row.dataset.type===activeType)&&
        (activeAcc==='all'||row.dataset.acc===activeAcc)
    );
    allRows.forEach(r=>r.style.display='none');
    const total=filtered.length,totalPages=Math.ceil(total/perPage)||1;
    if(currentPage>totalPages)currentPage=1;
    const start=(currentPage-1)*perPage,end=Math.min(start+perPage,total);
    filtered.forEach((r,i)=>r.style.display=(i>=start&&i<end)?'':'none');
    const nd=document.getElementById('noDataRow');if(nd)nd.style.display=total===0?'':'none';
    document.getElementById('showFrom').textContent=total===0?0:start+1;
    document.getElementById('showTo').textContent=end;
    document.getElementById('totalRows').textContent=total;
    renderPagination(totalPages);
}
function renderPagination(totalPages){
    const ul=document.getElementById('paginationLinks');ul.innerHTML='';
    const mkLi=(label,page,disabled,active)=>{
        const li=document.createElement('li');
        li.className=`page-item ${disabled?'disabled':''} ${active?'active':''}`;
        li.innerHTML=`<a class="page-link" href="javascript:void(0);">${label}</a>`;
        if(!disabled)li.addEventListener('click',()=>{currentPage=page;filterAndPaginate();});
        return li;
    };
    ul.appendChild(mkLi('«',currentPage-1,currentPage===1,false));
    for(let i=1;i<=totalPages;i++)ul.appendChild(mkLi(i,i,false,i===currentPage));
    ul.appendChild(mkLi('»',currentPage+1,currentPage===totalPages,false));
}
document.getElementById('searchInput').addEventListener('input',()=>{currentPage=1;filterAndPaginate();});
document.getElementById('perPageSelect').addEventListener('change',()=>{currentPage=1;filterAndPaginate();});
document.querySelectorAll('.filter-status').forEach(el=>el.addEventListener('click',function(){activeStatus=this.dataset.status;currentPage=1;filterAndPaginate();}));
document.querySelectorAll('.filter-type').forEach(el=>el.addEventListener('click',function(){activeType=this.dataset.type;currentPage=1;filterAndPaginate();}));
document.querySelectorAll('.filter-acc').forEach(el=>el.addEventListener('click',function(){activeAcc=this.dataset.acc;currentPage=1;filterAndPaginate();}));

/* ── CSV Export ─────────────────────────────────────────── */
function exportCSV(){
    const rows=getAllRows().filter(r=>r.style.display!=='none');
    let csv='Scheme Name,Code,Type,Duration,Min Installment,Accumulation,Status\n';
    rows.forEach(row=>{
        const c=row.querySelectorAll('td');
        csv+=[c[2]?.textContent.trim(),c[3]?.textContent.trim(),c[4]?.textContent.trim(),
              c[5]?.textContent.trim(),c[6]?.textContent.trim(),c[8]?.textContent.trim()]
            .map(v=>`"${(v||'').replace(/"/g,'""')}"`).join(',')+'\n';
    });
    const a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
    a.download='gold_schemes.csv';a.click();
}

document.addEventListener('DOMContentLoaded',()=>{
    initAccCards();
    filterAndPaginate();
});
</script>
@endpush