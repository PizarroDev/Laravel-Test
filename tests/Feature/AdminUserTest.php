<?php

use App\Jobs\EliminarImagenes;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('el admin ve la lista de usuarios en el dashboard', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('esAdmin', true)
            ->has('usuarios.data', 2)
            ->where('usuarios.data.0.id', $admin->id)
            ->where('usuarios.data.0.es_actual', true)
            ->where('usuarios.data.0.puede_eliminar', false)
            ->where('usuarios.data.1.id', $otro->id)
            ->where('usuarios.data.1.puede_eliminar', true)
            ->where('roles', ['admin', 'user'])
        );
});

test('el admin no tiene posts en el dashboard ni puede crearlos', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('posts', 0));

    $this->actingAs($admin)
        ->post(route('posts.store'), ['nombre' => 'post', 'descripcion' => 'x'])
        ->assertForbidden();

    expect($admin->posts()->count())->toBe(0);
});

test('un usuario normal no ve el panel de usuarios', function () {
    $user = User::factory()->create()->assignRole('user');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('esAdmin', false)
            ->where('usuarios', null)
            ->where('roles', [])
        );
});

test('el admin ve los datos de una cuenta con su cantidad de posts', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');
    Post::factory()->count(3)->for($otro)->create();

    $this->actingAs($admin)
        ->getJson(route('admin.users.show', $otro))
        ->assertOk()
        ->assertJsonPath('name', $otro->name)
        ->assertJsonPath('posts_count', 3)
        ->assertJsonCount(3, 'posts');
});

test('el admin elimina un usuario junto con sus posts', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');
    $post = Post::factory()->for($otro)->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $otro), ['password' => 'password'])
        ->assertRedirect(route('dashboard'))
        ->assertInertiaFlash('toast.type', 'success');

    $this->assertModelMissing($otro);
    $this->assertModelMissing($post);
});

test('el admin necesita su contraseña para eliminar un usuario', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');

    $this->actingAs($admin)
        ->from(route('dashboard'))
        ->delete(route('admin.users.destroy', $otro), ['password' => 'incorrecta'])
        ->assertSessionHasErrors('password');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $otro))
        ->assertSessionHasErrors('password');

    $this->assertModelExists($otro);
});

test('el admin no puede eliminarse a sí mismo', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin), ['password' => 'password'])
        ->assertForbidden();

    $this->assertModelExists($admin);
});

test('un usuario normal recibe 403 en las rutas de admin', function () {
    $user = User::factory()->create()->assignRole('user');
    $otro = User::factory()->create()->assignRole('user');

    $this->actingAs($user)->get(route('admin.users.show', $otro))->assertForbidden();
    $this->actingAs($user)->delete(route('admin.users.destroy', $otro), ['password' => 'password'])->assertForbidden();

    $this->assertModelExists($otro);
});

test('el admin no puede editar ni eliminar posts de otros usuarios', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $admin->givePermissionTo(['editar posts', 'eliminar posts']);
    $post = Post::factory()->for(User::factory())->create();

    $this->actingAs($admin)
        ->put(route('posts.update', $post), ['nombre' => 'hackeado', 'descripcion' => 'x'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('posts.destroy-many'), ['ids' => [$post->id]])
        ->assertForbidden();

    $this->assertModelExists($post);
    expect($post->fresh()->nombre)->not->toBe('hackeado');
});

test('el admin busca usuarios por nombre o email y la lista se pagina', function () {
    $admin = User::factory()->create(['name' => 'jefa'])->assignRole('admin');
    User::factory()->create(['name' => 'pepe', 'email' => 'pepe@correo.cl'])->assignRole('user');
    User::factory()->count(12)->create()->each->assignRole('user');

    $this->actingAs($admin)
        ->get(route('dashboard', ['buscar' => 'pepe@']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('buscar', 'pepe@')
            ->has('usuarios.data', 1)
            ->where('usuarios.data.0.name', 'pepe')
        );

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('usuarios.data', 10)
            ->where('usuarios.total', 14)
            ->where('usuarios.last_page', 2)
        );
});

test('el admin asigna varios roles a un usuario', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');

    $this->actingAs($admin)
        ->from(route('dashboard'))
        ->patch(route('admin.users.roles.update', $otro), ['roles' => ['user', 'admin']])
        ->assertRedirect(route('dashboard'))
        ->assertInertiaFlash('toast.type', 'success');

    expect($otro->fresh()->getRoleNames()->sort()->values()->all())->toBe(['admin', 'user']);
});

test('el admin quita un rol dejando los demás', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole(['admin', 'user']);

    $this->actingAs($admin)
        ->patch(route('admin.users.roles.update', $otro), ['roles' => ['user']])
        ->assertSessionHasNoErrors();

    expect($otro->fresh()->getRoleNames()->all())->toBe(['user']);
});

