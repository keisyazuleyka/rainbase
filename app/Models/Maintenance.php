<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Maintenance extends Model
{
    protected $table = 'maintenance';
    protected $guarded = [];
    protected function casts(): array { return ['starts_on' => 'date', 'ends_on' => 'date', 'completed_on' => 'date']; }

    public function unit(): BelongsTo { return $this->belongsTo(ProductUnit::class, 'product_unit_id'); }
}

