<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Preview tampilan customer</x-slot>
        <x-slot name="description">Maksimal satu jadwal berlangsung dan tiga jadwal berikutnya. Data simulasi.</x-slot>
        @php($catalog=$this->getCatalog())
        @forelse($this->getFeaturedSales() as $sale)
            <div style="padding:18px 0;border-bottom:1px solid color-mix(in srgb,currentColor 15%,transparent)">
                <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:14px">
                    <x-filament::badge :color="\App\Models\FlashSale::colors()[$sale->status]">{{ \App\Models\FlashSale::labels()[$sale->status] }}</x-filament::badge>
                    <strong>{{ $sale->name }}</strong><span style="font-size:13px;opacity:.75">{{ $sale->starts_at?->format('d M H:i') }} WIB</span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px">
                @foreach($sale->items as $item)
                    @php($product=$catalog->get($item['sku']))
                    <div style="padding:12px;border:1px solid color-mix(in srgb,currentColor 15%,transparent);border-radius:10px">
                        <div style="background:color-mix(in srgb,currentColor 6%,transparent);border-radius:8px;padding:20px;text-align:center;font-size:28px;font-weight:700">{{ strtoupper(substr($product?->name ?? $item['sku'],0,2)) }}</div>
                        <p style="font-size:13px;font-weight:600;margin-top:10px">{{ $product?->name ?? $item['sku'] }}</p>
                        <p style="font-size:12px;text-decoration:line-through;opacity:.6">{{ \App\Services\FlashSaleManager::rupiah($item['regular_price']) }}</p>
                        <p style="color:#d97706;font-weight:700">{{ \App\Services\FlashSaleManager::rupiah($item['promo_price']) }}</p>
                        <x-filament::badge color="danger">-{{ $item['discount'] }}%</x-filament::badge>
                        <p style="font-size:12px;margin-top:8px">{{ max(0,$item['quota']-($item['sold']??0)) }} unit tersisa</p>
                    </div>
                @endforeach
                </div>
            </div>
        @empty
            <p>Belum ada jadwal untuk ditampilkan.</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
