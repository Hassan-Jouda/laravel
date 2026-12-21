<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'body'];

    protected function casts(): array
    {
        return ['body' => 'encrypted', 'read_at' => 'datetime'];
    }

    public function scopeBetween($query, int $first, int $second)
    {
        return $query->where(fn ($q) => $q
            ->where(['sender_id' => $first, 'recipient_id' => $second])
            ->orWhere(['sender_id' => $second, 'recipient_id' => $first]));
    }
}
