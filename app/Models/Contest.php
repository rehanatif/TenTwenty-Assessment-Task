<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contest extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'access_level',
        'prize',
        'start_at',
        'end_at',
        'status',
        'created_by',
    ];

    protected $casts = [
        'prize' => 'array',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function prizes()
    {
        return $this->hasMany(Prize::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}