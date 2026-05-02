<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlinePayment extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'email',
        'amount',
        'message',
        'order_id',
        'status',
        'transaction_id',
        'url_token',
        
    ];
}
