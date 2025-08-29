<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class CollectionController extends Controller
{
    /**
     * Display a listing of collections.
     */
    public function index(Request $request): JsonResponse
    {
        // $collections = Collection::where('user_id', $request->user()->id)
        //     ->with('userMovies')
        //     ->get();
        $collections = Collection::with('userMovies')
            ->get();

        return response()->json([
            'data' => $collections,
            'message' => 'Collections retrieved successfully'
        ]);
    }

    /**
     * Store a newly created collection.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $collection = Collection::create([
            'user_id' => 'e2e5a7a1-0e6c-4d8f-b9d5-3c1f8b4a12d1', // $request->user()->id,
            ...$validator->validated()
        ]);

        return response()->json([
            'data' => $collection->load('userMovies'),
            'message' => 'Collection created successfully'
        ], 201);
    }

    /**
     * Display the specified collection.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $collection = Collection::where('collection_id', $id)
            ->where('user_id', $request->user()->id)
            ->with('userMovies')
            ->firstOrFail();

        return response()->json([
            'data' => $collection,
            'message' => 'Collection retrieved successfully'
        ]);
    }

    /**
     * Update the specified collection.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $collection = Collection::where('collection_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $collection->update($validator->validated());

        return response()->json([
            'data' => $collection->fresh('userMovies'),
            'message' => 'Collection updated successfully'
        ]);
    }

    /**
     * Remove the specified collection.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $collection = Collection::where('collection_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Detach all movies from the collection
        $collection->userMovies()->detach();
        $collection->delete();

        return response()->json([
            'message' => 'Collection deleted successfully'
        ], 204);
    }

    /**
     * Add movies to collection.
     */
    public function addMovies(Request $request, string $id): JsonResponse
    {
        $collection = Collection::where('collection_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'user_movie_ids' => 'required|array',
            'user_movie_ids.*' => 'uuid|exists:user_movies,user_movies_id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $collection->userMovies()->syncWithoutDetaching($validator->validated()['user_movie_ids']);

        return response()->json([
            'data' => $collection->fresh('userMovies'),
            'message' => 'Movies added to collection successfully'
        ]);
    }

    /**
     * Remove movies from collection.
     */
    public function removeMovies(Request $request, string $id): JsonResponse
    {
        $collection = Collection::where('collection_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'user_movie_ids' => 'required|array',
            'user_movie_ids.*' => 'uuid|exists:user_movies,user_movies_id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $collection->userMovies()->detach($validator->validated()['user_movie_ids']);

        return response()->json([
            'data' => $collection->fresh('userMovies'),
            'message' => 'Movies removed from collection successfully'
        ]);
    }
}
