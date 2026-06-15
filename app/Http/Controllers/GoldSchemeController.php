<?php
// app/Http/Controllers/GoldSchemeController.php

namespace App\Http\Controllers;

use App\Models\GoldScheme;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GoldSchemeController extends Controller
{
    // ── Validation rules ─────────────────────────────────────────
    private function rules(string $ignoreId = ''): array
    {
        return [
            'scheme_name'               => 'required|string|max:255',
            'scheme_code'               => ['required','string','max:30',
                                            Rule::unique('gold_schemes','scheme_code')
                                                ->ignore($ignoreId)
                                                ->whereNull('deleted_at')],
            'scheme_type'               => ['required', Rule::in(array_keys(GoldScheme::schemeTypes()))],
            'duration_months'           => 'required|integer|min:1|max:360',
            'bonus_months'              => 'nullable|integer|min:0|max:12',
            'min_installment'           => 'required|numeric|min:1',
            'max_installment'           => 'nullable|numeric|min:0',
            'installment_step'          => 'nullable|numeric|min:0',
            'payment_mode'              => ['required', Rule::in(array_keys(GoldScheme::paymentModes()))],
            'wastage_discount_pct'      => 'nullable|numeric|min:0|max:100',
            'making_discount_pct'       => 'nullable|numeric|min:0|max:100',
            'bonus_type'                => ['nullable', Rule::in(array_keys(GoldScheme::bonusTypes()))],
            'bonus_value'               => 'nullable|numeric|min:0',

            // Accumulation
            'accumulation_mode'         => ['required', Rule::in(array_keys(GoldScheme::accumulationModes()))],
            'gold_purity'               => ['nullable', Rule::in(array_keys(GoldScheme::goldPurities()))],
            'cash_account_label'        => 'nullable|string|max:100',

            'min_age'                   => 'nullable|integer|min:0|max:120',
            'max_age'                   => 'nullable|integer|min:0|max:120',
            'kyc_required'              => 'nullable|boolean',
            'early_closure_allowed'     => 'nullable|boolean',
            'early_closure_penalty_pct' => 'nullable|numeric|min:0|max:100',
            'description'               => 'nullable|string',
            'terms_conditions'          => 'nullable|string',
            'sort_order'                => 'nullable|integer|min:0',
            'is_featured'               => 'nullable|boolean',
            'status'                    => ['required', Rule::in(['active','inactive','draft'])],
        ];
    }

    private function fields(): array
    {
        return [
            'scheme_name','scheme_code','scheme_type',
            'duration_months','bonus_months',
            'min_installment','max_installment','installment_step','payment_mode',
            'wastage_discount_pct','making_discount_pct',
            'bonus_type','bonus_value',
            'accumulation_mode','gold_purity','cash_account_label',
            'min_age','max_age','kyc_required',
            'early_closure_allowed','early_closure_penalty_pct',
            'description','terms_conditions',
            'sort_order','is_featured','status',
        ];
    }

    // ── index ─────────────────────────────────────────────────────
    public function index()
    {
        $schemes          = GoldScheme::with('createdBy')->ordered()->get();
        $schemeTypes      = GoldScheme::schemeTypes();
        $accumulationModes= GoldScheme::accumulationModes();
        return view('gold_schemes.index', compact('schemes','schemeTypes','accumulationModes'));
    }

    // ── store ─────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate($this->rules());

        $scheme = GoldScheme::create($this->buildData($request));

        return response()->json([
            'status'  => 'success',
            'message' => 'Scheme created successfully! 🎉',
            'scheme'  => $this->rowData($scheme),
        ]);
    }

    // ── show (for edit modal) ─────────────────────────────────────
    public function show(GoldScheme $goldScheme)
    {
        return response()->json(['status' => 'success', 'scheme' => $goldScheme]);
    }

    // ── update ────────────────────────────────────────────────────
    public function update(Request $request, GoldScheme $goldScheme)
    {
        $request->validate($this->rules($goldScheme->id));

        $goldScheme->update($this->buildData($request));

        return response()->json([
            'status'  => 'success',
            'message' => 'Scheme updated successfully! ✅',
            'scheme'  => $this->rowData($goldScheme->fresh()),
        ]);
    }

    // ── destroy ───────────────────────────────────────────────────
    public function destroy(GoldScheme $goldScheme)
    {
        $goldScheme->delete();
        return response()->json(['status' => 'success', 'message' => 'Scheme deleted!']);
    }

    // ── toggle status ─────────────────────────────────────────────
    public function toggleStatus(GoldScheme $goldScheme)
    {
        $goldScheme->update([
            'status' => $goldScheme->status === 'active' ? 'inactive' : 'active'
        ]);
        return response()->json([
            'status'     => 'success',
            'new_status' => $goldScheme->status,
            'message'    => 'Status updated!',
        ]);
    }

    // ── private helpers ───────────────────────────────────────────

    private function buildData(Request $request): array
    {
        $mode = $request->accumulation_mode ?? 'none';

        return [
            ...$request->only($this->fields()),
            'bonus_months'              => $request->bonus_months              ?? 0,
            'installment_step'          => $request->installment_step          ?? 1,
            'wastage_discount_pct'      => $request->wastage_discount_pct      ?? 0,
            'making_discount_pct'       => $request->making_discount_pct       ?? 0,
            'bonus_value'               => $request->bonus_value               ?? 0,
            'early_closure_penalty_pct' => $request->early_closure_penalty_pct ?? 0,
            'sort_order'                => $request->sort_order                ?? 0,
            'kyc_required'              => $request->boolean('kyc_required', true),
            'early_closure_allowed'     => $request->boolean('early_closure_allowed'),
            'is_featured'               => $request->boolean('is_featured'),
            'accumulation_mode'         => $mode,
            // legacy flag – keep in sync
            'accumulate_gold'           => in_array($mode, ['gold_weight', 'both']) ? 1 : 0,
            // clear irrelevant fields based on mode
            'gold_purity'               => in_array($mode, ['gold_weight','both']) ? $request->gold_purity    : null,
            'cash_account_label'        => in_array($mode, ['cash_amount','both']) ? $request->cash_account_label : null,
        ];
    }

    private function rowData(GoldScheme $s): array
    {
        return [
            'id'                       => $s->id,
            'scheme_code'              => $s->scheme_code,
            'scheme_name'              => $s->scheme_name,
            'scheme_type'              => $s->scheme_type,
            'scheme_type_label'        => $s->scheme_type_label,
            'type_color'               => $s->type_color,
            'duration_months'          => $s->duration_months,
            'bonus_months'             => $s->bonus_months,
            'total_months'             => $s->total_months,
            'min_installment'          => $s->min_installment,
            'payment_mode_label'       => $s->payment_mode_label,
            'wastage_discount_pct'     => $s->wastage_discount_pct,
            'making_discount_pct'      => $s->making_discount_pct,
            'bonus_type_label'         => $s->bonus_type_label,
            'accumulation_mode'        => $s->accumulation_mode,
            'accumulation_mode_label'  => $s->accumulation_mode_label,
            'accumulation_icon'        => $s->accumulation_icon,
            'accumulates_gold'         => $s->accumulates_gold,
            'accumulates_cash'         => $s->accumulates_cash,
            'gold_purity'              => $s->gold_purity,
            'cash_account_label'       => $s->cash_account_label,
            'is_featured'              => $s->is_featured,
            'sort_order'               => $s->sort_order,
            'status'                   => $s->status,
            'status_badge_class'       => $s->status_badge_class,
        ];
    }
}