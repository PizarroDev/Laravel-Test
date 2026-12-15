<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    expect(auth()->user()->hasRole('user'))->toBeTrue();
});

test('el nombre de usuario se guarda en minúsculas y no se repite con otras mayúsculas', function () {
    User::factory()->create(['name' => 'admin']);

    $this->post(route('register.store'), [
        'name' => 'Admin',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('name');

    $this->post(route('register.store'), [
        'name' => 'Nuevo.Usuario',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(auth()->user()->name)->toBe('nuevo.usuario');
});
