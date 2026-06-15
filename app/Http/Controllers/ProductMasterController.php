<?php
// app/Http/Controllers/ProductMasterController.php
namespace App\Http\Controllers;

use App\Models\ProductMaster;
use App\Models\ProductCategory;
use App\Models\ProductType;
use App\Models\ProductSubType;   // ← NEW import
use App\Models\Counter;
use Illuminate\Http\Request;

class ProductMasterController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'product_code'        => 'required|string|max:50',
            'product_name'        => 'required|string|max:255',
            'hsn_code'            => 'nullable|string|max:20',

            'category_id'         => 'nullable|exists:product_categories,id',
            'product_type_id'     => 'nullable|exists:product_types,id',
            'product_sub_type_id' => 'nullable|exists:product_sub_types,id',  // ← NEW

            'ornament_type' => 'nullable|in:tag,mrp',
            'metal_type'          => 'nullable|in:gold,silver,diamond,platinum,other',
            'purity'              => 'nullable|string|max:50',
            'metal_color'         => 'nullable|string|max:50',

            'gross_wt'            => 'nullable|numeric|min:0',
            'stone_wt'            => 'nullable|numeric|min:0',
            'less_wt'             => 'nullable|numeric|min:0',
            'net_wt'              => 'nullable|numeric|min:0',
            'wastage_percent'     => 'nullable|numeric|min:0|max:100',

            'stone_type'          => 'nullable|string|max:100',
            'stone_weight'        => 'nullable|numeric|min:0',
            'stone_quality'       => 'nullable|string|max:100',

            'making_charge_type'  => 'nullable|in:percent,per_gram,fixed',
            'making_charge_rate'  => 'nullable|numeric|min:0',

            'mrp'                 => 'nullable|numeric|min:0',
            'selling_price'       => 'nullable|numeric|min:0',
            'gst_percent'         => 'nullable|numeric|min:0|max:100',

            'tag_no'              => 'nullable|string|max:100',
            'hallmark_no'         => 'nullable|string|max:100',
            'brand'               => 'nullable|string|max:100',
            'design_no'           => 'nullable|string|max:100',
            'gender'              => 'nullable|in:male,female,unisex,kids',
            'size'                => 'nullable|string|max:50',
            'counter_id'          => 'nullable|exists:counters,id',

            'description'         => 'nullable|string',
            'status'              => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return [
            'product_code', 'product_name', 'hsn_code',
            'category_id', 'product_type_id', 'product_sub_type_id',  // ← NEW
            'ornament_type',
            'metal_type', 'purity', 'metal_color',
            'gross_wt', 'stone_wt', 'less_wt', 'net_wt', 'wastage_percent',
            'stone_type', 'stone_weight', 'stone_quality',
            'making_charge_type', 'making_charge_rate',
            'mrp', 'selling_price', 'gst_percent',
            'tag_no', 'hallmark_no',
            'brand', 'design_no', 'gender', 'size', 'counter_id',
            'description', 'status',
        ];
    }

    private function dropdowns(): array
    {
        return [
            'categories'      => ProductCategory::active()->ordered()->get(),
            'productTypes'    => ProductType::active()->ordered()->get(),
            'productSubTypes' => ProductSubType::active()->ordered()->get(),  // ← NEW
            'counters'        => Counter::active()->ordered()->get(),
            'metalTypes'      => ['gold' => 'Gold', 'silver' => 'Silver', 'diamond' => 'Diamond', 'platinum' => 'Platinum', 'other' => 'Other'],
            'metalColors'     => ['yellow' => 'Yellow', 'white' => 'White', 'rose' => 'Rose'],
            'genders'         => ['male' => 'Male', 'female' => 'Female', 'unisex' => 'Unisex', 'kids' => 'Kids'],
            'makingTypes'     => ['percent' => 'Percentage (%)', 'per_gram' => 'Per Gram', 'fixed' => 'Fixed Amount'],
        ];
    }

    // ── Index ─────────────────────────────────────────────────────────────────
    public function indexold()
    {
        $products        = ProductMaster::with(['category', 'productType', 'productSubType', 'counter', 'createdBy'])
                            ->ordered()->get();
        $categories      = ProductCategory::active()->ordered()->get();
        $productTypes    = ProductType::active()->ordered()->get();
        $productSubTypes = ProductSubType::active()->ordered()->get();  // ← NEW

        return view('product-master.index', compact(
            'products', 'categories', 'productTypes', 'productSubTypes'
        ));
    }
    public function index()
{
    $products        = ProductMaster::with(['category', 'productType', 'productSubType', 'counter', 'createdBy'])
                        ->ordered()->get();
    $categories      = ProductCategory::active()->ordered()->get();
    $productTypes    = ProductType::active()->ordered()->get();
    $productSubTypes = ProductSubType::active()->ordered()->get();
    $counters        = Counter::active()->ordered()->get();  // ← ADD THIS

    return view('product-master.index', compact(
        'products', 'categories', 'productTypes', 'productSubTypes', 'counters'  // ← ADD counters
    ));
}

    // ── Create page (keep if still needed) ───────────────────────────────────
    public function create()
    {
        return view('product-master.create', $this->dropdowns());
    }

    // ── Store ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate($this->rules());

        $product = ProductMaster::create([
            ...$request->only($this->fields()),
            'gross_wt'           => $request->gross_wt           ?? 0,
            'stone_wt'           => $request->stone_wt           ?? 0,
            'less_wt'            => $request->less_wt            ?? 0,
            'net_wt'             => $request->net_wt             ?? 0,
            'wastage_percent'    => $request->wastage_percent     ?? 0,
            'stone_weight'       => $request->stone_weight        ?? 0,
            'making_charge_rate' => $request->making_charge_rate  ?? 0,
            'gst_percent'        => $request->gst_percent         ?? 3,
            'created_by'         => auth()->id(),
        ]);

        $product->load(['category', 'productType', 'productSubType', 'counter']);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product created successfully! 🎉',
            'redirect' => route('product-master.index'),
            'product'  => $product,
        ]);
    }

    // ── Show ──────────────────────────────────────────────────────────────────
    public function show(ProductMaster $productMaster)
    {
        $productMaster->load(['category', 'productType', 'productSubType', 'counter', 'createdBy', 'updatedBy']);
        return view('product-master.view', compact('productMaster'));
    }

    // ── editData — NEW AJAX endpoint used by offcanvas Edit button ────────────
    // Add to routes/web.php:
    // Route::get('/product-master/{productMaster}/edit-data', [ProductMasterController::class, 'editData'])->name('product-master.edit-data');
    public function editData(ProductMaster $productMaster)
    {
        return response()->json([
            'status'  => 'success',
            'product' => $productMaster->load(['category', 'productType', 'productSubType', 'counter']),
        ]);
    }

    // ── Edit page (keep for backward compat) ──────────────────────────────────
    public function edit(ProductMaster $productMaster)
    {
        return view('product-master.edit', array_merge(
            $this->dropdowns(),
            compact('productMaster')
        ));
    }

    // ── Update ────────────────────────────────────────────────────────────────
    public function update(Request $request, ProductMaster $productMaster)
    {
        $request->validate($this->rules($productMaster->id));

        $productMaster->update([
            ...$request->only($this->fields()),
            'gross_wt'           => $request->gross_wt           ?? 0,
            'stone_wt'           => $request->stone_wt           ?? 0,
            'less_wt'            => $request->less_wt            ?? 0,
            'net_wt'             => $request->net_wt             ?? 0,
            'wastage_percent'    => $request->wastage_percent     ?? 0,
            'stone_weight'       => $request->stone_weight        ?? 0,
            'making_charge_rate' => $request->making_charge_rate  ?? 0,
            'gst_percent'        => $request->gst_percent         ?? 3,
            'updated_by'         => auth()->id(),
        ]);

        $productMaster->load(['category', 'productType', 'productSubType', 'counter']);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Product updated successfully! ✅',
            'redirect' => route('product-master.index'),
            'product'  => $productMaster,
        ]);
    }

    // ── Destroy ───────────────────────────────────────────────────────────────
    public function destroy(ProductMaster $productMaster)
    {
        $productMaster->delete();
        return response()->json(['status' => 'success', 'message' => 'Product deleted successfully!']);
    }

    // ── Toggle Status ─────────────────────────────────────────────────────────
    public function toggleStatus(ProductMaster $productMaster)
    {
        $productMaster->update(['status' => $productMaster->status === 'active' ? 'inactive' : 'active']);
        return response()->json([
            'status'     => 'success',
            'new_status' => $productMaster->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}