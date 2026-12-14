<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $esAdmin = Gate::allows('admin');
        $buscar = trim((string) $request->query('buscar', ''));

        return Inertia::render('Dashboard', [
            'posts' => $esAdmin ? [] : $request->user()->posts()->latest('id')->get(['id', 'nombre', 'descripcion', 'image_path', 'created_at']),
            'esAdmin' => $esAdmin,
            'buscar' => $buscar,
            'roles' => $esAdmin ? Role::where('guard_name', 'web')->orderBy('name')->pluck('name') : [],
            'permisos' => [],
            'usuarios' => $esAdmin
                ? User::with(['roles:id,name', 'permissions:id,name'])
                    ->when($buscar !== '', fn ($query) => $query->where(fn ($query) => $query
                        ->where('name', 'like', "%{$buscar}%")
                        ->orWhere('email', 'like', "%{$buscar}%")))
                    ->orderBy('id')
                    ->paginate(10, ['id', 'name', 'email', 'created_at'])
                    ->withQueryString()
                    ->through(fn (User $u) => [
                        'id' => $u->id,
                        'name' => $u->name,
                        'email' => $u->email,
                        'roles' => $u->roles->pluck('name'),
                        'permisos' => $u->permissions->pluck('name'),
                        'created_at' => $u->created_at,
                        'es_actual' => $u->is($request->user()),
                        'puede_eliminar' => Gate::allows('delete-user', $u),
                    ])
                : null,
        ]);
    }
}
