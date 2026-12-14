<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/error/{status}', fn (int $status) => abort($status));
});

test('every http error page shows a button back to hola', function (int $status, string $title) {
    $this->get("/_test/error/{$status}")
        ->assertStatus($status)
        ->assertSee('<html lang="es"', false)
        ->assertSee((string) $status)
        ->assertSee($title)
        ->assertSee('href="'.url('/hola').'"', false)
        ->assertSee('Volver a /hola');
})->with([
    [400, 'Error en la solicitud'],
    [401, 'No autorizado'],
    [402, 'Pago requerido'],
    [403, 'Acceso denegado'],
    [404, 'Página no encontrada'],
    [405, 'Error en la solicitud'],
    [419, 'Sesión expirada'],
    [422, 'Error en la solicitud'],
    [429, 'Demasiadas peticiones'],
    [500, 'Error interno del servidor'],
    [502, 'Error del servidor'],
    [503, 'Servicio no disponible'],
]);

test('unknown routes render the spanish 404 page with the back button', function () {
    $this->get('/esta-ruta-no-existe')
        ->assertNotFound()
        ->assertSee('La página que buscas no existe o fue movida.')
        ->assertSee('Volver a /hola');
});
