<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageReport extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['images' => 'array', 'inspected_on' => 'date']; }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class)->withTrashed(); }
    public function unit(): BelongsTo { return $this->belongsTo(ProductUnit::class, 'product_unit_id'); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
}

