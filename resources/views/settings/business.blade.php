{{-- resources/views/settings/business.blade.php --}}
@extends('layouts.app')
@section('title', 'Business Settings')

@section('content')

{{-- ── Toast ── --}}
<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ════════════════════════════════════════════════════════════════════
     OFFCANVAS 1 — Basic Info  (name, email, phone, website)
════════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="basicInfoCanvas" style="width:480px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-briefcase me-2 text-primary"></i>Basic Information
            </h5>
            <small class="text-muted">Business name, contact & web</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="basicInfoForm" enctype="multipart/form-data" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">Business Name <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-briefcase"></i></span>
                    <input type="text" id="business_name" name="business_name" class="form-control"
                           value="{{ old('business_name', $settings->business_name) }}"
                           placeholder="My Jewellery Shop" required>
                </div>
                <div class="field-error" id="business_nameError"></div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-mail"></i></span>
                    <input type="email" id="bi_email" name="email" class="form-control"
                           value="{{ $settings->email }}" placeholder="info@shop.com">
                </div>
                <div class="field-error" id="emailError"></div>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-phone"></i></span>
                        <input type="text" id="bi_phone" name="phone" class="form-control"
                               value="{{ $settings->phone }}" placeholder="+91 99999 99999">
                    </div>
                    <div class="field-error" id="phoneError"></div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Alternate Phone</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-phone-call"></i></span>
                        <input type="text" id="bi_alt_phone" name="alternate_phone" class="form-control"
                               value="{{ $settings->alternate_phone }}" placeholder="+91 88888 88888">
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Website</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-globe"></i></span>
                    <input type="url" id="bi_website" name="website" class="form-control"
                           value="{{ $settings->website }}" placeholder="https://yourshop.com">
                </div>
                <div class="field-error" id="websiteError"></div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-fill" id="basicInfoBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="basicInfoSpinner"></span>
                    <i class="feather-save me-1"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════════
     OFFCANVAS 2 — Address
════════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="addressCanvas" style="width:480px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-map-pin me-2 text-success"></i>Business Address
            </h5>
            <small class="text-muted">Physical location of your business</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="addressForm" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">Address Line 1</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-map-pin"></i></span>
                    <input type="text" id="address_line1" name="address_line1" class="form-control"
                           value="{{ $settings->address_line1 }}" placeholder="Shop No, Street">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Address Line 2</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-map"></i></span>
                    <input type="text" id="address_line2" name="address_line2" class="form-control"
                           value="{{ $settings->address_line2 }}" placeholder="Area, Landmark">
                </div>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">City</label>
                    <input type="text" id="addr_city" name="city" class="form-control"
                           value="{{ $settings->city }}" placeholder="City">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">State</label>
                    <input type="text" id="addr_state" name="state" class="form-control"
                           value="{{ $settings->state }}" placeholder="State">
                </div>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Pincode</label>
                    <input type="text" id="addr_pincode" name="pincode" class="form-control"
                           value="{{ $settings->pincode }}" placeholder="600001">
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Country</label>
                    <input type="text" id="addr_country" name="country" class="form-control"
                           value="{{ $settings->country ?? 'India' }}" placeholder="India">
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-success flex-fill" id="addressBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="addressSpinner"></span>
                    <i class="feather-save me-1"></i> Save Address
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════════
     OFFCANVAS 3 — Tax / Registration
════════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="taxCanvas" style="width:480px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-shield me-2 text-warning"></i>Tax & Registration
            </h5>
            <small class="text-muted">GSTIN, PAN and legal info</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="taxForm" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">GSTIN</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-file-text"></i></span>
                    <input type="text" id="tax_gstin" name="gstin" class="form-control text-uppercase"
                           value="{{ $settings->gstin }}" placeholder="22AAAAA0000A1Z5" maxlength="15">
                </div>
                <div class="fs-11 text-muted mt-1">15-character GST Identification Number</div>
                <div class="field-error" id="gstinError"></div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">PAN Number</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-credit-card"></i></span>
                    <input type="text" id="tax_pan" name="pan" class="form-control text-uppercase"
                           value="{{ $settings->pan }}" placeholder="AAAAA0000A" maxlength="10">
                </div>
                <div class="fs-11 text-muted mt-1">10-character Permanent Account Number</div>
                <div class="field-error" id="panError"></div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-warning flex-fill text-dark" id="taxBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="taxSpinner"></span>
                    <i class="feather-save me-1"></i> Save Tax Info
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════════
     OFFCANVAS 4 — Logo & Stamp
