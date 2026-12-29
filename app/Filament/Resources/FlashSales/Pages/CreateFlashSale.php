<?php

namespace App\Filament\Resources\FlashSales\Pages;

use App\Filament\Resources\FlashSales\FlashSaleResource;
use App\Services\FlashSaleManager;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateFlashSale extends CreateRecord
{
    use CreateRecord\Concerns\HasWizard;

    protected static string $resource = FlashSaleResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Buat jadwal Flash Sale';
    }

    protected function getSteps(): array
    {
        return [
            Step::make('Informasi jadwal')
                ->schema(FlashSaleResource::scheduleFields())
                ->columns(2),

            Step::make('Pilih & atur SKU')
                ->schema(FlashSaleResource::itemFields()),

            Step::make('Review & publish')
                ->schema(FlashSaleResource::reviewFields()),
        ];
    }

    #[Exposed]
    public function create(bool $another = false): void
    {
        try {
            parent::create($another);
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Jadwal belum bisa disimpan')
                ->body($exception->getMessage())
                ->danger()
                ->persistent()
                ->send();

            throw $exception;
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(FlashSaleManager::class)->save($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
