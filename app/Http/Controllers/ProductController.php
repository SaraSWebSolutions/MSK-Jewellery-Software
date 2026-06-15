<?php
// app/Http/Controllers/ProductController.php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    // ─── Index ────────────────────────────────────────────────────────────────
    public function index()
    {
        $products    = Product::with(['category', 'productType'])->latest()->get();
        $categories  = ProductCategory::where('status', 'active')->get();
        $productTypes = ProductType::where('status', 'active')->get();
        return view('products.index', compact('products', 'categories', 'productTypes'));
    }

    // ─── Create ───────────────────────────────────────────────────────────────
    public function create()
    {
        $categories   = ProductCategory::where('status', 'active')->get();
        $productTypes = ProductType::where('status', 'active')->get();
        return view('products.create', compact('categories', 'productTypes'));
    }

    // ─── Store ────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name'     => 'required|string|max:255',
            'product_code'     => 'required|string|max:100|unique:products,product_code',
            'sub_product'      => 'nullable|string|max:255',
            'counter'          => 'nullable|string|max:255',
            'tag_type'         => 'nullable|string|max:255',
            'ornament_type'    => 'nullable|string|max:255',
            'size'             => 'nullable|string|max:100',
            'jewel_group'      => 'nullable|string|max:255',
            'company_waste_mc' => 'nullable|string|max:255',
            'collections'      => 'nullable|string|max:255',
            'brand'            => 'nullable|string|max:255',
            'prod_design'      => 'nullable|string|max:255',
            'metal_color'      => 'nullable|string|max:100',
            'tag_add_date'     => 'nullable|date',
            'gender'           => 'nullable|in:Male,Female,Unisex,Kids',
            'pieces'           => 'nullable|numeric|min:0',
            'thread_wt'        => 'nullable|numeric|min:0',
            'sup_ded_wt'       => 'nullable|numeric|min:0',
            'rate_id'          => 'nullable|string|max:100',
            'gross_wt'         => 'nullable|numeric|min:0',
            'less_wt'          => 'nullable|numeric|min:0',
            'net_wt'           => 'nullable|numeric|min:0',
            'misc_wt'          => 'nullable|numeric|min:0',
            'category_id'      => 'nullable|exists:product_categories,id',
            'product_type_id'  => 'nullable|exists:product_types,id',
            'status'           => 'required|in:active,inactive',
            'description'      => 'nullable|string',
            // Tab arrays
            'multi_metals'          => 'nullable|array',
            'stones'                => 'nullable|array',
            'other_charges'         => 'nullable|array',
            'hallmarks'             => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            $product = Product::create($validated);

            // Save Multi Metals
            if (!empty($request->multi_metals)) {
                foreach ($request->multi_metals as $row) {
                    if (!empty($row['metal_type'])) {
                        $product->multiMetals()->create($row);
                    }
                }
            }

            // Save Stones
            if (!empty($request->stones)) {
                foreach ($request->stones as $row) {
                    if (!empty($row['stone_type'])) {
                        $product->stones()->create($row);
                    }
                }
            }

            // Save Other Charges
            if (!empty($request->other_charges)) {
                foreach ($request->other_charges as $row) {
                    if (!empty($row['charge_name'])) {
                        $product->otherCharges()->create($row);
                    }
                }
            }

            // Save Hallmarks
            if (!empty($request->hallmarks)) {
                foreach ($request->hallmarks as $row) {
                    if (!empty($row['hallmark_id'])) {
                        $product->hallmarks()->create($row);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status'   => 'success',
                'message'  => 'Product created successfully!',
                'redirect' => route('products.index'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Something went wrong: ' . $e->getMessage()], 500);
        }
    }

    // ─── Show ─────────────────────────────────────────────────────────────────
    public function show(Product $product)
    {
        $product->load(['category', 'productType', 'multiMetals', 'stones', 'otherCharges', 'hallmarks']);
        return view('products.show', compact('product'));
    }

    // ─── Edit ─────────────────────────────────────────────────────────────────
    public function edit(Product $product)
    {
        $product->load(['multiMetals', 'stones', 'otherCharges', 'hallmarks']);
        $categories   = ProductCategory::where('status', 'active')->get();
        $productTypes = ProductType::where('status', 'active')->get();
        return view('products.edit', compact('product', 'categories', 'productTypes'));
    }

    // ─── Update ───────────────────────────────────────────────────────────────
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'product_name'     => 'required|string|max:255',
            'product_code'     => ['required','string','max:100', Rule::unique('products','product_code')->ignore($product->id)],
            'sub_product'      => 'nullable|string|max:255',
            'counter'          => 'nullable|string|max:255',
            'tag_type'         => 'nullable|string|max:255',
            'ornament_type'    => 'nullable|string|max:255',
            'size'             => 'nullable|string|max:100',
            'jewel_group'      => 'nullable|string|max:255',
            'company_waste_mc' => 'nullable|string|max:255',
            'collections'      => 'nullable|string|max:255',
            'brand'            => 'nullable|string|max:255',
            'prod_design'      => 'nullable|string|max:255',
            'metal_color'      => 'nullable|string|max:100',
            'tag_add_date'     => 'nullable|date',
            'gender'           => 'nullable|in:Male,Female,Unisex,Kids',
            'pieces'           => 'nullable|numeric|min:0',
            'thread_wt'        => 'nullable|numeric|min:0',
            'sup_ded_wt'       => 'nullable|numeric|min:0',
            'rate_id'          => 'nullable|string|max:100',
            'gross_wt'         => 'nullable|numeric|min:0',
            'less_wt'          => 'nullable|numeric|min:0',
            'net_wt'           => 'nullable|numeric|min:0',
            'misc_wt'          => 'nullable|numeric|min:0',
            'category_id'      => 'nullable|exists:product_categories,id',
            'product_type_id'  => 'nullable|exists:product_types,id',
            'status'           => 'required|in:active,inactive',
            'description'      => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $product->update($validated);

            // Re-sync tab data (delete old, insert new)
            $product->multiMetals()->delete();
            if (!empty($request->multi_metals)) {
                foreach ($request->multi_metals as $row) {
                    if (!empty($row['metal_type'])) {
                        $product->multiMetals()->create($row);
                    }
                }
            }

            $product->stones()->delete();
            if (!empty($request->stones)) {
                foreach ($request->stones as $row) {
                    if (!empty($row['stone_type'])) {
                        $product->stones()->create($row);
                    }
                }
            }

            $product->otherCharges()->delete();
            if (!empty($request->other_charges)) {
                foreach ($request->other_charges as $row) {
                    if (!empty($row['charge_name'])) {
                        $product->otherCharges()->create($row);
                    }
                }
            }

            $product->hallmarks()->delete();
            if (!empty($request->hallmarks)) {
                foreach ($request->hallmarks as $row) {
                    if (!empty($row['hallmark_id'])) {
                        $product->hallmarks()->create($row);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status'   => 'success',
                'message'  => 'Product updated successfully!',
                'redirect' => route('products.index'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Something went wrong: ' . $e->getMessage()], 500);
        }
    }

    // ─── Destroy ──────────────────────────────────────────────────────────────
    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['status' => 'success', 'message' => 'Product deleted successfully!']);
    }

    // ─── Toggle Status ────────────────────────────────────────────────────────
    public function toggleStatus(Product $product)
    {
        $product->status = $product->status === 'active' ? 'inactive' : 'active';
        $product->save();

        return response()->json([
            'status'     => 'success',
            'message'    => 'Status updated!',
            'new_status' => $product->status,
        ]);
    }
}