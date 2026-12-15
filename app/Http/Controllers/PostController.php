<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyPostsRequest;
use App\Http\Requests\PostRequest;
use App\Jobs\EliminarImagenes;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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

    public function store(PostRequest $request): RedirectResponse
    {
        $datos = $request->safe()->only(['nombre', 'descripcion']);

        if ($request->hasFile('image')) {
            $datos['image_path'] = $request->file('image')->store('posts', 'public');
        }

        $request->user()->posts()->create($datos);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post creado.']);

        return $this->volverAlDashboard($request);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update-post', $post);

        $datos = $request->safe()->only(['nombre', 'descripcion']);

        if ($request->hasFile('image')) {
            $datos['image_path'] = $request->file('image')->store('posts', 'public');
        } elseif ($request->boolean('remove_image')) {
            $datos['image_path'] = null;
        }

        // Borrar el archivo anterior solo después de que el post apunta al nuevo.
        $imagenAnterior = $post->image_path;
        $post->update($datos);

        if ($imagenAnterior && $imagenAnterior !== $post->image_path) {
            Storage::disk('public')->delete($imagenAnterior);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post actualizado.']);

        return $this->volverAlDashboard($request);
    }

    public function destroyMany(DestroyPostsRequest $request): RedirectResponse
    {
        $posts = Post::whereIn('id', $request->validated('ids'))->get();

        foreach ($posts as $post) {
            Gate::authorize('delete-post', $post);
        }

        // Uno por uno para que el registro de actividad anote cada borrado.
        $posts->each->delete();

        $rutas = $posts->pluck('image_path')->filter()->values()->all();
        EliminarImagenes::dispatchIf($rutas !== [], $rutas);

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
