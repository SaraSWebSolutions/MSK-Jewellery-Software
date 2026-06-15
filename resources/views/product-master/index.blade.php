{{-- resources/views/product-master/index.blade.php --}}
@extends('layouts.app')
@section('title', 'Product')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title">
            <h5 class="m-b-10">Product</h5>
        </div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Product</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <div class="d-flex align-items-center gap-2">

            {{-- Export --}}
            <div class="dropdown">
                <a class="btn btn-icon btn-light-brand" data-bs-toggle="dropdown">
                    <i class="feather-paperclip"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <a href="javascript:void(0);" class="dropdown-item" onclick="exportCSV()">
                        <i class="bi bi-filetype-csv me-3"></i>CSV
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="javascript:void(0);" class="dropdown-item" onclick="window.print()">
                        <i class="bi bi-printer me-3"></i>Print
                    </a>
                </div>
            </div>

            @can('create product-master')
            <button type="button" class="btn btn-primary" onclick="openCreateCanvas()">
                <i class="feather-plus me-2"></i>Add Product
            </button>
            @endcan
        </div>
    </div>
</div>

{{-- ── Select2 Filter Bar ──────────────────────────────────────────────────── --}}
{{-- Filter Bar with labels --}}
<div class="filter-bar">
    <div class="d-flex align-items-end gap-2 flex-wrap">
        <div class="flex-shrink-0" style="padding-bottom:2px;line-height:38px;">
            <span class="text-muted fs-12 fw-semibold"><i class="feather-sliders me-1"></i>Filter:</span>
        </div>
        <div class="filter-select2-wrap" style="width:130px;">
            <label class="filter-label">Status</label>
            <select id="filterStatus" class="filter-select2">
                <option value="">All</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div class="filter-select2-wrap" style="width:160px;">
            <label class="filter-label">Product Category</label>
            <select id="filterCategory" class="filter-select2">
                <option value="">All</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-select2-wrap" style="width:160px;">
            <label class="filter-label">Product Type</label>
            <select id="filterType" class="filter-select2">
                <option value="">All</option>
                @foreach($productTypes as $type)
                <option value="{{ $type->id }}">{{ $type->type_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-select2-wrap" style="width:160px;">
            <label class="filter-label">Product Sub Type</label>
            <select id="filterSubType" class="filter-select2">
                <option value="">All</option>
                @foreach($productSubTypes as $sub)
                <option value="{{ $sub->id }}" data-type="{{ $sub->type_id }}">{{ $sub->sub_type_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-select2-wrap" style="width:140px;">
            <label class="filter-label">Metal Type</label>
            <select id="filterMetal" class="filter-select2">
                <option value="">All</option>
                <option value="gold">Gold</option>
                <option value="silver">Silver</option>
                <option value="diamond">Diamond</option>
                <option value="platinum">Platinum</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="flex-shrink-0">
            <label class="filter-label d-block">&nbsp;</label>
            <button type="button" class="btn btn-sm btn-light-brand" onclick="clearAllFilters()">
                <i class="feather-x me-1"></i>Clear
                <span class="filter-active-badge d-none" id="activeFilterCount">0</span>
            </button>
        </div>
    </div>
</div>
 

<div class="main-content">
    <div class="row">
        <div class="col-lg-12">
            <div class="card stretch stretch-full">

                <div class="card-header d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-12">Show</span>
                        <select id="perPageSelect" class="form-select form-select-sm" style="width:70px;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-muted fs-12">entries</span>
                    </div>
                    <div class="input-group" style="max-width:280px;">
                        <span class="input-group-text"><i class="feather-search"></i></span>
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search products...">
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th class="wd-30">
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input" id="checkAll">
                                            <label class="custom-control-label" for="checkAll"></label>
                                        </div>
                                    </th>
                                    <th>#</th>
                                    <th>Product</th>
                                    <th>Code</th>
                                    <th>HSN</th>
                                    <th>Category / Type</th>
                                    <th>Sub Type</th>
                                    <th>Metal / Purity</th>
                                    <th>Net Wt (g)</th>
                                    <th>Selling Price</th>
                                    <th>GST%</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                @forelse($products as $i => $product)
                                <tr class="product-row"
                                    id="product-row-{{ $product->id }}"
                                    data-status="{{ $product->status }}"
                                    data-category="{{ $product->category_id }}"
                                    data-type="{{ $product->product_type_id }}"
                                    data-subtype="{{ $product->product_sub_type_id }}"
                                    data-metal="{{ $product->metal_type }}">

                                    <td>
                                        <div class="custom-control custom-checkbox ms-1">
                                            <input type="checkbox" class="custom-control-input checkbox" id="check_{{ $product->id }}">
                                            <label class="custom-control-label" for="check_{{ $product->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12">{{ $i + 1 }}</td>

                                    <td>
                                        <a href="{{ route('product-master.show', $product) }}" class="hstack gap-3">
                                            <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
                                                 style="width:36px;height:36px;border-radius:10px;font-size:15px;flex-shrink:0;background:{{ $product->avatar_color }};">
                                                {{ strtoupper(substr($product->product_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <span class="fw-semibold d-block">{{ $product->product_name }}</span>
                                                @if($product->tag_no)
                                                <span class="text-muted fs-11">Tag: {{ $product->tag_no }}</span>
                                                @endif
                                            </div>
                                        </a>
                                    </td>

                                    <td><span class="badge bg-soft-dark text-dark fw-semibold">{{ strtoupper($product->product_code) }}</span></td>
                                    <td class="text-muted fs-12">{{ $product->hsn_code ?: '—' }}</td>

                                    <td>
                                        @if($product->category)
                                            <span class="badge bg-soft-primary text-primary d-block mb-1">{{ $product->category->category_name }}</span>
                                        @endif
                                        @if($product->productType)
                                            <span class="badge bg-soft-info text-info">{{ $product->productType->type_name }}</span>
                                        @endif
                                        @if(!$product->category && !$product->productType)
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($product->productSubType)
                                            <span class="badge bg-soft-warning text-warning">{{ $product->productSubType->sub_type_name }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($product->metal_type)
                                        <span class="badge"
                                              style="background:{{ $product->avatar_color }}20;color:{{ $product->avatar_color }};border:1px solid {{ $product->avatar_color }}40;">
                                            {{ ucfirst($product->metal_type) }}
                                            @if($product->purity) · {{ $product->purity }} @endif
                                        </span>
                                        @else
                                        <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td class="fw-semibold">{{ number_format($product->net_wt, 3) }}</td>

                                    <td>
                                        @if($product->selling_price)
                                            <span class="fw-semibold">₹{{ number_format($product->selling_price, 2) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>

                                    <td class="text-muted fs-12">{{ $product->gst_percent }}%</td>

                                    <td>
                                        <a href="javascript:void(0);" onclick="toggleStatus({{ $product->id }}, this)" title="Click to toggle">
                                            @if($product->status === 'active')
                                                <span class="badge bg-soft-success text-success status-badge">Active</span>
                                            @else
                                                <span class="badge bg-soft-danger text-danger status-badge">Inactive</span>
                                            @endif
                                        </a>
                                    </td>

                                    <td>
                                        <div class="hstack gap-2 justify-content-end">
                                            <a href="{{ route('product-master.show', $product) }}" class="avatar-text avatar-md" title="View">
                                                <i class="feather feather-eye"></i>
                                            </a>
                                            @can('edit product-master')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md" title="Edit"
                                               onclick="openEditCanvas({{ $product->id }})">
                                                <i class="feather feather-edit-3"></i>
                                            </a>
                                            @endcan
                                            @can('delete product-master')
                                            <a href="javascript:void(0);" class="avatar-text avatar-md text-danger"
                                               onclick="deleteProduct({{ $product->id }})" title="Delete">
                                                <i class="feather feather-trash-2"></i>
                                            </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr id="noDataRow">
                                    <td colspan="13" class="text-center py-5 text-muted">
                                        <i class="feather-package fs-30 d-block mb-2"></i>
                                        No products found.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex align-items-center justify-content-between py-3">
                    <div class="text-muted fs-12">
                        Showing <span id="showFrom">1</span> to <span id="showTo">10</span>
                        of <span id="totalRows">{{ $products->count() }}</span> entries
                    </div>
                    <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     OFFCANVAS — RIGHT SIDE (Create + Edit same panel)
═══════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="productOffcanvas" style="width:500px;"
     data-bs-backdrop="true" data-bs-scroll="false">

    <div class="offcanvas-header border-bottom py-3">
        <h6 class="offcanvas-title fw-bold" id="offcanvasTitle">Add Product</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>

    <div class="offcanvas-body" style="overflow-y:auto;">
        <form id="productForm" novalidate>
            <input type="hidden" id="formMode" value="create">
            <input type="hidden" id="editId"   value="">

            {{-- Product Name --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">
                    Product Name <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-package"></i></span>
                    <input type="text" id="f_product_name" class="form-control" placeholder="e.g. Gold Ring 22K">
                </div>
                <div class="field-error" id="product_nameError"></div>
            </div>

            {{-- Code + HSN --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Product Code <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-hash"></i></span>
                        <input type="text" id="f_product_code" class="form-control" placeholder="e.g. GR-001">
                    </div>
                    <div class="field-error" id="product_codeError"></div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">HSN Code</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-file-text"></i></span>
                        <input type="text" id="f_hsn_code" class="form-control" placeholder="e.g. 7113">
                    </div>
                </div>
            </div>

            {{-- Category --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Category</label>
                <select id="f_category_id" class="form-control canvas-select2" data-placeholder="-- Select Category --">
                    <option value=""></option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                    @endforeach
                </select>
                <div class="field-error" id="category_idError"></div>
            </div>

            {{-- Product Type --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Product Type</label>
                <select id="f_product_type_id" class="form-control canvas-select2" data-placeholder="-- Select Type --">
                    <option value=""></option>
                    @foreach($productTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->type_name }}</option>
                    @endforeach
                </select>
                <div class="field-error" id="product_type_idError"></div>
            </div>

            {{-- Sub Type --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Product Sub Type</label>
                <select id="f_product_sub_type_id" class="form-control canvas-select2" data-placeholder="-- Select Sub Type --">
                    <option value=""></option>
                    @foreach($productSubTypes as $sub)
                    <option value="{{ $sub->id }}" data-type="{{ $sub->type_id }}">{{ $sub->sub_type_name }}</option>
                    @endforeach
                </select>
                <small class="text-muted fs-11">Filters automatically when Product Type is selected</small>
                <div class="field-error" id="product_sub_type_idError"></div>
            </div>

            {{-- Metal Type + Purity --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Metal Type</label>
                    <select id="f_metal_type" class="form-control canvas-select2" data-placeholder="-- Metal --">
                        <option value=""></option>
                        <option value="gold">Gold</option>
                        <option value="silver">Silver</option>
                        <option value="diamond">Diamond</option>
                        <option value="platinum">Platinum</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1"> Purity / Touch (e.g. 22KT, 18KT, 80)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-award"></i></span>
                        <input type="text" id="f_purity" class="form-control" placeholder="e.g. 22K, 18K">
                    </div>
                </div>
            </div>

            {{-- Ornament Type + Gender --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Ornament Type</label>
                    <select id="f_ornament_type" class="form-control canvas-select2" data-placeholder="-- Select --">
                        <option value=""></option>
                        <option value="tag">Tag</option>
                        <option value="mrp">MRP</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Gender</label>
                    <select id="f_gender" class="form-control canvas-select2" data-placeholder="-- Gender --">
                        <option value=""></option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="unisex">Unisex</option>
                        <option value="kids">Kids</option>
                    </select>
                </div>
            </div>

            {{-- Making Charge Type + Rate --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Making Charge Type</label>
                    <select id="f_making_charge_type" class="form-control canvas-select2" data-placeholder="-- Type --">
                        <option value=""></option>
                        <option value="percent">Percentage (%)</option>
                        <option value="per_gram">Per Gram</option>
                        <option value="fixed">Fixed Amount</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Making Charge Rate</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-tool"></i></span>
                        <input type="number" id="f_making_charge_rate" class="form-control" placeholder="0.00" step="0.01" min="0">
                    </div>
                </div>
            </div>

            {{-- Gross Wt + Stone Wt --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Gross Wt (g)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-minimize-2"></i></span>
                        <input type="number" id="f_gross_wt" class="form-control" placeholder="0.000" step="0.001" min="0">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Stone Wt (g)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-minimize-2"></i></span>
                        <input type="number" id="f_stone_wt" class="form-control" placeholder="0.000" step="0.001" min="0">
                    </div>
                </div>
            </div>

            {{-- Less Wt + Net Wt --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Less Wt (g)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-minus"></i></span>
                        <input type="number" id="f_less_wt" class="form-control" placeholder="0.000" step="0.001" min="0">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Net Wt (g)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-minimize-2"></i></span>
                        <input type="number" id="f_net_wt" class="form-control" placeholder="0.000" step="0.001" min="0">
                    </div>
                </div>
            </div>

            {{-- Wastage % --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Wastage %</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-percent"></i></span>
                    <input type="number" id="f_wastage_percent" class="form-control" placeholder="0.00" step="0.01" min="0" max="100">
                </div>
            </div>

            {{-- Stone Type + Stone Weight --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Stone Type</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-hexagon"></i></span>
                        <input type="text" id="f_stone_type" class="form-control" placeholder="e.g. Ruby">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Stone Weight</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-minimize-2"></i></span>
                        <input type="number" id="f_stone_weight" class="form-control" placeholder="0.000" step="0.001" min="0">
                    </div>
                </div>
            </div>

            {{-- Stone Quality --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Stone Quality</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-star"></i></span>
                    <input type="text" id="f_stone_quality" class="form-control" placeholder="e.g. VS1, SI2">
                </div>
            </div>

            {{-- MRP + Selling Price --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">MRP (₹)</label>
                    <div class="input-group">
                        <span class="input-group-text">₹</span>
                        <input type="number" id="f_mrp" class="form-control" placeholder="0.00" step="0.01" min="0">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Selling Price (₹)</label>
                    <div class="input-group">
                        <span class="input-group-text">₹</span>
                        <input type="number" id="f_selling_price" class="form-control" placeholder="0.00" step="0.01" min="0">
                    </div>
                </div>
            </div>

            {{-- GST % --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">GST %</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="feather-percent"></i></span>
                    <input type="number" id="f_gst_percent" class="form-control" placeholder="3" value="3" step="0.01" min="0">
                </div>
            </div>

            {{-- Tag No + Hallmark No --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Tag No</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-tag"></i></span>
                        <input type="text" id="f_tag_no" class="form-control" placeholder="Tag number">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Hallmark No</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-shield"></i></span>
                        <input type="text" id="f_hallmark_no" class="form-control" placeholder="Hallmark number">
                    </div>
                </div>
            </div>

            {{-- Brand + Design No --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Brand</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-briefcase"></i></span>
                        <input type="text" id="f_brand" class="form-control" placeholder="Brand name">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Design No</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-grid"></i></span>
                        <input type="text" id="f_design_no" class="form-control" placeholder="Design number">
                    </div>
                </div>
            </div>

            {{-- Size + Metal Color --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Size</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="feather-maximize-2"></i></span>
                        <input type="text" id="f_size" class="form-control" placeholder="e.g. 7, M, 16">
                    </div>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold fs-13 mb-1">Metal Color</label>
                    <select id="f_metal_color" class="form-control canvas-select2" data-placeholder="-- Color --">
                        <option value=""></option>
                        <option value="yellow">Yellow</option>
                        <option value="white">White</option>
                        <option value="rose">Rose</option>
                    </select>
                </div>
            </div>

            {{-- Counter --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Counter</label>
                <select id="f_counter_id" class="form-control canvas-select2" data-placeholder="-- Select Counter --">
                    <option value=""></option>
                    @foreach($counters as $counter)
                    <option value="{{ $counter->id }}">{{ $counter->name ?? $counter->counter_name }}</option>
                    @endforeach
                </select>
                <div class="field-error" id="counter_idError"></div>
            </div>

            {{-- HSN Code (hidden in form, shown in Code row above) --}}

            {{-- Status --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Status <span class="text-danger">*</span></label>
                <select id="f_status" class="form-control canvas-select2" data-placeholder="-- Status --">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <div class="field-error" id="statusError"></div>
            </div>

            {{-- Description --}}
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13 mb-1">Description</label>
                <textarea id="f_description" class="form-control" rows="2" placeholder="Optional..."></textarea>
            </div>

            <hr>
            <div class="d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-light-brand" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="btnSpinner"></span>
                    <i class="feather-plus me-2" id="btnIcon"></i>
                    <span id="btnText">Add Product</span>
                </button>
            </div>

        </form>
    </div>
</div>

@endsection

@push('styles')
{{-- Select2 CSS --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
/* ── Toast ───────────────────────────────────────────────────────────────── */
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1)}
.ajax-toast.show{transform:translateX(0)}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:.6}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none}
.field-error.show{display:block}
.form-control.input-error{border-color:#ef4444!important}

/* ── Filter Bar ──────────────────────────────────────────────────────────── */
.filter-bar{background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:10px 20px;}
.filter-active-badge{font-size:11px;background:#6366f1;color:#fff;border-radius:20px;padding:2px 8px;margin-left:4px;vertical-align:middle;}

/* Force Select2 to respect its wrapper width */
.filter-select2-wrap { display:inline-block; }
.filter-select2-wrap .select2-container { width:100% !important; }

/* ── Select2 global tweaks ───────────────────────────────────────────────── */
.select2-container--default .select2-selection--single{height:38px;border-radius:8px;border:1px solid #d1d5db;display:flex;align-items:center;}
.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:36px;padding-left:12px;font-size:13px;color:#374151;}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px;right:6px;}
.select2-container--default .select2-selection--single .select2-selection__placeholder{color:#9ca3af;}
.select2-container--default .select2-selection--single .select2-selection__clear{margin-right:16px;font-size:16px;color:#9ca3af;}
.select2-dropdown{border:1px solid #d1d5db;border-radius:8px;font-size:13px;box-shadow:0 4px 16px rgba(0,0,0,.08);}
.select2-container--default .select2-results__option--highlighted{background:#6366f1!important;color:#fff!important;}
.select2-container--default .select2-search--dropdown .select2-search__field{border-radius:6px;border-color:#d1d5db;font-size:13px;padding:6px 10px;}
.select2-results__option{padding:8px 12px;}

/* ── Offcanvas Select2: fix inside offcanvas z-index + width ─────────────── */
.offcanvas .select2-container{width:100%!important;}
.offcanvas .select2-container--default .select2-selection--single{height:38px;border-radius:0 8px 8px 0;border-left:0;}
/* When select2 is standalone (no input-group) keep full border-radius */
.offcanvas .standalone-select .select2-container--default .select2-selection--single{border-radius:8px;border-left:1px solid #d1d5db;}

/* Fix filter bar select2 width */
.filter-bar .select2-container{min-width:0!important;}
</style>
@endpush

@push('scripts')
{{-- Select2 JS (must come after jQuery) --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {

    // ─────────────────────────────────────────────────────────────────────────
    // 1. FILTER BAR — Select2 (dropdownParent = body so z-index works fine)
    // ─────────────────────────────────────────────────────────────────────────
    $('.filter-select2').select2({
        allowClear: true,
        dropdownParent: $('body'),
        width: 'element',
    });

    // Type change → rebuild sub-type filter
    $('#filterType').on('change', function () {
        rebuildFilterSubType($(this).val());
        updateActiveFilterCount();
        currentPage = 1;
        filterAndPaginate();
    });

    $('#filterStatus, #filterCategory, #filterSubType, #filterMetal').on('change', function () {
        updateActiveFilterCount();
        currentPage = 1;
        filterAndPaginate();
    });

    // ─────────────────────────────────────────────────────────────────────────
    // 2. OFFCANVAS FORM — Select2 (dropdownParent = offcanvas so it renders inside)
    // ─────────────────────────────────────────────────────────────────────────
    function initCanvasSelect2() {
        const $canvas = $('#productOffcanvas');
        $('.canvas-select2').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) {
                try { $(this).select2('destroy'); } catch(e) {}
            }
            $(this).select2({
                placeholder: $(this).data('placeholder') || '-- Select --',
                allowClear: true,
                dropdownParent: $canvas,
                width: '100%',
            });
        });
    }

    // Re-init Select2 every time offcanvas opens (Bootstrap fires this event)
    document.getElementById('productOffcanvas').addEventListener('show.bs.offcanvas', function () {
        // slight delay so DOM is ready
        setTimeout(initCanvasSelect2, 50);
    });

    // Product Type change inside offcanvas → filter Sub Type options
    $(document).on('change', '#f_product_type_id', function () {
        filterCanvasSubTypes($(this).val(), '');
    });

});

// ─────────────────────────────────────────────────────────────────────────────
// Filter Sub Types in FILTER BAR
// ─────────────────────────────────────────────────────────────────────────────
const allFilterSubOpts = @json($productSubTypes->map(fn($s) => ['id' => $s->id, 'text' => $s->sub_type_name, 'type_id' => $s->type_id]));

function rebuildFilterSubType(typeId) {
    const $sel = $('#filterSubType');
    if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
    }
    $sel.empty().append('<option value="">All Sub Types</option>');

    const list = typeId ? allFilterSubOpts.filter(o => String(o.type_id) === String(typeId)) : allFilterSubOpts;
    list.forEach(o => $sel.append(new Option(o.text, o.id, false, false)));

    $sel.select2({ allowClear: true, dropdownParent: $('body'), width: '100%' });
}

// ─────────────────────────────────────────────────────────────────────────────
// Filter Sub Types in OFFCANVAS FORM
// ─────────────────────────────────────────────────────────────────────────────
const allCanvasSubOpts = @json($productSubTypes->map(fn($s) => ['id' => $s->id, 'text' => $s->sub_type_name, 'type_id' => $s->type_id]));

function filterCanvasSubTypes(typeId, selectedId) {
    const $sel    = $('#f_product_sub_type_id');
    const $canvas = $('#productOffcanvas');

    // Safely destroy only if Select2 is already initialized
    if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
    }
    $sel.empty().append('<option value=""></option>');

    const list = typeId ? allCanvasSubOpts.filter(o => String(o.type_id) === String(typeId)) : allCanvasSubOpts;
    list.forEach(o => {
        const selected = String(o.id) === String(selectedId);
        $sel.append(new Option(o.text, o.id, selected, selected));
    });

    $sel.select2({
        placeholder: '-- Select Sub Type --',
        allowClear: true,
        dropdownParent: $canvas,
        width: '100%',
    });

    if (selectedId) $sel.val(selectedId).trigger('change.select2');
}

// ─────────────────────────────────────────────────────────────────────────────
// Active filter count badge
// ─────────────────────────────────────────────────────────────────────────────
function updateActiveFilterCount() {
    const count = [
        $('#filterStatus').val(),
        $('#filterCategory').val(),
        $('#filterType').val(),
        $('#filterSubType').val(),
        $('#filterMetal').val(),
    ].filter(Boolean).length;

    const badge = document.getElementById('activeFilterCount');
    badge.textContent = count;
    count > 0 ? badge.classList.remove('d-none') : badge.classList.add('d-none');
}

function clearAllFilters() {
    ['#filterStatus','#filterCategory','#filterType','#filterSubType','#filterMetal'].forEach(id => {
        $(id).val(null).trigger('change');
    });
    document.getElementById('searchInput').value = '';
    updateActiveFilterCount();
    currentPage = 1;
    filterAndPaginate();
}

// ─────────────────────────────────────────────────────────────────────────────
// Toast
// ─────────────────────────────────────────────────────────────────────────────
let toastTimer = null;
function showToast(m,t='success'){const el=document.getElementById('ajaxToast');document.getElementById('toastMessage').textContent=m;document.getElementById('toastIcon').textContent=t==='success'?'✅':'❌';el.className='ajax-toast '+(t==='success'?'toast-success':'toast-error');el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),4000);}
function hideToast(){document.getElementById('ajaxToast').classList.remove('show');}

// ─────────────────────────────────────────────────────────────────────────────
// Field errors
// ─────────────────────────────────────────────────────────────────────────────
function clearErrors(){document.querySelectorAll('.field-error').forEach(e=>{e.textContent='';e.classList.remove('show');});document.querySelectorAll('.form-control').forEach(e=>e.classList.remove('input-error'));}
function showFieldError(fId,eId,msg){document.getElementById(fId)?.classList.add('input-error');const e=document.getElementById(eId);if(e){e.textContent=msg;e.classList.add('show');}}

// ─────────────────────────────────────────────────────────────────────────────
// Offcanvas open helpers — set Select2 value helper
// ─────────────────────────────────────────────────────────────────────────────
function s2Set(id, val) {
    const $el = $('#' + id);
    if ($el.hasClass('select2-hidden-accessible')) {
        $el.val(val || '').trigger('change.select2');
    } else {
        $el.val(val || '');
    }
}

const offcanvasEl = document.getElementById('productOffcanvas');
const bsOffcanvas = new bootstrap.Offcanvas(offcanvasEl);
function csrf(){ return document.querySelector('meta[name="csrf-token"]').content; }

function resetForm() {
    clearErrors();
    ['f_product_name','f_product_code','f_hsn_code','f_purity',
     'f_gross_wt','f_stone_wt','f_less_wt','f_net_wt','f_wastage_percent',
     'f_stone_type','f_stone_weight','f_stone_quality',
     'f_making_charge_rate','f_mrp','f_selling_price',
     'f_tag_no','f_hallmark_no','f_brand','f_design_no','f_size','f_description']
        .forEach(id => { const el = document.getElementById(id); if(el) el.value = ''; });

    document.getElementById('f_gst_percent').value = '3';
    document.getElementById('editId').value = '';

    // Reset all Select2 fields
    ['f_category_id','f_product_type_id','f_metal_type','f_ornament_type',
     'f_gender','f_making_charge_type','f_metal_color','f_counter_id'].forEach(id => s2Set(id, ''));
    s2Set('f_status', 'active');

    // Rebuild sub-type (no filter)
    filterCanvasSubTypes('', '');
}

function setBtnState(mode) {
    document.getElementById('formMode').value = mode;
    document.getElementById('offcanvasTitle').textContent = mode === 'create' ? 'Add Product' : 'Edit Product';
    document.getElementById('btnText').textContent        = mode === 'create' ? 'Add Product'  : 'Update Product';
    document.getElementById('btnIcon').className          = mode === 'create' ? 'feather-plus me-2' : 'feather-save me-2';
}

function openCreateCanvas() { resetForm(); setBtnState('create'); bsOffcanvas.show(); }

function openEditCanvas(id) {
    resetForm();
    setBtnState('edit');
    document.getElementById('editId').value = id;

    fetch(`/product-master/${id}/edit-data`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            const p = data.product;
            const fv = (id, val) => { const el = document.getElementById(id); if(el) el.value = val ?? ''; };

            fv('f_product_name',      p.product_name);
            fv('f_product_code',      p.product_code);
            fv('f_hsn_code',          p.hsn_code);
            fv('f_purity',            p.purity);
            fv('f_gross_wt',          p.gross_wt);
            fv('f_stone_wt',          p.stone_wt);
            fv('f_less_wt',           p.less_wt);
            fv('f_net_wt',            p.net_wt);
            fv('f_wastage_percent',   p.wastage_percent);
            fv('f_stone_type',        p.stone_type);
            fv('f_stone_weight',      p.stone_weight);
            fv('f_stone_quality',     p.stone_quality);
            fv('f_making_charge_rate',p.making_charge_rate);
            fv('f_mrp',               p.mrp);
            fv('f_selling_price',     p.selling_price);
            fv('f_gst_percent',       p.gst_percent ?? 3);
            fv('f_tag_no',            p.tag_no);
            fv('f_hallmark_no',       p.hallmark_no);
            fv('f_brand',             p.brand);
            fv('f_design_no',         p.design_no);
            fv('f_size',              p.size);
            fv('f_description',       p.description);

            // Set Select2 fields after a tick (offcanvas animation)
            setTimeout(() => {
                s2Set('f_category_id',       p.category_id);
                s2Set('f_product_type_id',   p.product_type_id);
                s2Set('f_metal_type',        p.metal_type);
                s2Set('f_ornament_type',     p.ornament_type);
                s2Set('f_gender',            p.gender);
                s2Set('f_making_charge_type',p.making_charge_type);
                s2Set('f_metal_color',       p.metal_color);
                s2Set('f_counter_id',        p.counter_id);
                s2Set('f_status',            p.status || 'active');

                // Sub type: filter by type then set value
                filterCanvasSubTypes(p.product_type_id, p.product_sub_type_id);
            }, 100);

            bsOffcanvas.show();
        }
    })
    .catch(() => showToast('Failed to load product.', 'error'));
}

// ─────────────────────────────────────────────────────────────────────────────
// Form Submit
// ─────────────────────────────────────────────────────────────────────────────
document.getElementById('productForm').addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    const mode    = document.getElementById('formMode').value;
    const editId  = document.getElementById('editId').value;
    const btn     = document.getElementById('submitBtn');
    const spinner = document.getElementById('btnSpinner');
    const btnText = document.getElementById('btnText');
    const btnIcon = document.getElementById('btnIcon');

    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    btnText.textContent = 'Saving...';

    const fv  = id => document.getElementById(id)?.value ?? '';
    const s2v = id => $('#' + id).val() || '';

    const payload = {
        product_name:         fv('f_product_name'),
        product_code:         fv('f_product_code'),
        hsn_code:             fv('f_hsn_code'),
        category_id:          s2v('f_category_id'),
        product_type_id:      s2v('f_product_type_id'),
        product_sub_type_id:  s2v('f_product_sub_type_id'),
        metal_type:           s2v('f_metal_type'),
        purity:               fv('f_purity'),
        ornament_type:        s2v('f_ornament_type'),
        gender:               s2v('f_gender'),
        making_charge_type:   s2v('f_making_charge_type'),
        making_charge_rate:   fv('f_making_charge_rate'),
        metal_color:          s2v('f_metal_color'),
        gross_wt:             fv('f_gross_wt'),
        stone_wt:             fv('f_stone_wt'),
        less_wt:              fv('f_less_wt'),
        net_wt:               fv('f_net_wt'),
        wastage_percent:      fv('f_wastage_percent'),
        stone_type:           fv('f_stone_type'),
        stone_weight:         fv('f_stone_weight'),
        stone_quality:        fv('f_stone_quality'),
        mrp:                  fv('f_mrp'),
        selling_price:        fv('f_selling_price'),
        gst_percent:          fv('f_gst_percent'),
        tag_no:               fv('f_tag_no'),
        hallmark_no:          fv('f_hallmark_no'),
        brand:                fv('f_brand'),
        design_no:            fv('f_design_no'),
        size:                 fv('f_size'),
        counter_id:           s2v('f_counter_id'),
        status:               s2v('f_status') || 'active',
        description:          fv('f_description'),
    };

    const url    = mode === 'create' ? '/product-master'          : `/product-master/${editId}`;
    const method = mode === 'create' ? 'POST'                     : 'PUT';

    fetch(url, {
        method,
        headers: { 'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(payload),
    })
    .then(res => res.json().then(d => ({ status: res.status, data: d })))
    .then(({ status, data }) => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = mode === 'create' ? 'Add Product' : 'Update Product';

        if (data.status === 'success') {
            bsOffcanvas.hide();
            showToast(data.message, 'success');
            if (mode === 'create') addRowToTable(data.product);
            else                   updateRowInTable(data.product);
            filterAndPaginate();
        } else if (data.errors) {
            Object.keys(data.errors).forEach(field =>
                showFieldError('f_' + field, field + 'Error', data.errors[field][0])
            );
            showToast('Please fix the errors below.', 'error');
        } else {
            showToast(data.message || 'Something went wrong!', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        btnText.textContent = mode === 'create' ? 'Add Product' : 'Update Product';
        showToast('Something went wrong.', 'error');
    });
});

// ─────────────────────────────────────────────────────────────────────────────
// Delete
// ─────────────────────────────────────────────────────────────────────────────
function deleteProduct(id) {
    if (!confirm('Are you sure you want to delete this product?')) return;
    fetch(`/product-master/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
    })
    .then(r => r.json()).then(data => {
        if (data.status === 'success') {
            document.getElementById(`product-row-${id}`)?.remove();
            showToast(data.message, 'success');
            filterAndPaginate();
        } else showToast(data.message, 'error');
    }).catch(() => showToast('Something went wrong!', 'error'));
}

// ─────────────────────────────────────────────────────────────────────────────
// Toggle Status
// ─────────────────────────────────────────────────────────────────────────────
function toggleStatus(id, el) {
    fetch(`/product-master/${id}/toggle-status`, {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
    })
    .then(r => r.json()).then(data => {
        if (data.status === 'success') {
            const badge = el.querySelector('.status-badge');
            const row   = document.getElementById(`product-row-${id}`);
            if (data.new_status === 'active') {
                badge.className   = 'badge bg-soft-success text-success status-badge';
                badge.textContent = 'Active';
                row.dataset.status = 'active';
            } else {
                badge.className   = 'badge bg-soft-danger text-danger status-badge';
                badge.textContent = 'Inactive';
                row.dataset.status = 'inactive';
            }
            showToast(data.message, 'success');
        }
    }).catch(() => showToast('Something went wrong!', 'error'));
}

// ─────────────────────────────────────────────────────────────────────────────
// DOM Row Builder
// ─────────────────────────────────────────────────────────────────────────────
function avatarColor(m) {
    return {gold:'#f59e0b',silver:'#6b7280',diamond:'#06b6d4',platinum:'#8b5cf6'}[m] || '#10b981';
}

function buildRow(p, index) {
    const color = avatarColor(p.metal_type);
    const statusBadge = p.status === 'active'
        ? `<span class="badge bg-soft-success text-success status-badge">Active</span>`
        : `<span class="badge bg-soft-danger text-danger status-badge">Inactive</span>`;

    const catType = [
        p.category      ? `<span class="badge bg-soft-primary text-primary d-block mb-1">${p.category.category_name}</span>` : '',
        p.product_type  ? `<span class="badge bg-soft-info text-info">${p.product_type.type_name}</span>` : '',
    ].join('') || '<span class="text-muted">—</span>';

    const subTypeBadge = p.product_sub_type
        ? `<span class="badge bg-soft-warning text-warning">${p.product_sub_type.sub_type_name}</span>`
        : `<span class="text-muted">—</span>`;

    const metalBadge = p.metal_type
        ? `<span class="badge" style="background:${color}20;color:${color};border:1px solid ${color}40;">${ucfirst(p.metal_type)}${p.purity ? ' · '+p.purity : ''}</span>`
        : `<span class="text-muted">—</span>`;

    const price = p.selling_price
        ? `<span class="fw-semibold">₹${parseFloat(p.selling_price).toLocaleString('en-IN',{minimumFractionDigits:2})}</span>`
        : `<span class="text-muted">—</span>`;

    return `
    <tr class="product-row" id="product-row-${p.id}"
        data-status="${p.status}"
        data-category="${p.category_id||''}"
        data-type="${p.product_type_id||''}"
        data-subtype="${p.product_sub_type_id||''}"
        data-metal="${p.metal_type||''}">
      <td><div class="custom-control custom-checkbox ms-1">
          <input type="checkbox" class="custom-control-input checkbox" id="check_${p.id}">
          <label class="custom-control-label" for="check_${p.id}"></label>
      </div></td>
      <td class="text-muted fs-12">${index}</td>
      <td>
        <a href="/product-master/${p.id}" class="hstack gap-3">
          <div class="avatar-text d-flex align-items-center justify-content-center text-white fw-bold"
               style="width:36px;height:36px;border-radius:10px;font-size:15px;flex-shrink:0;background:${color};">
            ${p.product_name.charAt(0).toUpperCase()}
          </div>
          <div>
            <span class="fw-semibold d-block">${p.product_name}</span>
            ${p.tag_no ? `<span class="text-muted fs-11">Tag: ${p.tag_no}</span>` : ''}
          </div>
        </a>
      </td>
      <td><span class="badge bg-soft-dark text-dark fw-semibold">${(p.product_code||'').toUpperCase()}</span></td>
      <td class="text-muted fs-12">${p.hsn_code||'—'}</td>
      <td>${catType}</td>
      <td>${subTypeBadge}</td>
      <td>${metalBadge}</td>
      <td class="fw-semibold">${parseFloat(p.net_wt||0).toFixed(3)}</td>
      <td>${price}</td>
      <td class="text-muted fs-12">${p.gst_percent||0}%</td>
      <td><a href="javascript:void(0);" onclick="toggleStatus(${p.id},this)">${statusBadge}</a></td>
      <td>
        <div class="hstack gap-2 justify-content-end">
          <a href="/product-master/${p.id}" class="avatar-text avatar-md" title="View"><i class="feather feather-eye"></i></a>
          <a href="javascript:void(0);" class="avatar-text avatar-md" title="Edit" onclick="openEditCanvas(${p.id})"><i class="feather feather-edit-3"></i></a>
          <a href="javascript:void(0);" class="avatar-text avatar-md text-danger" onclick="deleteProduct(${p.id})" title="Delete"><i class="feather feather-trash-2"></i></a>
        </div>
      </td>
    </tr>`;
}

function ucfirst(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }

function addRowToTable(p) {
    const nd = document.getElementById('noDataRow'); if (nd) nd.remove();
    const tbody = document.getElementById('productTableBody');
    const count = tbody.querySelectorAll('.product-row').length;
    tbody.insertAdjacentHTML('beforeend', buildRow(p, count + 1));
}

function updateRowInTable(p) {
    const row = document.getElementById(`product-row-${p.id}`);
    if (!row) return;
    const index = row.querySelector('td:nth-child(2)').textContent;
    row.outerHTML = buildRow(p, index);
}

// ─────────────────────────────────────────────────────────────────────────────
// Check All
// ─────────────────────────────────────────────────────────────────────────────
document.getElementById('checkAll').addEventListener('change', function () {
    document.querySelectorAll('.checkbox').forEach(cb => cb.checked = this.checked);
});

// ─────────────────────────────────────────────────────────────────────────────
// Filter & Paginate
// ─────────────────────────────────────────────────────────────────────────────
let currentPage = 1;

function getAllRows() { return Array.from(document.querySelectorAll('.product-row')); }

function filterAndPaginate() {
    const search      = document.getElementById('searchInput').value.toLowerCase();
    const perPage     = parseInt(document.getElementById('perPageSelect').value);
    const allRows     = getAllRows();

    const selStatus   = $('#filterStatus').val()   || '';
    const selCategory = $('#filterCategory').val() || '';
    const selType     = $('#filterType').val()     || '';
    const selSubType  = $('#filterSubType').val()  || '';
    const selMetal    = $('#filterMetal').val()    || '';

    const filtered = allRows.filter(row => {
        const matchSearch   = !search      || row.textContent.toLowerCase().includes(search);
        const matchStatus   = !selStatus   || row.dataset.status   === selStatus;
        const matchCategory = !selCategory || row.dataset.category === selCategory;
        const matchType     = !selType     || row.dataset.type     === selType;
        const matchSubType  = !selSubType  || row.dataset.subtype  === selSubType;
        const matchMetal    = !selMetal    || row.dataset.metal    === selMetal;
        return matchSearch && matchStatus && matchCategory && matchType && matchSubType && matchMetal;
    });

    allRows.forEach(row => row.style.display = 'none');

    const total      = filtered.length;
    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = 1;

    const start = (currentPage - 1) * perPage;
    const end   = Math.min(start + perPage, total);

    filtered.forEach((row, i) => row.style.display = (i >= start && i < end) ? '' : 'none');

    const nd = document.getElementById('noDataRow');
    if (nd) nd.style.display = total === 0 ? '' : 'none';

    document.getElementById('showFrom').textContent  = total === 0 ? 0 : start + 1;
    document.getElementById('showTo').textContent    = end;
    document.getElementById('totalRows').textContent = total;

    renderPagination(totalPages);
}

function renderPagination(totalPages) {
    const ul = document.getElementById('paginationLinks');
    ul.innerHTML = '';

    const prev = document.createElement('li');
    prev.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
    prev.innerHTML = `<a class="page-link" href="javascript:void(0);">«</a>`;
    prev.addEventListener('click', () => { if (currentPage > 1) { currentPage--; filterAndPaginate(); } });
    ul.appendChild(prev);

    for (let i = 1; i <= totalPages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="javascript:void(0);">${i}</a>`;
        li.addEventListener('click', () => { currentPage = i; filterAndPaginate(); });
        ul.appendChild(li);
    }

    const next = document.createElement('li');
    next.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
    next.innerHTML = `<a class="page-link" href="javascript:void(0);">»</a>`;
    next.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; filterAndPaginate(); } });
    ul.appendChild(next);
}

document.getElementById('searchInput').addEventListener('input', () => { currentPage = 1; filterAndPaginate(); });
document.getElementById('perPageSelect').addEventListener('change', () => { currentPage = 1; filterAndPaginate(); });

// ─────────────────────────────────────────────────────────────────────────────
// Export CSV
// ─────────────────────────────────────────────────────────────────────────────
function exportCSV() {
    const rows = getAllRows().filter(r => r.style.display !== 'none');
    let csv = 'Product,Code,HSN,Category/Type,Sub Type,Metal/Purity,Net Wt,Selling Price,GST%,Status\n';
    rows.forEach(row => {
        const c = row.querySelectorAll('td');
        csv += [c[2]?.textContent.trim(), c[3]?.textContent.trim(), c[4]?.textContent.trim(),
                c[5]?.textContent.trim(), c[6]?.textContent.trim(), c[7]?.textContent.trim(),
                c[8]?.textContent.trim(), c[9]?.textContent.trim(), c[10]?.textContent.trim(),
                c[11]?.textContent.trim()]
               .map(v => `"${(v || '').replace(/\s+/g, ' ')}"`).join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'product-master.csv';
    a.click();
}

// ─────────────────────────────────────────────────────────────────────────────
// Init on DOM ready
// ─────────────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => filterAndPaginate());
</script>
@endpush