════════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="logoCanvas" style="width:480px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-image me-2 text-purple"></i>Logo & Stamp
            </h5>
            <small class="text-muted">Upload business logo and stamp image</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="logoForm" enctype="multipart/form-data" novalidate>
            @csrf

            {{-- Logo Upload --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">Business Logo</label>
                <div class="upload-zone" id="logoZone" onclick="document.getElementById('logoInput').click()">
                    <div id="logoPreviewWrap">
                        @if($settings->logo_url)
                        <img src="{{ $settings->logo_url }}" id="logoPreviewImg"
                             class="upload-preview-img" alt="Logo">
                        <button type="button" class="upload-remove-btn" id="logoRemoveBtn"
                                onclick="event.stopPropagation();removeLogo()">✕</button>
                        @else
                        <div id="logoPlaceholder" class="upload-placeholder">
                            <i class="feather-image fs-30 text-muted d-block mb-2"></i>
                            <div class="fw-semibold fs-13">Click to upload logo</div>
                            <div class="fs-12 text-muted">JPG, PNG, SVG — max 2MB</div>
                        </div>
                        @endif
                    </div>
                </div>
                <input type="file" id="logoInput" name="logo"
                       accept="image/*" class="d-none"
                       onchange="previewImage(this,'logoPreviewWrap','logo')">
                <input type="hidden" id="remove_logo" name="remove_logo" value="0">
                <div class="field-error" id="logoError"></div>
            </div>

            {{-- Stamp Upload --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">Stamp / Seal</label>
                <div class="upload-zone" id="stampZone" onclick="document.getElementById('stampInput').click()">
                    <div id="stampPreviewWrap">
                        @if($settings->stamp_url)
                        <img src="{{ $settings->stamp_url }}" id="stampPreviewImg"
                             class="upload-preview-img" alt="Stamp">
                        <button type="button" class="upload-remove-btn" id="stampRemoveBtn"
                                onclick="event.stopPropagation();removeStamp()">✕</button>
                        @else
                        <div id="stampPlaceholder" class="upload-placeholder">
                            <i class="feather-circle fs-30 text-muted d-block mb-2"></i>
                            <div class="fw-semibold fs-13">Click to upload stamp</div>
                            <div class="fs-12 text-muted">JPG, PNG, SVG — max 2MB</div>
                        </div>
                        @endif
                    </div>
                </div>
                <input type="file" id="stampInput" name="stamp"
                       accept="image/*" class="d-none"
                       onchange="previewImage(this,'stampPreviewWrap','stamp')">
                <input type="hidden" id="remove_stamp" name="remove_stamp" value="0">
                <div class="field-error" id="stampError"></div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-fill" id="logoBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="logoSpinner"></span>
                    <i class="feather-upload me-1"></i> Upload Images
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════════
     OFFCANVAS 5 — Invoice & Locale Settings
════════════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="invoiceCanvas" style="width:480px;">
    <div class="offcanvas-header border-bottom py-3">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0">
                <i class="feather-settings me-2 text-secondary"></i>Invoice & Locale
            </h5>
            <small class="text-muted">Prefix, footer, currency, timezone</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="invoiceForm" novalidate>
            @csrf

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Invoice Prefix</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-tag"></i></span>
                        <input type="text" id="inv_prefix" name="invoice_prefix" class="form-control"
                               value="{{ $settings->invoice_prefix ?? 'INV' }}" placeholder="INV" maxlength="20">
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Currency Symbol</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-dollar-sign"></i></span>
                        <input type="text" id="inv_symbol" name="currency_symbol" class="form-control"
                               value="{{ $settings->currency_symbol ?? '₹' }}" placeholder="₹" maxlength="10">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Currency Code</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-credit-card"></i></span>
                        <input type="text" id="inv_currency" name="currency" class="form-control"
                               value="{{ $settings->currency ?? 'INR' }}" placeholder="INR" maxlength="10">
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Date Format</label>
                    <select id="inv_date_format" name="date_format" class="form-control">
                        @foreach(['d M Y' => '24 Jan 2025','d/m/Y' => '24/01/2025','m/d/Y' => '01/24/2025','Y-m-d' => '2025-01-24'] as $fmt => $lbl)
                        <option value="{{ $fmt }}" {{ ($settings->date_format ?? 'd M Y') === $fmt ? 'selected' : '' }}>
                            {{ $lbl }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Timezone</label>
                <select id="inv_timezone" name="timezone" class="form-control">
                    @foreach(\DateTimeZone::listIdentifiers() as $tz)
                    <option value="{{ $tz }}" {{ ($settings->timezone ?? 'Asia/Kolkata') === $tz ? 'selected' : '' }}>
                        {{ $tz }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Invoice Footer Text</label>
                <textarea id="inv_footer" name="invoice_footer" class="form-control" rows="2"
                          placeholder="Thank you for your business!">{{ $settings->invoice_footer }}</textarea>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Terms & Conditions</label>
                <textarea id="inv_terms" name="terms_conditions" class="form-control" rows="3"
                          placeholder="Goods once sold will not be returned...">{{ $settings->terms_conditions }}</textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill"
                        data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-secondary flex-fill" id="invoiceBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="invoiceSpinner"></span>
                    <i class="feather-save me-1"></i> Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ PAGE HEADER ══ --}}
<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Business Settings</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Settings</li>
            <li class="breadcrumb-item">Business</li>
        </ul>
    </div>
</div>

{{-- ══ CONTENT ══ --}}
<div class="main-content">

    {{-- ── Business Identity Hero Card ── --}}
    <div class="biz-hero-card mb-4">
        <div class="biz-hero-left">
            <div class="biz-logo-wrap" id="heroLogoWrap">
                @if($settings->logo_url)
                    <img src="{{ $settings->logo_url }}" id="heroLogoImg" class="biz-logo-img" alt="Logo">
                @else
                    <div class="biz-logo-placeholder" id="heroLogoPlaceholder">
                        <i class="feather-briefcase"></i>
                    </div>
                @endif
            </div>
            <div class="biz-hero-info">
                <h4 class="biz-name" id="heroBizName">{{ $settings->business_name }}</h4>
                @if($settings->email)
                <div class="biz-meta" id="heroBizEmail">
                    <i class="feather-mail"></i> {{ $settings->email }}
                </div>
                @endif
                @if($settings->phone)
                <div class="biz-meta" id="heroBizPhone">
                    <i class="feather-phone"></i> {{ $settings->phone }}
                </div>
                @endif
                @if($settings->full_address)
                <div class="biz-meta text-muted" id="heroBizAddress" style="color:rgba(255,255,255,.75)!important;">
                    <i class="feather-map-pin"></i> {{ $settings->full_address }}
                </div>
                @endif
            </div>
        </div>
        @if($settings->gstin)
        <div class="biz-hero-right">
            <span class="gstin-badge">GST: {{ $settings->gstin }}</span>
        </div>
        @endif
    </div>

    {{-- ── Settings Cards Grid ── --}}
    <div class="row g-3">

        {{-- Basic Info --}}
        <div class="col-lg-6">
            <div class="settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="background:#eff6ff;color:#3b82f6;">
                        <i class="feather-briefcase"></i>
                    </div>
                    <div>
                        <div class="settings-card-title">Basic Information</div>
                        <div class="settings-card-sub">Name, email, phone, website</div>
                    </div>
                    <button class="settings-edit-btn ms-auto"
                            data-bs-toggle="offcanvas" data-bs-target="#basicInfoCanvas">
                        <i class="feather-edit-2"></i> Edit
                    </button>
                </div>
                <div class="settings-card-body">
                    <div class="sinfo-row">
                        <span class="sinfo-label">Business Name</span>
                        <span class="sinfo-val fw-semibold" id="cardBizName">{{ $settings->business_name ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Email</span>
                        <span class="sinfo-val" id="cardEmail">{{ $settings->email ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Phone</span>
                        <span class="sinfo-val" id="cardPhone">{{ $settings->phone ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Alt. Phone</span>
                        <span class="sinfo-val" id="cardAltPhone">{{ $settings->alternate_phone ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Website</span>
                        <span class="sinfo-val" id="cardWebsite">
                            @if($settings->website)
                            <a href="{{ $settings->website }}" target="_blank" class="text-primary">
                                {{ $settings->website }}
                            </a>
                            @else —
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Address --}}
        <div class="col-lg-6">
            <div class="settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="background:#f0fdf4;color:#10b981;">
                        <i class="feather-map-pin"></i>
                    </div>
                    <div>
                        <div class="settings-card-title">Business Address</div>
                        <div class="settings-card-sub">Shop location & pincode</div>
                    </div>
                    <button class="settings-edit-btn ms-auto"
                            data-bs-toggle="offcanvas" data-bs-target="#addressCanvas">
                        <i class="feather-edit-2"></i> Edit
                    </button>
                </div>
                <div class="settings-card-body">
                    <div class="sinfo-row">
                        <span class="sinfo-label">Line 1</span>
                        <span class="sinfo-val" id="cardAddr1">{{ $settings->address_line1 ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Line 2</span>
                        <span class="sinfo-val" id="cardAddr2">{{ $settings->address_line2 ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">City / State</span>
                        <span class="sinfo-val" id="cardCityState">
                            {{ collect([$settings->city, $settings->state])->filter()->implode(', ') ?: '—' }}
                        </span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Pincode</span>
                        <span class="sinfo-val" id="cardPincode">{{ $settings->pincode ?: '—' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Country</span>
                        <span class="sinfo-val" id="cardCountry">{{ $settings->country ?: '—' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tax / GST --}}
        <div class="col-lg-6">
            <div class="settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="background:#fffbeb;color:#f59e0b;">
                        <i class="feather-shield"></i>
                    </div>
                    <div>
                        <div class="settings-card-title">Tax & Registration</div>
                        <div class="settings-card-sub">GSTIN, PAN number</div>
                    </div>
                    <button class="settings-edit-btn ms-auto"
                            data-bs-toggle="offcanvas" data-bs-target="#taxCanvas">
                        <i class="feather-edit-2"></i> Edit
                    </button>
                </div>
                <div class="settings-card-body">
                    <div class="sinfo-row">
                        <span class="sinfo-label">GSTIN</span>
                        <span class="sinfo-val fw-semibold font-mono" id="cardGstin">
                            {{ $settings->gstin ?: '—' }}
                        </span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">PAN</span>
                        <span class="sinfo-val fw-semibold font-mono" id="cardPan">
                            {{ $settings->pan ?: '—' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Logo & Stamp --}}
        <div class="col-lg-6">
            <div class="settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="background:#faf5ff;color:#8b5cf6;">
                        <i class="feather-image"></i>
                    </div>
                    <div>
                        <div class="settings-card-title">Logo & Stamp</div>
                        <div class="settings-card-sub">Business logo and seal image</div>
                    </div>
                    <button class="settings-edit-btn ms-auto"
                            data-bs-toggle="offcanvas" data-bs-target="#logoCanvas">
                        <i class="feather-edit-2"></i> Edit
                    </button>
                </div>
                <div class="settings-card-body">
                    <div class="d-flex gap-4 py-2">
                        <div class="text-center">
                            <div class="logo-thumb" id="cardLogoThumb">
                                @if($settings->logo_url)
                                    <img src="{{ $settings->logo_url }}" alt="Logo">
                                @else
                                    <span class="text-muted fs-11">No Logo</span>
                                @endif
                            </div>
                            <div class="fs-11 text-muted mt-1">Logo</div>
                        </div>
                        <div class="text-center">
                            <div class="logo-thumb" id="cardStampThumb">
                                @if($settings->stamp_url)
                                    <img src="{{ $settings->stamp_url }}" alt="Stamp">
                                @else
                                    <span class="text-muted fs-11">No Stamp</span>
                                @endif
                            </div>
                            <div class="fs-11 text-muted mt-1">Stamp</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Invoice & Locale --}}
        <div class="col-lg-6">
            <div class="settings-card">
                <div class="settings-card-header">
                    <div class="settings-card-icon" style="background:#f0f4ff;color:#6366f1;">
                        <i class="feather-settings"></i>
                    </div>
                    <div>
                        <div class="settings-card-title">Invoice & Locale</div>
                        <div class="settings-card-sub">Prefix, currency, timezone</div>
                    </div>
                    <button class="settings-edit-btn ms-auto"
                            data-bs-toggle="offcanvas" data-bs-target="#invoiceCanvas">
                        <i class="feather-edit-2"></i> Edit
                    </button>
                </div>
                <div class="settings-card-body">
                    <div class="sinfo-row">
                        <span class="sinfo-label">Invoice Prefix</span>
                        <span class="sinfo-val" id="cardPrefix">{{ $settings->invoice_prefix ?: 'INV' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Currency</span>
                        <span class="sinfo-val" id="cardCurrency">
                            {{ $settings->currency_symbol }} ({{ $settings->currency }})
                        </span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Date Format</span>
                        <span class="sinfo-val" id="cardDateFmt">{{ $settings->date_format ?: 'd M Y' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Timezone</span>
                        <span class="sinfo-val fs-12" id="cardTimezone">{{ $settings->timezone ?: 'Asia/Kolkata' }}</span>
                    </div>
                    <div class="sinfo-row">
                        <span class="sinfo-label">Invoice Footer</span>
                        <span class="sinfo-val fs-12 text-muted" id="cardFooter">
                            {{ Str::limit($settings->invoice_footer, 50) ?: '—' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
/* ── Toast ─────────────────────────────────────────────── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:420px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6;}
/* ── Field errors ───────────────────────────────────────── */
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none;}
.field-error.show{display:block;}
.form-control.input-error{border-color:#ef4444!important;}
/* ── Hero card ──────────────────────────────────────────── */
.biz-hero-card{background:linear-gradient(135deg,#1e3a5f,#2a5298);border-radius:16px;padding:28px 32px;display:flex;align-items:center;justify-content:space-between;color:#fff;box-shadow:0 8px 32px rgba(30,58,95,.3);}
.biz-hero-left{display:flex;align-items:center;gap:20px;}
.biz-logo-wrap{width:80px;height:80px;border-radius:14px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;border:2px solid rgba(255,255,255,.25);}
.biz-logo-img{width:100%;height:100%;object-fit:contain;padding:6px;}
.biz-logo-placeholder{display:flex;align-items:center;justify-content:center;width:100%;height:100%;color:rgba(255,255,255,.5);font-size:28px;}
.biz-name{font-size:20px;font-weight:700;margin:0 0 4px;color:#fff;}
.biz-meta{font-size:13px;color:rgba(255,255,255,.75);display:flex;align-items:center;gap:6px;margin-top:2px;}
.biz-meta i{font-size:12px;opacity:.7;}
.gstin-badge{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.3);color:#fff;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;font-family:monospace;}
/* ── Settings cards ─────────────────────────────────────── */
.settings-card{background:#fff;border-radius:12px;border:1px solid #e8edf2;box-shadow:0 1px 6px rgba(0,0,0,.05);overflow:hidden;height:100%;}
.settings-card-header{display:flex;align-items:center;gap:12px;padding:16px 18px;border-bottom:1px solid #f0f4f8;}
.settings-card-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
.settings-card-title{font-size:14px;font-weight:700;color:#1e293b;}
.settings-card-sub{font-size:11px;color:#94a3b8;margin-top:1px;}
.settings-edit-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:8px;font-size:12px;font-weight:500;background:#f1f5f9;color:#374151;border:1px solid #e2e8f0;cursor:pointer;transition:all .15s;white-space:nowrap;}
.settings-edit-btn:hover{background:#e2e8f0;color:#1e293b;}
.settings-card-body{padding:8px 0;}
.sinfo-row{display:flex;justify-content:space-between;align-items:flex-start;padding:7px 18px;font-size:13px;border-bottom:1px solid #f8fafc;}
.sinfo-row:last-child{border-bottom:none;}
.sinfo-row:hover{background:#f8fafc;}
.sinfo-label{color:#6b7280;flex-shrink:0;margin-right:10px;min-width:90px;}
.sinfo-val{text-align:right;color:#1e293b;font-weight:500;word-break:break-word;}
.font-mono{font-family:'Courier New',monospace;font-size:12px;letter-spacing:.5px;}
/* ── Logo thumbs ─────────────────────────────────────────── */
.logo-thumb{width:80px;height:80px;border-radius:10px;border:2px dashed #e2e8f0;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#f8fafc;}
.logo-thumb img{width:100%;height:100%;object-fit:contain;padding:4px;}
/* ── Upload zone ─────────────────────────────────────────── */
.upload-zone{border:2px dashed #cbd5e1;border-radius:12px;padding:20px;text-align:center;cursor:pointer;transition:all .2s;background:#f8fafc;min-height:120px;display:flex;align-items:center;justify-content:center;position:relative;}
.upload-zone:hover{border-color:#3b82f6;background:#eff6ff;}
.upload-placeholder{text-align:center;}
.upload-preview-img{max-height:100px;max-width:100%;object-fit:contain;border-radius:8px;}
.upload-remove-btn{position:absolute;top:8px;right:8px;background:#ef4444;color:#fff;border:none;border-radius:50%;width:24px;height:24px;font-size:12px;cursor:pointer;display:flex;align-items:center;justify-content:center;z-index:2;}
/* ── Offcanvas shadow ────────────────────────────────────── */
.offcanvas-end{box-shadow:-8px 0 32px rgba(0,0,0,.12);}
@media(max-width:768px){.biz-hero-card{flex-direction:column;align-items:flex-start;gap:16px;}.biz-hero-left{flex-direction:column;align-items:flex-start;}}
</style>
@endpush

@push('scripts')
<script>
const SAVE_URL = "{{ route('settings.business.update') }}";
const CSRF     = document.querySelector('meta[name="csrf-token"]').content;

/* ── Toast ─────────────────────────────────────────────────── */
let toastTimer;
function showToast(msg, type = 'success') {
    const t = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    t.className = 'ajax-toast ' + (type === 'success' ? 'toast-success' : 'toast-error');
    document.getElementById('toastIcon').textContent = type === 'success' ? '✅' : '❌';
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 4500);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

/* ── Field errors ──────────────────────────────────────────── */
function clearErrors() {
    document.querySelectorAll('.field-error').forEach(e => { e.textContent = ''; e.classList.remove('show'); });
    document.querySelectorAll('.form-control').forEach(e => e.classList.remove('input-error'));
}
function showFieldError(fId, msg) {
    document.getElementById(fId)?.classList.add('input-error');
    const e = document.getElementById(fId + 'Error');
    if (e) { e.textContent = msg; e.classList.add('show'); }
}

/* ── Generic AJAX save with FormData ──────────────────────── */
function saveForm(formId, btnId, spinnerId, canvasId, onSuccess) {
    clearErrors();
    const form    = document.getElementById(formId);
    const btn     = document.getElementById(btnId);
    const spinner = document.getElementById(spinnerId);
    const fd      = new FormData(form);
    fd.append('_method', 'POST'); // controller uses POST

    btn.disabled = true; spinner.classList.remove('d-none');

    fetch(SAVE_URL, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: fd,
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        btn.disabled = false; spinner.classList.add('d-none');
        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById(canvasId))?.hide();
            if (onSuccess) onSuccess(d);
        } else if (d.errors) {
            Object.keys(d.errors).forEach(f => showFieldError(f, d.errors[f][0]));
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(d.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false; spinner.classList.add('d-none');
        showToast('Something went wrong.', 'error');
    });
}

/* ── Basic Info form ───────────────────────────────────────── */
document.getElementById('basicInfoForm').addEventListener('submit', function (e) {
    e.preventDefault();
    saveForm('basicInfoForm', 'basicInfoBtn', 'basicInfoSpinner', 'basicInfoCanvas', (d) => {
        // update hero card & summary card live
        const name  = document.getElementById('business_name').value;
        const email = document.getElementById('bi_email').value;
        const phone = document.getElementById('bi_phone').value;
        document.getElementById('heroBizName').textContent  = name;
        document.getElementById('cardBizName').textContent  = name || '—';
        document.getElementById('cardEmail').textContent    = email || '—';
        document.getElementById('cardPhone').textContent    = phone || '—';
        document.getElementById('cardAltPhone').textContent = document.getElementById('bi_alt_phone').value || '—';
        if (email) document.getElementById('heroBizEmail').innerHTML = `<i class="feather-mail"></i> ${email}`;
        if (phone) document.getElementById('heroBizPhone').innerHTML = `<i class="feather-phone"></i> ${phone}`;
    });
});

/* ── Address form ──────────────────────────────────────────── */
document.getElementById('addressForm').addEventListener('submit', function (e) {
    e.preventDefault();
    saveForm('addressForm', 'addressBtn', 'addressSpinner', 'addressCanvas', () => {
        const l1  = document.getElementById('address_line1').value;
        const l2  = document.getElementById('address_line2').value;
        const city= document.getElementById('addr_city').value;
        const state=document.getElementById('addr_state').value;
        const pin = document.getElementById('addr_pincode').value;
        const cty = document.getElementById('addr_country').value;
        document.getElementById('cardAddr1').textContent     = l1 || '—';
        document.getElementById('cardAddr2').textContent     = l2 || '—';
        document.getElementById('cardCityState').textContent = [city, state].filter(Boolean).join(', ') || '—';
        document.getElementById('cardPincode').textContent   = pin || '—';
        document.getElementById('cardCountry').textContent   = cty || '—';
        const fullAddr = [l1,l2,city,state,pin,cty].filter(Boolean).join(', ');
        const ha = document.getElementById('heroBizAddress');
        if (ha) ha.innerHTML = `<i class="feather-map-pin"></i> ${fullAddr}`;
    });
});

/* ── Tax form ──────────────────────────────────────────────── */
document.getElementById('taxForm').addEventListener('submit', function (e) {
    e.preventDefault();
    saveForm('taxForm', 'taxBtn', 'taxSpinner', 'taxCanvas', () => {
        document.getElementById('cardGstin').textContent = document.getElementById('tax_gstin').value.toUpperCase() || '—';
        document.getElementById('cardPan').textContent   = document.getElementById('tax_pan').value.toUpperCase() || '—';
    });
});

/* ── Logo form ─────────────────────────────────────────────── */
document.getElementById('logoForm').addEventListener('submit', function (e) {
    e.preventDefault();
    saveForm('logoForm', 'logoBtn', 'logoSpinner', 'logoCanvas', (d) => {
        if (d.logo_url) {
            // update hero logo
            const heroWrap = document.getElementById('heroLogoWrap');
            heroWrap.innerHTML = `<img src="${d.logo_url}" class="biz-logo-img" alt="Logo">`;
            // update card thumb
            document.getElementById('cardLogoThumb').innerHTML = `<img src="${d.logo_url}" alt="Logo">`;
        }
        if (d.stamp_url) {
            document.getElementById('cardStampThumb').innerHTML = `<img src="${d.stamp_url}" alt="Stamp">`;
        }
    });
});

/* ── Invoice form ──────────────────────────────────────────── */
document.getElementById('invoiceForm').addEventListener('submit', function (e) {
    e.preventDefault();
    saveForm('invoiceForm', 'invoiceBtn', 'invoiceSpinner', 'invoiceCanvas', () => {
        document.getElementById('cardPrefix').textContent   = document.getElementById('inv_prefix').value || '—';
        const sym = document.getElementById('inv_symbol').value;
        const cur = document.getElementById('inv_currency').value;
        document.getElementById('cardCurrency').textContent = `${sym} (${cur})`;
        document.getElementById('cardDateFmt').textContent  = document.getElementById('inv_date_format').value || '—';
        document.getElementById('cardTimezone').textContent = document.getElementById('inv_timezone').value || '—';
        const ft = document.getElementById('inv_footer').value;
        document.getElementById('cardFooter').textContent   = ft.length > 50 ? ft.substring(0,50)+'…' : ft || '—';
    });
});

/* ── Image preview ─────────────────────────────────────────── */
function previewImage(input, wrapId, type) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        const wrap = document.getElementById(wrapId);
        wrap.innerHTML = `
            <img src="${e.target.result}" class="upload-preview-img" id="${type}PreviewImg">
            <button type="button" class="upload-remove-btn"
                    onclick="event.stopPropagation();remove${type.charAt(0).toUpperCase()+type.slice(1)}()">✕</button>`;
        document.getElementById(`remove_${type}`).value = '0';
    };
    reader.readAsDataURL(input.files[0]);
}

function removeLogo() {
    document.getElementById('logoPreviewWrap').innerHTML = `
        <div class="upload-placeholder">
            <i class="feather-image fs-30 text-muted d-block mb-2"></i>
            <div class="fw-semibold fs-13">Click to upload logo</div>
            <div class="fs-12 text-muted">JPG, PNG, SVG — max 2MB</div>
        </div>`;
    document.getElementById('logoInput').value  = '';
    document.getElementById('remove_logo').value = '1';
}

function removeStamp() {
    document.getElementById('stampPreviewWrap').innerHTML = `
        <div class="upload-placeholder">
            <i class="feather-circle fs-30 text-muted d-block mb-2"></i>
            <div class="fw-semibold fs-13">Click to upload stamp</div>
            <div class="fs-12 text-muted">JPG, PNG, SVG — max 2MB</div>
        </div>`;
    document.getElementById('stampInput').value   = '';
    document.getElementById('remove_stamp').value = '1';
}

// GSTIN / PAN auto-uppercase
document.getElementById('tax_gstin').addEventListener('input', function(){ this.value = this.value.toUpperCase(); });
document.getElementById('tax_pan').addEventListener('input',   function(){ this.value = this.value.toUpperCase(); });
</script>
@endpush