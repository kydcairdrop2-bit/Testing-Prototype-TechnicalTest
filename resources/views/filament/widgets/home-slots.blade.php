<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Tampil di Home</x-slot>
        <x-slot name="headerEnd">
            <x-filament::button color="gray" tag="a" :href="\App\Filament\Pages\PreviewHome::getUrl()" icon="heroicon-m-eye" size="sm">Preview Home</x-filament::button>
        </x-slot>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
            @forelse($this->getFeaturedSales() as $sale)
                <div style="border:1px solid color-mix(in srgb,currentColor 15%,transparent);border-radius:12px;padding:16px">
                    <x-filament::badge :color="\App\Models\FlashSale::colors()[$sale->status]">{{ \App\Models\FlashSale::labels()[$sale->status] }}</x-filament::badge>
                    <h3 style="font-weight:600;margin-top:12px">{{ $sale->name }}</h3>
                    <p style="font-size:13px;opacity:.7;margin-top:5px">{{ $sale->starts_at?->format('d M, H:i') }} WIB</p>
                    <p style="font-size:13px;opacity:.75">{{ count($sale->items) }} SKU · {{ $sale->total_quota }} unit</p>
                </div>
            @empty
                <p>Belum ada jadwal terpublikasi.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
