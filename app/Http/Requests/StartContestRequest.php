<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartContestRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }
    public function rules()
    {
        return [];
    }
}