<?php
// app/Models/Counter.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Counter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'counter_name',
        'counter_code',
        'location',
        'incharge_name',
        'mobile_number',
        'sort_order',
        'status',
        'created_by',
    ];

    // ── Scopes ──────────────────────────────────────────────────────────────
    public function scopeActive($query)  { return $query->where('status', 'active'); }
    public function scopeOrdered($query) { return $query->orderBy('sort_order')->orderBy('counter_name'); }

    // ── Relationships ────────────────────────────────────────────────────────
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    // ── Helpers ──────────────────────────────────────────────────────────────
    public static function statuses(): array
    {
        return ['active' => 'Active', 'inactive' => 'Inactive'];
    }

    public function getAvatarColorAttribute(): string
    {
        $colors = ['#f59e0b', '#10b981', '#06b6d4', '#8b5cf6', '#ef4444', '#f97316'];
        return $colors[$this->id % count($colors)];
    }
}