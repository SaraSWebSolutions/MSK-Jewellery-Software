<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'module', 'action', 'record_id', 'record_label',
        'user_id', 'user_name', 'ip_address',
        'old_values', 'new_values', 'note',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Central static helper — call from ANY controller to record an action.
     *
     * Usage examples:
     *   ActivityLog::log('sale',     'created',      $sale->id,     $sale->invoice_no);
     *   ActivityLog::log('tag',      'edited',       $item->id,     $item->tag_no,   $old, $new);
     *   ActivityLog::log('purchase', 'deleted',      $purchase->id, $purchase->purchase_no);
     *   ActivityLog::log('scheme',   'payment',      $enr->id,      $enr->enrollment_no, [], [], 'Payment of ₹500');
     *   ActivityLog::log('contact',  'status_change',$contact->id,  $contact->name,  $old, $new);
     */
    public static function log(
        string $module,
        string $action,
        int    $recordId,
        string $recordLabel,
        array  $oldValues  = [],
        array  $newValues  = [],
        string $note       = ''
    ): void {
        try {
            static::create([
                'module'       => $module,
                'action'       => $action,
                'record_id'    => $recordId,
                'record_label' => $recordLabel,
                'user_id'      => auth()->id(),
                'user_name'    => auth()->user()?->name ?? 'System',
                'ip_address'   => request()->ip(),
                'old_values'   => !empty($oldValues) ? $oldValues : null,
                'new_values'   => !empty($newValues) ? $newValues : null,
                'note'         => $note ?: null,
            ]);
        } catch (\Throwable $e) {
            // Never let logging break the main flow
            \Log::error('ActivityLog failed: ' . $e->getMessage());
        }
    }

    // ── Scopes ────────────────────────────────────────────────────────
    public function scopeForModule($q, string $module) { return $q->where('module', $module); }
    public function scopeForRecord($q, int $id)        { return $q->where('record_id', $id); }

    // ── Accessors ─────────────────────────────────────────────────────
    public function getActionColorAttribute(): array
    {
        return match($this->action) {
            'created'       => ['#d1fae5', '#065f46'],
            'edited'        => ['#dbeafe', '#1e40af'],
            'deleted'       => ['#fee2e2', '#991b1b'],
            'payment'       => ['#f0fdf4', '#15803d'],
            'status_change' => ['#fef3c7', '#92400e'],
            default         => ['#f3f4f6', '#374151'],
        };
    }

    public function getModuleColorAttribute(): array
    {
        return match($this->module) {
            'tag'      => ['#faf5ff', '#7c3aed'],
            'sale'     => ['#f0fdf4', '#15803d'],
            'purchase' => ['#fff7ed', '#c2410c'],
            'scheme'   => ['#eff6ff', '#1d4ed8'],
            'contact'  => ['#fdf4ff', '#a21caf'],
            'stock'    => ['#f8fafc', '#475569'],
            default    => ['#f3f4f6', '#374151'],
        };
    }
}