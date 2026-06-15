<?php
// app/Http/Controllers/QuotationController.php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SalesTransaction;
use App\Models\SaleItem;
use App\Models\StockItem;
use App\Models\Contact;
use App\Models\DailyRate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Traits\HandlesSplitTags;

class QuotationController extends Controller
{
     use HandlesSplitTags;
    // ══════════════════════════════════════════════
    // INDEX
    // ══════════════════════════════════════════════
    public function index()
    {
        $quotations = Quotation::with(['customer', 'createdBy', 'salesPerson', 'items'])
            ->ordered()->get();

        $totalQuotations  = $quotations->count();
        $draftCount       = $quotations->where('status', 'draft')->count();
        $sentCount        = $quotations->where('status', 'sent')->count();
        $convertedCount   = $quotations->where('status', 'converted')->count();
        $totalValue       = $quotations->whereNotIn('status', ['rejected'])->sum('total_amount');

        return view('quotations.index', compact(
            'quotations', 'totalQuotations', 'draftCount',
            'sentCount', 'convertedCount', 'totalValue'
        ));
    }

    // ══════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════
    public function create()
    {
        $contacts       = Contact::customers()->orderBy('name')->get();
        $salesPersons   = User::orderBy('name')->get();
        $dailyRatesJson = $this->getDailyRatesJson();

        return view('quotations.create', compact('contacts', 'salesPersons', 'dailyRatesJson'));
    }

  
    // ══════════════════════════════════════════════
    // SHOW
    // ══════════════════════════════════════════════
  public function show(Quotation $quotation)
{
    $quotation->load(['customer', 'createdBy', 'salesPerson', 'items.productMaster', 'items.stockItem.productSubType', 'sale']); // ✅
    return view('quotations.show', compact('quotation'));
}

   // ══════════════════════════════════════════════
// STORE
// ══════════════════════════════════════════════
public function store_16_3_26(Request $request)
{
    $this->validateQuotationRequest($request);

    $quotation = DB::transaction(function () use ($request) {
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst] = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio, 2);
            $totalSgst = round($totalSgst * $ratio, 2);
        }

        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $cartTotal       = round($taxableAmt + $totalCgst + $totalSgst, 2);
        $grandTotal      = max(0, round($cartTotal - $ojExchangeTotal, 2));

        $quotation = Quotation::create([
            'quotation_no'           => Quotation::generateQuotationNo(),
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? 'draft',
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => $subtotalRaw,
            'discount_amount'        => $totalItemDisc + $billDisc,
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            // Keep JSON snapshot as backup/display — actual rows stored below
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $request->notes,
            'created_by'             => auth()->id(),
        ]);

        foreach ($calcItems as $item) {
            QuotationItem::create($this->buildQuotationItemData($item, $quotation->id));
        }

        // ✅ Store OJ items as proper DB rows linked to quotation
        if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
            foreach ($request->old_jewellery_items as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'   => $quotation->id,
                    'description'    => $oj['description']    ?? null,
                    'metal_type'     => $oj['metal_type']     ?? 'gold',
                    'purity'         => $oj['purity']         ?? null,
                    'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                    'condition'      => 'melting',
                    'status'         => 'received',
                    'received_by'    => auth()->id(),
                ]);
            }
        }

        return $quotation;
    });

    return response()->json([
        'status'       => 'success',
        'message'      => 'Quotation saved! ' . $quotation->quotation_no . ' 🎉',
        'quotation_no' => $quotation->quotation_no,
        'redirect'     => route('quotations.show', $quotation),
    ]);
}

public function store_18_3_26_1(Request $request)
    {

    // dd($request);
        $this->validateQuotationRequest($request);

        $quotation = DB::transaction(function () use ($request) {
            [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
                = $this->calcItems($request->items);

            $billDisc   = (float) ($request->discount_amount ?? 0);
            $subtotal   = $subtotalRaw - $totalItemDisc;
            $taxableAmt = max(0, $subtotal - $billDisc);

            if ($billDisc > 0 && $subtotal > 0) {
                $ratio     = $taxableAmt / $subtotal;
                $totalCgst = round($totalCgst * $ratio, 2);
                $totalSgst = round($totalSgst * $ratio, 2);
            }

            $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
            $cartTotal       = round($taxableAmt + $totalCgst + $totalSgst, 2);
            $grandTotal      = max(0, round($cartTotal - $ojExchangeTotal, 2));

            $quotation = Quotation::create([
                'quotation_no'            => Quotation::generateQuotationNo(),
                'contact_id'              => $request->contact_id ?: null,
                'quotation_date'          => $request->quotation_date,
                'valid_until'             => $request->valid_until ?: null,
                'status'                  => $request->status ?? 'draft',
                'sales_person_id'         => $request->sales_person_id ?: null,
                'subtotal'                => $subtotalRaw,
                'discount_amount'         => $totalItemDisc + $billDisc,
                'discount_percent'        => $request->discount_percent ?? 0,
                'cgst_amount'             => $totalCgst,
                'sgst_amount'             => $totalSgst,
                'total_amount'            => $grandTotal,
                'old_jewellery_exchange'  => $ojExchangeTotal,
                'old_jewellery_items'     => $ojExchangeTotal > 0
                    ? json_encode($request->old_jewellery_items ?? [])
                    : null,
                'notes'                   => $request->notes,
                'created_by'              => auth()->id(),
                // ── Split quotation tracking ──
                'split_quotation_label'   => $request->split_quotation_label ?? null,
                'split_quotation_total'   => $request->split_quotation_total ?? null,
                
            ]);

            foreach ($calcItems as $item) {
                QuotationItem::create(
                    $this->buildQuotationItemData($item, $quotation->id)
                );
            }

            // ── OJ items ──
            if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
                foreach ($request->old_jewellery_items as $oj) {
                    \App\Models\OldJewelleryItem::create([
                        'quotation_id'   => $quotation->id,
                        'description'    => $oj['description']    ?? null,
                        'metal_type'     => $oj['metal_type']     ?? 'gold',
                        'purity'         => $oj['purity']         ?? null,
                        'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                        'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                        'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                        'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                        'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                        'condition'      => 'melting',
                        'status'         => 'received',
                        'received_by'    => auth()->id(),
                    ]);
                }
            }

            // ── Process split tags — rename + record StockItemSplit rows ──
            if ($request->filled('split_quotation_label')
                && !empty($request->split_tag_weights)) {
                $this->processSplitTags(
                    splitTagWeights: $request->split_tag_weights,
                    splitLabel:      $request->split_quotation_label,
                    sourceType:      'quotation',
                    sourceId:        $quotation->id,
                    sourceLabel:     $quotation->quotation_no,
                );
            }

            return $quotation;
        });

        return response()->json([
            'status'       => 'success',
            'message'      => 'Quotation saved! ' . $quotation->quotation_no . ' 🎉',
            'quotation_no' => $quotation->quotation_no,
            'redirect'     => route('quotations.show', $quotation),
        ]);
    }


    public function store_18_3_26(Request $request)
{
    $this->validateQuotationRequest($request);

    $quotation = DB::transaction(function () use ($request) {
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio, 2);
            $totalSgst = round($totalSgst * $ratio, 2);
        }

        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied        ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied         ?? 0);

        $cartTotal  = round($taxableAmt + $totalCgst + $totalSgst, 2);
        $grandTotal = max(0, round($cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied, 2));

        // Build notes with scheme info
        $notesText = trim($request->notes ?? '');
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }

        $quotation = Quotation::create([
            'quotation_no'           => Quotation::generateQuotationNo(),
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? 'draft',
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => $subtotalRaw,
            'discount_amount'        => $totalItemDisc + $billDisc,
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            // ── Split quotation tracking ──
            'split_quotation_label'  => $request->split_quotation_label ?? null,
            'split_quotation_total'  => $request->split_quotation_total ?? null,
            // ── Advance fields ──
            'advance_id'             => $request->advance_id            ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no    ?? null,
            // ── Scheme fields ──
            'scheme_id'              => $request->scheme_id             ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no  ?? null,
        ]);

        foreach ($calcItems as $item) {
            QuotationItem::create(
                $this->buildQuotationItemData($item, $quotation->id)
            );
        }

        // ── OJ items ──
        if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
            foreach ($request->old_jewellery_items as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'   => $quotation->id,
                    'description'    => $oj['description']    ?? null,
                    'metal_type'     => $oj['metal_type']     ?? 'gold',
                    'purity'         => $oj['purity']         ?? null,
                    'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                    'condition'      => 'melting',
                    'status'         => 'received',
                    'received_by'    => auth()->id(),
                ]);
            }
        }

        // ── Process split tags ──
        if ($request->filled('split_quotation_label')
            && !empty($request->split_tag_weights)) {
            $this->processSplitTags(
                splitTagWeights: $request->split_tag_weights,
                splitLabel:      $request->split_quotation_label,
                sourceType:      'quotation',
                sourceId:        $quotation->id,
                sourceLabel:     $quotation->quotation_no,
            );
        }

        return $quotation;
    });

    return response()->json([
        'status'       => 'success',
        'message'      => 'Quotation saved! ' . $quotation->quotation_no . ' 🎉',
        'quotation_no' => $quotation->quotation_no,
        'redirect'     => route('quotations.show', $quotation),
    ]);
}

