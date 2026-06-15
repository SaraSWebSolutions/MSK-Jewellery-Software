<?php
// app/Models/DesignType.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DesignType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'design_name',
        'design_code',
        'category',
        'metal_type',
        'description',
        'image_url',
        'sort_order',
        'status',
        'created_by',
    ];

    // ── Relationships ────────────────────────────────────────
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ───────────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('design_name');
    }

    // ── Static helpers ───────────────────────────────────────
    public static function categories(): array
    {
        return [
            'general'  => 'General',
            'necklace' => 'Necklace / Haram',
            'ring'     => 'Ring / Karimani',
            'bangle'   => 'Bangle / Kangan',
            'earring'  => 'Earring / Jhumka',
            'bracelet' => 'Bracelet',
            'pendant'  => 'Pendant / Locket',
            'chain'    => 'Chain',
            'other'    => 'Other',
        ];
    }

    public static function metalTypes(): array
    {
        return [
            'all'      => 'All Metals',
            'gold'     => 'Gold',
            'silver'   => 'Silver',
            'platinum' => 'Platinum',
            'diamond'  => 'Diamond',
            'other'    => 'Other',
        ];
    }

    // ── Accessors ────────────────────────────────────────────
    public function getCategoryLabelAttribute(): string
    {
        return self::categories()[$this->category] ?? ucfirst($this->category);
    }

    public function getMetalTypeLabelAttribute(): string
    {
        return self::metalTypes()[$this->metal_type ?? 'all'] ?? ucfirst($this->metal_type ?? 'All');
    }

    // Auto-uppercase code
    public function setDesignCodeAttribute(string $value): void
    {
        $this->attributes['design_code'] = strtoupper(trim($value));
    }

    // ── Generate unique code suggestion ─────────────────────
    public static function suggestCode(string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3));
        if (!$base) $base = 'DT';
        $code = $base;
        $i    = 1;
        while (self::where('design_code', $code)->exists()) {
            $code = $base . $i++;
        }
        return $code;
    }
}