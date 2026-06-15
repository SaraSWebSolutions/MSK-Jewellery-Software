<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'code', 'company_name', 'email', 'phone', 'whatsapp',
        'date_of_birth', 'gender', 'address', 'city', 'state',
        'country', 'pincode', 'gstin', 'pan', 'bank_name',
        'bank_account', 'bank_ifsc', 'credit_limit',
        'opening_balance', 'avatar', 'notes', 'status',
        'business_location_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth'   => 'date',
            'credit_limit'    => 'decimal:2',
            'opening_balance' => 'decimal:2',
        ];
    }

    public function businessLocation()
    {
        return $this->belongsTo(BusinessLocation::class, 'business_location_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public static function generateCode(): string
    {
        $last = self::latest('id')->first();
        $num  = $last ? (intval(substr($last->code, 3)) + 1) : 1;
        return 'SUP' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}