<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
    protected $fillable = ['sku','name','price','stock','min_price','active'];
    protected function casts(): array { return ['active'=>'boolean','price'=>'integer','stock'=>'integer','min_price'=>'integer']; }
}
