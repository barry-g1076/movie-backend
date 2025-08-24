<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CollectionMovie extends Model
{
   use HasFactory, HasUuids;

    protected $primaryKey = 'collection_movie_id';

    protected $fillable = [
        'collection_id',
        'user_movie_id'
    ];

    /**
     * Get the collection that owns the collection movie.
     */
    public function collection()
    {
        return $this->belongsTo(Collection::class, 'collection_id', 'collection_id');
    }

    /**
     * Get the user movie that owns the collection movie.
     */
    public function userMovie()
    {
        return $this->belongsTo(UserMovie::class, 'user_movie_id', 'user_movies_id');
    }
}
