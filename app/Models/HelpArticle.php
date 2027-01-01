<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HelpArticle extends Model
{
    protected $fillable = ['category', 'title', 'body', 'sort', 'is_published'];
    protected $casts = ['is_published' => 'boolean'];

    public static function ready(): bool
    {
        static $ok = null;

        return $ok ??= \Illuminate\Support\Facades\Schema::hasTable('help_articles');
    }
}
