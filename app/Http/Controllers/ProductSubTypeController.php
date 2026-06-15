<?php
// app/Http/Controllers/ProductSubTypeController.php

namespace App\Http\Controllers;

use App\Models\ProductSubType;
use App\Models\ProductType;
use Illuminate\Http\Request;

class ProductSubTypeController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'type_id'       => 'required|exists:product_types,id',
            'sub_type_name' => 'required|string|max:255',
            'sub_type_code' => 'required|string|max:20',
            'description'   => 'nullable|string',
            'sort_order'    => 'nullable|integer|min:0',
            'status'        => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return ['type_id', 'sub_type_name', 'sub_type_code', 'description', 'sort_order', 'status'];
    }

    public function index()
    {
        $subTypes     = ProductSubType::with(['productType', 'createdBy'])->ordered()->get();
        $productTypes = ProductType::active()->ordered()->get();
        return view('product-sub-types.index', compact('subTypes', 'productTypes'));
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        $subType = ProductSubType::create([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => auth()->id(),
        ]);

        $subType->load('productType');

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product sub type created successfully! 🎉',
            'subType'  => $subType,
        ]);
    }

    public function show(ProductSubType $productSubType)
    {
        $productSubType->load(['productType', 'createdBy']);
        return view('product-sub-types.view', compact('productSubType'));
    }

    public function edit(ProductSubType $productSubType)
    {
        $productSubType->load('productType');
        $productTypes = ProductType::active()->ordered()->get();

        return response()->json([
            'status'  => 'success',
            'subType' => $productSubType,
            'types'   => $productTypes,
        ]);
    }

    public function update(Request $request, ProductSubType $productSubType)
    {
        $request->validate($this->rules($productSubType->id));

        $productSubType->update([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        $productSubType->load('productType');

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product sub type updated successfully! ✅',
            'subType'  => $productSubType,
        ]);
    }

    public function destroy(ProductSubType $productSubType)
    {
        $productSubType->delete();
        return response()->json([
            'status'  => 'success',
            'message' => 'Product sub type deleted successfully!',
        ]);
    }

    public function toggleStatus(ProductSubType $productSubType)
    {
        $productSubType->update([
            'status' => $productSubType->status === 'active' ? 'inactive' : 'active',
        ]);

        return response()->json([
            'status'     => 'success',
            'new_status' => $productSubType->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}