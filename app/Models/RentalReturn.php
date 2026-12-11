<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalReturn extends Model
{
    protected $table = 'rental_returns';
    protected $guarded = [];
    protected function casts(): array { return ['returned_at' => 'datetime']; }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function processor(): BelongsTo { return $this->belongsTo(User::class, 'processed_by'); }
}

