<?php
namespace App\Filament\Resources\FlashSales\Pages;
use App\Filament\Resources\FlashSales\FlashSaleResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\EditAction;
class ViewFlashSale extends ViewRecord {
    protected static string $resource = FlashSaleResource::class;
    protected function getHeaderActions(): array { return [EditAction::make()->visible(fn()=>in_array($this->record->status,['draft','scheduled']))]; }
}
