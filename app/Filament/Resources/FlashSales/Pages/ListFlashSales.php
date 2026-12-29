<?php
namespace App\Filament\Resources\FlashSales\Pages;
use App\Filament\Resources\FlashSales\FlashSaleResource;
use App\Filament\Widgets\FlashSaleStats;
use App\Filament\Widgets\HomeSlots;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListFlashSales extends ListRecords {
    protected static string $resource = FlashSaleResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()->label('Buat jadwal')]; }
    protected function getHeaderWidgets(): array { return [FlashSaleStats::class, HomeSlots::class]; }
    public function getTitle(): string { return 'Flash Sale Management'; }
    public function getSubheading(): string { return 'Atur jadwal, produk, harga promo, dan kuota Flash Sale.'; }
}
