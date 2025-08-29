<?php

namespace App\Http\Controllers;

use App\Models\UserMovie;
use App\Models\Collection;
use Illuminate\Http\Request;
use App\Models\CollectionMovie;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class CollectionMovieController extends Controller
{
      /**
     * Add a movie to a collection.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'collection_id' => 'required|uuid|exists:collections,collection_id',
            'user_movie_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        //check if movie is already saved by user
        $userMovie = UserMovie::where('user_movies_id', $data['user_movie_id'])
            ->where('user_id','e2e5a7a1-0e6c-4d8f-b9d5-3c1f8b4a12d1') // $request->user()->id
            ->first();

        if (!$userMovie) {
           $userMovie = UserMovie::create([
                'user_id' => 'e2e5a7a1-0e6c-4d8f-b9d5-3c1f8b4a12d1', // $request->user()->id,
                'imdb_id' => $data['user_movie_id'],
                'status' => 'watched'
            ]);
            $data['user_movie_id'] = $userMovie->user_movies_id;
        }

        // Check if relationship already exists
        $existing = CollectionMovie::where('collection_id', $data['collection_id'])
            ->where('user_movie_id', $data['user_movie_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Movie already exists in this collection'
            ], 409);
        }

        $collectionMovie = CollectionMovie::create($data);

        return response()->json([
            'data' => $collectionMovie->load(['collection', 'userMovie']),
            'message' => 'Movie added to collection successfully'
        ], 201);
    }

    /**
     * Remove a movie from a collection.
     */
    public function destroy(Request $request, string $collectionId, string $movieId): JsonResponse
    {
        // Verify ownership
        $collection = Collection::where('collection_id', $collectionId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $userMovie = UserMovie::where('user_movies_id', $movieId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $collectionMovie = CollectionMovie::where('collection_id', $collectionId)
            ->where('user_movie_id', $movieId)
            ->firstOrFail();

        $collectionMovie->delete();

        return response()->json([
            'message' => 'Movie removed from collection successfully'
        ], 204);
    }

    /**
     * Get all movies in a collection.
     */
    public function showCollectionMovies(Request $request, string $collectionId): JsonResponse
    {
        $collection = Collection::where('collection_id', $collectionId)
            ->where('user_id', $request->user()->id)
            ->with('userMovies')
            ->firstOrFail();

        return response()->json([
            'data' => $collection->userMovies,
            'message' => 'Collection movies retrieved successfully'
        ]);
    }

    /**
     * Get all collections containing a movie.
     */
    public function showMovieCollections(Request $request, string $movieId): JsonResponse
    {
        $userMovie = UserMovie::where('user_movies_id', $movieId)
            ->where('user_id', $request->user()->id)
            ->with('collections')
            ->firstOrFail();

        return response()->json([
            'data' => $userMovie->collections,
            'message' => 'Movie collections retrieved successfully'
        ]);
    }
}