test('los roles deben ser un arreglo con al menos un rol existente', function (mixed $roles, string $mensaje) {
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');

    $this->actingAs($admin)
        ->patch(route('admin.users.roles.update', $otro), $roles === null ? [] : ['roles' => $roles])
        ->assertSessionHasErrors();

    expect(session('errors')->first())->toBe($mensaje)
        ->and($otro->fresh()->getRoleNames()->all())->toBe(['user']);
})->with([
    'sin roles' => [null, 'Debes asignar al menos un rol.'],
    'arreglo vacío' => [[], 'Debes asignar al menos un rol.'],
    'no es arreglo' => ['admin', 'Los roles enviados no son válidos.'],
    'rol inexistente' => [['user', 'superadmin'], 'Uno de los roles seleccionados no existe.'],
    'rol repetido' => [['user', 'user'], 'Hay roles repetidos.'],
]);

test('el admin puede agregarse roles pero no quitarse el de administrador', function () {
    $admin = User::factory()->create()->assignRole('admin');
    User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)
        ->patch(route('admin.users.roles.update', $admin), ['roles' => ['user']])
        ->assertSessionHasErrors(['roles' => 'No puedes quitarte a ti mismo el rol de administrador.']);

    expect($admin->fresh()->getRoleNames()->all())->toBe(['admin']);

    $this->actingAs($admin)
        ->patch(route('admin.users.roles.update', $admin), ['roles' => ['admin', 'user']])
        ->assertSessionHasNoErrors();

    expect($admin->fresh()->hasAllRoles(['admin', 'user']))->toBeTrue();
});

test('siempre debe quedar al menos un administrador', function () {
    $admin = User::factory()->create()->assignRole('user');
    $unicoAdmin = User::factory()->create()->assignRole('admin');
    Gate::define('admin', fn (User $user) => true);

    $this->actingAs($admin)
        ->patch(route('admin.users.roles.update', $unicoAdmin), ['roles' => ['user']])
        ->assertSessionHasErrors(['roles' => 'Debe existir al menos un administrador.']);

    expect($unicoAdmin->fresh()->hasRole('admin'))->toBeTrue();
});

test('un usuario normal no puede cambiar roles', function () {
    $user = User::factory()->create()->assignRole('user');

    $this->actingAs($user)
        ->patch(route('admin.users.roles.update', $user), ['roles' => ['admin', 'user']])
        ->assertForbidden();

    expect($user->fresh()->hasRole('admin'))->toBeFalse();
});

test('con los dos roles el panel solo muestra la administración y los posts van en su pestaña', function () {
    $ambos = User::factory()->create()->assignRole(['admin', 'user']);
    $otro = User::factory()->create()->assignRole('user');
    Post::factory()->for($ambos)->create();

    $this->actingAs($ambos)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('esAdmin', true)
            ->has('posts', 0)
            ->has('usuarios.data', 2)
            ->where('auth.roles', ['admin', 'user'])
        );

    $this->actingAs($ambos)
        ->get(route('dashboard.posts'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/Posts')
            ->has('posts', 1)
        );

    $this->actingAs($ambos)
        ->post(route('posts.store'), ['nombre' => 'Mi post', 'descripcion' => 'Contenido del post'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard.posts'));

    expect($ambos->posts()->count())->toBe(2);

    $this->actingAs($ambos)->get(route('admin.users.show', $otro))->assertOk();
});

test('solo admin no puede entrar a la pestaña de posts', function () {
    $admin = User::factory()->create()->assignRole('admin');

    $this->actingAs($admin)->get(route('dashboard.posts'))->assertForbidden();
});

test('invitados no pueden entrar a la pestaña de posts', function () {
    $this->get(route('dashboard.posts'))->assertRedirect(route('login'));
});

test('al eliminar un usuario sus imágenes se borran en una cola, después del borrado', function () {
    Queue::fake();
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');
    Post::factory()->for($otro)->create(['image_path' => 'posts/a.jpg']);
    Post::factory()->for($otro)->create(['image_path' => null]);

    $this->actingAs($admin)->delete(route('admin.users.destroy', $otro), ['password' => 'password']);

    $this->assertModelMissing($otro);
    Queue::assertPushed(EliminarImagenes::class, fn (EliminarImagenes $job) => $job->rutas === ['posts/a.jpg']);
});

test('eliminar un usuario sin imágenes no encola nada', function () {
    Queue::fake();
    $admin = User::factory()->create()->assignRole('admin');
    $otro = User::factory()->create()->assignRole('user');

    $this->actingAs($admin)->delete(route('admin.users.destroy', $otro), ['password' => 'password']);

    Queue::assertNothingPushed();
});
