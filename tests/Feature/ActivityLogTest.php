<?php

use App\Models\Post;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

test('crear, editar y borrar posts queda registrado con quién lo hizo', function () {
    $user = User::factory()->create()->assignRole('user');
    $post = Post::factory()->for($user)->create();

    $this->actingAs($user)
        ->delete(route('posts.destroy-many'), ['ids' => [$post->id]]);

    $eventos = Activity::where('subject_type', $post->getMorphClass())
        ->where('subject_id', $post->id)
        ->pluck('event')
        ->all();

    expect($eventos)->toBe(['created', 'deleted'])
        ->and(Activity::where('event', 'deleted')->first()->causer_id)->toBe($user->id);
});

test('el registro de usuarios nunca guarda la contraseña', function () {
    $user = User::factory()->create();
    $user->update(['password' => 'otra-clave-segura']);

    $cambios = Activity::where('subject_id', $user->id)
        ->where('subject_type', $user->getMorphClass())
        ->get()
        ->toJson();

    expect($cambios)->not->toContain('password')
        ->and(Activity::where('subject_id', $user->id)->where('event', 'updated')->exists())->toBeFalse();
});

test('al eliminar un usuario el borrado de cada post queda registrado', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create()->assignRole('user');
    $posts = Post::factory()->count(2)->for($user)->create();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $user), ['password' => 'password']);

    $borrados = Activity::where('subject_type', (new Post)->getMorphClass())
        ->where('event', 'deleted')
        ->get();

    expect($borrados->pluck('subject_id')->sort()->values()->all())->toBe($posts->pluck('id')->sort()->values()->all())
        ->and($borrados->pluck('causer_id')->unique()->all())->toBe([$admin->id]);
});
