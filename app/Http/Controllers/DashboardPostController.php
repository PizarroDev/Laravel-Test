<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardPostController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless($request->user()->hasRole('user'), 403);

        return Inertia::render('dashboard/Posts', [
            'posts' => $request->user()->posts()->latest('id')->get(['id', 'nombre', 'descripcion', 'image_path', 'created_at']),
        ]);
    }
}
