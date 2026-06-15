<?php
// app/Http/Controllers/DesignTypeController.php
namespace App\Http\Controllers;

use App\Models\DesignType;
use Illuminate\Http\Request;

class DesignTypeController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'design_name' => 'required|string|max:255',
            'design_code' => 'required|string|max:50|unique:design_types,design_code'
                             . ($ignoreId ? ",{$ignoreId}" : ''),
            'category'    => 'required|in:' . implode(',', array_keys(DesignType::categories())),
            'metal_type'  => 'nullable|in:' . implode(',', array_keys(DesignType::metalTypes())),
            'description' => 'nullable|string|max:1000',
            'sort_order'  => 'nullable|integer|min:0',
            'status'      => 'required|in:active,inactive',
        ];
    }

    // ── Index — full page with all data for JS ────────────────
    public function index()
    {
        $designTypes = DesignType::with('createdBy')->ordered()->get();
        $categories  = DesignType::categories();
        $metalTypes  = DesignType::metalTypes();
        return view('design-types.index', compact('designTypes', 'categories', 'metalTypes'));
    }

    // ── Store ─────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate($this->rules());

        $dt = DesignType::create([
            'design_name' => $request->design_name,
            'design_code' => $request->design_code,
            'category'    => $request->category,
            'metal_type'  => $request->metal_type  ?: null,
            'description' => $request->description ?: null,
            'sort_order'  => $request->sort_order  ?? 0,
            'status'      => $request->status,
            'created_by'  => auth()->id(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Design type created successfully! 🎉',
            'row'     => $this->rowData($dt->fresh('createdBy')),
        ]);
    }

    // ── Show single for edit modal ────────────────────────────
    public function show(DesignType $designType)
    {
        return response()->json([
            'status' => 'success',
            'data'   => $designType,
        ]);
    }

    // ── Update ────────────────────────────────────────────────
    public function update(Request $request, DesignType $designType)
    {
        $request->validate($this->rules($designType->id));

        $designType->update([
            'design_name' => $request->design_name,
            'design_code' => $request->design_code,
            'category'    => $request->category,
            'metal_type'  => $request->metal_type  ?: null,
            'description' => $request->description ?: null,
            'sort_order'  => $request->sort_order  ?? 0,
            'status'      => $request->status,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Design type updated! ✅',
            'row'     => $this->rowData($designType->fresh('createdBy')),
        ]);
    }

    // ── Delete ────────────────────────────────────────────────
    public function destroy(DesignType $designType)
    {
        $designType->delete();
        return response()->json(['status' => 'success', 'message' => 'Design type deleted!']);
    }

    // ── Toggle status ─────────────────────────────────────────
    public function toggleStatus(DesignType $designType)
    {
        $designType->update([
            'status' => $designType->status === 'active' ? 'inactive' : 'active',
        ]);
        return response()->json([
            'status'     => 'success',
            'new_status' => $designType->status,
            'message'    => 'Status updated!',
        ]);
    }

    // ── Suggest code (AJAX) ───────────────────────────────────
    public function suggestCode(Request $request)
    {
        $code = DesignType::suggestCode($request->name ?? '');
        return response()->json(['code' => $code]);
    }

    // ── Helper: row data for JS after save ───────────────────
    private function rowData(DesignType $dt): array
    {
        return [
            'id'                 => $dt->id,
            'design_name'        => $dt->design_name,
            'design_code'        => strtoupper($dt->design_code),
            'category'           => $dt->category,
            'category_label'     => $dt->category_label,
            'metal_type'         => $dt->metal_type,
            'metal_type_label'   => $dt->metal_type_label,
            'description'        => $dt->description,
            'sort_order'         => $dt->sort_order,
            'status'             => $dt->status,
            'created_by_name'    => optional($dt->createdBy)->name ?? '—',
            'created_at_fmt'     => $dt->created_at?->format('d M Y'),
        ];
    }
}