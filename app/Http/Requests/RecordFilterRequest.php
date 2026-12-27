<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($this->filled('from') ? '|after_or_equal:from' : ''),
            'q' => 'nullable|string|max:150',
            'status' => 'nullable|string',
            'id' => 'nullable|integer',
            'dept' => 'nullable|string',
            'person' => 'nullable|integer',
            'urgency' => 'nullable|in:danger,warning,success',
            'selected' => 'sometimes|array',
            'selected.*' => 'integer|min:1',
            'p' => 'nullable|integer|min:1',
        ];
    }
}
