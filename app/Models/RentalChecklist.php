<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalChecklist extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['accessories' => 'array', 'accessories_complete' => 'boolean']; }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function item(): BelongsTo { return $this->belongsTo(BookingItem::class, 'booking_item_id'); }
    public function unit(): BelongsTo { return $this->belongsTo(ProductUnit::class, 'product_unit_id'); }
    public function checker(): BelongsTo { return $this->belongsTo(User::class, 'checked_by'); }
}

