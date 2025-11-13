<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'contest_id',
        'type',
        'text',
        'points',
        'meta',
    ];

    protected $casts = [
        'points' => 'integer',
        'meta' => 'array',
    ];

    public function contest()
    {
        return $this->belongsTo(Contest::class);
    }

    public function options()
    {
        return $this->hasMany(Option::class);
    }
}