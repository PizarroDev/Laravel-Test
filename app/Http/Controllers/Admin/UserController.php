<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class UserController extends Controller
{
    public function show(User $user): JsonResponse
    {
        $user->loadCount('posts')->load(['roles:id,name', 'posts' => fn ($query) => $query->latest('id')->select(['id', 'user_id', 'nombre', 'descripcion', 'image_path', 'created_at'])]);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'roles' => $user->roles->pluck('name'),
            'permisos' => $user->getAllPermissions()->pluck('name')->sort()->values(),
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'posts_count' => $user->posts_count,
            'posts' => $user->posts->map(fn ($post) => [
                'id' => $post->id,
                'nombre' => $post->nombre,
                'descripcion' => $post->descripcion,
                'image_url' => $post->image_url,
                'created_at' => $post->created_at,
            ]),
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $user->syncRoles($request->validated('roles'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Roles de {$user->name} actualizados."]);

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password']]);

        DB::transaction(fn () => $user->delete());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Usuario {$user->name} eliminado."]);

        return to_route('dashboard');
    }
}
