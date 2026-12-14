<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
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

test('the login page shows a general alert and keeps the name after a failed attempt', function () {
    $user = User::factory()->create(['name' => 'maria']);

    $this->from(route('login'))
        ->followingRedirects()
        ->post(route('login.store'), [
            'name' => $user->name,
            'password' => 'wrong-password',
        ])
        ->assertOk()
        ->assertSee('role="alert"', false)
        ->assertSee('El usuario o la contraseña ingresados son incorrectos.')
        ->assertSee('value="maria"', false)
        ->assertDontSee('aria-invalid="true"', false)
        ->assertSee('¿Olvidaste tu contraseña?');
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
        ->assertSee('data-lockout-alert', false)
        ->assertSee('data-lockout-seconds="', false)
        ->assertSee('value="maria"', false);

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
