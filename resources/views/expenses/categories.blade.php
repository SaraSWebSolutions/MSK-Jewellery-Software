{{-- resources/views/expenses/categories.blade.php --}}
@extends('layouts.app')
@section('title', 'Expense Categories')

@section('content')

<div class="ajax-toast" id="ajaxToast">
    <span class="toast-icon" id="toastIcon"></span>
    <span id="toastMessage"></span>
    <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══ OFFCANVAS — Add/Edit Category ══ --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="catCanvas" style="width:420px;">
    <div class="offcanvas-header border-bottom py-3">
        <h5 class="offcanvas-title fw-bold mb-0">
            <i id="catCanvasIcon" class="feather-plus-circle me-2 text-primary"></i>
            <span id="catCanvasTitle">Add Category</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form id="catForm" novalidate>
            @csrf
            <input type="hidden" id="editCatId" value="">

            <div class="mb-3">
                <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                <input type="text" id="cat_name" class="form-control" placeholder="e.g. Rent, Salaries...">
                <div class="field-error" id="cat_nameError"></div>
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Color</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="color" id="cat_color" class="form-control form-control-color" value="#6366f1" style="width:50px;height:38px;padding:2px;">
                        <input type="text" id="cat_color_hex" class="form-control" value="#6366f1" maxlength="7" placeholder="#6366f1">
                    </div>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-semibold">Icon Class</label>
                    <input type="text" id="cat_icon" class="form-control" value="feather-tag" placeholder="feather-tag">
                    <small class="text-muted fs-11">e.g. feather-home, feather-zap</small>
                </div>
            </div>

            {{-- Live preview --}}
            <div class="mb-3 p-3 rounded" id="catPreview" style="background:#f8f9fa;border:1px dashed #dee2e6;">
                <div class="d-flex align-items-center gap-2">
                    <span id="prevIcon" style="width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;"></span>
                    <span id="prevName" class="fw-semibold fs-14">Category Preview</span>
                    <span id="prevBadge" class="badge ms-auto">Preview</span>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea id="cat_description" class="form-control" rows="2" placeholder="Optional description..."></textarea>
            </div>

            <div class="mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="cat_is_active" checked>
                    <label class="form-check-label fw-semibold" for="cat_is_active">Active</label>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light-brand flex-fill" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-fill" id="submitCatBtn">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="catSpinner"></span>
                    <span id="catBtnText">Save Category</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="page-header">
    <div class="page-header-left d-flex align-items-center">
        <div class="page-header-title"><h5 class="m-b-10">Expense Categories</h5></div>
        <ul class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
            <li class="breadcrumb-item">Categories</li>
        </ul>
    </div>
    <div class="page-header-right ms-auto">
        <button class="btn btn-primary" onclick="openAddCat()">
            <i class="feather-plus me-2"></i>Add Category
        </button>
    </div>
</div>

