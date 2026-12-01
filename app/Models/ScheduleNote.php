<?php

namespace App\Models;

use Database\Factories\ScheduleNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleNote extends Model
{
    /** @use HasFactory<ScheduleNoteFactory> */
    use HasFactory;

    protected $fillable = ['student_id', 'scheduled_for', 'scheduled_time', 'note'];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
