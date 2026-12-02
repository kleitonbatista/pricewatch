<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'price',
    'recorded_at',
])]
class PriceHistory extends Model
{
    public $timestamps = false;
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'recorded_at' => 'date'];
    }

    public function product(): BelongsTo {
        return $this->belongsTo(Product::class);
    }
}
