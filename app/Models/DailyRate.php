<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class DailyRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'metal', 'purity', 'rate', 'rate_per', 'currency',
        'effective_date', 'source', 'remarks', 'status',
        'sort_order', 'created_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'rate'           => 'decimal:2',
    ];

    // ── Relationships ──────────────────────────────────────────────
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────
    public function scopeOrdered($q)
    {
        return $q->orderBy('effective_date', 'desc')->orderBy('sort_order')->orderBy('metal');
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function scopeToday($q)
    {
        return $q->whereDate('effective_date', Carbon::today());
    }

    // ── Accessors ──────────────────────────────────────────────────
    public function getAvatarColorAttribute(): string
    {
        $colors = [
            'gold'     => '#f59e0b',
            'silver'   => '#6b7280',
            'platinum' => '#8b5cf6',
            'palladium'=> '#ec4899',
            'diamond'  => '#06b6d4',
        ];
        return $colors[strtolower($this->metal)] ?? '#3b82f6';
    }

    public function getFormattedRateAttribute(): string
    {
        return number_format($this->rate, 2);
    }

    public function getMetalIconAttribute(): string
    {
        $icons = [
            'gold'     => '🥇',
            'silver'   => '🥈',
            'platinum' => '💎',
            'palladium'=> '🔮',
            'diamond'  => '💠',
        ];
        return $icons[strtolower($this->metal)] ?? '🔸';
    }
    public static function getTodayRate(string $purity): ?self
    {
        return static::getRateForDate($purity, today());
    }
    public static function getRateForDate(string $purity, $date): ?self
    {
        $date = \Carbon\Carbon::parse($date)->toDateString();

        // Exact date match
        $rate = static::where('metal', 'gold')
            ->where('purity', $purity)
            ->where('status', 'active')
            ->whereDate('effective_date', $date)
            ->latest('id')
            ->first();

        if ($rate) return $rate;

        // Fallback: latest rate on or before that date
        return static::where('metal', 'gold')
            ->where('purity', $purity)
            ->where('status', 'active')
            ->whereDate('effective_date', '<=', $date)
            ->latest('effective_date')
            ->latest('id')
            ->first();
    }

}