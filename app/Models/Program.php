<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = ['code', 'name', 'sort_order'];

    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function coordinators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'coordinator_program', 'program_id', 'coordinator_id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(CoordinatorClass::class);
    }
}
