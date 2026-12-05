<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouponUsage extends Model
{
    public $timestamps = false;
    protected $fillable = ['coupon_id', 'user_id', 'booking_id', 'discount_inr', 'created_at'];
}
