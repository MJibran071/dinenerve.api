<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItemAddon extends Model
{
    protected $guarded = [];

    public function cartItem(): BelongsTo
    {
        return $this->belongsTo(CartItem::class);
    }

    public function menuItemAddon(): BelongsTo
    {
        return $this->belongsTo(MenuItemAddon::class);
    }
}
