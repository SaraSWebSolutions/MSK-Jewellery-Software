<?php
// app/Http/Controllers/OldJewelleryController.php

namespace App\Http\Controllers;

use App\Models\OldJewelleryItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OldJewelleryController extends Controller
{
    // ── Validation rules ────────────────────────────────────────────────────
    private function rules(bool $isUpdate = false): array
    {
        return [
            'description'          => 'required|string|max:255',
            'metal_type'           => 'required|in:gold,silver,platinum,other',
            'purity'               => 'required|string|max:20',
            'gross_weight'         => 'required|numeric|min:0.001',
            'dust_weight'          => 'nullable|numeric|min:0',
            'net_weight'           => 'required|numeric|min:0.001',
            'exchange_rate'        => 'nullable|numeric|min:0',
            'exchange_value'       => 'nullable|numeric|min:0',
            'condition'            => 'nullable|in:good,fair,poor,scrap',
            'notes'                => 'nullable|string',
            'status'               => 'nullable|in:received,in_store,melted,returned,sold',
            'sales_transaction_id' => 'nullable|exists:sales_transactions,id',
            'quotation_id'         => 'nullable|exists:quotations,id',
            'received_by'          => 'nullable|exists:users,id',
            'melting_date'         => 'nullable|date',
            'melted_weight'        => 'nullable|numeric|min:0',
            'melting_notes'        => 'nullable|string',
        ];
    }

    // ── Index ────────────────────────────────────────────────────────────────
    public function index()
    {
        $items = OldJewelleryItem::with('receivedBy')
            ->latest()
            ->get();

        $users = User::orderBy('name')->get(['id', 'name']);

        // Stats
        $totalItems       = $items->count();
        $totalGrossWeight = $items->whereNotIn('status', ['returned'])->sum('gross_weight');
        $totalNetWeight   = $items->whereNotIn('status', ['returned'])->sum('net_weight');
        $totalValue       = $items->whereNotIn('status', ['returned'])->sum('exchange_value');
        $pendingMelt      = $items->whereIn('status', ['received', 'in_store'])->count();

        // Breakdown by metal
        $metalBreakdown = $items->groupBy('metal_type')->map(fn($g) => [
            'count'      => $g->count(),
            'net_weight' => $g->sum('net_weight'),
        ]);

        return view('old-jewellery.index', compact(
            'items', 'users',
            'totalItems', 'totalGrossWeight', 'totalNetWeight',
            'totalValue', 'pendingMelt', 'metalBreakdown'
        ));
    }

    // ── Store ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {

   
        $request->validate($this->rules());

        DB::beginTransaction();
        try {
            $item = OldJewelleryItem::create([
                'description'          => $request->description,
                'metal_type'           => $request->metal_type,
                'purity'               => $request->purity,
                'gross_weight'         => $request->gross_weight,
                'dust_weight'          => $request->dust_weight ?? 0,
                'net_weight'           => $request->net_weight,
                'exchange_rate'        => $request->exchange_rate,
                'exchange_value'       => $request->exchange_value,
                'condition'            => $request->condition ?? 'fair',
                'notes'                => $request->notes,
                'status'               => $request->status ?? 'received',
                'sales_transaction_id' => $request->sales_transaction_id,
                'quotation_id'         => $request->quotation_id,
                'received_by'          => $request->received_by,
                'melting_date'         => $request->melting_date,
                'melted_weight'        => $request->melted_weight,
                'melting_notes'        => $request->melting_notes,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "Old jewellery item {$item->item_no} added! 🎉",
                'item'    => $item->load('receivedBy'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // ── Update ────────────────────────────────────────────────────────────────
    public function update(Request $request, OldJewelleryItem $oldJewelleryItem)
    {
        $request->validate($this->rules(true));

        $oldJewelleryItem->update([
            'description'          => $request->description,
            'metal_type'           => $request->metal_type,
            'purity'               => $request->purity,
            'gross_weight'         => $request->gross_weight,
            'dust_weight'          => $request->dust_weight ?? 0,
            'net_weight'           => $request->net_weight,
            'exchange_rate'        => $request->exchange_rate,
            'exchange_value'       => $request->exchange_value,
            'condition'            => $request->condition ?? $oldJewelleryItem->condition,
            'notes'                => $request->notes,
            'status'               => $request->status ?? $oldJewelleryItem->status,
            'sales_transaction_id' => $request->sales_transaction_id,
            'quotation_id'         => $request->quotation_id,
            'received_by'          => $request->received_by,
            'melting_date'         => $request->melting_date,
            'melted_weight'        => $request->melted_weight,
            'melting_notes'        => $request->melting_notes,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Item updated! ✅',
            'item'    => $oldJewelleryItem->fresh(['receivedBy']),
        ]);
    }

    // ── Destroy ───────────────────────────────────────────────────────────────
    public function destroy(OldJewelleryItem $oldJewelleryItem)
    {
        $oldJewelleryItem->delete();
        return response()->json(['status' => 'success', 'message' => 'Item deleted!']);
    }

    // ── Next Item No ──────────────────────────────────────────────────────────
    public function nextItemNo()
    {
        $year  = date('Y');
        $count = OldJewelleryItem::withTrashed()->whereYear('created_at', $year)->count() + 1;
        $no    = 'OJ-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        return response()->json(['item_no' => $no]);
    }

    // ── Mark Melted ───────────────────────────────────────────────────────────
    public function markMelted(Request $request, OldJewelleryItem $oldJewelleryItem)
    {
        $request->validate([
            'melting_date'  => 'required|date',
            'melted_weight' => 'required|numeric|min:0.001',
            'melting_notes' => 'nullable|string',
        ]);

        $oldJewelleryItem->update([
            'status'        => 'melted',
            'melting_date'  => $request->melting_date,
            'melted_weight' => $request->melted_weight,
            'melting_notes' => $request->melting_notes,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Marked as melted!']);
    }
}