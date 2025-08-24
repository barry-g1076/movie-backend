<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Collection extends Model
{
    use HasFactory, HasUuids;
    protected $primaryKey = 'collection_id';

    protected $fillable = [
        'user_id',
        'name',
        'description'
    ];

    /**
     * Get the user that owns the collection.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user movies that belong to the collection.
     */
    public function userMovies()
    {
        return $this->belongsToMany(
            UserMovie::class,
            'collection_movies',
            'collection_id',
            'user_movie_id',
            'collection_id',
            'user_movies_id'
        )->using(CollectionMovie::class)->withTimestamps();
    }

}
