<?php
namespace App\Filament\Widgets;
use App\Models\FlashSale;
use App\Filament\Resources\FlashSales\FlashSaleResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class FlashSaleStats extends StatsOverviewWidget {
    protected ?string $pollingInterval = null;
    protected function getStats(): array {
        return [
            Stat::make('Berlangsung',FlashSale::withStatus('live')->count())->description('Jadwal aktif')->descriptionIcon('heroicon-m-bolt')->color('success')->url(FlashSaleResource::getUrl('index',['tableFilters'=>['status'=>['value'=>'live']]])),
            Stat::make('Terjadwal',FlashSale::withStatus('scheduled')->count())->description('Jadwal mendatang')->descriptionIcon('heroicon-m-calendar')->color('warning')->url(FlashSaleResource::getUrl('index',['tableFilters'=>['status'=>['value'=>'scheduled']]])),
            Stat::make('Draft',FlashSale::withStatus('draft')->count())->description('Belum dipublikasikan')->descriptionIcon('heroicon-m-document-text')->color('gray')->url(FlashSaleResource::getUrl('index',['tableFilters'=>['status'=>['value'=>'draft']]])),
            Stat::make('Selesai',FlashSale::withStatus('ended')->count())->description('Jadwal berakhir')->descriptionIcon('heroicon-m-check-circle')->color('gray')->url(FlashSaleResource::getUrl('index',['tableFilters'=>['status'=>['value'=>'ended']]])),
        ];
    }
    protected function getColumns(): int|array|null { return ['default'=>2,'lg'=>4]; }
}
