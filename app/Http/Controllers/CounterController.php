<?php
// app/Http/Controllers/CounterController.php
namespace App\Http\Controllers;

use App\Models\Counter;
use Illuminate\Http\Request;

class CounterController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'counter_name'  => 'required|string|max:255',
            'counter_code'  => 'required|string|max:20|unique:counters,counter_code' . ($ignoreId ? ",$ignoreId" : ''),
            'location'      => 'nullable|string|max:255',
            'incharge_name' => 'nullable|string|max:255',
            'mobile_number' => 'nullable|string|max:20',
            'sort_order'    => 'nullable|integer|min:0',
            'status'        => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return ['counter_name', 'counter_code', 'location', 'incharge_name', 'mobile_number', 'sort_order', 'status'];
    }

    public function index()
    {
        $counters = Counter::ordered()->get();
        return view('counters.index', compact('counters'));
    }

    public function create()
    {
        return view('counters.create');
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        Counter::create([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Counter created successfully! 🎉',
            'redirect' => route('counters.index'),
        ]);
    }

    public function show(Counter $counter)
    {
        $counter->load('createdBy');
        return view('counters.view', compact('counter'));
    }

    public function edit(Counter $counter)
    {
        return view('counters.edit', compact('counter'));
    }

    public function update(Request $request, Counter $counter)
    {
        $request->validate($this->rules($counter->id));

        $counter->update([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Counter updated successfully! ✅',
            'redirect' => route('counters.index'),
        ]);
    }

    public function destroy(Counter $counter)
    {
        $counter->delete();
        return response()->json(['status' => 'success', 'message' => 'Counter deleted successfully!']);
    }

    public function toggleStatus(Counter $counter)
    {
        $counter->update(['status' => $counter->status === 'active' ? 'inactive' : 'active']);
        return response()->json([
            'status'     => 'success',
            'new_status' => $counter->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}