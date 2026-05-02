<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserOrders extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'address_id',
        'total_value',
        'coupon',
        'payment_method',
        'shipping_service'
        
    ];

    public function address()
    {
        return $this->hasOne(UserAddress::class,'id','address_id');
    }

    public function order_details()
    {
        return $this->hasMany(UserOrdersDetails::class,'order_id','id')->with('product_attr');
    }
}
