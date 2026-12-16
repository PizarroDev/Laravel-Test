<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\PostController as ApiPostController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardPostController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::inertia('/', 'Welcome')->name('home');

Route::inertia('/hola', 'Hola')->name('hola');

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('api/post', [ApiPostController::class, 'index'])->name('api.posts.index');
    Route::delete('posts', [PostController::class, 'destroyMany'])->name('posts.destroy-many');
    Route::resource('posts', PostController::class)->only(['store', 'update']);
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('dashboard/posts', DashboardPostController::class)->name('dashboard.posts');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show')->can('admin');
    Route::patch('users/{user}/roles', [AdminUserController::class, 'updateRole'])->name('users.roles.update')->can('admin');
    Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy')->can('delete-user', 'user')->middleware('throttle:6,1');
});

require __DIR__.'/settings.php';
