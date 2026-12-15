<?php

use App\Models\Post;
use App\Models\User;

test('la api pide iniciar sesión', function () {
    $this->getJson(route('api.posts.index'))->assertUnauthorized();
});

test('la api devuelve solo los posts del usuario', function () {
    $user = User::factory()->create();
    $posts = Post::factory()->count(2)->for($user)->create();
    Post::factory()->create();

    $this->actingAs($user)
        ->getJson(route('api.posts.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $posts[0]->id)
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'nombre', 'descripcion', 'created_at', 'updated_at'],
            ],
        ]);
});
