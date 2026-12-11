<?php

use App\Models\Post;
use Inertia\Testing\AssertableInertia as Assert;

test('la lista de posts se muestra', function () {
    Post::factory()->count(2)->create();

    $this->get(route('posts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('posts/Index')
            ->has('posts', 2)
        );
});

test('el formulario de crear post se muestra', function () {
    $this->get(route('posts.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('posts/Create'));
});

test('se puede crear un post', function () {
    $this->post(route('posts.store'), [
        'nombre' => 'Mi post',
        'descripcion' => 'Una descripción',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('posts.create'));

    $this->assertDatabaseHas('posts', [
        'nombre' => 'Mi post',
        'descripcion' => 'Una descripción',
    ]);
});

test('no se puede crear un post sin nombre ni descripción', function () {
    $this->from(route('posts.create'))
        ->post(route('posts.store'), ['nombre' => '', 'descripcion' => ''])
        ->assertRedirect(route('posts.create'))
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

test('se puede editar un post', function () {
    $post = Post::factory()->create();

    $this->put(route('posts.update', $post), [
        'nombre' => 'Nombre nuevo',
        'descripcion' => 'Descripción nueva',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('posts.index'));

    expect($post->refresh())
        ->nombre->toBe('Nombre nuevo')
        ->descripcion->toBe('Descripción nueva');
});

test('no se puede editar un post dejando campos vacíos', function () {
    $post = Post::factory()->create();

    $this->put(route('posts.update', $post), ['nombre' => '', 'descripcion' => ''])
        ->assertSessionHasErrors(['nombre', 'descripcion']);

    expect($post->refresh()->nombre)->not->toBe('');
});

test('se pueden eliminar varios posts a la vez', function () {
    [$primero, $segundo, $tercero] = Post::factory()->count(3)->create();

    $this->delete(route('posts.destroy-many'), ['ids' => [$primero->id, $segundo->id]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('posts.index'));

    $this->assertModelMissing($primero);
    $this->assertModelMissing($segundo);
    $this->assertModelExists($tercero);
});

test('eliminar exige seleccionar al menos un post', function () {
    $this->delete(route('posts.destroy-many'), ['ids' => []])
        ->assertSessionHasErrors(['ids' => 'Debes seleccionar al menos un post.']);
});
