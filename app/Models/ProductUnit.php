<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductUnit extends Model
{
    public const STATUSES = ['available', 'reserved', 'rented', 'maintenance', 'damaged', 'lost'];

    protected $guarded = [];

    public function product(): BelongsTo { return $this->belongsTo(Product::class)->withTrashed(); }
    public function maintenances(): HasMany { return $this->hasMany(Maintenance::class); }
    public function checklists(): HasMany { return $this->hasMany(RentalChecklist::class); }
    public function damageReports(): HasMany { return $this->hasMany(DamageReport::class); }
}
