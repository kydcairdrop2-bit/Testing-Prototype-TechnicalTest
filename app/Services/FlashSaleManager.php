<?php
namespace App\Services;
use App\Models\FlashSale;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FlashSaleManager {
    public static function rupiah(float|int $value): string { return 'Rp '.number_format($value, 0, ',', '.'); }
    public static function atp(Product $product, ?int $exclude = null): int {
        $reserved = FlashSale::reserved()->when($exclude, fn($q)=>$q->whereKeyNot($exclude))->get()
            ->sum(fn($s)=>collect($s->items)->where('sku',$product->sku)->sum('quota'));
        return max(0,$product->stock-$reserved);
    }
    public function save(array $data, ?FlashSale $record = null): FlashSale {
        return DB::transaction(function () use ($data, $record) {
            // Serialize inventory changes on a relational database.
            $catalog = Product::query()->orderBy('id')->lockForUpdate()->get()->keyBy('sku');
            if ($record) {
                $record = FlashSale::query()->lockForUpdate()->findOrFail($record->id);
                if (! in_array($record->status,['scheduled','draft'])) $this->error('name','Jadwal ini tidak dapat diubah.');
            }
            $publish = ($data['state'] ?? 'draft') === 'published';
            if ($record?->status === 'scheduled' && ! $publish) $this->error('state','Jadwal terjadwal tidak boleh dikembalikan ke draft.');
            $name = trim($data['name'] ?? '');
            if ($name === '' || mb_strlen($name)>100) $this->error('name','Nama wajib diisi, maksimal 100 karakter.');
            try {
                $start = !empty($data['starts_at']) ? Carbon::parse($data['starts_at'], config('app.timezone')) : null;
                $end = !empty($data['ends_at']) ? Carbon::parse($data['ends_at'], config('app.timezone')) : null;
            } catch (\Throwable) { $this->error('starts_at','Tanggal tidak valid.'); }
            if ($publish || ($start && $end)) {
                if (!$start || !$end || $end->lte($start)) $this->error('ends_at','Waktu selesai harus setelah waktu mulai.');
            }
            $items = array_values($data['items'] ?? []);
            if (count($items)>6 || ($publish && count($items)!==6)) $this->error('items','Publikasi memerlukan tepat 6 SKU unik.');
            if ($publish) {
                if ($start->lte(FlashSale::clock())) $this->error('starts_at','Waktu mulai harus setelah waktu demo.');
                if (FlashSale::reserved()->when($record,fn($q)=>$q->whereKeyNot($record->id))->where('starts_at','<',$end)->where('ends_at','>',$start)->exists())
                    $this->error('starts_at','Jadwal bertabrakan dengan flash sale terpublikasi.');
            }
            $seen = []; $normalized = [];
            foreach ($items as $i => $row) {
                $sku = (string)($row['sku'] ?? '');
                $product = $catalog->get($sku);
                if (!$product || !$product->active || isset($seen[$sku])) $this->error('items','SKU harus unik, aktif, dan ada dalam katalog: '.$sku);
                $seen[$sku] = true;
                $discount = filter_var($row['discount'] ?? null,FILTER_VALIDATE_INT);
                $quota = filter_var($row['quota'] ?? null,FILTER_VALIDATE_INT);
                if ($discount === false || $discount < 1 || $discount > 99 || $quota === false || $quota < 1)
                    $this->error('items',"$sku: diskon 1–99% dan kuota bilangan bulat positif.");
                $price = (int)round($product->price*(100-$discount)/100);
                if ($price < $product->min_price) $this->error('items',"$sku: harga promo di bawah minimum ".self::rupiah($product->min_price).'.');
                if ($publish && $quota>self::atp($product,$record?->id)) $this->error('items',"$sku: kuota melebihi ATP ".self::atp($product,$record?->id).' unit.');
                $normalized[] = ['sku'=>$sku,'discount'=>$discount,'quota'=>$quota,'regular_price'=>$product->price,'promo_price'=>$price,'sold'=>0];
            }
            $action = $publish ? ($record?->state === 'published' ? 'Perubahan disimpan' : 'Dipublikasikan') : 'Draft disimpan';
            $owner = auth()->user()?->name ?? 'Marketing Editor';
            $audit = $record?->audit ?? [];
            array_unshift($audit,['time'=>FlashSale::clock()->toDateTimeString(),'action'=>$action,'detail'=>$owner]);
            $record ??= new FlashSale();
            $record->fill(['name'=>$name,'starts_at'=>$start,'ends_at'=>$end,'state'=>$publish?'published':'draft','items'=>$normalized,'owner'=>$owner,'audit'=>$audit])->save();
            return $record;
        });
    }
    public function cancel(FlashSale $record, string $reason): void {
        DB::transaction(function() use($record,$reason) {
            Product::query()->orderBy('id')->lockForUpdate()->get();
            $record = FlashSale::query()->lockForUpdate()->findOrFail($record->id);
            if(!in_array($record->status,['scheduled','draft'])) $this->error('reason','Hanya jadwal draft atau terjadwal yang dapat dibatalkan.');
            $reason = trim($reason);
            if(!$reason) $this->error('reason','Alasan wajib diisi.');
            $audit = $record->audit ?? [];
            array_unshift($audit,['time'=>FlashSale::clock()->toDateTimeString(),'action'=>'Dibatalkan','detail'=>$reason]);
            $record->update(['state'=>'cancelled','audit'=>$audit]);
        });
    }
    public function duplicate(FlashSale $record): FlashSale {
        return $this->save(['name'=>mb_substr($record->name.' (Salinan)',0,100),'state'=>'draft','items'=>$record->items]);
    }
    private function error(string $field,string $message): never {
        throw ValidationException::withMessages(['data.'.$field=>$message]);
    }
}