public function store20_3_26(Request $request)
{
    $this->validateQuotationRequest($request);

    $quotation = DB::transaction(function () use ($request) {
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio, 2);
            $totalSgst = round($totalSgst * $ratio, 2);
        }

        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $advanceApplied  = (float) ($request->advance_applied        ?? 0);
        $schemeApplied   = (float) ($request->scheme_applied         ?? 0);

        $cartTotal  = round($taxableAmt + $totalCgst + $totalSgst, 2);
        $grandTotal = max(0, round($cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied, 2));

        // Build notes with scheme info
        $notesText = trim($request->notes ?? '');
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied, 2)
            );
        }

        $quotation = Quotation::create([
            'quotation_no'           => Quotation::generateQuotationNo(),
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? 'draft',
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => $subtotalRaw,
            'discount_amount'        => $totalItemDisc + $billDisc,
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'split_quotation_label'  => $request->split_quotation_label ?? null,
            'split_quotation_total'  => $request->split_quotation_total ?? null,
            'advance_id'             => $request->advance_id            ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no    ?? null,
            'scheme_id'              => $request->scheme_id             ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no  ?? null,
        ]);

        foreach ($calcItems as $item) {
            QuotationItem::create(
                $this->buildQuotationItemData($item, $quotation->id)
            );
        }

        // ── OJ items ──
        if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
            foreach ($request->old_jewellery_items as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'   => $quotation->id,
                    'description'    => $oj['description']    ?? null,
                    'metal_type'     => $oj['metal_type']     ?? 'gold',
                    'purity'         => $oj['purity']         ?? null,
                    'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                    'condition'      => 'melting',
                    'status'         => 'received',
                    'received_by'    => auth()->id(),
                ]);
            }
        }

        // ── Process split tags ──
        if ($request->filled('split_quotation_label')
            && !empty($request->split_tag_weights)) {
            $this->processSplitTags(
                splitTagWeights: $request->split_tag_weights,
                splitLabel:      $request->split_quotation_label,
                sourceType:      'quotation',
                sourceId:        $quotation->id,
                sourceLabel:     $quotation->quotation_no,
            );
        }

        // ══════════════════════════════════════════════════
        // ACTIVITY LOG
        // ══════════════════════════════════════════════════

        // ── Collect tag numbers for log description ──
        $tagNos = collect($request->items ?? [])
            ->pluck('tag_no')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $itemCount   = count($request->items ?? []);
        $isSplit     = $request->filled('split_quotation_label');
        $splitSuffix = $isSplit
            ? ' (Split ' . $request->split_quotation_label . '/'
              . ($request->split_quotation_total ?? '?') . ')'
            : '';

        // ── Customer name ──
        $customerName = 'Walk-in';
        if ($request->contact_id) {
            $contact      = \App\Models\Contact::find($request->contact_id);
            $customerName = $contact?->name ?? 'Unknown';
        }

        // ── Build human-readable description ──
        $description = sprintf(
            'Quotation %s created for %s · %d item(s) · ₹%s%s',
            $quotation->quotation_no,
            $customerName,
            $itemCount,
            number_format($grandTotal, 2),
            $splitSuffix
        );

        // ── Build structured properties ──
        $properties = [
            'quotation_no'    => $quotation->quotation_no,
            'quotation_id'    => $quotation->id,
            'contact_id'      => $request->contact_id ?: null,
            'customer_name'   => $customerName,
            'quotation_date'  => $request->quotation_date,
            'valid_until'     => $request->valid_until ?: null,
            'status'          => $request->status ?? 'draft',
            'items'           => [
                'count'    => $itemCount,
                'tag_nos'  => $tagNos,
            ],
            'amounts'         => [
                'subtotal'        => round($subtotalRaw, 2),
                'item_discount'   => round($totalItemDisc, 2),
                'bill_discount'   => round($billDisc, 2),
                'taxable'         => round($taxableAmt, 2),
                'cgst'            => round($totalCgst, 2),
                'sgst'            => round($totalSgst, 2),
                'cart_total'      => round($cartTotal, 2),
                'grand_total'     => $grandTotal,
            ],
        ];

        // ── Deductions (only add keys that are non-zero) ──
        $deductions = [];
        if ($ojExchangeTotal > 0) {
            $deductions['old_jewellery_exchange'] = $ojExchangeTotal;
        }
        if ($advanceApplied > 0) {
            $deductions['advance_applied']  = $advanceApplied;
            $deductions['advance_voucher']  = $request->advance_voucher_no ?? null;
        }
        if ($schemeApplied > 0) {
            $deductions['scheme_applied']      = $schemeApplied;
            $deductions['scheme_enrollment_no'] = $request->scheme_enrollment_no ?? null;
        }
        if (!empty($deductions)) {
            $properties['deductions'] = $deductions;
        }

        // ── Split info ──
        if ($isSplit) {
            $properties['split'] = [
                'label'             => $request->split_quotation_label,
                'of'                => $request->split_quotation_total ?? null,
                'split_tag_weights' => $request->split_tag_weights ?? [],
            ];
        }

      // ── Write the log ──
\App\Models\ActivityLog::log(
    module      : 'quotation',
    action      : 'created',
    recordId    : $quotation->id,
    recordLabel : $quotation->quotation_no,
    oldValues   : [],
    newValues   : $properties,
    note        : $description
);

        return $quotation;
    });

    return response()->json([
        'status'       => 'success',
        'message'      => 'Quotation saved! ' . $quotation->quotation_no . ' 🎉',
        'quotation_no' => $quotation->quotation_no,
        'redirect'     => route('quotations.show', $quotation),
    ]);
}


public function store(Request $request)
{
    $this->validateQuotationRequest($request);
 
    $quotation = DB::transaction(function () use ($request) {
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);
 
        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);
 
        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = $totalCgst * $ratio;
            $totalSgst = $totalSgst * $ratio;
        }
 
        // ── Round everything to whole numbers ───────────────────────────
        $taxableAmt = (int) round($taxableAmt);
        $totalCgst  = (int) round($totalCgst);
        $totalSgst  = (int) round($totalSgst);
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;
 
        $ojExchangeTotal = (int) round((float) ($request->old_jewellery_exchange ?? 0));
        $advanceApplied  = (int) round((float) ($request->advance_applied        ?? 0));
        $schemeApplied   = (int) round((float) ($request->scheme_applied         ?? 0));
 
        $grandTotal = (int) max(0, $cartTotal - $ojExchangeTotal - $advanceApplied - $schemeApplied);
 
        // ── Notes with scheme info ──────────────────────────────────────
        $notesText = trim($request->notes ?? '');
        if ($schemeApplied > 0 && $request->scheme_enrollment_no) {
            $notesText = trim(
                $notesText
                . ' | Scheme: ' . $request->scheme_enrollment_no
                . ' ₹' . number_format($schemeApplied)
            );
        }
 
        $quotation = Quotation::create([
            'quotation_no'           => Quotation::generateQuotationNo(),
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? 'draft',
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => (int) round($subtotalRaw),
            'discount_amount'        => (int) round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $notesText,
            'created_by'             => auth()->id(),
            'split_quotation_label'  => $request->split_quotation_label ?? null,
            'split_quotation_total'  => $request->split_quotation_total ?? null,
            'advance_id'             => $request->advance_id            ?? null,
            'advance_applied'        => $advanceApplied,
            'advance_voucher_no'     => $request->advance_voucher_no    ?? null,
            'scheme_id'              => $request->scheme_id             ?? null,
            'scheme_applied'         => $schemeApplied,
            'scheme_enrollment_no'   => $request->scheme_enrollment_no  ?? null,
        ]);
 
        foreach ($calcItems as $item) {
            QuotationItem::create(
                $this->buildQuotationItemData($item, $quotation->id)
            );
        }
 // ── OJ items ────────────────────────────────────────────────────
if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
    foreach ($request->old_jewellery_items as $oj) {
        $metal = $oj['metal_type'] ?? 'gold';
        
        \App\Models\OldJewelleryItem::create([
            'quotation_id'   => $quotation->id,
            'description'    => $oj['description'] ?? ('Old ' . ucfirst($metal)),
            'metal_type'     => $metal,
            'purity'         => $oj['purity']         ?? null,
            'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
            'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
            'net_weight'     => (float) ($oj['net_weight']     ?? 0),
            'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
            'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
            'condition'      => 'melting',
            'status'         => 'received',
            'received_by'    => auth()->id(),
        ]);
    }
}
 
        // ── Process split tags ───────────────────────────────────────────
        if ($request->filled('split_quotation_label')
            && !empty($request->split_tag_weights)) {
            $this->processSplitTags(
                splitTagWeights: $request->split_tag_weights,
                splitLabel:      $request->split_quotation_label,
                sourceType:      'quotation',
                sourceId:        $quotation->id,
                sourceLabel:     $quotation->quotation_no,
            );
        }
 
        // ── Activity log ─────────────────────────────────────────────────
        $tagNos      = collect($request->items ?? [])->pluck('tag_no')->filter()->unique()->values()->toArray();
        $itemCount   = count($request->items ?? []);
        $isSplit     = $request->filled('split_quotation_label');
        $splitSuffix = $isSplit
            ? ' (Split ' . $request->split_quotation_label . '/' . ($request->split_quotation_total ?? '?') . ')'
            : '';
        $customerName = 'Walk-in';
        if ($request->contact_id) {
            $contact      = \App\Models\Contact::find($request->contact_id);
            $customerName = $contact?->name ?? 'Unknown';
        }
 
        \App\Models\ActivityLog::log(
            module      : 'quotation',
            action      : 'created',
            recordId    : $quotation->id,
            recordLabel : $quotation->quotation_no,
            oldValues   : [],
            newValues   : [
                'quotation_no'  => $quotation->quotation_no,
                'customer_name' => $customerName,
                'items'         => ['count' => $itemCount, 'tag_nos' => $tagNos],
                'amounts'       => [
                    'subtotal'    => $subtotalRaw,
                    'cgst'        => $totalCgst,
                    'sgst'        => $totalSgst,
                    'grand_total' => $grandTotal,
                ],
            ],
            note : sprintf(
                'Quotation %s created for %s · %d item(s) · ₹%s%s',
                $quotation->quotation_no,
                $customerName,
                $itemCount,
                number_format($grandTotal),
                $splitSuffix
            )
        );
 
        return $quotation;
    });
 
    return response()->json([
        'status'       => 'success',
        'message'      => 'Quotation saved! ' . $quotation->quotation_no . ' 🎉',
        'quotation_no' => $quotation->quotation_no,
        'redirect'     => route('quotations.show', $quotation),
    ]);
}
// ══════════════════════════════════════════════
// EDIT
// ══════════════════════════════════════════════
public function edit(Quotation $quotation)
{
    if (in_array($quotation->status, ['converted', 'rejected'])) {
        return redirect()->route('quotations.show', $quotation)
            ->with('error', 'This quotation cannot be edited.');
    }

    $quotation->load(['customer', 'salesPerson', 'items', 'oldJewelleryItems']);
    $contacts       = Contact::customers()->orderBy('name')->get();
    $salesPersons   = User::orderBy('name')->get();
    $dailyRatesJson = $this->getDailyRatesJson();

    $existingItemsJson = $quotation->items->map(fn($item) => [
        'id'                 => $item->id,
        'stock_item_id'      => $item->stock_item_id,
        'tag_no'             => $item->tag_no,
        'product_name'       => $item->product_name,
        'product_type'       => $item->product_type        ?? '',
        'metal_type'         => $item->metal_type          ?? '',
        'purity'             => $item->purity              ?? '',
        'huid_number'        => $item->huid_number         ?? '',
        'gross_weight'       => (float) $item->gross_weight,
        'net_weight'         => (float) ($item->net_weight ?: $item->gross_weight),
        'wastage_percent'    => (float) ($item->wastage_percent  ?? 0),
        'wastage_weight'     => (float) ($item->wastage_weight   ?? 0),
        'wastage_amount'     => (float) ($item->wastage_amount   ?? 0),
        'daily_rate_used'    => (float) ($item->daily_rate_used  ?? 0),
        'metal_cost'         => (float) ($item->metal_cost       ?? 0),
        'making_charge_type' => $item->making_charge_type  ?? 'per_gram',
        'making_charge_rate' => (float) ($item->making_charge_rate ?? 0),
        'unit_price'         => (float) $item->unit_price,
        'making_charge'      => (float) ($item->making_charge    ?? 0),
        'discount'           => (float) ($item->discount         ?? 0),
        'cgst_rate'          => (float) ($item->cgst_rate        ?? 1.5),
        'sgst_rate'          => (float) ($item->sgst_rate        ?? 1.5),
         'product_master_id'  => $item->product_master_id,
         'sub_type_name'      => optional(
    \App\Models\StockItem::find($item->stock_item_id)
)->productSubType?->sub_type_name ?? null,
    ])->values();

    // ✅ Now loaded from actual DB rows — not JSON
    $existingOjItemsJson = $quotation->oldJewelleryItems->map(fn($oj) => [
        'id'             => $oj->id,   // Pass ID so update() can match rows
        'description'    => $oj->description   ?? '',
        'metal_type'     => $oj->metal_type     ?? 'gold',
        'purity'         => $oj->purity         ?? '',
        'gross_weight'   => (float) $oj->gross_weight,
        'dust_weight'    => (float) $oj->dust_weight,
        'net_weight'     => (float) $oj->net_weight,
        'exchange_rate'  => (float) $oj->exchange_rate,
        'exchange_value' => (float) $oj->exchange_value,
    ])->values();

    return view('quotations.edit', compact(
        'quotation', 'contacts', 'salesPersons',
        'dailyRatesJson', 'existingItemsJson',
        'existingOjItemsJson'
    ));
}

