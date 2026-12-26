<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSessionSetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'training_session_id' => ['required', 'ulid', 'exists:training_sessions,id'],
            'exercise_id' => [
                'nullable', 'required_without:member_exercise_id', 'prohibits:member_exercise_id',
                'ulid', 'exists:exercises,id',
            ],
            'member_exercise_id' => [
                'nullable', 'required_without:exercise_id', 'ulid',
                Rule::exists('member_exercises', 'id')->where('user_id', $this->user()->id),
            ],
            'set_number' => ['required', 'integer', 'between:1,65535'],
            'weight_performed' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'reps_performed' => ['nullable', 'integer', 'between:0,65535'],
            'rpe_performed' => ['nullable', 'integer', 'between:1,10'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
