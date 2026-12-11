<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['min_km' => 'float', 'max_km' => 'float', 'is_active' => 'boolean'];
    }

    public function label(): string
    {
        $min = rtrim(rtrim(number_format($this->min_km, 2, '.', ''), '0'), '.');
        $max = rtrim(rtrim(number_format($this->max_km, 2, '.', ''), '0'), '.');
        return ($this->min_km > 0 ? ">{$min}" : '0')."–{$max} km";
    }
}
