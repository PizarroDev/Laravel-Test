<?php

namespace App\Concerns;

trait PostValidationRules
{
    protected function postRules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50'],
            'descripcion' => ['required', 'string', 'max:100'],
        ];
    }

    protected function postMessages(): array
    {
        return [
            'nombre.required' => 'Debes ingresar un nombre para el post.',
            'nombre.max' => 'El nombre no puede tener más de :max caracteres.',
            'descripcion.required' => 'Debes ingresar una descripción para el post.',
            'descripcion.max' => 'La descripción no puede tener más de :max caracteres.',
        ];
    }

    protected function postAttributes(): array
    {
        return [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
        ];
    }
}
