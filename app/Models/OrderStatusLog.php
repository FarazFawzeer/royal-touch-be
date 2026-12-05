<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusLog extends Model
{
    protected $fillable = ['order_id', 'status', 'note', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
