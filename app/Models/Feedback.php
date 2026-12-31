<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'feedbacks';
    protected $fillable = ['user_id', 'type', 'url', 'message', 'status', 'user_agent'];

    public static array $types = ['bug' => 'Ada yang error', 'saran' => 'Saran', 'lainnya' => 'Lainnya'];
    public static array $statuses = ['baru' => 'Baru', 'ditangani' => 'Ditangani', 'selesai' => 'Selesai'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
