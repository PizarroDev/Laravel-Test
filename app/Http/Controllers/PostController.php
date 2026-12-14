<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyPostsRequest;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;

class PostController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('crear posts'), only: ['store']),
            new Middleware(PermissionMiddleware::using('editar posts'), only: ['update']),
            new Middleware(PermissionMiddleware::using('eliminar posts'), only: ['destroyMany']),
        ];
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $datos = $request->safe()->only(['nombre', 'descripcion']);

        if ($request->hasFile('image')) {
            $datos['image_path'] = $request->file('image')->store('posts', 'public');
        }

        $request->user()->posts()->create($datos);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post creado.']);

        return $this->volverAlDashboard($request);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update-post', $post);

        $datos = $request->safe()->only(['nombre', 'descripcion']);

        if ($request->hasFile('image')) {
            $post->eliminarImagen();
            $datos['image_path'] = $request->file('image')->store('posts', 'public');
        } elseif ($request->boolean('remove_image')) {
            $post->eliminarImagen();
            $datos['image_path'] = null;
        }

        $post->update($datos);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post actualizado.']);

        return $this->volverAlDashboard($request);
    }

    public function destroyMany(DestroyPostsRequest $request): RedirectResponse
    {
        $posts = Post::whereIn('id', $request->validated('ids'))->get();

        foreach ($posts as $post) {
            Gate::authorize('delete-post', $post);
        }

        Post::whereKey($posts->modelKeys())->delete();

        $posts->each->eliminarImagen();

        $cantidad = $posts->count();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $cantidad === 1 ? 'Post eliminado.' : "{$cantidad} posts eliminados.",
        ]);

        return $this->volverAlDashboard($request);
    }

    private function volverAlDashboard(Request $request): RedirectResponse
    {
        return to_route($request->user()->isAdmin() ? 'dashboard.posts' : 'dashboard');
    }
}
