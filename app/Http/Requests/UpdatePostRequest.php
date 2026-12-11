<?php

namespace App\Http\Requests;

use App\Concerns\PostValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    use PostValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->postRules();
    }

    public function messages(): array
    {
        return $this->postMessages();
    }

    public function attributes(): array
    {
        return $this->postAttributes();
    }
}
