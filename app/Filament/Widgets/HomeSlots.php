<?php
namespace App\Filament\Widgets;
use App\Models\FlashSale;
use Filament\Widgets\Widget;
class HomeSlots extends Widget {
    protected string $view = 'filament.widgets.home-slots';
    protected int|string|array $columnSpan = 'full';
    public function getFeaturedSales() {
        return FlashSale::withStatus('live')->oldest('starts_at')->limit(1)->get()
            ->concat(FlashSale::withStatus('scheduled')->oldest('starts_at')->limit(3)->get());
    }
}
