<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserOrdersDetails extends Model
{
    use HasFactory;

    protected $table = 'user_order_details';
    protected $fillable = [
        'user_id',
        'order_id',
        'product_attr_id',
        'total_value',
        'qty'
        
    ];

    public function product_attr()
    {
        return $this->hasMany(ProductAttr::class,'id','product_attr_id')->with('products');
    }
}
