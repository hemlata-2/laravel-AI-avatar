<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaceEncoding extends Model
{
    protected $fillable = ['user_id', 'name', 'encoding'];

    protected $casts = [
        'encoding' => 'array',
    ];
}
