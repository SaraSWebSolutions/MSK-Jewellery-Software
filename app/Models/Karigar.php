<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Karigar extends Model
{
    use SoftDeletes;

    protected $fillable = ['karigar_code','name','phone','specialty','address','status','created_by'];

    public function splits()    { return $this->hasMany(PurchaseSplit::class); }
    public function returns()   { return $this->hasMany(KarigarReturn::class); }
    public function scopeActive($q)  { return $q->where('status','active'); }
    public function scopeOrdered($q) { return $q->orderBy('name'); }

    public static function generateCode(): string
    {
        $count = self::withTrashed()->count();
        return 'KAR-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }
}
