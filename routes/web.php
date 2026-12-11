<?php

use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::inertia('/hola', 'Hola')->name('hola');

Route::delete('posts', [PostController::class, 'destroyMany'])->name('posts.destroy-many');
Route::resource('posts', PostController::class)->only(['index', 'create', 'store', 'update']);

Route::get('/post/{n1?}', function () {
    return view('vue');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
