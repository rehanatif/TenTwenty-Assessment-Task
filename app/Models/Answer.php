<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $fillable = [
        'submission_id',
        'question_id',
        'payload',
        'is_correct',
        'earned_points',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_correct' => 'boolean',
        'earned_points' => 'integer',
    ];

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}