<?php
namespace Database\Seeders;
use App\Models\Product;
use App\Models\FlashSale;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $rows = [
          ['PROD0001','Travel Organizer',100000,145,20000,1],['PROD7718','Wireless Earbuds',150000,90,45000,1],
          ['PROD3386','Botol Minum 750 ml',80000,190,20000,1],['PROD9803','Lampu Meja LED',200000,75,50000,1],
          ['PROD2344','Tas Selempang',250000,42,45000,1],['PROD3301','Kabel Charger USB-C',60000,195,15000,1],
          ['PROD4479','Mouse Wireless',125000,85,25000,1],['PROD5902','Sandal Rumah',90000,70,25000,1],
          ['PROD6150','Pouch Serbaguna',55000,55,10000,1],['PROD8043','Stand Ponsel',75000,30,15000,1],
          ['PROD9020','Tripod Mini',110000,50,20000,0]
        ];
        foreach ($rows as [$sku,$name,$price,$stock,$min,$active]) Product::updateOrCreate(['sku'=>$sku],['name'=>$name,'price'=>$price,'stock'=>$stock,'min_price'=>$min,'active'=>$active]);
        if (FlashSale::exists()) return;
        $names=['Flash Sale Akhir Tahun','Daily Essentials','Year End Deals','New Year Specials','Weekend Flash Sale'];
        $discounts=[20,10,10,70,80,5]; $quotas=[20,10,30,10,5,30];
        foreach ($names as $i=>$name) {
            $start=\Illuminate\Support\Carbon::parse('2026-12-29 00:00',config('app.timezone'))->addDays($i);
            $items=[];
            for($j=0;$j<($i===4?4:6);$j++) {
                $items[]=['sku'=>$rows[$j][0],'discount'=>$discounts[$j],'quota'=>$quotas[$j],'regular_price'=>$rows[$j][2],
                    'promo_price'=>(int)round($rows[$j][2]*(100-$discounts[$j])/100),'sold'=>$i===0?[3,2,12,4,5,8][$j]:0];
            }
            FlashSale::create(['name'=>$name,'starts_at'=>$start,'ends_at'=>$start->copy()->addDay(),'state'=>$i===4?'draft':'published',
                'items'=>$items,'owner'=>'Marketing Editor','audit'=>[['time'=>'2026-12-28 15:30:00','action'=>$i===4?'Draft disimpan':'Dipublikasikan','detail'=>'Marketing Editor']]]);
        }
    }
}
