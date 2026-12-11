<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class)->withTrashed(); }
    public function lineTotal(int $days): int { return $this->unit_price * $this->quantity * $days; }
}

