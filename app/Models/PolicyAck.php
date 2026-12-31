<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyAck extends Model
{
    public $timestamps = false;
    protected $fillable = ['policy_document_id', 'user_id', 'version', 'acked_at'];
    protected $casts = ['acked_at' => 'datetime'];
}
