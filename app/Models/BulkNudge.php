<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkNudge extends Model
{
    protected $fillable = ['sender_user_id', 'audience', 'title', 'message', 'recipient_count', 'recipient_names'];

    protected $casts = ['recipient_names' => 'array'];

    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_user_id'); }
}
