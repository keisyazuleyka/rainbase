<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const CLOTHING_SIZES = ['S', 'M', 'L', 'XL', 'XXL'];
    public const FOOTWEAR_SIZES = ['38', '39', '40', '41', '42', '43', '44'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'images' => 'array',
            'size_options' => 'array',
            'is_visible' => 'boolean',
            'is_featured' => 'boolean',
            'has_sizes' => 'boolean',
        ];
    }

    public function sizeOptions(): array
    {
        if (! $this->has_sizes) return [];
        if (! empty($this->size_options)) return array_values($this->size_options);
        return $this->size_type === 'footwear' ? self::FOOTWEAR_SIZES : self::CLOTHING_SIZES;
    }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
    public function productType(): BelongsTo { return $this->belongsTo(ProductType::class); }
    public function units(): HasMany { return $this->hasMany(ProductUnit::class); }

    public function getRouteKeyName(): string { return 'slug'; }

    public function scopeVisible(Builder $q): Builder { return $q->where('is_visible', true); }

    public function imageUrls(): array
    {
        $imgs = array_filter($this->images ?? []);
        return $imgs ? array_map(fn ($i) => str_starts_with($i, 'http') ? $i : asset($i), $imgs) : [asset('images/placeholder.svg')];
    }

    public function mainImage(): string { return $this->imageUrls()[0]; }

    /** Units that can ever be rented (not damaged / lost). */
    public function totalUnits(): int
    {
        return $this->units()->whereNotIn('status', ['damaged', 'lost'])->count();
    }
}
