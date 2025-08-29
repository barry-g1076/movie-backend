<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\SuggestionService;
use Illuminate\Support\Facades\Validator;

class SuggestionController extends Controller
{
    protected SuggestionService $suggestionService;

    public function __construct(SuggestionService $suggestionService)
    {
        $this->suggestionService = $suggestionService;
    }

    /**
     * Get search suggestions
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:1|max:255',
            'limit' => 'sometimes|integer|min:1|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Invalid parameters',
                'details' => $validator->errors()
            ], 422);
        }

        $query = $request->input('q');
        $limit = $request->input('limit', 8);

        try {
            $suggestions = $this->suggestionService->generateSuggestions($query, $limit);

            return response()->json([
                'suggestions' => $suggestions,
                'query' => $query,
                'total' => count($suggestions),
                'message' => 'Suggestions retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to generate suggestions',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
