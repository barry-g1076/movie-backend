<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserMovie extends Model
{
    use HasFactory, HasUuids;
    protected $primaryKey = 'user_movies_id';

    protected $fillable = [
        'user_id',
        'imdb_id',
        'rotten_tomatoes_id',
        'status',
        'rating',
        'review'
    ];

    protected $attributes = [
        'status' => 'watching',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    /**
     * Get the user that owns the user movie.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the collections that belong to the user movie.
     */
    public function collections()
    {
         return $this->belongsToMany(
            Collection::class,
            'collection_movies',
            'user_movie_id',
            'collection_id',
            'user_movies_id',
            'collection_id'
        )->using(CollectionMovie::class)->withTimestamps();
    }
}
