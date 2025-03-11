<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Category extends Model
{
    protected $fillable = ['name', 'image_path'];


    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function getImagePathAttribute($value)
    {
        return $value ? asset('storage/' . $value) : asset('storage/default_category.png');
    }

    public function favorites()
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }
}