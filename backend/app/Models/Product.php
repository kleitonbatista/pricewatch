<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{

    public $timestamps = false;

    protected $fillable = [
        'url',
        'store',
        'name',
        'image_url',
        'current_price',
        'in_stock',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'current_price' => 'decimal:2',
            'in_stock' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function monitors(): HasMany
    {
        return $this->hasMany(UserMonitor::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_monitors')
            ->withPivot(['id', 'target_price', 'is_active', 'notified_at'])
            ->withTimestamps();
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class)->orderBy('recorded_at', 'desc');
    }
}
