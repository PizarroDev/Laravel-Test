<?php

namespace App\Concerns;

trait PostValidationRules
{
    protected function postRules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50'],
            'descripcion' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:1024'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    protected function postMessages(): array
    {
        return [
            'nombre.required' => 'Debes ingresar un nombre para el post.',
            'nombre.max' => 'El nombre no puede tener más de :max caracteres.',
            'descripcion.required' => 'Debes ingresar una descripción para el post.',
            'descripcion.max' => 'La descripción no puede tener más de :max caracteres.',
            'image.image' => 'El archivo debe ser una imagen válida.',
            'image.mimes' => 'La imagen debe ser de tipo JPG, PNG, WEBP o GIF.',
            'image.max' => 'La imagen no debe pesar más de 1024 KB (1 MB).',
            'image.uploaded' => 'No se pudo subir la imagen. Verifica que no pese más de 1024 KB (1 MB).',
        ];
    }

    protected function postAttributes(): array
    {
        return [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'image' => 'imagen',
        ];
    }
}
