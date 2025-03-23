<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductAttributeValue extends Model
{

    use HasFactory, SoftDeletes;
    protected $fillable = ['product_attribute_id', 'text_value', 'image_path', 'price', 'nl_text_value'];
    protected $dates = ['deleted_at'];
    protected function casts(): array
    {
        return [

            'deleted_at' => 'datetime',
        ];
    }
    public function attribute()
    {
        return $this->belongsTo(ProductAttribute::class, 'product_attribute_id');
    }

    public function getImageUrlAttribute()
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }
}