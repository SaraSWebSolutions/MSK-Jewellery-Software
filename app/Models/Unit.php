<?php
// app/Models/Unit.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'unit_name', 'unit_code', 'unit_type',
        'description', 'sort_order', 'status', 'created_by',
    ];

    // ── Relationships ──────────────────────────────────────────
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ────────────────────────────────────────────────
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('unit_name');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // ── Static Helpers ────────────────────────────────────────
    public static function unitTypes(): array
    {
        return [
            'weight' => 'Weight',
            'count'  => 'Count / Piece',
            'length' => 'Length',
            'volume' => 'Volume',
            'carat'  => 'Carat',
            'other'  => 'Other',
        ];
    }

    // ── Accessors ─────────────────────────────────────────────
    public function getUnitTypeLabelAttribute(): string
    {
        return self::unitTypes()[$this->unit_type] ?? ucfirst($this->unit_type);
    }
}