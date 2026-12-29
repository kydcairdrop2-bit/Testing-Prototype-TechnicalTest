<?php
namespace App\Filament\Resources\FlashSales\Pages;
use App\Filament\Resources\FlashSales\FlashSaleResource;
use App\Services\FlashSaleManager;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
class EditFlashSale extends EditRecord {
    protected static string $resource = FlashSaleResource::class;
    protected function authorizeAccess(): void {
        parent::authorizeAccess();
        abort_unless(in_array($this->record->status,['draft','scheduled']),403);
    }
    protected function handleRecordUpdate(Model $record,array $data): Model { return app(FlashSaleManager::class)->save($data,$record); }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
