<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrTicketMacro extends Model
{
    protected $fillable = ['title', 'body', 'category', 'sort_order'];
}
