<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Input selalu lewat data tervalidasi di controller.
class UserPreference extends Model
{
    protected $guarded = [];

    /** Mifflin-St Jeor x faktor aktivitas. */
    public function calorieNeed(): ?int
    {
        if (! $this->sex || ! $this->age || ! $this->weight || ! $this->height || ! $this->activity_level) {
            return null;
        }
        $bmr = 10 * $this->weight + 6.25 * $this->height - 5 * $this->age + ($this->sex === 'pria' ? 5 : -161);

        return (int) round($bmr * $this->activity_level);
    }
}
