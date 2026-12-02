<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'product_id',
    'target_price',
    'is_active',
    'notified_at'
])]
class UserMonitor extends Model
{
    public $timestamps = false;
    protected function casts(): array
    {
        return ['target_price' => 'decimal:2', 'is_active' => 'boolean', 'notified_at' => 'datetime'];
    }

    public function user(): BelongsTo{
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo{
        return $this->belongsTo(Product::class);
    }
}
