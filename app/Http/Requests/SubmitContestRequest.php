<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitContestRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'submission_id' => 'required|integer|exists:submissions,id',
            'answers' => 'required|array|min:1',
            'answers.*.question_id' => 'required|integer|exists:questions,id',
            'answers.*.selected_option_ids' => 'array',
            'answers.*.selected_option_ids.*' => 'integer|exists:options,id'
        ];
    }
}