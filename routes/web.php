<?php

use App\Http\Controllers\PostController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [UserController::class, "showCorrectHomePage"]);
Route::post('/register', [UserController::class, "register"]);
Route::post('/login', [UserController::class, "login"]);
Route::post('/logout', [UserController::class, "logout"]);


Route::get("/create-post", [PostController::class, "showCreateForm"]);
Route::post("/create-post", [PostController::class, "storeNewPost"]);
Route::get("/post/{post}", [PostController::class, "viewSinglePost"]);

