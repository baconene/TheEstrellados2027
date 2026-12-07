<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $fillable = ['invited_name', 'token'];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }
}
