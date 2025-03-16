<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductImage extends Model
{

    use HasFactory, SoftDeletes;
    protected $fillable = ['product_id', 'image_path'];
    protected $dates = ['deleted_at'];
    protected function casts(): array
    {
        return [

            'deleted_at' => 'datetime',
        ];
    }


    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function getImagePathAttribute($value)
    {
        return $value ? asset('storage/' . $value) : asset('storage/default_product.png');
    }
}
