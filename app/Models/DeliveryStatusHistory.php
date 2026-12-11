<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryStatusHistory extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array { return ['created_at' => 'datetime']; }

    public function delivery(): BelongsTo { return $this->belongsTo(Delivery::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
