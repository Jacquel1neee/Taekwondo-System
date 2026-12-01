<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'country', 'contact_name', 'phone', 'email', 'status'])]
class Club extends Model
{
    public const STATUSES = ['active' => 'Active', 'inactive' => 'Inactive'];

    public function coaches(): HasMany
    {
        return $this->hasMany(Coach::class);
    }

    public function athletes(): HasMany
    {
        return $this->hasMany(Athlete::class);
    }
}
