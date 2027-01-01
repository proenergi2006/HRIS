<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrTicketReply extends Model
{
    protected $fillable = ['hr_ticket_id', 'user_id', 'body', 'is_internal'];

    protected $casts = ['is_internal' => 'boolean'];

    public function ticket(): BelongsTo { return $this->belongsTo(HrTicket::class, 'hr_ticket_id'); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
}
