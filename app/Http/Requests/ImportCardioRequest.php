<?php

namespace App\Http\Requests;

use App\Enums\CardioType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportCardioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'activity' => ['required', 'file', 'max:2048', 'extensions:tcx'],
            'cardioType' => ['nullable', Rule::enum(CardioType::class)],
            'sessionId' => ['nullable', 'ulid'],
        ];
    }
}
