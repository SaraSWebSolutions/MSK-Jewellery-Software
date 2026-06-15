<?php
// app/Http/Controllers/LabelController.php
namespace App\Http\Controllers;

use App\Models\StockItem;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    // Show label builder page
    public function index()
    {
        return view('labels.index');
    }

    // AJAX: search stock items
    public function search(Request $request)
    {
        $q = trim($request->get('q', ''));

        $items = StockItem::with(['productType'])
            ->where('status', 'in_stock')
            ->where(function ($query) use ($q) {
                $query->where('tag_no', 'like', "%{$q}%")
                      ->orWhere('product_name', 'like', "%{$q}%")
                      ->orWhere('huid_number', 'like', "%{$q}%")
                      ->orWhereHas('productType', fn($qq) => $qq->where('type_name', 'like', "%{$q}%"));
            })
            ->limit(20)
            ->get()
            ->map(fn($item) => [
                'id'           => $item->id,
                'tag_no'       => $item->tag_no,
                'product_name' => $item->product_name ?? '',
                'product_type' => $item->productType?->type_name ?? '—',
                'metal_type'   => ucfirst($item->metal_type),
                'purity'       => $item->purity ?? '',
                'gross_weight' => number_format($item->gross_weight, 3),
                'huid_number'  => $item->huid_number ?? '',
                'pieces'       => $item->pieces,
                'sale_price'   => $item->sale_price ?? 0,
            ]);

        return response()->json($items);
    }

    // POST: generate printable label preview page
    public function preview(Request $request)
    {
        $itemsRaw    = json_decode($request->input('items', '[]'), true) ?? [];
        $settings    = json_decode($request->input('settings', '{}'), true) ?? [];

        $labels = [];
        foreach ($itemsRaw as $row) {
            $stock  = StockItem::with('productType')->find($row['id'] ?? null);
            if (!$stock) continue;
            $copies = max(1, min(100, (int)($row['copies'] ?? 1)));
            for ($i = 0; $i < $copies; $i++) {
                $labels[] = $stock;
            }
        }

        return view('labels.preview', compact('labels', 'settings'));
    }
}