<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];

    public function products(): HasMany { return $this->hasMany(Product::class); }
    public function productTypes(): HasMany { return $this->hasMany(ProductType::class)->orderBy('sort_order'); }

    public function getRouteKeyName(): string { return 'slug'; }

    public function imageUrl(): string
    {
        return $this->image ? asset($this->image) : asset('images/placeholder.svg');
    }
}
