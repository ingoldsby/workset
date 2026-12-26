<?php

namespace App\Http\Requests;

use App\Models\TrainingSession;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuickWorkoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->input('userId') === $this->user()->id
            && $this->user()->can('create', TrainingSession::class);
    }

    public function rules(): array
    {
        $timestamp = [
            'bail', 'required', 'string', 'date',
            'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d{1,6})?(Z|[+-]\d{2}:\d{2})$/',
        ];

        return [
            'clientId' => ['required', 'uuid'],
            'startedAt' => $timestamp,
            'completedAt' => [...$timestamp, 'after_or_equal:startedAt'],
            'exercises' => ['required', 'array', 'list', 'max:100'],
            'exercises.*' => ['array:id,name,sets'],
            'exercises.*.id' => ['nullable', 'ulid'],
            'exercises.*.name' => ['required', 'string', 'max:255'],
            'exercises.*.sets' => ['required', 'array', 'list', 'max:100'],
            'exercises.*.sets.*' => ['array:reps,weight'],
            'exercises.*.sets.*.reps' => ['required', 'integer:strict', 'between:1,9999'],
            'exercises.*.sets.*.weight' => ['nullable', 'decimal:0,2', 'numeric', 'between:0,9999.99'],
        ];
    }
}
