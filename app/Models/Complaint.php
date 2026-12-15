<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
        ];
    }

    public function camp()
    {
        return $this->belongsTo(Camp::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }
}
