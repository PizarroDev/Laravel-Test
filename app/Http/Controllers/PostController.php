<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyPostsRequest;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('posts/Index', [
            'posts' => Post::latest('id')->get(['id', 'nombre', 'descripcion', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('posts/Create');
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        Post::create($request->validated());

        return to_route('posts.create');
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $post->update($request->validated());

        return to_route('posts.index');
    }

    public function destroyMany(DestroyPostsRequest $request): RedirectResponse
    {
        Post::whereIn('id', $request->validated('ids'))->delete();

        return to_route('posts.index');
    }
}