// ══════════════════════════════════════════════
// UPDATE
// ══════════════════════════════════════════════
public function update_20_3_26(Request $request, Quotation $quotation)
{
    if (in_array($quotation->status, ['converted', 'rejected'])) {
        return response()->json(['status' => 'error', 'message' => 'This quotation cannot be edited.'], 422);
    }

    $this->validateQuotationRequest($request, withItemId: true);

    DB::transaction(function () use ($request, $quotation) {
        $incomingIds = collect($request->items)->pluck('quotation_item_id')->filter()->toArray();

        // Delete removed quotation items
        $quotation->items->filter(fn($qi) => !in_array($qi->id, $incomingIds))->each->delete();

        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst] = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = round($totalCgst * $ratio, 2);
            $totalSgst = round($totalSgst * $ratio, 2);
        }

        $ojExchangeTotal = (float) ($request->old_jewellery_exchange ?? 0);
        $cartTotal       = round($taxableAmt + $totalCgst + $totalSgst, 2);
        $grandTotal      = max(0, round($cartTotal - $ojExchangeTotal, 2));

        $quotation->update([
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? $quotation->status,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => $subtotalRaw,
            'discount_amount'        => $totalItemDisc + $billDisc,
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $request->notes,
        ]);

        foreach ($calcItems as $item) {
            $data = $this->buildQuotationItemData($item, $quotation->id);
            if (!empty($item['quotation_item_id'])) {
                QuotationItem::where('id', $item['quotation_item_id'])->update($data);
            } else {
                QuotationItem::create($data);
            }
        }

        // ✅ Sync OJ items: delete all old rows for this quotation, re-insert fresh
        // (simpler than diff-patching; OJ rows are lightweight)
        \App\Models\OldJewelleryItem::where('quotation_id', $quotation->id)
            ->whereNull('sales_transaction_id')  // don't touch already-converted rows
            ->delete();

        if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
            foreach ($request->old_jewellery_items as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'   => $quotation->id,
                    'description'    => $oj['description']    ?? null,
                    'metal_type'     => $oj['metal_type']     ?? 'gold',
                    'purity'         => $oj['purity']         ?? null,
                    'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                    'condition'      => 'melting',
                    'status'         => 'received',
                    'received_by'    => auth()->id(),
                ]);
            }
        }
    });

    return response()->json([
        'status'   => 'success',
        'message'  => 'Quotation updated! ' . $quotation->quotation_no,
        'redirect' => route('quotations.show', $quotation),
    ]);
}

public function updateold(Request $request, Quotation $quotation)
{
    if (in_array($quotation->status, ['converted', 'rejected'])) {
        return response()->json(['status' => 'error', 'message' => 'This quotation cannot be edited.'], 422);
    }
 
    $this->validateQuotationRequest($request, withItemId: true);
 
    DB::transaction(function () use ($request, $quotation) {
        $incomingIds = collect($request->items)->pluck('quotation_item_id')->filter()->toArray();
 
        // Delete removed items
        $quotation->items->filter(fn($qi) => !in_array($qi->id, $incomingIds))->each->delete();
 
        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);
 
        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);
 
        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = $totalCgst * $ratio;
            $totalSgst = $totalSgst * $ratio;
        }
 
        // ── Round everything to whole numbers ───────────────────────────
        $taxableAmt = (int) round($taxableAmt);
        $totalCgst  = (int) round($totalCgst);
        $totalSgst  = (int) round($totalSgst);
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;
 
        $ojExchangeTotal = (int) round((float) ($request->old_jewellery_exchange ?? 0));
        $grandTotal      = (int) max(0, $cartTotal - $ojExchangeTotal);
 
        $quotation->update([
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? $quotation->status,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => (int) round($subtotalRaw),
            'discount_amount'        => (int) round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $request->notes,
        ]);
 
        foreach ($calcItems as $item) {
            $data = $this->buildQuotationItemData($item, $quotation->id);
            if (!empty($item['quotation_item_id'])) {
                QuotationItem::where('id', $item['quotation_item_id'])->update($data);
            } else {
                QuotationItem::create($data);
            }
        }
 
        // ── Sync OJ items ────────────────────────────────────────────────
        \App\Models\OldJewelleryItem::where('quotation_id', $quotation->id)
            ->whereNull('sales_transaction_id')
            ->delete();
 
        if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
            foreach ($request->old_jewellery_items as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'   => $quotation->id,
                    'description'    => $oj['description']    ?? null,
                    'metal_type'     => $oj['metal_type']     ?? 'gold',
                    'purity'         => $oj['purity']         ?? null,
                    'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                    'condition'      => 'melting',
                    'status'         => 'received',
                    'received_by'    => auth()->id(),
                ]);
            }
        }
    });
 
    return response()->json([
        'status'   => 'success',
        'message'  => 'Quotation updated! ' . $quotation->quotation_no,
        'redirect' => route('quotations.show', $quotation),
    ]);
}

