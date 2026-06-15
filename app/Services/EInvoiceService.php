<?php
namespace App\Services;

use App\Models\SalesTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class EInvoiceService
{
    private string $baseUrl;
    private string $gstin;

    public function __construct()
    {
        $this->baseUrl = config('einvoice.base_url');
        $this->gstin   = config('einvoice.gstin');
    }

    // ── Step 1: Get Auth Token ─────────────────────────────────────────────
    public function getAuthToken(): string
    {
        return Cache::remember('einvoice_token', 3600, function () {
            $response = Http::withHeaders([
                'client_id'     => config('einvoice.client_id'),
                'client_secret' => config('einvoice.client_secret'),
                'gstin'         => $this->gstin,
            ])->post("{$this->baseUrl}/eivital/v1.04/auth", [
                'UserName' => config('einvoice.username'),
                'Password' => config('einvoice.password'),
                'AppKey'   => config('einvoice.client_secret'),
                'ForceRefreshAccessToken' => true,
            ]);

            if (!$response->successful()) {
                throw new \Exception('e-Invoice auth failed: ' . $response->body());
            }

            return $response->json('Data.AuthToken');
        });
    }

    // ── Step 2: Build IRN Payload from Sale ────────────────────────────────
    public function buildPayload(SalesTransaction $sale): array
    {
        $sale->loadMissing(['customer', 'items.productMaster', 'items.stockItem']);

        $items = [];
        foreach ($sale->items as $index => $item) {
            $netWt     = (float)($item->net_weight ?: $item->gross_weight);
            $rate      = (float)($item->daily_rate_used ?? 0);
            $metalCost = (float)($item->metal_cost ?? ($rate * $netWt));
            $mcAmt     = (float)($item->making_charge ?? 0);
            $disc      = (float)($item->discount ?? 0);
            $taxable   = round($metalCost + $mcAmt - $disc, 2);
            $cgst      = round($taxable * (float)($item->cgst_rate ?? 1.5) / 100, 2);
            $sgst      = round($taxable * (float)($item->sgst_rate ?? 1.5) / 100, 2);

            $items[] = [
                'SlNo'       => (string)($index + 1),
                'PrdDesc'    => $item->productMaster?->product_name ?? $item->product_name,
                'IsServc'    => 'N',
                'HsnCd'      => $item->stockItem?->hsn_code ?? '711319',
                'Qty'        => (float)($item->quantity ?? 1),
                'Unit'       => 'GMS',
                'UnitPrice'  => round($metalCost + $mcAmt, 2),
                'TotAmt'     => round(($metalCost + $mcAmt) * ($item->quantity ?? 1), 2),
                'Discount'   => $disc,
                'AssAmt'     => $taxable,
                'GstRt'      => (float)($item->cgst_rate ?? 1.5) + (float)($item->sgst_rate ?? 1.5),
                'CgstAmt'    => $cgst,
                'SgstAmt'    => $sgst,
                'IgstAmt'    => 0,
                'TotItemVal' => round($taxable + $cgst + $sgst, 2),
            ];
        }

        $taxable   = (float)$sale->total_amount - (float)$sale->cgst_amount - (float)$sale->sgst_amount;
        $custGstin = $sale->customer?->gstin ?? 'URP'; // URP = Unregistered Person

        return [
            'Version' => '1.1',
            'TranDtls' => [
                'TaxSch'   => 'GST',
                'SupTyp'   => 'B2C',              // B2B if customer has GSTIN
                'RegRev'   => 'N',
                'EcmGstin' => null,
            ],
            'DocDtls' => [
                'Typ'  => 'INV',
                'No'   => $sale->invoice_no,
                'Dt'   => $sale->sale_date->format('d/m/Y'),
            ],
            'SellerDtls' => [
                'Gstin'    => $this->gstin,
                'LglNm'    => 'MSK THANGA MALIGAI',
                'TrdNm'    => 'MSK THANGA MALIGAI',
                'Addr1'    => 'Your Shop Address',
                'Loc'      => 'Ramanathapuram',
                'Pin'      => 623501,
                'Stcd'     => '33',              // Tamil Nadu
                'Ph'       => '9999999999',
                'Em'       => 'shop@email.com',
            ],
            'BuyerDtls' => [
                'Gstin' => $custGstin,
                'LglNm' => $sale->customer?->name ?? 'Walk-in Customer',
                'TrdNm' => $sale->customer?->name ?? 'Walk-in Customer',
                'Pos'   => '33',
                'Addr1' => $sale->customer?->address ?? 'NA',
                'Loc'   => $sale->customer?->city    ?? 'Ramanathapuram',
                'Pin'   => 623501,
                'Stcd'  => '33',
                'Ph'    => $sale->customer?->phone   ?? '',
                'Em'    => $sale->customer?->email   ?? '',
            ],
            'ValDtls' => [
                'AssVal'  => round($taxable, 2),
                'CgstVal' => round((float)$sale->cgst_amount, 2),
                'SgstVal' => round((float)$sale->sgst_amount, 2),
                'IgstVal' => 0,
                'TotInvVal' => round((float)$sale->total_amount, 2),
            ],
            'ItemList' => $items,
        ];
    }

    // ── Step 3: Generate IRN ───────────────────────────────────────────────
    public function generateIRN(SalesTransaction $sale): array
    {
        $token   = $this->getAuthToken();
        $payload = $this->buildPayload($sale);

        $response = Http::withHeaders([
            'client_id'     => config('einvoice.client_id'),
            'client_secret' => config('einvoice.client_secret'),
            'user_name'     => config('einvoice.username'),
            'AuthToken'     => $token,
            'gstin'         => $this->gstin,
        ])->post("{$this->baseUrl}/eicore/v1.03/Invoice", $payload);

        if (!$response->successful()) {
            Log::error('e-Invoice IRN failed', [
                'invoice' => $sale->invoice_no,
                'error'   => $response->body(),
            ]);
            throw new \Exception('IRN generation failed: ' . $response->body());
        }

        $data = $response->json('Data');

        // ── Save IRN + QR to sale ──────────────────────────────────────────
        $sale->update([
            'irn'            => $data['Irn'],
            'irn_ack_no'     => $data['AckNo'],
            'irn_ack_date'   => $data['AckDt'],
            'irn_qr_code'    => $data['SignedQRCode'],
            'irn_status'     => 'generated',
            'irn_generated_at' => now(),
        ]);

        return $data;
    }

    // ── Step 4: Cancel IRN ─────────────────────────────────────────────────
    public function cancelIRN(SalesTransaction $sale, string $reason = '1'): bool
    {
        $token = $this->getAuthToken();

        $response = Http::withHeaders([
            'client_id'     => config('einvoice.client_id'),
            'client_secret' => config('einvoice.client_secret'),
            'user_name'     => config('einvoice.username'),
            'AuthToken'     => $token,
            'gstin'         => $this->gstin,
        ])->post("{$this->baseUrl}/eicore/v1.03/Invoice/Cancel", [
            'Irn'         => $sale->irn,
            'CnlRsn'      => $reason,  // 1=Duplicate, 2=Order Cancelled, 3=Other
            'CnlRem'      => 'Cancelled',
        ]);

        if ($response->successful()) {
            $sale->update(['irn_status' => 'cancelled']);
            return true;
        }

        return false;
    }
}