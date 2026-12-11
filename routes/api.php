<?php

use App\Http\Controllers\Api\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/post', [PostController::class, 'index'])->name('api.posts.index');
