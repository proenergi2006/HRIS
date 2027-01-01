<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrTicketRule extends Model
{
    protected $fillable = ['category', 'assigned_to_user_id'];

    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to_user_id'); }
}
