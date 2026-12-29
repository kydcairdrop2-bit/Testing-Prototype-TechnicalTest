<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
class FlashSale extends Model {
    protected $fillable = ['name','starts_at','ends_at','state','items','audit','owner'];
    protected function casts(): array { return ['starts_at'=>'datetime','ends_at'=>'datetime','items'=>'array','audit'=>'array']; }
    public static function clock(): Carbon { $at = config('flashsale.demo_now'); return $at ? Carbon::parse($at, config('app.timezone')) : now(); }
    public function getCodeAttribute(): string { return 'FS-'.str_pad((string)$this->id, 3, '0', STR_PAD_LEFT); }
    public function getStatusAttribute(): string {
        if ($this->state !== 'published') return $this->state;
        $now = static::clock();
        if ($this->ends_at && $this->ends_at->lte($now)) return 'ended';
        if ($this->starts_at && $this->starts_at->lte($now)) return 'live';
        return 'scheduled';
    }
    public static function labels(): array { return ['draft'=>'Draft','scheduled'=>'Terjadwal','live'=>'Berlangsung','ended'=>'Selesai','cancelled'=>'Dibatalkan','failed'=>'Gagal aktivasi']; }
    public static function colors(): array { return ['draft'=>'gray','scheduled'=>'warning','live'=>'success','ended'=>'gray','cancelled'=>'danger','failed'=>'danger']; }
    public function getTotalQuotaAttribute(): int { return array_sum(array_column($this->items ?? [], 'quota')); }
    public function getSkuCountAttribute(): string { return count($this->items ?? []).'/6'; }
    public function scopeWithStatus(Builder $query, string $status): Builder {
        $now = static::clock();
        return match ($status) {
            'scheduled' => $query->where('state','published')->where('starts_at','>',$now),
            'live' => $query->where('state','published')->where('starts_at','<=',$now)->where('ends_at','>',$now),
            'ended' => $query->where('state','published')->where('ends_at','<=',$now),
            default => $query->where('state',$status),
        };
    }
    public function scopeReserved(Builder $query): Builder { return $query->where('state','published')->where('ends_at','>',static::clock()); }
}