<div class="main-content">
    <div class="row g-3">
        @forelse($categories as $cat)
        <div class="col-12 col-md-6 col-lg-4" id="cat-card-{{ $cat->id }}">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div style="width:46px;height:46px;border-radius:12px;background:{{ $cat->color }}20;display:flex;align-items:center;justify-content:center;color:{{ $cat->color }};font-size:20px;">
                                <i class="{{ $cat->icon }}"></i>
                            </div>
                            <div>
                                <div class="fw-bold fs-14">{{ $cat->name }}</div>
                                <div class="text-muted fs-12">{{ $cat->expenses_count }} expense{{ $cat->expenses_count !== 1 ? 's' : '' }}</div>
                            </div>
                        </div>
                        <div class="hstack gap-1">
                            @if(!$cat->is_active)
                            <span class="badge bg-soft-secondary text-secondary fs-10">Inactive</span>
                            @endif
                            <a href="javascript:void(0);" class="avatar-text avatar-sm" title="Edit"
                               onclick="openEditCat({{ $cat->id }},'{{ addslashes($cat->name) }}','{{ $cat->color }}','{{ $cat->icon }}','{{ addslashes($cat->description) }}',{{ $cat->is_active ? 'true' : 'false' }})">
                                <i class="feather feather-edit-3" style="font-size:13px;"></i>
                            </a>
                            <a href="javascript:void(0);" class="avatar-text avatar-sm text-danger" title="Delete"
                               onclick="deleteCat({{ $cat->id }})">
                                <i class="feather feather-trash-2" style="font-size:13px;"></i>
                            </a>
                        </div>
                    </div>
                    @if($cat->description)
                    <p class="text-muted fs-12 mb-0">{{ $cat->description }}</p>
                    @endif
                    <div class="mt-2">
                        <span class="badge" style="background:{{ $cat->color }}20;color:{{ $cat->color }};border:1px solid {{ $cat->color }}40;font-size:10px;">
                            {{ $cat->color }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="text-center py-5 text-muted">
                <i class="feather-tag fs-30 d-block mb-2 opacity-50"></i>
                No categories yet. Click <strong>Add Category</strong> to create one.
            </div>
        </div>
        @endforelse
    </div>
</div>

@endsection

@push('styles')
<style>
.ajax-toast{position:fixed;top:20px;right:20px;z-index:9999;min-width:320px;max-width:400px;border-radius:12px;padding:14px 18px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;box-shadow:0 8px 32px rgba(0,0,0,.15);transform:translateX(120%);transition:transform .4s cubic-bezier(.34,1.56,.64,1);}
.ajax-toast.show{transform:translateX(0);}
.ajax-toast.toast-success{background:#d1fae5;border-left:4px solid #10b981;color:#065f46;}
.ajax-toast.toast-error{background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;}
.ajax-toast .toast-close{margin-left:auto;background:none;border:none;cursor:pointer;font-size:16px;}
.field-error{font-size:12px;color:#ef4444;margin-top:4px;display:none;}
.field-error.show{display:block;}
</style>
@endpush

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let isEditCatMode = false;

function showToast(msg, type='success') {
    const t = document.getElementById('ajaxToast');
    document.getElementById('toastMessage').textContent = msg;
    t.className = 'ajax-toast ' + (type==='success' ? 'toast-success' : 'toast-error');
    document.getElementById('toastIcon').textContent = type==='success' ? '✅' : '❌';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 4000);
}
function hideToast() { document.getElementById('ajaxToast').classList.remove('show'); }

function updatePreview() {
    const name  = document.getElementById('cat_name').value || 'Category Preview';
    const color = document.getElementById('cat_color_hex').value || '#6366f1';
    const icon  = document.getElementById('cat_icon').value || 'feather-tag';
    document.getElementById('prevIcon').style.background = color + '20';
    document.getElementById('prevIcon').style.color = color;
    document.getElementById('prevIcon').innerHTML = `<i class="${icon}"></i>`;
    document.getElementById('prevName').textContent = name;
    document.getElementById('prevBadge').style.background = color + '20';
    document.getElementById('prevBadge').style.color = color;
    document.getElementById('prevBadge').style.border = '1px solid ' + color + '40';
    document.getElementById('prevBadge').textContent = name;
}

document.getElementById('cat_name').addEventListener('input', updatePreview);
document.getElementById('cat_icon').addEventListener('input', updatePreview);
document.getElementById('cat_color').addEventListener('input', function() {
    document.getElementById('cat_color_hex').value = this.value;
    updatePreview();
});
document.getElementById('cat_color_hex').addEventListener('input', function() {
    if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
        document.getElementById('cat_color').value = this.value;
    }
    updatePreview();
});

function openAddCat() {
    isEditCatMode = false;
    document.getElementById('catForm').reset();
    document.getElementById('editCatId').value = '';
    document.getElementById('cat_color').value = '#6366f1';
    document.getElementById('cat_color_hex').value = '#6366f1';
    document.getElementById('cat_icon').value = 'feather-tag';
    document.getElementById('cat_is_active').checked = true;
    document.getElementById('catCanvasIcon').className = 'feather-plus-circle me-2 text-primary';
    document.getElementById('catCanvasTitle').textContent = 'Add Category';
    document.getElementById('catBtnText').textContent = 'Save Category';
    updatePreview();
    new bootstrap.Offcanvas(document.getElementById('catCanvas')).show();
}

function openEditCat(id, name, color, icon, desc, isActive) {
    isEditCatMode = true;
    document.getElementById('editCatId').value        = id;
    document.getElementById('cat_name').value         = name;
    document.getElementById('cat_color').value        = color;
    document.getElementById('cat_color_hex').value    = color;
    document.getElementById('cat_icon').value         = icon;
    document.getElementById('cat_description').value  = desc;
    document.getElementById('cat_is_active').checked  = isActive;
    document.getElementById('catCanvasIcon').className = 'feather-edit-3 me-2 text-warning';
    document.getElementById('catCanvasTitle').textContent = 'Edit Category';
    document.getElementById('catBtnText').textContent = 'Update Category';
    updatePreview();
    new bootstrap.Offcanvas(document.getElementById('catCanvas')).show();
}

document.getElementById('catForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const editId = document.getElementById('editCatId').value;
    const btn    = document.getElementById('submitCatBtn');
    const spinner= document.getElementById('catSpinner');
    btn.disabled = true; spinner.classList.remove('d-none');

    const payload = {
        name:        document.getElementById('cat_name').value,
        color:       document.getElementById('cat_color_hex').value,
        icon:        document.getElementById('cat_icon').value,
        description: document.getElementById('cat_description').value,
        is_active:   document.getElementById('cat_is_active').checked ? 1 : 0,
        _token: CSRF,
    };

    const url    = isEditCatMode ? `/expenses/categories/${editId}` : "{{ route('expenses.categories.store') }}";
    const method = isEditCatMode ? 'PUT' : 'POST';

    fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify(payload),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ d }) => {
        btn.disabled = false; spinner.classList.add('d-none');
        if (d.status === 'success') {
            showToast(d.message, 'success');
            bootstrap.Offcanvas.getInstance(document.getElementById('catCanvas'))?.hide();
            setTimeout(() => location.reload(), 1200);
        } else if (d.errors) {
            const f = Object.keys(d.errors)[0];
            showToast(d.errors[f][0], 'error');
        } else {
            showToast(d.message || 'Error!', 'error');
        }
    })
    .catch(() => { btn.disabled = false; spinner.classList.add('d-none'); showToast('Error!', 'error'); });
});

function deleteCat(id) {
    if (!confirm('Delete this category? This will fail if expenses exist.')) return;
    fetch(`/expenses/categories/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            document.getElementById(`cat-card-${id}`)?.remove();
            showToast(d.message, 'success');
        } else { showToast(d.message, 'error'); }
    })
    .catch(() => showToast('Error!', 'error'));
}

document.addEventListener('DOMContentLoaded', updatePreview);
</script>
@endpush