<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductAttribute extends Model
{

    use HasFactory, SoftDeletes;
    protected $fillable = ['product_id', 'name_en', 'name_nl'];
    protected $dates = ['deleted_at'];
    protected function casts(): array
    {

        return [

            'deleted_at' => 'datetime',
        ];
    }
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function values()
    {
        return $this->hasMany(ProductAttributeValue::class);
    }
}
