<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoordinatorClassSchedule extends Model
{
    protected $fillable = ['title', 'weekday', 'start_time', 'end_time', 'location'];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    public function coordinatorClass(): BelongsTo
    {
        return $this->belongsTo(CoordinatorClass::class);
    }
}
