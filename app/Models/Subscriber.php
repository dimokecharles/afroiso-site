<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone who asked to receive AfroISO news by email. */
class Subscriber extends Model
{
    protected $fillable = ['email', 'token', 'unsubscribed_at'];

    protected $casts = ['unsubscribed_at' => 'datetime'];

    public function isActive(): bool
    {
        return $this->unsubscribed_at === null;
    }
}
