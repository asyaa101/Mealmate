<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class PantryItem extends Model
{
    protected $guarded = [];

    protected $casts = ['purchased_at' => 'date', 'expires_at' => 'date'];

    public function ingredient() { return $this->belongsTo(Ingredient::class)->withTrashed(); }
    public function unit() { return $this->belongsTo(Unit::class); }

    public function grams(): ?float { return $this->ingredient->grams((float) $this->quantity, $this->unit); }
    public function isExpired(): bool { return $this->expires_at && $this->expires_at->lt(today()); }
    public function isExpiring(): bool { return $this->expires_at && ! $this->isExpired() && $this->expires_at->lte(today()->addDays(3)); }
    public function isLow(): bool { return $this->min_quantity !== null && $this->quantity <= $this->min_quantity; }
}
