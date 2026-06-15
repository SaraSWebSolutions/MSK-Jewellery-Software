<?php
// app/Http/Controllers/UnitController.php
namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'unit_name'   => 'required|string|max:255',
            'unit_code'   => 'required|string|max:20|unique:units,unit_code' . ($ignoreId ? ",$ignoreId" : ''),
            'unit_type'   => 'required|in:weight,count,length,volume,carat,other',
            'description' => 'nullable|string',
            'sort_order'  => 'nullable|integer|min:0',
            'status'      => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return ['unit_name', 'unit_code', 'unit_type', 'description', 'sort_order', 'status'];
    }

    public function index()
    {
        $units = Unit::with('createdBy')->ordered()->get();
        return view('units.index', compact('units'));
    }

    public function create()
    {
        $unitTypes = Unit::unitTypes();
        return view('units.create', compact('unitTypes'));
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        Unit::create([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Unit created successfully! 🎉',
            'redirect' => route('units.index'),
        ]);
    }

    public function show(Unit $unit)
    {
        $unit->load('createdBy');
        return view('units.view', compact('unit'));
    }

    public function edit(Unit $unit)
    {
        $unitTypes = Unit::unitTypes();
        return view('units.edit', compact('unit', 'unitTypes'));
    }

    public function update(Request $request, Unit $unit)
    {
        $request->validate($this->rules($unit->id));

        $unit->update([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Unit updated successfully! ✅',
            'redirect' => route('units.index'),
        ]);
    }

    public function destroy(Unit $unit)
    {
        $unit->delete();
        return response()->json(['status' => 'success', 'message' => 'Unit deleted successfully!']);
    }

    public function toggleStatus(Unit $unit)
    {
        $unit->update(['status' => $unit->status === 'active' ? 'inactive' : 'active']);
        return response()->json([
            'status'     => 'success',
            'new_status' => $unit->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}