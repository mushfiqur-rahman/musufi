<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message from the form on the contact page. */
class ContactMessage extends Model
{
    protected $fillable = ['name', 'phone', 'body'];

    protected function casts(): array
    {
        return ['answered_at' => 'datetime'];
    }
}
