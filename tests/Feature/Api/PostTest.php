<?php

use App\Models\Post;

test('la api devuelve todos los posts', function () {
    $posts = Post::factory()->count(3)->create();

    $this->getJson(route('api.posts.index'))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.id', $posts[0]->id)
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'nombre', 'descripcion', 'created_at', 'updated_at'],
            ],
        ]);
});
