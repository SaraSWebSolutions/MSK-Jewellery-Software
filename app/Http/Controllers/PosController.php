<?php
// ════════════════════════════════════════════════════════════
//  app/Http/Controllers/PosController.php
//  UPDATED: Daily rate weight-based pricing
// ════════════════════════════════════════════════════════════
namespace App\Http\Controllers;

use App\Models\SalesTransaction;
use App\Models\SaleItem;
use App\Models\StockItem;
use App\Models\Contact;
use App\Models\ProductType;
use App\Models\ProductCategory;
use App\Models\DailyRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    // ════════════════════════════════════════════════════════
    //  POS Screen — pass daily rates to blade
    // ════════════════════════════════════════════════════════
    public function create()
    {
        // Only customers (type = 'customer')
        $customers    = Contact::where('type', 'customer')->orderBy('name')->get();
        $productTypes = ProductType::active()->ordered()->get();
        $categories   = ProductCategory::active()->orderBy('sort_order')->get();

        // ── Load latest daily rates per metal+purity ──────
        // Gets the most recent record for each metal+purity combo
        $dailyRates = DailyRate::where('status', 'active')
            ->whereIn('id', function ($q) {
                $q->selectRaw('MAX(id)')
                  ->from('daily_rates')
                  ->where('status', 'active')
                  ->groupBy('metal', 'purity');
            })
            ->orderBy('metal')
            ->orderBy('purity')
            ->get()
            ->map(fn($r) => [
                'id'             => $r->id,
                'metal'          => strtolower($r->metal),
                'purity'         => $r->purity,
                'rate'           => (float) $r->rate,
                'rate_per'       => $r->rate_per ?? 'gram',
                'effective_date' => $r->effective_date,
                'label'          => ucfirst($r->metal) . ' ' . $r->purity,
            ]);

        return view('pos.create', compact('customers', 'productTypes', 'categories', 'dailyRates'));
    }

    // ════════════════════════════════════════════════════════
    //  AJAX: Search products (in_stock only)
    //  Returns price calculated from daily rate × weight
    // ════════════════════════════════════════════════════════
    public function searchProduct(Request $request)
    {
        $q = trim($request->get('q', ''));

        if (str_starts_with($q, '{')) {
            $decoded = json_decode($q, true);
            if (!empty($decoded['tag'])) $q = $decoded['tag'];
        }

        $items = StockItem::with(['productType', 'productCategory'])
            ->where('status', 'in_stock')
            ->where(function ($query) use ($q) {
                $query->where('tag_no',        'like', "%{$q}%")
                      ->orWhere('product_name', 'like', "%{$q}%")
                      ->orWhere('huid_number',  'like', "%{$q}%")
                      ->orWhereHas('productType', fn($qq) =>
                          $qq->where('type_name', 'like', "%{$q}%")
                      );
            })
            ->limit(30)
            ->get()
            ->map(fn($item) => $this->stockToArray($item));

        return response()->json($items);
    }

    // ════════════════════════════════════════════════════════
    //  AJAX: Products by category/type for grid
    // ════════════════════════════════════════════════════════
    public function byCategory(Request $request)
    {
        $typeId     = $request->get('type_id');
        $categoryId = $request->get('category_id');

        $query = StockItem::with(['productType', 'productCategory'])
            ->where('status', 'in_stock');

        if ($typeId)     $query->where('product_type_id', $typeId);
        if ($categoryId) $query->where('product_category_id', $categoryId);

        $items = $query->orderByDesc('created_at')
                       ->limit(80)
                       ->get()
                       ->map(fn($item) => $this->stockToArray($item));

        return response()->json($items);
    }

    // ════════════════════════════════════════════════════════
    //  SAVE SALE — with daily rate stored for reference
    // ════════════════════════════════════════════════════════
    public function store(Request $request)
    {
        $request->validate([
            'items'                     => 'required|array|min:1',
            'items.*.stock_item_id'     => 'required|exists:stock_items,id',
            'items.*.quantity'          => 'required|integer|min:1',
            'items.*.unit_price'        => 'required|numeric|min:0',
            'items.*.discount'          => 'nullable|numeric|min:0',
            'items.*.making_charge'     => 'nullable|numeric|min:0',
            'items.*.rate_per_gram'     => 'nullable|numeric|min:0',
            'items.*.gross_weight'      => 'nullable|numeric|min:0',
            'payment_type'              => 'required|in:cash,card,gpay,multiple,credit',
            'paid_amount'               => 'required|numeric|min:0',
            'cash_amount'               => 'nullable|numeric|min:0',
            'card_amount'               => 'nullable|numeric|min:0',
            'gpay_amount'               => 'nullable|numeric|min:0',
            'contact_id'                => 'nullable|exists:contacts,id',
            'discount_amount'           => 'nullable|numeric|min:0',
        ]);

        // ── Pre-validate: all must be in_stock ─────────────
        foreach ($request->items as $item) {
            $stock = StockItem::find($item['stock_item_id']);
            if (!$stock || $stock->status !== 'in_stock') {
                return response()->json([
                    'status'  => 'error'
                ], 422);
            }
        }

        $result = DB::transaction(function () use ($request) {
            $subtotal      = 0;
            $totalCgst     = 0;
            $totalSgst     = 0;
            $saleItemsData = [];

            foreach ($request->items as $item) {
                // Lock row to prevent race conditions
                $stock = StockItem::lockForUpdate()->find($item['stock_item_id']);

                if ($stock->status !== 'in_stock') {
                    throw new \Exception("Item [{$stock->tag_no}] was sold in another session!");
                }

                $unitPrice    = (float) $item['unit_price'];
                $qty          = (int)   $item['quantity'];
                $itemDisc     = (float) ($item['discount'] ?? 0);
                $makingCharge = (float) ($item['making_charge'] ?? 0);
                $ratePerGram  = (float) ($item['rate_per_gram'] ?? 0);
                $grossWeight  = (float) ($item['gross_weight'] ?? $stock->gross_weight);

                $lineTotal = ($unitPrice * $qty) - $itemDisc;
                $cgstRate  = 1.5;
                $sgstRate  = 1.5;
                $cgst      = round($lineTotal * $cgstRate / 100, 2);
                $sgst      = round($lineTotal * $sgstRate / 100, 2);

                $subtotal  += $lineTotal;
                $totalCgst += $cgst;
                $totalSgst += $sgst;

                $saleItemsData[] = [
                    'stock_item_id'  => $stock->id,
                    'tag_no'         => $stock->tag_no,
                    'product_name'   => $stock->product_name,
                    'product_type'   => $stock->productType?->type_name ?? '',
                    'metal_type'     => $stock->metal_type,
                    'purity'         => $stock->purity,
                    'huid_number'    => $stock->huid_number,
                    'hsn_code'       => $stock->hsn_code ?? '71131910',
                    'gross_weight'   => $grossWeight,
                    'net_weight'     => (float) ($stock->net_weight ?? $grossWeight),
                    'quantity'       => $qty,
                    'unit_price'     => $unitPrice,
                    'making_charge'  => $makingCharge,   // ✅ stored
                    'discount'       => $itemDisc,
                    'subtotal'       => $lineTotal,
                    'cgst_rate'      => $cgstRate,
                    'sgst_rate'      => $sgstRate,
                    'cgst_amount'    => $cgst,
                    'sgst_amount'    => $sgst,
                    'total'          => $lineTotal + $cgst + $sgst,
                ];

                // Update stock: mark as sold + store the rate used at time of sale
                $stock->update([
                    'status'     => 'sold',
                    'sale_price' => $unitPrice, // keep sale price updated
                ]);
            }

            $discountAmount = (float) ($request->discount_amount ?? 0);
            $totalAmount    = round($subtotal + $totalCgst + $totalSgst - $discountAmount, 2);
            $paidAmount     = (float) $request->paid_amount;
            $changeAmount   = max(0, round($paidAmount - $totalAmount, 2));
            $creditBalance  = $request->payment_type === 'credit'
                                ? max(0, $totalAmount - $paidAmount) : 0;

            $transaction = SalesTransaction::create([
                'invoice_no'      => SalesTransaction::generateInvoiceNo(),
                'contact_id'      => $request->contact_id ?: null,
                'sale_date'       => now()->toDateString(),
                'sale_time'       => now()->toTimeString(),
                'status'          => 'completed',
                'payment_type'    => $request->payment_type,
                'subtotal'        => $subtotal,
                'discount_amount' => $discountAmount,
                'cgst_amount'     => $totalCgst,
                'sgst_amount'     => $totalSgst,
                'total_amount'    => $totalAmount,
                'paid_amount'     => $paidAmount,
                'change_amount'   => $changeAmount,
                'credit_balance'  => $creditBalance,
                'cash_amount'     => (float) ($request->cash_amount ?? 0),
                'card_amount'     => (float) ($request->card_amount ?? 0),
                'gpay_amount'     => (float) ($request->gpay_amount ?? 0),
                'notes'           => $request->notes,
                'created_by'      => auth()->id(),
            ]);

            foreach ($saleItemsData as $itemData) {
                $transaction->items()->create($itemData);
            }

            return $transaction;
        });

        return response()->json([
            'status'     => 'success',
            'message'    => 'Sale completed! 🎉',
            'invoice_no' => $result->invoice_no,
            'invoice_id' => $result->id,
        ]);
    }

    // ════════════════════════════════════════════════════════
    //  Sales list
    // ════════════════════════════════════════════════════════
    public function index()
    {
        $sales = SalesTransaction::with(['customer', 'items', 'createdBy'])
                    ->orderByDesc('created_at')
                    ->get();
        return view('pos.index', compact('sales'));
    }

    // ════════════════════════════════════════════════════════
    //  Invoice view
    // ════════════════════════════════════════════════════════
    public function show(SalesTransaction $sale)
    {
        $sale->load(['customer', 'items', 'createdBy']);
        return view('pos.invoice', compact('sale'));
    }

    // ════════════════════════════════════════════════════════
    //  Cancel a sale — restore stock
    // ════════════════════════════════════════════════════════
    public function cancel(SalesTransaction $sale)
    {
        if ($sale->status !== 'completed') {
            return response()->json(['status' => 'error', 'message' => 'Sale cannot be cancelled.'], 422);
        }
        DB::transaction(function () use ($sale) {
            foreach ($sale->items as $item) {
                if ($item->stockItem) {
                    $item->stockItem->update(['status' => 'in_stock']);
                }
            }
            $sale->update(['status' => 'cancelled']);
        });
        return response()->json(['status' => 'success', 'message' => 'Sale cancelled, stock restored.']);
    }

    // ════════════════════════════════════════════════════════
    //  Helper — map StockItem to array
    //  Also returns daily rate info for frontend to use
    // ════════════════════════════════════════════════════════
    private function stockToArray(StockItem $item): array
    {
        return [
            'id'             => $item->id,
            'tag_no'         => $item->tag_no,
            'product_name'   => $item->product_name,
            'product_type'   => $item->productType?->type_name ?? '—',
            'category'       => $item->productCategory?->category_name ?? '—',
            'metal_type'     => strtolower($item->metal_type ?? ''),   // lowercase for rate lookup
            'purity'         => $item->purity ?? '',
            'huid_number'    => $item->huid_number ?? '',
            'hsn_code'       => $item->hsn_code ?? '71131910',
            'gross_weight'   => (float) $item->gross_weight,           // raw float for JS calc
            'net_weight'     => (float) $item->net_weight,
            'making_charge'  => (float) ($item->making_charge ?? 0),   // ✅ for price calc
            'sale_price'     => (float) ($item->sale_price ?? 0),      // 0 = calculate from rate
            'cost_price'     => (float) ($item->cost_price ?? 0),
            'status'         => $item->status,
            'in_stock'       => $item->status === 'in_stock',
        ];
    }
}

/*
════════════════════════════════════════════════════════════════
  app/Models/DailyRate.php  — ADD THIS MODEL IF MISSING
════════════════════════════════════════════════════════════════
*/
// namespace App\Models;
// use Illuminate\Database\Eloquent\Model;
//
// class DailyRate extends Model
// {
//     protected $fillable = [
//         'metal', 'purity', 'rate', 'rate_per', 'currency',
//         'effective_date', 'source', 'remarks', 'status', 'sort_order', 'created_by',
//     ];
//
//     protected $casts = [
//         'effective_date' => 'date',
//         'rate'           => 'decimal:2',
//     ];
//
//     public function scopeActive($q) { return $q->where('status', 'active'); }
//
//     // Get latest rate for given metal + purity
//     public static function getRate(string $metal, ?string $purity = null): float
//     {
//         $query = static::where('status','active')->where('metal', strtolower($metal));
//         if ($purity) $query->where('purity', $purity);
//         $rate = $query->orderByDesc('effective_date')->orderByDesc('id')->value('rate');
//         return (float) ($rate ?? 0);
//     }
// }