<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $guarded = [];

    protected function casts(): array { return ['is_visible' => 'boolean']; }

    public function items(): HasMany { return $this->hasMany(PackageItem::class); }

    public function getRouteKeyName(): string { return 'slug'; }

    public function imageUrl(): string
    {
        return $this->image ? asset($this->image) : asset('images/placeholder.svg');
    }
}
