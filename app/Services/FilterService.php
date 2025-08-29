<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FilterService
{
    protected array $allowedFilters = [
        'title', 
        'startYear', 
        'genre', 
        'type', 
        'director', 
        'actor'
    ];

    protected array $nonSearchParams = [
        'page',
        'sortBy',
        'sortOrder'
    ];

    /**
     * Validate the search request parameters
     */
    public function validateRequest(Request $request): array
    {   
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'startYear' => 'sometimes|integer|digits:4',
            'genre' => 'sometimes|string|max:100',
            'type' => 'sometimes|string|in:MOVIE,TV_SERIES,TV_MINI_SERIES,TV_SPECIAL,TV_MOVIE,SHORT,VIDEO,VIDEO_GAME',
            'director' => 'sometimes|string|max:255',
            'actor' => 'sometimes|string|max:255',
            'sortBy' => 'sometimes|string|in:SORT_BY_POPULARITY,SORT_BY_RELEASE_DATE,SORT_BY_USER_RATING,SORT_BY_USER_RATING_COUNT,SORT_BY_YEAR',
            'sortOrder' => 'sometimes|string|in:ASC,DESC',
            'page' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /**
     * Check if the request contains only the title filter
     */
    public function hasOnlyTitleFilter(Request $request): bool
    {
        $requestParams = array_keys($request->all());
        $searchParams = array_diff($requestParams, $this->nonSearchParams);
        
        $hasTitle = $request->has('title') && !empty($request->query('title'));
        $hasOtherFilters = $this->hasOtherSearchFilters($request);
        
        return $hasTitle && !$hasOtherFilters && count($searchParams) === 1;
    }

    /**
     * Check if the request contains multiple search filters
     */
    public function hasMultipleFilters(Request $request): bool
    {
        $requestParams = array_keys($request->all());
        $searchParams = array_diff($requestParams, $this->nonSearchParams);
        
        return count($searchParams) > 0;
    }

    /**
     * Check if the request has other search filters besides title
     */
    public function hasOtherSearchFilters(Request $request): bool
    {
        foreach ($this->allowedFilters as $filter) {
            if ($filter !== 'title' && $request->has($filter) && !empty($request->query($filter))) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Build query string from multiple filters
     */
    public function buildQueryString(Request $request): string
    {
        $queryParams = [];
        
        foreach ($this->allowedFilters as $filter) {
            if ($request->has($filter) && !empty($value = $request->query($filter))) {
                $queryParams[] = $filter . '=' . urlencode($value);
            }
        }

        foreach ($this->nonSearchParams as $filter) {
            if ($request->has($filter) && !empty($value = $request->query($filter))) {
                $queryParams[] = $filter . '=' . urlencode($value);
            }
        }
        
        return implode('&', $queryParams);
    }

    /**
     * Extract only search parameters from the request
     */
    public function getSearchParameters(Request $request): array
    {
        return array_filter($request->only($this->allowedFilters), function($value) {
            return !empty($value);
        });
    }
}