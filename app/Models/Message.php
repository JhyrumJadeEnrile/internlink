<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Message extends Model
{
    protected $fillable = [
        'sender_id',
        'recipient_id',
        'body',
        'read_at',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function reactions(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'message_reactions')
            ->withPivot('emoji')
            ->withTimestamps();
    }
}
