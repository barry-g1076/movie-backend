<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class IMDBService
{
    protected $baseUrl;
    protected $timeout;

    public function __construct()
    {
        $this->baseUrl = config('services.imdb.base_url');
        $this->timeout = 20; // seconds
    }

    /**
     * Fetch movie details by IMDb ID.
     *
     * @param string $imdbId
     * @return array|null
     * @throws ConnectionException
     */
    public function getMovieDetails(string $imdbId): ?array
    {
        try {
            $response = Http::timeout($this->timeout)->get("{$this->baseUrl}/titles/{$imdbId}");

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (ConnectionException $e) {
            throw new \Exception("Failed to connect to IMDb API: " . $e->getMessage());
        }
    }

    /**
     * Search movies by title.
     *
     * @param string $title
     * @return array|null
     * @throws ConnectionException
     */
    public function searchMovies(string $title): ?array
    {
        try {
            $response = Http::timeout($this->timeout)->get("{$this->baseUrl}/search/titles", [
                'query' => $title,
                'limit' => 25,
            ]);
            
            if ($response->successful()) {
                return $response->json();
            }
            return null;
        } catch (ConnectionException $e) {
            throw new \Exception("Failed to connect to IMDb API: " . $e->getMessage());
        }
    }

    /**
     * Search movies with multiple filters.
     *
     * @param array $filters
     * @return array|null
     * @throws ConnectionException
     */
    public function searchWithFilters(?string $filters): ?array
    {
        try {
            if (is_null($filters) || empty($filters)) {
                $response = Http::timeout($this->timeout)->get("{$this->baseUrl}/titles");
            } else {
                $response = Http::timeout($this->timeout)->get("{$this->baseUrl}/titles?{$filters}");
            }
            if ($response->successful()) {
                return $response->json();
            }
            return null;
        } catch (ConnectionException $e) {
            throw new \Exception("Failed to connect to IMDb API: " . $e->getMessage());
        }
    }

    /**
     * Fetch movies by IMDb Actor,Directors name ID.
     *
     * @param string $nameId
     * @return object|null
     * @throws ConnectionException
     */
    public function getMoviesByNameId(string $nameId): ?array
    {
        try {
            $response = Http::timeout($this->timeout)->get("{$this->baseUrl}/titles-by-name/{$nameId}", [
                'limit' => 25,
            ]);
            if ($response->successful()) {
                return $response->json();
            }
            return null;
        } catch (ConnectionException $e) {
            throw new \Exception("Failed to connect to IMDb API: " . $e->getMessage());
        }
    }
}
