<?php
namespace Tests\Feature;
use App\Filament\Resources\FlashSales\Pages\CreateFlashSale;
use App\Filament\Resources\FlashSales\Pages\ListFlashSales;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
class FilamentFlowTest extends TestCase {
    use RefreshDatabase;
    protected bool $seed=true;
    public function test_livewire_create_draft_and_filter_table(): void {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(CreateFlashSale::class)
            ->fillForm(['name'=>'Livewire Draft','state'=>'draft','items'=>[]])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('flash_sales',['name'=>'Livewire Draft','state'=>'draft']);
        Livewire::test(ListFlashSales::class)
            ->filterTable('status','draft')
            ->assertCanSeeTableRecords(FlashSale::withStatus('draft')->get())
            ->assertCanNotSeeTableRecords(FlashSale::withStatus('live')->get());
    }
}
