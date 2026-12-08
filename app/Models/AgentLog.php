<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentLog extends Model
{
    protected $fillable = [
        'customer_id', 'order_id', 'type', 'tool_name',
        'input', 'output', 'message',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}