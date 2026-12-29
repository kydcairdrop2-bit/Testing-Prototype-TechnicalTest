<?php
namespace App\Filament\Resources\FlashSales\Pages;
use App\Filament\Resources\FlashSales\FlashSaleResource;
use App\Services\FlashSaleManager;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Database\Eloquent\Model;
class CreateFlashSale extends CreateRecord {
    use CreateRecord\Concerns\HasWizard;
    protected static string $resource = FlashSaleResource::class;
    protected static bool $canCreateAnother = false;
    public function getTitle(): string { return 'Buat jadwal Flash Sale'; }
    protected function getSteps(): array {
        return [
            Step::make('Informasi jadwal')->schema(FlashSaleResource::scheduleFields())->columns(2),
            Step::make('Pilih & atur SKU')->schema(FlashSaleResource::itemFields()),
            Step::make('Review & publish')->schema(FlashSaleResource::reviewFields()),
        ];
    }
    protected function handleRecordCreation(array $data): Model { return app(FlashSaleManager::class)->save($data); }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
