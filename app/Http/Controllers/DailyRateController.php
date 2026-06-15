<?php
namespace App\Http\Controllers;

use App\Models\DailyRate;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DailyRateController extends Controller
{
    private function rules(string $ignoreId = ''): array
    {
        return [
            'metal'          => 'required|string|max:50',
            'purity'         => 'required|string|max:20',
            'rate'           => 'required|numeric|min:0',
            'rate_per'       => 'required|in:gram,tola,ounce',
            'currency'       => 'required|string|max:10',
            'effective_date' => 'required|date',
            'source'         => 'nullable|string|max:100',
            'remarks'        => 'nullable|string|max:1000',
            'sort_order'     => 'nullable|integer|min:0',
            'status'         => 'required|in:active,inactive',
        ];
    }

    private function fields(): array
    {
        return ['metal','purity','rate','rate_per','currency','effective_date','source','remarks','sort_order','status'];
    }

    public function index()
    {
        $dailyRates = DailyRate::ordered()->get();
        return view('daily_rates.index', compact('dailyRates'));
    }

    public function create()
    {
        return view('daily_rates.create');
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        DailyRate::create([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Daily rate added successfully! 🎉',
            'redirect' => route('daily-rates.index'),
        ]);
    }

    public function show(DailyRate $dailyRate)
    {
        $dailyRate->load('createdBy');
        return view('daily_rates.view', compact('dailyRate'));
    }

    public function edit(DailyRate $dailyRate)
    {
        return view('daily_rates.edit', compact('dailyRate'));
    }

    public function update(Request $request, DailyRate $dailyRate)
    {
        $request->validate($this->rules($dailyRate->id));

        $dailyRate->update([
            ...$request->only($this->fields()),
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Daily rate updated successfully! ✅',
            'redirect' => route('daily-rates.index'),
        ]);
    }

    public function destroy(DailyRate $dailyRate)
    {
        $dailyRate->delete();
        return response()->json(['status' => 'success', 'message' => 'Daily rate deleted successfully!']);
    }

    public function toggleStatus(DailyRate $dailyRate)
    {
        $dailyRate->update(['status' => $dailyRate->status === 'active' ? 'inactive' : 'active']);
        return response()->json([
            'status'     => 'success',
            'new_status' => $dailyRate->status,
            'message'    => 'Status updated successfully!',
        ]);
    }
}