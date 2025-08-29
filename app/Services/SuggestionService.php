<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SuggestionService
{
    protected IMDBService $imdbService;

    public function __construct(IMDBService $imdbService)
    {
        $this->imdbService = $imdbService;
    }

    /**
     * Generate search suggestions based on query
     */
    public function generateSuggestions(string $query, int $limit = 8): array
    {
        if (empty(trim($query))) {
            return [];
        }

        $lowerQuery = strtolower(trim($query));
        $suggestions = collect();

        // Get search results from IMDB service
        $searchResults = $this->imdbService->searchMovies($query);

        // Process movie title suggestions
        $suggestions = $suggestions->merge(
            $this->getMovieSuggestions($searchResults, $lowerQuery)
        );

        // If we need more suggestions, get additional data
        if ($suggestions->count() < $limit) {
            $detailedResults = $this->imdbService->searchWithFilters("title=" . urlencode($query));
            $suggestions = $suggestions->merge(
                $this->getDetailedSuggestions($detailedResults, $lowerQuery)
            );
        }

        return $suggestions->unique('id')->take($limit)->values()->all();
    }

    /**
     * Get movie title suggestions
     */
    protected function getMovieSuggestions(array $movies, string $query): Collection
    {
        return collect($movies['titles'])->filter(function ($movie) use ($query) {
            return isset($movie['primaryTitle']) && 
                   str_contains(strtolower($movie['primaryTitle']), $query);
        })->map(function ($movie) {
            return [
                'id' => 'movie-' . ($movie['id'] ?? Str::slug($movie['primaryTitle'])),
                'type' => $movie['type'] ?? 'movie',
                'text' => $movie['primaryTitle'] ?? 'Unknown Title',
                'subtitle' => $this->getMovieSubtitle($movie),
                'image' => $movie['primaryImage']['url'] ?? null,
                'year' => $movie['startYear'] ?? $movie['startYear'] ?? null,
            ];
        });
    }

    /**
     * Get detailed suggestions including directors and actors
     */
    protected function getDetailedSuggestions(array $movies, string $query): Collection
    {
        $suggestions = collect();

        foreach ($movies as $movie) {
            // Movie title suggestion
            if (isset($movie['title']) && str_contains(strtolower($movie['title']), $query)) {
                $suggestions->push([
                    'id' => 'movie-' . ($movie['id'] ?? Str::slug($movie['title'])),
                    'type' => 'movie',
                    'text' => $movie['title'],
                    'subtitle' => $this->getMovieSubtitle($movie),
                    'image' => $movie['image'] ?? $movie['poster'] ?? null,
                    'year' => $movie['year'] ?? $movie['release_date'] ?? null,
                ]);
            }

            // Director suggestions
            if (isset($movie['director']) && str_contains(strtolower($movie['director']), $query)) {
                $suggestions->push([
                    'id' => 'director-' . Str::slug($movie['director']),
                    'type' => 'director',
                    'text' => $movie['director'],
                    'subtitle' => 'Director',
                    'image' => null,
                ]);
            }

            // Actor suggestions (assuming cast is an array)
            if (isset($movie['cast']) && is_array($movie['cast'])) {
                foreach ($movie['cast'] as $actor) {
                    if (str_contains(strtolower($actor), $query)) {
                        $suggestions->push([
                            'id' => 'actor-' . Str::slug($actor),
                            'type' => 'actor',
                            'text' => $actor,
                            'subtitle' => 'Actor',
                            'image' => null,
                        ]);
                    }
                }
            }
        }

        return $suggestions;
    }

    /**
     * Generate movie subtitle with year and director
     */
    protected function getMovieSubtitle(array $movie): string
    {
        $parts = [];

        if (isset($movie['year'])) {
            $parts[] = $movie['year'];
        } elseif (isset($movie['release_date'])) {
            $parts[] = substr($movie['release_date'], 0, 4);
        }

        if (isset($movie['director'])) {
            $parts[] = $movie['director'];
        }

        return implode(' • ', $parts);
    }

    /**
     * Get suggestion counts for directors and actors
     */
    protected function getSuggestionCounts(array $movies): array
    {
        $directors = [];
        $actors = [];

        foreach ($movies as $movie) {
            if (isset($movie['director'])) {
                $directors[$movie['director']] = ($directors[$movie['director']] ?? 0) + 1;
            }

            if (isset($movie['cast']) && is_array($movie['cast'])) {
                foreach ($movie['cast'] as $actor) {
                    $actors[$actor] = ($actors[$actor] ?? 0) + 1;
                }
            }
        }

        return compact('directors', 'actors');
    }
}