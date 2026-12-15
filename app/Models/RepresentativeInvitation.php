<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepresentativeInvitation extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['email', 'token_hash'];

    protected function casts(): array
    {
        return ['email' => 'encrypted', 'expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }
}
