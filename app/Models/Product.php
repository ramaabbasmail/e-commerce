<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    use HasFactory, SoftDeletes;
    protected $fillable = [

        'category_id',
        'title',
        'description',
        'price',
        'quantity',
        'rating',
        'review_count',
        'discount',
        'delivery_time_min',
        'delivery_time_max',
        'delivery_time_unit',
        'views',

    ];
    protected $dates = ['deleted_at'];
    protected function casts(): array
    {

        return [

            'deleted_at' => 'datetime',
            'views'    => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'product_id');
    }

    public function scopeActive($query)
    {
        return $query->where('quantity', '>', 0);
    }
    public function sections()
    {
        return $this->belongsToMany(Section::class, 'product_section');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id');
    }

    public function getPriceAfterDiscountAttribute()
    {
        if ($this->discount > 0) {
            $discountAmount = ($this->price * $this->discount) / 100;
            return $this->price - $discountAmount;
        }

        return $this->price;
    }

    public function getDiscountAmountAttribute()
    {
        return ($this->price * $this->discount) / 100;
    }

    public function attributes()
    {
        return $this->hasMany(ProductAttribute::class, 'product_id');
    }
    public function favorites()
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }
}
