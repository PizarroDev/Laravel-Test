<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('lockoutSeconds', 0));
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'name' => $user->name,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'name' => $user->name,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->from(route('login'))->post(route('login.store'), [
        'name' => $user->name,
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['credenciales' => 'El usuario o la contraseña ingresados son incorrectos.']);
    $response->assertSessionDoesntHaveErrors(['name', 'password']);
    $response->assertSessionHasInput('name', $user->name);
    $response->assertSessionMissing('_old_input.password');
    $this->assertGuest();
});

test('the login page shows a general alert after a failed attempt', function () {
    $user = User::factory()->create(['name' => 'maria']);

    $this->from(route('login'))
        ->followingRedirects()
        ->post(route('login.store'), [
            'name' => $user->name,
            'password' => 'wrong-password',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('errors.credenciales', 'El usuario o la contraseña ingresados son incorrectos.')
            ->missing('errors.name')
            ->missing('errors.password'));
});

test('login fields are required', function () {
    $this->post(route('login.store'), [])
        ->assertSessionHasErrors(['name', 'password']);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('login'));

    $this->assertGuest();
});

test('users are locked out for 10 seconds after too many failed attempts', function () {
    $user = User::factory()->create(['name' => 'maria']);

    foreach (range(1, 4) as $attempt) {
        $this->from(route('login'))->post(route('login.store'), [
            'name' => $user->name,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('credenciales');
    }

    $response = $this->from(route('login'))->post(route('login.store'), [
        'name' => $user->name,
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('lockout_seconds', 10);
    $response->assertSessionHasErrors(['lockout' => 'Demasiados intentos fallidos. Espera 10 segundos para volver a intentarlo.']);
    $response->assertSessionHasInput('name', 'maria');
    $this->assertGuest();
});

test('locked out users stay on the login page even with valid credentials', function () {
    $user = User::factory()->create(['name' => 'maria']);

    RateLimiter::hit('maria|127.0.0.1:lockout', 10);

    $this->from(route('login'))
        ->followingRedirects()
        ->post(route('login.store'), [
            'name' => $user->name,
            'password' => 'password',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('lockoutSeconds', fn (int $segundos) => $segundos > 0));

    $this->assertGuest();
});

test('users can login again once the lockout expires', function () {
    $user = User::factory()->create(['name' => 'maria']);

    RateLimiter::hit('maria|127.0.0.1:lockout', 10);

    $this->travel(11)->seconds();

    $this->post(route('login.store'), [
        'name' => $user->name,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('el nombre de usuario no distingue mayúsculas al iniciar sesión', function () {
    User::factory()->create(['name' => 'maria']);

    $this->post(route('login.store'), [
        'name' => 'MARIA',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('tras un bloqueo, el siguiente intento fallido vuelve a bloquear', function () {
    $user = User::factory()->create(['name' => 'maria']);
    $intentar = fn () => $this->from(route('login'))->post(route('login.store'), [
        'name' => $user->name,
        'password' => 'wrong-password',
    ]);

    foreach (range(1, 5) as $intento) {
        $intentar();
    }

    $this->travel(11)->seconds();

    $intentar()->assertSessionHas('lockout_seconds', 10);
});
