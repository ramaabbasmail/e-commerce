<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_value_id',
        'quantity',
        'price'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productValues()
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'order_item_values', 'order_item_id', 'product_value_id')
            ->withPivot('created_at')
            ->withTimestamps();
    }
}
