<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create()->assignRole('user');
    $this->actingAs($this->user);
});

test('se puede crear un post y queda asociado al usuario', function () {
    $this->post(route('posts.store'), [
        'nombre' => 'Mi post',
        'descripcion' => 'Una descripción',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('posts', [
        'user_id' => $this->user->id,
        'nombre' => 'Mi post',
        'descripcion' => 'Una descripción',
    ]);
});

test('un admin con rol de usuario crea posts y vuelve a la pestaña de posts', function () {
    $ambos = User::factory()->create()->assignRole(['admin', 'user']);

    $this->actingAs($ambos)
        ->post(route('posts.store'), [
            'nombre' => 'Desde el panel',
            'descripcion' => 'Una descripción',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard.posts'));

    $this->assertDatabaseHas('posts', ['user_id' => $ambos->id, 'nombre' => 'Desde el panel']);
});

test('no se puede crear un post sin nombre ni descripción', function () {
    $this->from(route('dashboard'))
        ->post(route('posts.store'), ['nombre' => '', 'descripcion' => ''])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors([
            'nombre' => 'Debes ingresar un nombre para el post.',
            'descripcion' => 'Debes ingresar una descripción para el post.',
        ]);

    expect(Post::count())->toBe(0);
});

test('no se puede crear un post con textos demasiado largos', function () {
    $this->post(route('posts.store'), [
        'nombre' => str_repeat('a', 51),
        'descripcion' => str_repeat('b', 101),
    ])->assertSessionHasErrors([
        'nombre' => 'El nombre no puede tener más de 50 caracteres.',
        'descripcion' => 'La descripción no puede tener más de 100 caracteres.',
    ]);

    expect(Post::count())->toBe(0);
});

test('se puede editar un post propio', function () {
    $post = Post::factory()->for($this->user)->create();

    $this->put(route('posts.update', $post), [
        'nombre' => 'Nombre nuevo',
        'descripcion' => 'Descripción nueva',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    expect($post->refresh())
        ->nombre->toBe('Nombre nuevo')
        ->descripcion->toBe('Descripción nueva');
});

test('no se puede editar un post propio dejando campos vacíos', function () {
    $post = Post::factory()->for($this->user)->create();

    $this->put(route('posts.update', $post), ['nombre' => '', 'descripcion' => ''])
        ->assertSessionHasErrors(['nombre', 'descripcion']);

    expect($post->refresh()->nombre)->not->toBe('');
});

test('se pueden eliminar varios posts propios a la vez', function () {
    [$primero, $segundo, $tercero] = Post::factory()->count(3)->for($this->user)->create();

    $this->delete(route('posts.destroy-many'), ['ids' => [$primero->id, $segundo->id]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $this->assertModelMissing($primero);
    $this->assertModelMissing($segundo);
    $this->assertModelExists($tercero);
});

test('eliminar exige seleccionar al menos un post', function () {
    $this->delete(route('posts.destroy-many'), ['ids' => []])
        ->assertSessionHasErrors(['ids' => 'Debes seleccionar al menos un post.']);
});

test('eliminar acepta hasta 100 posts por petición', function () {
    $this->delete(route('posts.destroy-many'), ['ids' => range(1, 101)])
        ->assertSessionHasErrors(['ids' => 'Puedes eliminar hasta 100 posts a la vez.']);
});

test('no se puede editar el post de otro usuario', function () {
    $ajeno = Post::factory()->create(['nombre' => 'Original']);

    $this->put(route('posts.update', $ajeno), [
        'nombre' => 'Hackeado',
        'descripcion' => 'Hackeado',
    ])->assertForbidden();

    expect($ajeno->refresh()->nombre)->toBe('Original');
});

test('no se puede eliminar el post de otro usuario', function () {
    $propio = Post::factory()->for($this->user)->create();
    $ajeno = Post::factory()->create();

    $this->delete(route('posts.destroy-many'), ['ids' => [$propio->id, $ajeno->id]])
        ->assertForbidden();

    $this->assertModelExists($propio);
    $this->assertModelExists($ajeno);
});

test('sin los permisos de posts no se puede crear, editar ni eliminar', function () {
    $sinPermisos = User::factory()->create()->assignRole('admin');
    $post = Post::factory()->for($sinPermisos)->create(['nombre' => 'Original']);

    $this->actingAs($sinPermisos);

    $this->post(route('posts.store'), ['nombre' => 'a', 'descripcion' => 'b'])->assertForbidden();
    $this->put(route('posts.update', $post), ['nombre' => 'a', 'descripcion' => 'b'])->assertForbidden();
    $this->delete(route('posts.destroy-many'), ['ids' => [$post->id]])->assertForbidden();

    expect($post->refresh()->nombre)->toBe('Original');
});

test('los permisos se comparten con el frontend', function () {
    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.crear posts', true)
            ->where('auth.can.editar posts', true)
            ->where('auth.can.eliminar posts', true)
        );
});

test('los invitados son redirigidos al login en todas las rutas de posts', function () {
    $post = Post::factory()->create();

    auth()->logout();

    $this->post(route('posts.store'), ['nombre' => 'a', 'descripcion' => 'b'])->assertRedirect(route('login'));
    $this->put(route('posts.update', $post), ['nombre' => 'a', 'descripcion' => 'b'])->assertRedirect(route('login'));
    $this->delete(route('posts.destroy-many'), ['ids' => [$post->id]])->assertRedirect(route('login'));

    $this->assertModelExists($post);
});

test('se puede crear un post con una imagen opcional', function () {
    Storage::fake('public');

    $this->post(route('posts.store'), [
        'nombre' => 'Con imagen',
        'descripcion' => 'Una descripción',
        'image' => UploadedFile::fake()->image('foto.jpg')->size(1024),
    ])->assertSessionHasNoErrors();

    $post = Post::sole();

    expect($post->image_path)->toStartWith('posts/')
        ->and($post->image_url)->toBe(asset('storage/'.$post->image_path));
    Storage::disk('public')->assertExists($post->image_path);
});

test('no se acepta una imagen de más de 1024 KB', function () {
    Storage::fake('public');

    $this->post(route('posts.store'), [
        'nombre' => 'Pesado',
        'descripcion' => 'Una descripción',
        'image' => UploadedFile::fake()->image('foto.jpg')->size(1025),
    ])->assertSessionHasErrors(['image' => 'La imagen no debe pesar más de 1024 KB (1 MB).']);

    expect(Post::count())->toBe(0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('no se acepta un archivo que no sea imagen', function () {
    Storage::fake('public');

    $this->post(route('posts.store'), [
        'nombre' => 'Documento',
        'descripcion' => 'Una descripción',
        'image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors(['image' => 'El archivo debe ser una imagen válida.']);

    expect(Post::count())->toBe(0);
});

test('al reemplazar la imagen de un post se elimina la anterior', function () {
    Storage::fake('public');
    $anterior = UploadedFile::fake()->image('vieja.png')->store('posts', 'public');
    $post = Post::factory()->for($this->user)->create(['image_path' => $anterior]);

    $this->post(route('posts.update', $post), [
        '_method' => 'put',
        'nombre' => $post->nombre,
        'descripcion' => $post->descripcion,
        'image' => UploadedFile::fake()->image('nueva.webp'),
    ])->assertSessionHasNoErrors();

    $post->refresh();

    Storage::disk('public')->assertMissing($anterior);
    Storage::disk('public')->assertExists($post->image_path);
});

test('se puede quitar la imagen de un post al editarlo', function () {
    Storage::fake('public');
    $ruta = UploadedFile::fake()->image('foto.png')->store('posts', 'public');
    $post = Post::factory()->for($this->user)->create(['image_path' => $ruta]);

    $this->put(route('posts.update', $post), [
        'nombre' => $post->nombre,
        'descripcion' => $post->descripcion,
        'remove_image' => true,
    ])->assertSessionHasNoErrors();

    expect($post->refresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($ruta);
});

test('editar sin enviar imagen conserva la actual', function () {
    Storage::fake('public');
    $ruta = UploadedFile::fake()->image('foto.png')->store('posts', 'public');
    $post = Post::factory()->for($this->user)->create(['image_path' => $ruta]);

    $this->put(route('posts.update', $post), [
        'nombre' => 'Otro nombre',
        'descripcion' => $post->descripcion,
    ])->assertSessionHasNoErrors();

    expect($post->refresh()->image_path)->toBe($ruta);
    Storage::disk('public')->assertExists($ruta);
});

test('al eliminar posts se eliminan sus imágenes', function () {
    Storage::fake('public');
    $ruta = UploadedFile::fake()->image('foto.png')->store('posts', 'public');
    $post = Post::factory()->for($this->user)->create(['image_path' => $ruta]);

    $this->delete(route('posts.destroy-many'), ['ids' => [$post->id]])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($ruta);
});

test('al eliminar un usuario se eliminan las imágenes de sus posts', function () {
    Storage::fake('public');
    $ruta = UploadedFile::fake()->image('foto.png')->store('posts', 'public');
    Post::factory()->for($this->user)->create(['image_path' => $ruta]);

    $this->user->delete();

    Storage::disk('public')->assertMissing($ruta);
    expect(Post::count())->toBe(0);
});

test('el panel entrega la url de la imagen de los posts', function () {
    $post = Post::factory()->for($this->user)->create(['image_path' => 'posts/foto.png']);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('posts.0.id', $post->id)
        ->where('posts.0.image_url', asset('storage/posts/foto.png')));
});
