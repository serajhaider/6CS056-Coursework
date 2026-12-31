<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExploreRequest extends FormRequest
{
    public function rules(): array
    {
        return ['q' => 'nullable|string|max:100', 'category' => 'nullable|integer|min:1', 'location' => 'nullable|integer|min:1', 'budget' => 'nullable|integer|min:1|max:99999999', 'sort' => 'nullable|in:recommended,low,high', 'date' => 'nullable|date_format:Y-m-d', 'page' => 'nullable|integer|min:1|max:10000'];
    }
}
