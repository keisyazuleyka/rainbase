<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    protected $guarded = [];

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function held(): int { return max(0, $this->received - $this->deducted - $this->refunded); }
}

