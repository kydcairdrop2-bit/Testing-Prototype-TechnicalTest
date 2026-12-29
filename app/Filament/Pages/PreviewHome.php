<?php
namespace App\Filament\Pages;
use App\Models\FlashSale;
use App\Models\Product;
use BackedEnum;
use Filament\Pages\Page;
class PreviewHome extends Page {
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';
    protected static ?string $navigationLabel = 'Preview Home';
    protected static ?int $navigationSort = 2;
    protected static ?string $title = 'Preview Home';
    protected string $view = 'filament.pages.preview-home';
    public function getFeaturedSales() { return FlashSale::withStatus('live')->oldest('starts_at')->limit(1)->get()->concat(FlashSale::withStatus('scheduled')->oldest('starts_at')->limit(3)->get()); }
    public function getCatalog() { return Product::all()->keyBy('sku'); }
}
