<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'roles.required' => 'Debes asignar al menos un rol.',
            'roles.array' => 'Los roles enviados no son válidos.',
            'roles.min' => 'Debes asignar al menos un rol.',
            'roles.*.distinct' => 'Hay roles repetidos.',
            'roles.*.exists' => 'Uno de los roles seleccionados no existe.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || in_array('admin', $this->input('roles'), true)) {
                    return;
                }

                $target = $this->route('user');

                if (! $target instanceof User) {
                    return;
                }

                if ($target->is($this->user())) {
                    $validator->errors()->add('roles', 'No puedes quitarte a ti mismo el rol de administrador.');

                    return;
                }

                if ($target->hasRole('admin') && User::role('admin')->count() <= 1) {
                    $validator->errors()->add('roles', 'Debe existir al menos un administrador.');
                }
            },
        ];
    }
}
