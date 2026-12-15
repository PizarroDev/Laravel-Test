<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DestroyPostsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct', 'exists:posts,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Debes seleccionar al menos un post.',
            'ids.max' => 'Puedes eliminar hasta 100 posts a la vez.',
            'ids.*.exists' => 'Uno de los posts seleccionados ya no existe.',
        ];
    }
}
