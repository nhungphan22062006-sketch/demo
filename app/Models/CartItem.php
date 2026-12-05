<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'product_id',
        'quantity',
        'selected_options',
        'unit_price_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'selected_options' => 'array',
            'unit_price_snapshot' => 'decimal:2',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getTotalPriceAttribute(): float
    {
        $extra = 0.0;
        if (!empty($this->selected_options) && is_array($this->selected_options)) {
            foreach ($this->selected_options as $option) {
                if (isset($option['extra_price'])) {
                    $extra += (float) $option['extra_price'];
                }
            }
        }

        return (float) (($this->unit_price_snapshot + $extra) * $this->quantity);
    }
}
