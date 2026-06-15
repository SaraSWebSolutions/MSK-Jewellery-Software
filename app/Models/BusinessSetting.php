<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    protected $table = 'business_settings';

    protected $fillable = [
        'business_name', 'email', 'phone', 'alternate_phone', 'website',
        'address_line1', 'address_line2', 'city', 'state', 'pincode', 'country',
        'gstin', 'pan', 'logo', 'stamp',
        'invoice_prefix', 'invoice_footer', 'terms_conditions',
        'currency', 'currency_symbol', 'date_format', 'timezone',
    ];

    // ── Singleton ─────────────────────────────────────────────────────
    public static function getInstance(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            ['business_name' => 'My Jewellery Shop', 'currency' => 'INR', 'currency_symbol' => '₹']
        );
    }

    // ── Logo URL ──────────────────────────────────────────────────────
    // Files live at project_root/uploads/business/
    // Served via GET /uploads/{path} route (see routes below)
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? url($this->logo) : null;
        // This works because we add a route:
        // Route::get('uploads/{path}', ...) that reads from base_path()
    }

    // ── Stamp URL ─────────────────────────────────────────────────────
    public function getStampUrlAttribute(): ?string
    {
        return $this->stamp ? url($this->stamp) : null;
    }

    // ── Full address ──────────────────────────────────────────────────
    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address_line1, $this->address_line2,
            $this->city, $this->state, $this->pincode, $this->country,
        ])->filter()->implode(', ');
    }
}