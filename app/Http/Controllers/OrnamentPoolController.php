<?php
// app/Http/Controllers/OrnamentPoolController.php
namespace App\Http\Controllers;

use App\Models\OrnamentPool;
use App\Models\OrnamentPoolEntry;
use App\Models\OrnamentPoolUsage;
use App\Models\BulkPurchase;
use App\Models\BulkPurchaseItem;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrnamentPoolController extends Controller
{
    // ── INDEX ─────────────────────────────────────────────────────────
    public function index()
    {
        $pools = OrnamentPool::with([
            'entries.purchase',
            'entries.metalItem',
            'entries.productMaster',
            'usages.purchase',
            'usages.supplier',
            'usages.productMaster',
            'saleItems',
            'saleItems.salesTransaction:id,invoice_no,sale_date,contact_id,total_amount,payment_type',
            'saleItems.salesTransaction.customer:id,name,phone',
        ])
        ->orderByRaw("FIELD(metal_type, 'gold', 'silver', 'platinum')")
        ->get();

        $suppliers = Contact::suppliers()->orderBy('name')->get();

        return view('ornament-pool.index', compact('pools', 'suppliers'));
    }

    // ── USE FORM ──────────────────────────────────────────────────────
    public function useForm(OrnamentPool $pool)
    {
        if ($pool->available_weight <= 0) {
            return redirect()->route('ornament-pool.index')
                ->with('error', 'This pool has no available weight!');
        }

        $suppliers = Contact::suppliers()->orderBy('name')->get();

        return view('ornament-pool.use', compact('pool', 'suppliers'));
    }

    // ── USE STORE ─────────────────────────────────────────────────────
    public function useStore(Request $request, OrnamentPool $pool)
    {
        // ── Step 1: Calculate product balance BEFORE validation
        //    so we can use it in the closure
        $productMasterId = $request->input('product_master_id')
            ? (int)$request->input('product_master_id')
            : null;

        // Get real product balance using our new helper
        // (entered - used - sold) for this specific product in this pool
        $productBalance = $pool->productBalance($productMasterId);

        $request->validate([
            'contact_id'        => 'required|exists:contacts,id',
            'product_master_id' => 'nullable|exists:product_masters,id',
            'weight_used'       => [
                'required', 'numeric', 'min:0.001',
                function ($attr, $val, $fail) use ($pool, $productMasterId, $productBalance) {
                    $w = (float)$val;

                    // Always check against whole pool available weight
                    if ($w > (float)$pool->available_weight + 0.0005) {
                        $fail("Only {$pool->available_weight}g available in the pool!");
                        return;
                    }

                    // If a specific product is selected, also validate against
                    // that product's real balance (entered - used - sold)
                    if ($productMasterId) {
                        if ($w > $productBalance + 0.0005) {
                            $fail("Only {$productBalance}g available for this product in pool!");
                        }
                    }
                },
            ],
            'rate_per_gram' => 'required|numeric|min:0.01',
            'usage_date'    => 'required|date',
            'notes'         => 'nullable|string|max:500',
        ]);

        $newPurchase = DB::transaction(function () use ($request, $pool, $productMasterId) {

            // Product name for notes
            $productName = $productMasterId
                ? optional(\App\Models\ProductMaster::find($productMasterId))->product_name
                : null;

            // ── 1. Create BulkPurchase ────────────────────────────────
            $purchase = BulkPurchase::create([
                'purchase_no' => BulkPurchase::generatePoolPurchaseNo(),
                'contact_id'    => $request->contact_id,
                'purchase_date' => $request->usage_date,
                'notes'         => trim(
                    'From ' . ucfirst($pool->metal_type) . ' Ornament Pool'
                    . ($pool->purity   ? ' (' . $pool->purity . ')'  : '')
                    . ($productName    ? ' — ' . $productName         : '')
                    . ($request->notes ? ' — ' . $request->notes      : '')
                ),
                'status'     => 'pending',
                'created_by' => auth()->id(),
            ]);

            // ── 2. Create BulkPurchaseItem ────────────────────────────
            $grossWt   = (float)$request->weight_used;
            $ratePerGm = (float)$request->rate_per_gram;
            $taxable   = round($grossWt * $ratePerGm, 2);
            $cgst      = round($taxable * 1.5 / 100, 2);
            $sgst      = round($taxable * 1.5 / 100, 2);
            $lineTotal = $taxable + $cgst + $sgst;

            $purchase->items()->create([
                'metal_type'       => $pool->metal_type,
                'purity'           => $pool->purity ?: null,
                'gross_weight'     => $grossWt,
                'rate_per_gram'    => $ratePerGm,
                'remaining_weight' => $grossWt,
                'cgst_rate'        => 1.5,
                'sgst_rate'        => 1.5,
                'huid_charges'     => 0,
                'huid_cgst_rate'   => 9,
                'huid_sgst_rate'   => 9,
                'taxable_amount'   => $taxable,
                'cgst_amount'      => $cgst,
                'sgst_amount'      => $sgst,
                'total_tax_amount' => $cgst + $sgst,
                'total_amount'     => $lineTotal,
                'line_total'       => $lineTotal,
            ]);

            $purchase->recalcGrandTotals();

            // ── 3. Record usage in pool ───────────────────────────────
            OrnamentPoolUsage::create([
                'ornament_pool_id'  => $pool->id,
                'bulk_purchase_id'  => $purchase->id,
                'contact_id'        => $request->contact_id,
                'product_master_id' => $productMasterId,
                'weight_used'       => $grossWt,
                'rate_per_gram'     => $ratePerGm,
                'usage_date'        => $request->usage_date,
                'notes'             => $request->notes ?? null,
                'created_by'        => auth()->id(),
            ]);

            // ── 4. Update pool totals ─────────────────────────────────
            $pool->increment('used_weight', $grossWt);
            $pool->recalc();

            // ── Activity Log ──────────────────────────────────────────
            \App\Models\ActivityLog::log(
                module      : 'ornament_pool',
                action      : 'used',
                recordId    : $pool->id,
                recordLabel : $pool->label,
                oldValues   : [],
                newValues   : [
                    'weight_used'    => $grossWt . 'g',
                    'rate_per_gram'  => '₹' . $ratePerGm,
                    'product_master' => $productName ?? '—',
                    'supplier'       => Contact::find($request->contact_id)?->name ?? '—',
                    'purchase_no'    => $purchase->purchase_no,
                ],
                note : $grossWt . 'g'
                       . ($productName ? " of {$productName}" : '')
                       . ' used from ' . $pool->label
                       . ' pool → ' . $purchase->purchase_no
            );

            return $purchase;
        });

        return response()->json([
            'status'   => 'success',
            'message'  => "Purchase {$newPurchase->purchase_no} created! Ready to split. 🎉",
            'redirect' => route('purchases.split.create', $newPurchase),
        ]);
    }
}