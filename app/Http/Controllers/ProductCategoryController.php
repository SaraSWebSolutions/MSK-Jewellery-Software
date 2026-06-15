<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    // ─── Validation rules ────────────────────────────────────────────
    private function rules(string $ignoreId = ''): array
    {
        return [
            'category_name' => 'required|string|max:255|unique:product_categories,category_name' . ($ignoreId ? ",$ignoreId" : ''),
            'metal_type'    => 'required|in:gold,silver,diamond,platinum,loose_diamond,loose_stone,other',
            'description'   => 'nullable|string',
            'sort_order'    => 'nullable|integer|min:0',
            'status'        => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return ['category_name', 'metal_type', 'description', 'sort_order', 'status'];
    }

    // ─── Index ────────────────────────────────────────────────────────
    public function index()
    {
        $categories = ProductCategory::with('createdBy')->ordered()->get();
        return view('product-categories.index', compact('categories'));
    }

    // ─── Create ───────────────────────────────────────────────────────
    public function create()
    {
        $metalTypes = ProductCategory::metalTypes();
        return view('product-categories.create', compact('metalTypes'));
    }

    // ─── Store ────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate($this->rules());

        ProductCategory::create([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product category created successfully! 🎉',
            'redirect' => route('product-categories.index'),
        ]);
    }

    // ─── Show ─────────────────────────────────────────────────────────
    public function show(ProductCategory $productCategory)
    {
        $productCategory->load('createdBy');
        return view('product-categories.view', compact('productCategory'));
    }

    // ─── Edit ─────────────────────────────────────────────────────────
    public function edit(ProductCategory $productCategory)
    {
        $metalTypes = ProductCategory::metalTypes();
        return view('product-categories.edit', compact('productCategory', 'metalTypes'));
    }

    // ─── Update ───────────────────────────────────────────────────────
    public function update(Request $request, ProductCategory $productCategory)
    {
        $request->validate($this->rules($productCategory->id));

        $productCategory->update([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product category updated successfully! ✅',
            'redirect' => route('product-categories.index'),
        ]);
    }

    // ─── Destroy ──────────────────────────────────────────────────────
    public function destroy(ProductCategory $productCategory)
    {
        $productCategory->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Product category deleted successfully!',
        ]);
    }

    // ─── Toggle status (AJAX) ─────────────────────────────────────────
    public function toggleStatus(ProductCategory $productCategory)
    {
        $productCategory->update([
            'status' => $productCategory->status === 'active' ? 'inactive' : 'active',
        ]);

        return response()->json([
            'status'     => 'success',
            'new_status' => $productCategory->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}