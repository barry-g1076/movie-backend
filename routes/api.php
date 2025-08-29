<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserMovieController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\CollectionMovieController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

//search suggestions
Route::get('/search/suggestions', [SuggestionController::class, 'index']);

// User Movies Routes
Route::apiResource('user-movies', UserMovieController::class);
Route::post('user-movies/{id}/add-to-collections', [UserMovieController::class, 'addToCollections']);

// Collections Routes
Route::apiResource('collections', CollectionController::class);
Route::post('collections/{id}/add-movies', [CollectionController::class, 'addMovies']);
Route::post('collections/{id}/remove-movies', [CollectionController::class, 'removeMovies']);

// Collection-Movie Pivot Routes
Route::post('collection-movies', [CollectionMovieController::class, 'store']);
Route::delete('collection-movies/{collectionId}/{movieId}', [CollectionMovieController::class, 'destroy']);
Route::get('collections/{collectionId}/movies', [CollectionMovieController::class, 'showCollectionMovies']);
Route::get('user-movies/{movieId}/collections', [CollectionMovieController::class, 'showMovieCollections']);