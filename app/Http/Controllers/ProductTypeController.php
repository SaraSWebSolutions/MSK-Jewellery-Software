<?php
// app/Http/Controllers/ProductTypeController.php
namespace App\Http\Controllers;

use App\Models\ProductType;
use App\Models\ProductCategory;
use Illuminate\Http\Request;

class ProductTypeController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'type_name'   => 'required|string|max:255',
            'type_code'   => 'required|string|max:20|unique:product_types,type_code' . ($ignoreId ? ",$ignoreId" : ''),
            'category_id' => 'nullable|exists:product_categories,id',
            'description' => 'nullable|string',
            'sort_order'  => 'nullable|integer|min:0',
            'status'      => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return ['type_name', 'type_code', 'category_id', 'description', 'sort_order', 'status'];
    }

  public function index()
{
    $productTypes = ProductType::with(['category', 'createdBy'])->ordered()->get();
    $categories   = ProductCategory::active()->ordered()->get();
    return view('product-types.index', compact('productTypes', 'categories'));
}

    public function create()
    {
        $categories = ProductCategory::active()->ordered()->get();
        return view('product-types.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        ProductType::create([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product type created successfully! 🎉',
            'redirect' => route('product-types.index'),
        ]);
    }

    public function show(ProductType $productType)
    {
        $productType->load(['category', 'createdBy']);
        return view('product-types.view', compact('productType'));
    }

    public function edit(ProductType $productType)
    {
        $categories = ProductCategory::active()->ordered()->get();
        return view('product-types.edit', compact('productType', 'categories'));
    }

    public function update(Request $request, ProductType $productType)
    {
        $request->validate($this->rules($productType->id));

        $productType->update([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product type updated successfully! ✅',
            'redirect' => route('product-types.index'),
        ]);
    }

    public function destroy(ProductType $productType)
    {
        $productType->delete();
        return response()->json(['status' => 'success', 'message' => 'Product type deleted successfully!']);
    }

    public function toggleStatus(ProductType $productType)
    {
        $productType->update(['status' => $productType->status === 'active' ? 'inactive' : 'active']);
        return response()->json([
            'status'     => 'success',
            'new_status' => $productType->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}