public function update(Request $request, Quotation $quotation)
{
    if (in_array($quotation->status, ['converted', 'rejected'])) {
        return response()->json(['status' => 'error', 'message' => 'This quotation cannot be edited.'], 422);
    }

    $this->validateQuotationRequest($request, withItemId: true);

    // ── Capture BEFORE values ─────────────────────────────────────────
    $oldValues = [
        'customer'       => $quotation->customer?->name ?? 'Walk-in',
        'quotation_date' => $quotation->quotation_date,
        'valid_until'    => $quotation->valid_until ?? '—',
        'status'         => $quotation->status,
        'total_amount'   => '₹' . number_format($quotation->total_amount),
        'discount'       => '₹' . number_format($quotation->discount_amount),
        'item_count'     => $quotation->items->count(),
        'oj_exchange'    => $quotation->old_jewellery_exchange
                                ? '₹' . number_format($quotation->old_jewellery_exchange)
                                : '—',
    ];

    DB::transaction(function () use ($request, $quotation) {
        $incomingIds = collect($request->items)->pluck('quotation_item_id')->filter()->toArray();

        // Delete removed items
        $quotation->items->filter(fn($qi) => !in_array($qi->id, $incomingIds))->each->delete();

        [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst]
            = $this->calcItems($request->items);

        $billDisc   = (float) ($request->discount_amount ?? 0);
        $subtotal   = $subtotalRaw - $totalItemDisc;
        $taxableAmt = max(0, $subtotal - $billDisc);

        if ($billDisc > 0 && $subtotal > 0) {
            $ratio     = $taxableAmt / $subtotal;
            $totalCgst = $totalCgst * $ratio;
            $totalSgst = $totalSgst * $ratio;
        }

        // ── Round everything to whole numbers ───────────────────────────
        $taxableAmt = (int) round($taxableAmt);
        $totalCgst  = (int) round($totalCgst);
        $totalSgst  = (int) round($totalSgst);
        $cartTotal  = $taxableAmt + $totalCgst + $totalSgst;

        $ojExchangeTotal = (int) round((float) ($request->old_jewellery_exchange ?? 0));
        $grandTotal      = (int) max(0, $cartTotal - $ojExchangeTotal);

        $quotation->update([
            'contact_id'             => $request->contact_id ?: null,
            'quotation_date'         => $request->quotation_date,
            'valid_until'            => $request->valid_until ?: null,
            'status'                 => $request->status ?? $quotation->status,
            'sales_person_id'        => $request->sales_person_id ?: null,
            'subtotal'               => (int) round($subtotalRaw),
            'discount_amount'        => (int) round($totalItemDisc + $billDisc),
            'discount_percent'       => $request->discount_percent ?? 0,
            'cgst_amount'            => $totalCgst,
            'sgst_amount'            => $totalSgst,
            'total_amount'           => $grandTotal,
            'old_jewellery_exchange' => $ojExchangeTotal,
            'old_jewellery_items'    => $ojExchangeTotal > 0
                ? json_encode($request->old_jewellery_items ?? [])
                : null,
            'notes'                  => $request->notes,
        ]);

        foreach ($calcItems as $item) {
            $data = $this->buildQuotationItemData($item, $quotation->id);
            if (!empty($item['quotation_item_id'])) {
                QuotationItem::where('id', $item['quotation_item_id'])->update($data);
            } else {
                QuotationItem::create($data);
            }
        }

        // ── Sync OJ items ────────────────────────────────────────────────
        \App\Models\OldJewelleryItem::where('quotation_id', $quotation->id)
            ->whereNull('sales_transaction_id')
            ->delete();

        if ($ojExchangeTotal > 0 && !empty($request->old_jewellery_items)) {
            foreach ($request->old_jewellery_items as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'   => $quotation->id,
                    'description'    => $oj['description']    ?? null,
                    'metal_type'     => $oj['metal_type']     ?? 'gold',
                    'purity'         => $oj['purity']         ?? null,
                    'gross_weight'   => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'    => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'     => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'  => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value' => (float) ($oj['exchange_value'] ?? 0),
                    'condition'      => 'melting',
                    'status'         => 'received',
                    'received_by'    => auth()->id(),
                ]);
            }
        }
    });

    // ── Capture AFTER values ──────────────────────────────────────────
    $quotation->refresh();
    $newValues = [
        'customer'       => $quotation->customer?->name ?? 'Walk-in',
        'quotation_date' => $quotation->quotation_date,
        'valid_until'    => $quotation->valid_until ?? '—',
        'status'         => $quotation->status,
        'total_amount'   => '₹' . number_format($quotation->total_amount),
        'discount'       => '₹' . number_format($quotation->discount_amount),
        'item_count'     => $quotation->items()->count(),
        'oj_exchange'    => $quotation->old_jewellery_exchange
                                ? '₹' . number_format($quotation->old_jewellery_exchange)
                                : '—',
    ];

    // ── Only log changed fields ───────────────────────────────────────
    $changed    = array_keys(array_diff_assoc($newValues, $oldValues));
    $oldChanged = array_intersect_key($oldValues, array_flip($changed));
    $newChanged = array_intersect_key($newValues, array_flip($changed));

    \App\Models\ActivityLog::log(
        module      : 'quotation',
        action      : 'edited',
        recordId    : $quotation->id,
        recordLabel : $quotation->quotation_no,
        oldValues   : $oldChanged,
        newValues   : $newChanged,
        note        : 'Quotation ' . $quotation->quotation_no . ' updated'
                      . ' · ' . ($quotation->customer?->name ?? 'Walk-in')
                      . ' · ₹' . number_format($quotation->total_amount)
    );

    return response()->json([
        'status'   => 'success',
        'message'  => 'Quotation updated! ' . $quotation->quotation_no,
        'redirect' => route('quotations.show', $quotation),
    ]);
}
 
    // ══════════════════════════════════════════════
    // UPDATE STATUS (AJAX)
    // ══════════════════════════════════════════════
    public function updateStatus(Request $request, Quotation $quotation)
    {
        $request->validate(['status' => 'required|in:draft,sent,accepted,rejected,expired']);

        if ($quotation->status === 'converted') {
            return response()->json(['status' => 'error', 'message' => 'Converted quotations cannot be changed.'], 422);
        }

        $quotation->update(['status' => $request->status]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Status updated to ' . ucfirst($request->status),
        ]);
    }

    // ══════════════════════════════════════════════
    // CONVERT TO SALE
    // ══════════════════════════════════════════════
    public function convertToSale_18_3_26(Request $request, Quotation $quotation)
    {
        if ($quotation->status === 'converted') {
            return response()->json([
                'status'   => 'error',
                'message'  => 'Already converted! Invoice: ' . ($quotation->sale?->invoice_no ?? ''),
                'redirect' => $quotation->converted_to_sale_id
                    ? route('sales.show', $quotation->converted_to_sale_id)
                    : null,
            ], 422);
        }

        $request->validate([
            'payment_type'      => 'required|in:cash,card,gpay,multiple,credit',
            'paid_amount'       => 'nullable|numeric|min:0',
            'cash_amount'       => 'nullable|numeric|min:0',
            'card_amount'       => 'nullable|numeric|min:0',
            'gpay_amount'       => 'nullable|numeric|min:0',
            'sale_date'         => 'required|date',
            'card_last4'        => 'nullable|string|max:10',
            'card_bank'         => 'nullable|string|max:100',
            'card_txn_id'       => 'nullable|string|max:100',
            'card_holder_name'  => 'nullable|string|max:100',
            'upi_txn_id'        => 'nullable|string|max:100',
            'upi_id'            => 'nullable|string|max:100',
            'upi_payer_name'    => 'nullable|string|max:100',
            'upi_bank_ref'      => 'nullable|string|max:100',
            'split_card_last4'  => 'nullable|string|max:10',
            'split_card_txn_id' => 'nullable|string|max:100',
            'split_upi_txn_id'  => 'nullable|string|max:100',
            'split_upi_id'      => 'nullable|string|max:100',
        ]);

        $quotation->load('items');

        // Check stock availability
        $unavailableItems = [];
        foreach ($quotation->items as $qi) {
            if ($qi->stock_item_id) {
                $stock = StockItem::find($qi->stock_item_id);
                if (!$stock || $stock->status !== 'in_stock') {
                    $unavailableItems[] = $qi->tag_no;
                }
            }
        }
        if (!empty($unavailableItems)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Some items are no longer available: ' . implode(', ', $unavailableItems),
            ], 422);
        }

        $sale = DB::transaction(function () use ($request, $quotation) {
            // ✅ total_amount on quotation already has OJ deducted
            $grandTotal   = $quotation->total_amount;
            $paidAmount   = (float) ($request->paid_amount ?? $grandTotal);
            $changeAmount = max(0, round($paidAmount - $grandTotal, 2));

            $sale = SalesTransaction::create([
                'invoice_no'             => SalesTransaction::generateInvoiceNo(),
                'contact_id'             => $quotation->contact_id,
                'sale_date'              => $request->sale_date,
                'sale_time'              => now()->format('H:i:s'),
                'status'                 => 'completed',
                'payment_type'           => $request->payment_type,
                'sales_person_id'        => $quotation->sales_person_id,
                'subtotal'               => $quotation->subtotal,
                'discount_amount'        => $quotation->discount_amount,
                'discount_percent'       => $quotation->discount_percent,
                'cgst_amount'            => $quotation->cgst_amount,
                'sgst_amount'            => $quotation->sgst_amount,
                'total_amount'           => $grandTotal,
                'paid_amount'            => $paidAmount,
                'change_amount'          => $changeAmount,
                'cash_amount'            => $request->cash_amount    ?? 0,
                'card_amount'            => $request->card_amount    ?? 0,
                'gpay_amount'            => $request->gpay_amount    ?? 0,
                'card_last4'             => $request->card_last4        ?? null,
                'card_bank'              => $request->card_bank         ?? null,
                'card_txn_id'            => $request->card_txn_id       ?? null,
                'card_holder_name'       => $request->card_holder_name  ?? null,
                'upi_txn_id'             => $request->upi_txn_id        ?? null,
                'upi_id'                 => $request->upi_id            ?? null,
                'upi_payer_name'         => $request->upi_payer_name    ?? null,
                'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
                'split_card_last4'       => $request->split_card_last4  ?? null,
                'split_card_txn_id'      => $request->split_card_txn_id ?? null,
                'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
                'split_upi_id'           => $request->split_upi_id      ?? null,
                // ✅ Carry OJ exchange value from quotation snapshot
                'old_jewellery_exchange' => $quotation->old_jewellery_exchange ?? 0,
                'notes'                  => $quotation->notes,
                'created_by'             => auth()->id(),
                'advance_id'             => $quotation->advance_id          ?? null,
'advance_applied'        => $quotation->advance_applied      ?? 0,
'advance_voucher_no'     => $quotation->advance_voucher_no   ?? null,
            ]);

            // Copy quotation items → sale items + mark stock sold
            foreach ($quotation->items as $qi) {
                SaleItem::create([
                    'sales_transaction_id' => $sale->id,
                    'stock_item_id'        => $qi->stock_item_id,
                    'tag_no'               => $qi->tag_no,
                    'product_name'         => $qi->product_name,
                    'product_type'         => $qi->product_type,
                    'metal_type'           => $qi->metal_type,
                    'purity'               => $qi->purity,
                    'huid_number'          => $qi->huid_number,
                    'gross_weight'         => $qi->gross_weight,
                    'net_weight'           => $qi->net_weight,
                    'wastage_percent'      => $qi->wastage_percent,
                    'wastage_weight'       => $qi->wastage_weight,
                    'wastage_amount'       => $qi->wastage_amount,
                    'daily_rate_used'      => $qi->daily_rate_used,
                    'metal_cost'           => $qi->metal_cost,
                    'making_charge_type'   => $qi->making_charge_type,
                    'making_charge_rate'   => $qi->making_charge_rate,
                    'quantity'             => 1,
                    'unit_price'           => $qi->unit_price,
                    'making_charge'        => $qi->making_charge,
                    'discount'             => $qi->discount,
                    'subtotal'             => $qi->subtotal,
                    'cgst_rate'            => $qi->cgst_rate,
                    'sgst_rate'            => $qi->sgst_rate,
                    'cgst_amount'          => $qi->cgst_amount,
                    'sgst_amount'          => $qi->sgst_amount,
                    'total'                => $qi->total,
                     'product_master_id' => $qi->product_master_id ?? null,
                ]);

                // Mark stock sold — by prefix to catch pairs
                if ($qi->stock_item_id) {
                    $tagNo = $qi->tag_no;
                    StockItem::where(function ($q) use ($qi, $tagNo) {
                        $q->where('id', $qi->stock_item_id)
                          ->orWhere('tag_no', $tagNo)
                          ->orWhere('tag_no', 'like', $tagNo . '-%');
                    })->update(['status' => 'sold', 'sale_price' => $qi->unit_price]);
                }
            }

            // ✅ Copy OJ items from quotation JSON snapshot → old_jewellery_items table
            // This is the ONLY place OJ rows get written to DB for quotation flow
          // ✅ Re-link OJ DB rows from quotation → sale (just update the foreign key)
$ojDbItems = \App\Models\OldJewelleryItem::where('quotation_id', $quotation->id)
    ->whereNull('sales_transaction_id')
    ->get();

if ($ojDbItems->isNotEmpty()) {
    // Modern path: proper DB rows exist — just point them at the new sale
    foreach ($ojDbItems as $oj) {
        $oj->update(['sales_transaction_id' => $sale->id]);
    }
} else {
    // Legacy fallback: quotation was saved before the migration — read from JSON snapshot
    $ojSnapshot = json_decode($quotation->old_jewellery_items ?? '[]', true) ?: [];
    foreach ($ojSnapshot as $oj) {
        \App\Models\OldJewelleryItem::create([
            'quotation_id'         => $quotation->id,
            'sales_transaction_id' => $sale->id,
            'description'          => $oj['description']    ?? null,
            'metal_type'           => $oj['metal_type']     ?? 'gold',
            'purity'               => $oj['purity']         ?? null,
            'gross_weight'         => (float) ($oj['gross_weight']   ?? 0),
            'dust_weight'          => (float) ($oj['dust_weight']    ?? 0),
            'net_weight'           => (float) ($oj['net_weight']     ?? 0),
            'exchange_rate'        => (float) ($oj['exchange_rate']  ?? 0),
            'exchange_value'       => (float) ($oj['exchange_value'] ?? 0),
            'condition'            => 'melting',
            'status'               => 'received',
            'received_by'          => auth()->id(),
        ]);
    }
}

            // Mark quotation as converted
            $quotation->update([
                'status'               => 'converted',
                'converted_to_sale_id' => $sale->id,
                'converted_at'         => now(),
            ]);

            return $sale;
        });

        return response()->json([
            'status'     => 'success',
            'message'    => 'Converted to Sale! Invoice: ' . $sale->invoice_no . ' 🎉',
            'invoice_no' => $sale->invoice_no,
            'redirect'   => route('sales.show', $sale),
        ]);
    }



    public function convertToSale_19_3_26(Request $request, Quotation $quotation)
{
    if ($quotation->status === 'converted') {
        return response()->json([
            'status'   => 'error',
            'message'  => 'Already converted! Invoice: ' . ($quotation->sale?->invoice_no ?? ''),
            'redirect' => $quotation->converted_to_sale_id
                ? route('sales.show', $quotation->converted_to_sale_id)
                : null,
        ], 422);
    }

    $request->validate([
        'payment_type'      => 'required|in:cash,card,gpay,multiple,credit',
        'paid_amount'       => 'nullable|numeric|min:0',
        'cash_amount'       => 'nullable|numeric|min:0',
        'card_amount'       => 'nullable|numeric|min:0',
        'gpay_amount'       => 'nullable|numeric|min:0',
        'sale_date'         => 'required|date',
        'card_last4'        => 'nullable|string|max:10',
        'card_bank'         => 'nullable|string|max:100',
        'card_txn_id'       => 'nullable|string|max:100',
        'card_holder_name'  => 'nullable|string|max:100',
        'upi_txn_id'        => 'nullable|string|max:100',
        'upi_id'            => 'nullable|string|max:100',
        'upi_payer_name'    => 'nullable|string|max:100',
        'upi_bank_ref'      => 'nullable|string|max:100',
        'split_card_last4'  => 'nullable|string|max:10',
        'split_card_txn_id' => 'nullable|string|max:100',
        'split_upi_txn_id'  => 'nullable|string|max:100',
        'split_upi_id'      => 'nullable|string|max:100',
    ]);

    $quotation->load('items');

    // Check stock availability
    $unavailableItems = [];
    foreach ($quotation->items as $qi) {
        if ($qi->stock_item_id) {
            $stock = StockItem::find($qi->stock_item_id);
            if (!$stock || $stock->status !== 'in_stock') {
                $unavailableItems[] = $qi->tag_no;
            }
        }
    }
    if (!empty($unavailableItems)) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Some items are no longer available: ' . implode(', ', $unavailableItems),
        ], 422);
    }

    $sale = DB::transaction(function () use ($request, $quotation) {

        // ── total_amount on quotation already has all deductions applied ──
        $grandTotal   = $quotation->total_amount;
        $paidAmount   = (float) ($request->paid_amount ?? $grandTotal);
        $changeAmount = max(0, round($paidAmount - $grandTotal, 2));

        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo(),
            'contact_id'             => $quotation->contact_id,
            'sale_date'              => $request->sale_date,
            'sale_time'              => now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $quotation->sales_person_id,
            'subtotal'               => $quotation->subtotal,
            'discount_amount'        => $quotation->discount_amount,
            'discount_percent'       => $quotation->discount_percent,
            'cgst_amount'            => $quotation->cgst_amount,
            'sgst_amount'            => $quotation->sgst_amount,
            'total_amount'           => $grandTotal,
            'paid_amount'            => $paidAmount,
            'change_amount'          => $changeAmount,
            'cash_amount'            => $request->cash_amount    ?? 0,
            'card_amount'            => $request->card_amount    ?? 0,
            'gpay_amount'            => $request->gpay_amount    ?? 0,
            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            'old_jewellery_exchange' => $quotation->old_jewellery_exchange ?? 0,
            // ── Carry advance from quotation ──
            'advance_id'             => $quotation->advance_id         ?? null,
            'advance_applied'        => $quotation->advance_applied    ?? 0,
            'advance_voucher_no'     => $quotation->advance_voucher_no ?? null,
            'notes'                  => $quotation->notes,
            'created_by'             => auth()->id(),
        ]);

        // ── Copy quotation items → sale items + mark stock sold ──
        foreach ($quotation->items as $qi) {
            SaleItem::create([
                'sales_transaction_id' => $sale->id,
                'stock_item_id'        => $qi->stock_item_id,
                'tag_no'               => $qi->tag_no,
                'product_name'         => $qi->product_name,
                'product_type'         => $qi->product_type,
                'metal_type'           => $qi->metal_type,
                'purity'               => $qi->purity,
                'huid_number'          => $qi->huid_number,
                'gross_weight'         => $qi->gross_weight,
                'net_weight'           => $qi->net_weight,
                'wastage_percent'      => $qi->wastage_percent,
                'wastage_weight'       => $qi->wastage_weight,
                'wastage_amount'       => $qi->wastage_amount,
                'daily_rate_used'      => $qi->daily_rate_used,
                'metal_cost'           => $qi->metal_cost,
                'making_charge_type'   => $qi->making_charge_type,
                'making_charge_rate'   => $qi->making_charge_rate,
                'quantity'             => 1,
                'unit_price'           => $qi->unit_price,
                'making_charge'        => $qi->making_charge,
                'discount'             => $qi->discount,
                'subtotal'             => $qi->subtotal,
                'cgst_rate'            => $qi->cgst_rate,
                'sgst_rate'            => $qi->sgst_rate,
                'cgst_amount'          => $qi->cgst_amount,
                'sgst_amount'          => $qi->sgst_amount,
                'total'                => $qi->total,
                'product_master_id'    => $qi->product_master_id ?? null,
            ]);

            if ($qi->stock_item_id) {
                $tagNo = $qi->tag_no;
                StockItem::where(function ($q) use ($qi, $tagNo) {
                    $q->where('id', $qi->stock_item_id)
                      ->orWhere('tag_no', $tagNo)
                      ->orWhere('tag_no', 'like', $tagNo . '-%');
                })->update(['status' => 'sold', 'sale_price' => $qi->unit_price]);
            }
        }

        // ── Re-link OJ rows from quotation → sale ──
        $ojDbItems = \App\Models\OldJewelleryItem::where('quotation_id', $quotation->id)
            ->whereNull('sales_transaction_id')
            ->get();

        if ($ojDbItems->isNotEmpty()) {
            foreach ($ojDbItems as $oj) {
                $oj->update(['sales_transaction_id' => $sale->id]);
            }
        } else {
            $ojSnapshot = json_decode($quotation->old_jewellery_items ?? '[]', true) ?: [];
            foreach ($ojSnapshot as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'         => $quotation->id,
                    'sales_transaction_id' => $sale->id,
                    'description'          => $oj['description']    ?? null,
                    'metal_type'           => $oj['metal_type']     ?? 'gold',
                    'purity'               => $oj['purity']         ?? null,
                    'gross_weight'         => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'          => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'           => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'        => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value'       => (float) ($oj['exchange_value'] ?? 0),
                    'condition'            => 'melting',
                    'status'               => 'received',
                    'received_by'          => auth()->id(),
                ]);
            }
        }

        // ── Deduct advance on convert ──────────────────────────────────
        $advanceApplied = (float) ($quotation->advance_applied ?? 0);
        if ($advanceApplied > 0 && $quotation->advance_id) {
            \App\Models\CustomerAdvance::where('id', $quotation->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }

        // ── Redeem scheme on convert ───────────────────────────────────
        $schemeApplied = (float) ($quotation->scheme_applied ?? 0);
        if ($schemeApplied > 0 && $quotation->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($quotation->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $quotation->scheme_id)
                ->update([
                    'redeemed_at' => now(),
                    'notes'       => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }

        // ── Mark quotation as converted ────────────────────────────────
        $quotation->update([
            'status'               => 'converted',
            'converted_to_sale_id' => $sale->id,
            'converted_at'         => now(),
        ]);

        return $sale;
    });

     // ── Activity Log ────────────────────────────────────────────────────
    \App\Models\ActivityLog::log(
        module      : 'sale',
        action      : 'created',
        recordId    : $sale->id,
        recordLabel : $sale->invoice_no,
        oldValues   : [],
        newValues   : [],
        note        : 'Converted from Quotation'
                      . ' · ₹' . number_format($sale->total_amount, 2)
                      . ' · ' . ucfirst($sale->payment_type)
                      . ($quotation->contact?->name ? ' · ' . $quotation->contact->name : '')
    );
    return response()->json([
        'status'     => 'success',
        'message'    => 'Converted to Sale! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}


public function convertToSale(Request $request, Quotation $quotation)
{
    if ($quotation->status === 'converted') {
        return response()->json([
            'status'   => 'error',
            'message'  => 'Already converted! Invoice: ' . ($quotation->sale?->invoice_no ?? ''),
            'redirect' => $quotation->converted_to_sale_id
                ? route('sales.show', $quotation->converted_to_sale_id)
                : null,
        ], 422);
    }

    $request->validate([
        'payment_type'      => 'required|in:cash,card,gpay,multiple,credit',
        'paid_amount'       => 'nullable|numeric|min:0',
        'cash_amount'       => 'nullable|numeric|min:0',
        'card_amount'       => 'nullable|numeric|min:0',
        'gpay_amount'       => 'nullable|numeric|min:0',
        'sale_date'         => 'required|date',
        'card_last4'        => 'nullable|string|max:10',
        'card_bank'         => 'nullable|string|max:100',
        'card_txn_id'       => 'nullable|string|max:100',
        'card_holder_name'  => 'nullable|string|max:100',
        'upi_txn_id'        => 'nullable|string|max:100',
        'upi_id'            => 'nullable|string|max:100',
        'upi_payer_name'    => 'nullable|string|max:100',
        'upi_bank_ref'      => 'nullable|string|max:100',
        'split_card_last4'  => 'nullable|string|max:10',
        'split_card_txn_id' => 'nullable|string|max:100',
        'split_upi_txn_id'  => 'nullable|string|max:100',
        'split_upi_id'      => 'nullable|string|max:100',
        // ✅ Credit fields
        'credit_due_date'        => 'nullable|date',
        'credit_cash_amount'     => 'nullable|numeric|min:0',
        'credit_card_amount'     => 'nullable|numeric|min:0',
        'credit_gpay_amount'     => 'nullable|numeric|min:0',
        'partial_credit_due_date'=> 'nullable|date',
    ]);

    $quotation->load('items');

    // Check stock availability
    $unavailableItems = [];
    foreach ($quotation->items as $qi) {
        if ($qi->stock_item_id) {
            $stock = StockItem::find($qi->stock_item_id);
            if (!$stock || $stock->status !== 'in_stock') {
                $unavailableItems[] = $qi->tag_no;
            }
        }
    }
    if (!empty($unavailableItems)) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Some items are no longer available: ' . implode(', ', $unavailableItems),
        ], 422);
    }

    $sale = DB::transaction(function () use ($request, $quotation) {

        // ── total_amount on quotation already has all deductions applied ──
        $grandTotal = $quotation->total_amount;
        $isCredit   = $request->payment_type === 'credit';

        // ── Paid amount ─────────────────────────────────────────────────
        // Credit payment: paid = sum of upfront cash+gpay+card collected now
        // Other payments: use paid_amount from request
        $paidAmount = $isCredit
            ? max(0, min(
                (float)($request->credit_cash_amount ?? 0)
                + (float)($request->credit_gpay_amount ?? 0)
                + (float)($request->credit_card_amount ?? 0),
                $grandTotal
            ))
            : (float)($request->paid_amount ?? $grandTotal);

        $changeAmount = $isCredit ? 0 : max(0, round($paidAmount - $grandTotal, 2));

        // ── Auto-detect partial payment → credit balance ────────────────
        // Works for ALL payment types: cash, card, gpay, split, credit
        // If customer paid less than total, remaining goes to credit ledger
        $creditBalance     = max(0, round($grandTotal - $paidAmount, 2));
        $hasPartialCredit  = !$isCredit && $creditBalance > 0.50;
        $createCreditEntry = $isCredit || $hasPartialCredit;

        // If NOT creating credit entry, reset credit balance to 0
        if (!$createCreditEntry) {
            $creditBalance = 0;
        }

        $sale = SalesTransaction::create([
            'invoice_no'             => SalesTransaction::generateInvoiceNo(),
            'contact_id'             => $quotation->contact_id,
            'sale_date'              => $request->sale_date,
            'sale_time'              => now()->format('H:i:s'),
            'status'                 => 'completed',
            'payment_type'           => $request->payment_type,
            'sales_person_id'        => $quotation->sales_person_id,
            'subtotal'               => $quotation->subtotal,
            'discount_amount'        => $quotation->discount_amount,
            'discount_percent'       => $quotation->discount_percent,
            'cgst_amount'            => $quotation->cgst_amount,
            'sgst_amount'            => $quotation->sgst_amount,
            'total_amount'           => $grandTotal,
            'paid_amount'            => $paidAmount,
            'change_amount'          => $changeAmount,

            // ✅ For credit payment: store upfront split amounts
            'cash_amount' => $isCredit
                ? (float)($request->credit_cash_amount ?? 0)
                : ($request->cash_amount ?? 0),
            'card_amount' => $isCredit
                ? (float)($request->credit_card_amount ?? 0)
                : ($request->card_amount ?? 0),
            'gpay_amount' => $isCredit
                ? (float)($request->credit_gpay_amount ?? 0)
                : ($request->gpay_amount ?? 0),

            'card_last4'             => $request->card_last4        ?? null,
            'card_bank'              => $request->card_bank         ?? null,
            'card_txn_id'            => $request->card_txn_id       ?? null,
            'card_holder_name'       => $request->card_holder_name  ?? null,
            'upi_txn_id'             => $request->upi_txn_id        ?? null,
            'upi_id'                 => $request->upi_id            ?? null,
            'upi_payer_name'         => $request->upi_payer_name    ?? null,
            'upi_bank_ref'           => $request->upi_bank_ref      ?? null,
            'split_card_last4'       => $request->split_card_last4  ?? null,
            'split_card_txn_id'      => $request->split_card_txn_id ?? null,
            'split_upi_txn_id'       => $request->split_upi_txn_id  ?? null,
            'split_upi_id'           => $request->split_upi_id      ?? null,
            'old_jewellery_exchange' => $quotation->old_jewellery_exchange ?? 0,
            'advance_id'             => $quotation->advance_id         ?? null,
            'advance_applied'        => $quotation->advance_applied    ?? 0,
            'advance_voucher_no'     => $quotation->advance_voucher_no ?? null,
            'notes'                  => $quotation->notes,
            'created_by'             => auth()->id(),

            // ✅ credit_due_date for credit OR partial credit
            'credit_due_date' => ($isCredit || $hasPartialCredit)
                ? ($request->credit_due_date ?? $request->partial_credit_due_date ?? null)
                : null,
        ]);

        // ── Copy quotation items → sale items + mark stock sold ──────────
        foreach ($quotation->items as $qi) {
            SaleItem::create([
                'sales_transaction_id' => $sale->id,
                'stock_item_id'        => $qi->stock_item_id,
                'tag_no'               => $qi->tag_no,
                'product_name'         => $qi->product_name,
                'product_type'         => $qi->product_type,
                'metal_type'           => $qi->metal_type,
                'purity'               => $qi->purity,
                'huid_number'          => $qi->huid_number,
                'gross_weight'         => $qi->gross_weight,
                'net_weight'           => $qi->net_weight,
                'wastage_percent'      => $qi->wastage_percent,
                'wastage_weight'       => $qi->wastage_weight,
                'wastage_amount'       => $qi->wastage_amount,
                'daily_rate_used'      => $qi->daily_rate_used,
                'metal_cost'           => $qi->metal_cost,
                'making_charge_type'   => $qi->making_charge_type,
                'making_charge_rate'   => $qi->making_charge_rate,
                'quantity'             => 1,
                'unit_price'           => $qi->unit_price,
                'making_charge'        => $qi->making_charge,
                'discount'             => $qi->discount,
                'subtotal'             => $qi->subtotal,
                'cgst_rate'            => $qi->cgst_rate,
                'sgst_rate'            => $qi->sgst_rate,
                'cgst_amount'          => $qi->cgst_amount,
                'sgst_amount'          => $qi->sgst_amount,
                'total'                => $qi->total,
                'product_master_id'    => $qi->product_master_id ?? null,
            ]);

            if ($qi->stock_item_id) {
                $tagNo = $qi->tag_no;
                StockItem::where(function ($q) use ($qi, $tagNo) {
                    $q->where('id', $qi->stock_item_id)
                      ->orWhere('tag_no', $tagNo)
                      ->orWhere('tag_no', 'like', $tagNo . '-%');
                })->update(['status' => 'sold', 'sale_price' => $qi->unit_price]);
            }
        }

        // ── Re-link OJ rows from quotation → sale ───────────────────────
        $ojDbItems = \App\Models\OldJewelleryItem::where('quotation_id', $quotation->id)
            ->whereNull('sales_transaction_id')
            ->get();

        if ($ojDbItems->isNotEmpty()) {
            foreach ($ojDbItems as $oj) {
                $oj->update(['sales_transaction_id' => $sale->id]);
            }
        } else {
            $ojSnapshot = json_decode($quotation->old_jewellery_items ?? '[]', true) ?: [];
            foreach ($ojSnapshot as $oj) {
                \App\Models\OldJewelleryItem::create([
                    'quotation_id'         => $quotation->id,
                    'sales_transaction_id' => $sale->id,
                    'description'          => $oj['description']    ?? null,
                    'metal_type'           => $oj['metal_type']     ?? 'gold',
                    'purity'               => $oj['purity']         ?? null,
                    'gross_weight'         => (float) ($oj['gross_weight']   ?? 0),
                    'dust_weight'          => (float) ($oj['dust_weight']    ?? 0),
                    'net_weight'           => (float) ($oj['net_weight']     ?? 0),
                    'exchange_rate'        => (float) ($oj['exchange_rate']  ?? 0),
                    'exchange_value'       => (float) ($oj['exchange_value'] ?? 0),
                    'condition'            => 'melting',
                    'status'               => 'received',
                    'received_by'          => auth()->id(),
                ]);
            }
        }

        // ── Deduct advance on convert ────────────────────────────────────
        $advanceApplied = (float) ($quotation->advance_applied ?? 0);
        if ($advanceApplied > 0 && $quotation->advance_id) {
            \App\Models\CustomerAdvance::where('id', $quotation->advance_id)
                ->whereRaw('(total_amount - used_amount) >= ?', [$advanceApplied])
                ->increment('used_amount', $advanceApplied);
        }

        // ── Redeem scheme on convert ─────────────────────────────────────
        $schemeApplied = (float) ($quotation->scheme_applied ?? 0);
        if ($schemeApplied > 0 && $quotation->scheme_id) {
            $existingNotes = \App\Models\CustomerScheme::find($quotation->scheme_id)?->notes ?? '';
            \App\Models\CustomerScheme::where('id', $quotation->scheme_id)
                ->update([
                    'redeemed_at' => now(),
                    'notes'       => trim(
                        $existingNotes
                        . ' | Redeemed ₹' . number_format($schemeApplied, 2)
                        . ' on Invoice ' . $sale->invoice_no
                        . ' dated ' . now()->format('d M Y')
                    ),
                ]);
        }

        // ── ✅ Create CustomerCredit entry (same as sales store) ─────────
        // Runs for:
        //   1. payment_type = 'credit' (dedicated credit sale)
        //   2. ANY payment method where paid < total (partial payment)
        if ($createCreditEntry && $creditBalance > 0) {
            $credit = \App\Models\CustomerCredit::create([
                'contact_id'           => $sale->contact_id,
                'sales_transaction_id' => $sale->id,
                'credit_no'            => \App\Models\CustomerCredit::generateCreditNo(),
                'credit_date'          => $sale->sale_date,
                'credit_amount'        => $grandTotal,    // full bill amount
                'paid_amount'          => $paidAmount,    // collected now (0 if full credit)
                'balance_amount'       => $creditBalance, // still owed
                'status'               => $paidAmount > 0 ? 'partial' : 'open',
                'due_date'             => $request->credit_due_date
                                      ?? $request->partial_credit_due_date
                                      ?? null,
                'notes'                => $quotation->notes,
                'created_by'           => auth()->id(),
            ]);

            $sale->update(['credit_id' => $credit->id]);
        }

        // ── Mark quotation as converted ──────────────────────────────────
        $quotation->update([
            'status'               => 'converted',
            'converted_to_sale_id' => $sale->id,
            'converted_at'         => now(),
        ]);

        return $sale;
    });

    // ── Activity Log ─────────────────────────────────────────────────────
\App\Models\ActivityLog::log(
    module      : 'sale',
    action      : 'created',
    recordId    : $sale->id,
    recordLabel : $sale->invoice_no,
    oldValues   : [],
    newValues   : [
        'invoice_no'     => $sale->invoice_no,
        'quotation_no'   => $quotation->quotation_no,
        'customer'       => $quotation->contact?->name ?? 'Walk-in',
        'payment_type'   => ucfirst($sale->payment_type),
        'total_amount'   => '₹' . number_format($sale->total_amount),
        'paid_amount'    => '₹' . number_format($sale->paid_amount),
        'oj_exchange'    => $sale->old_jewellery_exchange > 0
                                ? '₹' . number_format($sale->old_jewellery_exchange)
                                : '—',
        'advance_used'   => $sale->advance_applied > 0
                                ? '₹' . number_format($sale->advance_applied)
                                : '—',
        'items'          => $quotation->items->count(),
    ],
    note        : 'Converted from ' . $quotation->quotation_no
                  . ' · ₹' . number_format($sale->total_amount)
                  . ' · ' . ucfirst($sale->payment_type)
                  . ($quotation->contact?->name ? ' · ' . $quotation->contact->name : '')
);

    return response()->json([
        'status'     => 'success',
        'message'    => 'Converted to Sale! Invoice: ' . $sale->invoice_no . ' 🎉',
        'invoice_no' => $sale->invoice_no,
        'redirect'   => route('sales.show', $sale),
    ]);
}
    // ══════════════════════════════════════════════
    // DESTROY
    // ══════════════════════════════════════════════
    public function destroy(Quotation $quotation)
    {
        if ($quotation->status === 'converted') {
            return response()->json(['status' => 'error', 'message' => 'Converted quotations cannot be deleted.'], 422);
        }
        $quotation->delete();
        return response()->json(['status' => 'success', 'message' => 'Quotation deleted!']);
    }

    // ══════════════════════════════════════════════
    // SEARCH STOCK
    // ══════════════════════════════════════════════
    public function searchStock17_3_26(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (strlen($q) < 1) return response()->json([]);

        $rawItems = StockItem::with('productType')
            ->where('status', 'in_stock')
            ->where(function ($query) use ($q) {
                $query->where('tag_no',        'like', "%{$q}%")
                      ->orWhere('product_name', 'like', "%{$q}%")
                      ->orWhere('huid_number',  'like', "%{$q}%");
            })
            ->limit(40)->get();

        $groups = [];
        foreach ($rawItems as $item) {
            $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
            $groups[$baseTag][] = $item;
        }

        $results = [];
        foreach ($groups as $baseTag => $siblings) {
            $first         = $siblings[0];
            $pieces        = count($siblings);
            $grossWeight   = array_sum(array_map(fn($s) => (float)$s->gross_weight, $siblings));
            $netWeight     = array_sum(array_map(fn($s) => (float)($s->net_weight ?: $s->gross_weight), $siblings));
            $wastageWeight = array_sum(array_map(fn($s) => (float)($s->wastage_weight ?? 0), $siblings));
            $makingAmt     = array_sum(array_map(fn($s) => (float)($s->making_charge_amt ?? 0), $siblings));
            $huids         = array_filter(array_map(fn($s) => $s->huid_number, $siblings));

            $results[] = [
                'id'                 => $first->id,
                'stock_item_ids'     => array_map(fn($s) => $s->id, $siblings),
                'db_tag_nos'         => array_map(fn($s) => $s->tag_no, $siblings),
                'tag_no'             => $baseTag,
                'product_name'       => $first->product_name,
                'product_type'       => $first->productType->type_name ?? ($first->product_type ?? ''),
                'metal_type'         => $first->metal_type,
                'purity'             => $first->purity,
                'hsn_code'           => $first->hsn_code,
                'huid_number'        => implode(', ', $huids),
                'pieces'             => $pieces,
                'gross_weight'       => $grossWeight,
                'net_weight'         => $netWeight,
                'wastage_percent'    => (float)($first->wastage_percent ?? 0),
                'wastage_weight'     => $wastageWeight,
                'making_charge_type' => $first->making_charge_type ?? 'per_gram',
                'making_charge_rate' => (float)($first->making_charge_rate ?? 0),
                'making_charge_amt'  => $makingAmt,
                'cost_price'         => array_sum(array_map(fn($s) => (float)$s->cost_price, $siblings)),
                'sale_price'         => array_sum(array_map(fn($s) => (float)($s->sale_price ?? 0), $siblings)),
            ];
        }

        return response()->json(array_values($results));
    }

    public function searchStock(Request $request)
{
    $q = trim($request->get('q', ''));
    if (strlen($q) < 1) return response()->json([]);

    $rawItems = StockItem::with(['productType','productSubType', 'productMaster'])  // ✅ added productMaster
        ->where('status', 'in_stock')
        ->where(function ($query) use ($q) {
            $query->where('tag_no',        'like', "%{$q}%")
                  ->orWhere('product_name', 'like', "%{$q}%")
                  ->orWhere('huid_number',  'like', "%{$q}%");
        })
        ->limit(40)->get();

    // Group siblings: -01 and -02 => same base tag
    $groups = [];
    foreach ($rawItems as $item) {
        $baseTag = preg_replace('/-\d{2}$/', '', $item->tag_no);
        $groups[$baseTag][] = $item;
    }

    $results = [];
    foreach ($groups as $baseTag => $siblings) {
        $first         = $siblings[0];
        $pieces        = count($siblings);
        $grossWeight   = array_sum(array_map(fn($s) => (float)$s->gross_weight, $siblings));
        $netWeight     = array_sum(array_map(fn($s) => (float)($s->net_weight ?: $s->gross_weight), $siblings));
        $wastageWeight = array_sum(array_map(fn($s) => (float)($s->wastage_weight ?? 0), $siblings));
        $makingAmt     = array_sum(array_map(fn($s) => (float)($s->making_charge_amt ?? 0), $siblings));
        $huids         = array_filter(array_map(fn($s) => $s->huid_number, $siblings));

        $results[] = [
            'id'                 => $first->id,
            'stock_item_ids'     => array_map(fn($s) => $s->id, $siblings),
            'db_tag_nos'         => array_map(fn($s) => $s->tag_no, $siblings),
            'tag_no'             => $baseTag,
            'product_master_id'  => $first->product_master_id,       
           'sub_type_name' => $first->productSubType?->sub_type_name
                ?? $first->purchaseSplit?->productSubType?->sub_type_name
                ?? null,                 // ✅
            'product_name'       => $first->productMaster?->product_name ?? $first->product_name,  // ✅ live name
            'product_type'       => $first->productType->type_name ?? ($first->product_type ?? ''),
            'metal_type'         => $first->metal_type,
            'purity'             => $first->purity,
            'hsn_code'           => $first->hsn_code,
            'huid_number'        => implode(', ', $huids),
            'pieces'             => $pieces,
            'gross_weight'       => $grossWeight,
            'net_weight'         => $netWeight,
            'wastage_percent'    => (float)($first->wastage_percent ?? 0),
            'wastage_weight'     => $wastageWeight,
            'making_charge_type' => $first->making_charge_type ?? 'per_gram',
            'making_charge_rate' => (float)($first->making_charge_rate ?? 0),
            'making_charge_amt'  => $makingAmt,
            'cost_price'         => array_sum(array_map(fn($s) => (float)$s->cost_price, $siblings)),
            'sale_price'         => array_sum(array_map(fn($s) => (float)($s->sale_price ?? 0), $siblings)),
        ];
    }
    return response()->json(array_values($results));
}
    // ══════════════════════════════════════════════
    // PRINT
    // ══════════════════════════════════════════════
   public function print(Quotation $quotation)
{
    $quotation->load(['customer', 'salesPerson', 'items.productMaster']); // ✅
    return view('quotations.print', compact('quotation'));
}

    // ══════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════
    private function buildQuotationItemData_20_3_26(array $item, int $quotationId): array
    {
        $wastageAmount = round(
            (float)($item['wastage_weight'] ?? 0) * (float)($item['daily_rate_used'] ?? 0),
            2
        );

        return [
            'quotation_id'       => $quotationId,
            'stock_item_id'      => $item['stock_item_id'] ?? null,
             'product_master_id'  => $item['product_master_id'] ?? null,
            'tag_no'             => $item['tag_no'],
            'product_name'       => $item['product_name'],
            'product_type'       => $item['product_type']       ?? null,
            'metal_type'         => $item['metal_type']         ?? null,
            'purity'             => $item['purity']             ?? null,
            'huid_number'        => $item['huid_number']        ?? null,
            'pieces'             => $item['pieces']             ?? 1,
            'gross_weight'       => $item['gross_weight'],
            'net_weight'         => $item['net_weight']         ?? $item['gross_weight'],
            'wastage_percent'    => $item['wastage_percent']    ?? 0,
            'wastage_weight'     => $item['wastage_weight']     ?? 0,
            'wastage_amount'     => $wastageAmount,
            'daily_rate_used'    => $item['daily_rate_used']    ?? 0,
            'metal_cost'         => $item['metal_cost']         ?? 0,
            'making_charge_type' => $item['making_charge_type'] ?? 'per_gram',
            'making_charge_rate' => $item['making_charge_rate'] ?? 0,
            'unit_price'         => $item['unit_price'],
            'making_charge'      => $item['making_charge']      ?? 0,
            'discount'           => $item['discount']           ?? 0,
            'subtotal'           => $item['after_disc'],
            'cgst_rate'          => $item['cgst_rate']          ?? 1.5,
            'sgst_rate'          => $item['sgst_rate']          ?? 1.5,
            'cgst_amount'        => $item['cgst_amt'],
            'sgst_amount'        => $item['sgst_amt'],
            'total'              => $item['line_total'],
           
        ];
    }

    private function buildQuotationItemData(array $item, int $quotationId): array
{
    $wastageAmount = (int) round(
        (float) ($item['wastage_weight'] ?? 0) * (float) ($item['daily_rate_used'] ?? 0)
    );
 
    return [
        'quotation_id'       => $quotationId,
        'stock_item_id'      => $item['stock_item_id'] ?? null,
        'product_master_id'  => $item['product_master_id'] ?? null,
        'tag_no'             => $item['tag_no'],
        'product_name'       => $item['product_name'],
        'product_type'       => $item['product_type']       ?? null,
        'metal_type'         => $item['metal_type']         ?? null,
        'purity'             => $item['purity']             ?? null,
        'huid_number'        => $item['huid_number']        ?? null,
        'pieces'             => $item['pieces']             ?? 1,
        'gross_weight'       => $item['gross_weight'],
        'net_weight'         => $item['net_weight']         ?? $item['gross_weight'],
        'wastage_percent'    => $item['wastage_percent']    ?? 0,
        'wastage_weight'     => $item['wastage_weight']     ?? 0,
        'wastage_amount'     => $wastageAmount,
        'daily_rate_used'    => $item['daily_rate_used']    ?? 0,
        'metal_cost'         => (int) round($item['metal_cost'] ?? 0),
        'making_charge_type' => $item['making_charge_type'] ?? 'per_gram',
        'making_charge_rate' => $item['making_charge_rate'] ?? 0,
        'unit_price'         => (int) round($item['unit_price']),
        'making_charge'      => (int) round($item['making_charge'] ?? 0),
        'discount'           => (int) round($item['discount']      ?? 0),
        'subtotal'           => $item['after_disc'],
        'cgst_rate'          => $item['cgst_rate']          ?? 1.5,
        'sgst_rate'          => $item['sgst_rate']          ?? 1.5,
        'cgst_amount'        => $item['cgst_amt'],
        'sgst_amount'        => $item['sgst_amt'],
        'total'              => $item['line_total'],
    ];
}
    private function calcItems_20_3_26(array $items): array
    {
        $subtotalRaw   = 0;
        $totalItemDisc = 0;
        $totalCgst     = 0;
        $totalSgst     = 0;
        $calcItems     = [];

        foreach ($items as $item) {
            $base      = ($item['unit_price'] ?? 0) + ($item['making_charge'] ?? 0);
            $itemDisc  = $item['discount'] ?? 0;
            $afterDisc = max(0, $base - $itemDisc);
            $cgstRate  = $item['cgst_rate'] ?? 1.5;
            $sgstRate  = $item['sgst_rate'] ?? 1.5;
            $lineCgst  = round($afterDisc * $cgstRate / 100, 2);
            $lineSgst  = round($afterDisc * $sgstRate / 100, 2);
            $lineTotal = round($afterDisc + $lineCgst + $lineSgst, 2);

            $subtotalRaw   += $base;
            $totalItemDisc += $itemDisc;
            $totalCgst     += $lineCgst;
            $totalSgst     += $lineSgst;

            $calcItems[] = array_merge($item, [
                'after_disc' => $afterDisc,
                'cgst_amt'   => $lineCgst,
                'sgst_amt'   => $lineSgst,
                'line_total' => $lineTotal,
                'product_master_id' => $item['product_master_id'] ?? null,
            ]);
        }

        return [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst];
    }

    private function calcItems(array $items): array
{
    $subtotalRaw   = 0;
    $totalItemDisc = 0;
    $totalCgst     = 0;
    $totalSgst     = 0;
    $calcItems     = [];
 
    foreach ($items as $item) {
        $base      = ($item['unit_price'] ?? 0) + ($item['making_charge'] ?? 0);
        $itemDisc  = $item['discount'] ?? 0;
 
        // ── Discount BEFORE GST, rounded to whole number ──────────────
        $afterDisc = (int) max(0, round($base - $itemDisc));
 
        $cgstRate  = $item['cgst_rate'] ?? 1.5;
        $sgstRate  = $item['sgst_rate'] ?? 1.5;
 
        // ── GST on discounted amount — whole numbers ───────────────────
        $lineCgst  = (int) round($afterDisc * $cgstRate / 100);
        $lineSgst  = (int) round($afterDisc * $sgstRate / 100);
        $lineTotal = $afterDisc + $lineCgst + $lineSgst;
 
        $subtotalRaw   += (int) round($base);
        $totalItemDisc += (int) round($itemDisc);
        $totalCgst     += $lineCgst;
        $totalSgst     += $lineSgst;
 
        $calcItems[] = array_merge($item, [
            'after_disc' => $afterDisc,
            'cgst_amt'   => $lineCgst,
            'sgst_amt'   => $lineSgst,
            'line_total' => $lineTotal,
            'product_master_id' => $item['product_master_id'] ?? null,
        ]);
    }
 
    return [$calcItems, $subtotalRaw, $totalItemDisc, $totalCgst, $totalSgst];
}
 


    private function validateQuotationRequest(Request $request, bool $withItemId = false): void
    {
        $rules = [
            'contact_id'                 => 'nullable|exists:contacts,id',
            'quotation_date'             => 'required|date',
            'valid_until'                => 'nullable|date|after_or_equal:quotation_date',
            'status'                     => 'nullable|in:draft,sent,accepted,rejected',
            'sales_person_id'            => 'nullable|exists:users,id',
            'items'                      => 'required|array|min:1',
            'items.*.stock_item_id'      => 'nullable|exists:stock_items,id',
            'items.*.stock_item_ids'     => 'nullable|array',
            'items.*.stock_item_ids.*'   => 'nullable|exists:stock_items,id',
            'items.*.tag_no'             => 'required|string',
            'items.*.product_name'       => 'required|string',
            'items.*.gross_weight'       => 'required|numeric|min:0',
            'items.*.net_weight'         => 'nullable|numeric|min:0',
            'items.*.wastage_percent'    => 'nullable|numeric|min:0',
            'items.*.wastage_weight'     => 'nullable|numeric|min:0',
            'items.*.daily_rate_used'    => 'nullable|numeric|min:0',
            'items.*.metal_cost'         => 'nullable|numeric|min:0',
            'items.*.making_charge_type' => 'nullable|in:per_gram,per_piece',
            'items.*.making_charge_rate' => 'nullable|numeric|min:0',
            'items.*.unit_price'         => 'required|numeric|min:0',
            'items.*.making_charge'      => 'nullable|numeric|min:0',
            'items.*.discount'           => 'nullable|numeric|min:0',
            'items.*.cgst_rate'          => 'nullable|numeric|min:0|max:100',
            'items.*.sgst_rate'          => 'nullable|numeric|min:0|max:100',
            'discount_amount'            => 'nullable|numeric|min:0',
            'discount_percent'           => 'nullable|numeric|min:0|max:100',
            'notes'                      => 'nullable|string',
            // ✅ OJ fields — optional, no validation needed beyond nullable
            'old_jewellery_enabled'      => 'nullable|boolean',
            'old_jewellery_exchange'     => 'nullable|numeric|min:0',
            'old_jewellery_items'        => 'nullable|array',
            'advance_id'             => 'nullable|exists:customer_advances,id',
'advance_applied'        => 'nullable|numeric|min:0',
'advance_voucher_no'     => 'nullable|string|max:50',
'scheme_id'              => 'nullable|exists:customer_schemes,id',
'scheme_applied'         => 'nullable|numeric|min:0',
'scheme_enrollment_no'   => 'nullable|string|max:50',
        ];

        if ($withItemId) {
            $rules['items.*.quotation_item_id'] = 'nullable|exists:quotation_items,id';
        }

        $request->validate($rules);
    }

    private function getDailyRatesJson()
    {
        return DailyRate::where('status', 'active')
            ->whereDate('effective_date', '<=', today())
            ->orderBy('effective_date', 'desc')
            ->get()
            ->unique('metal')
            ->map(fn($r) => [
                'metal'    => $r->metal,
                'purity'   => $r->purity,
                'rate'     => (float) $r->rate,
                'rate_per' => $r->rate_per,
                'currency' => $r->currency ?? 'INR',
            ])->values();
    }
}