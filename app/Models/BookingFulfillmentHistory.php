<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingFulfillmentHistory extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array { return ['created_at' => 'datetime']; }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
