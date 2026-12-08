<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyQuota extends Model
{
    protected $fillable = ['date', 'capacity', 'used'];

    protected $casts = [
        'date' => 'date',
    ];

    // sisa kapasitas produksi hari itu
    public function remaining(): int
    {
        return max(0, $this->capacity - $this->used);
    }
}