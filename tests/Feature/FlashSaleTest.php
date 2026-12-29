<?php
namespace Tests\Feature;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\User;
use App\Services\FlashSaleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FlashSaleTest extends TestCase {
    use RefreshDatabase;
    protected bool $seed=true;
    public function test_authenticated_filament_pages_render(): void {
        $user=User::factory()->create();
        $this->actingAs($user);
        $this->withoutExceptionHandling();
        $this->get('/admin/flash-sales')->assertOk()->assertSee('Flash Sale Management')->assertSee('Flash Sale Akhir Tahun')->assertSee('Poppins');
        $this->get('/admin/flash-sales/create')->assertOk()->assertSee('Informasi jadwal')->assertSee('Pilih &amp; atur SKU',false);
        $this->get('/admin/flash-sales/2')->assertOk()->assertSee('Daftar produk');
        $this->get('/admin/flash-sales/5/edit')->assertOk()->assertSee('Informasi jadwal');
        $this->get('/admin/preview-home')->assertOk()->assertSee('Preview tampilan customer');
    }
    public function test_seed_statuses_and_preview_slots(): void {
        $this->assertSame(1, FlashSale::withStatus('live')->count());
        $this->assertSame(3, FlashSale::withStatus('scheduled')->count());
        $this->assertSame(1, FlashSale::withStatus('draft')->count());
    }
    public function test_draft_and_publish_with_server_generated_prices(): void {
        $service=app(FlashSaleManager::class);
        $draft=$service->save(['name'=>'Draft baru','state'=>'draft','items'=>[]]);
        $this->assertSame('draft',$draft->status);
        $items=Product::where('active',true)->take(6)->get()->map(fn($p)=>['sku'=>$p->sku,'discount'=>10,'quota'=>1])->all();
        $published=$service->save(['name'=>'New Promo','starts_at'=>'2027-01-02 00:00','ends_at'=>'2027-01-03 00:00','state'=>'published','items'=>$items],$draft);
        $this->assertSame('scheduled',$published->status);
        $this->assertSame(6,$published->total_quota);
        $this->assertSame(90000,$published->items[0]['promo_price']);
        $copy=$service->duplicate($published);
        $this->assertSame('draft',$copy->status);
        $this->assertNull($copy->starts_at);
        $service->cancel($published,'QA');
        $this->assertSame('cancelled',$published->fresh()->status);
    }
    public function test_overlap_is_rejected(): void {
        $items=Product::where('active',true)->take(6)->get()->map(fn($p)=>['sku'=>$p->sku,'discount'=>10,'quota'=>1])->all();
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Jadwal bertabrakan');
        app(FlashSaleManager::class)->save(['name'=>'Overlap','starts_at'=>'2026-12-30 10:00','ends_at'=>'2026-12-30 12:00','state'=>'published','items'=>$items]);
    }
    public function test_exactly_six_unique_required_for_publish(): void {
        $this->expectException(ValidationException::class);
        app(FlashSaleManager::class)->save(['name'=>'Invalid','starts_at'=>'2027-01-03 10:00','ends_at'=>'2027-01-03 12:00','state'=>'published','items'=>[]]);
    }
    public function test_admin_requires_authentication(): void { $this->get('/admin/flash-sales')->assertRedirect('/admin/login'); }
}
