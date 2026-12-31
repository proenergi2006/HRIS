<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pintasan halaman favorit per pengguna (maks. MAX per orang). */
class UserShortcut extends Model
{
    public const MAX = 8;

    protected $fillable = ['user_id', 'title', 'url'];
}
