<?php

namespace App\Http\Controllers;

use App\Models\UserMovie;
use Illuminate\Http\Request;
use App\Services\IMDBService;
use App\Services\FilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;


class UserMovieController extends Controller
{
    protected FilterService $filterService;

    public function __construct(FilterService $filterService)
    {
        $this->filterService = $filterService;
    }
    /**
     * Display a listing of user movies.
     */
    public function index(Request $request, IMDBService $imdbservice): JsonResponse
    {
        try {
            // Validate the request
            $this->filterService->validateRequest($request);

            // Check if only title filter is present
            if ($this->filterService->hasOnlyTitleFilter($request)) {
                $title = $request->query('title');
                $searchResults = $imdbservice->searchMovies($title);
            } 
            // Check if multiple filters are present
            elseif ($this->filterService->hasMultipleFilters($request)) {
                $queryString = $this->filterService->buildQueryString($request);
                $searchResults = $imdbservice->searchWithFilters($queryString);
            }
            // No valid filters provided
            else {
                  $searchResults = $imdbservice->searchWithFilters("");
                // return response()->json([
                //     'error' => 'No valid search parameters provided',
                //     'message' => 'Please provide at least one search filter (title, year, genre, etc.)'
                // ], 400);
            }

            return response()->json([
                'data' => $searchResults,
                'message' => 'Search results retrieved successfully'
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Invalid parameters',
                'details' => $e->errors()
            ], 422);
        }
    }
    

    /**
     * Store a newly created user movie.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'imdb_id' => 'required|string|max:255',
            'rotten_tomatoes_id' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:watched,completed,on_hold,dropped,plan_to_watch',
            'rating' => 'nullable|integer|min:1|max:10',
            'review' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $userMovie = UserMovie::create([
            'user_id' => 'e2e5a7a1-0e6c-4d8f-b9d5-3c1f8b4a12d1', // $request->user()->id,
            ...$validator->validated()
        ]);

        return response()->json([
            'data' => $userMovie->load('collections'),
            'message' => 'User movie created successfully'
        ], 201);
    }

    /**
     * Display the specified user movie.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $userMovie = UserMovie::where('user_movies_id', $id)
            ->where('user_id', $request->user()->id)
            ->with('collections')
            ->firstOrFail();

        return response()->json([
            'data' => $userMovie,
            'message' => 'User movie retrieved successfully'
        ]);
    }

    /**
     * Update the specified user movie.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $userMovie = UserMovie::where('user_movies_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'imdb_id' => 'sometimes|required|string|max:255',
            'rotten_tomatoes_id' => 'nullable|string|max:255',
            'status' => 'sometimes|string|in:watched,completed,on_hold,dropped,plan_to_watch',
            'rating' => 'nullable|integer|min:1|max:10',
            'review' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $userMovie->update($validator->validated());

        return response()->json([
            'data' => $userMovie->fresh('collections'),
            'message' => 'User movie updated successfully'
        ]);
    }

    /**
     * Remove the specified user movie.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $userMovie = UserMovie::where('user_movies_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Detach from all collections first
        $userMovie->collections()->detach();
        $userMovie->delete();

        return response()->json([
            'message' => 'User movie deleted successfully'
        ], 204);
    }

    /**
     * Add user movie to collections.
     */
    public function addToCollections(Request $request, string $id): JsonResponse
    {
        $userMovie = UserMovie::where('user_movies_id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'collection_ids' => 'required|array',
            'collection_ids.*' => 'uuid|exists:collections,collection_id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 422);
        }

        $userMovie->collections()->syncWithoutDetaching($validator->validated()['collection_ids']);

        return response()->json([
            'data' => $userMovie->fresh('collections'),
            'message' => 'User movie added to collections successfully'
        ]);
    }
}
