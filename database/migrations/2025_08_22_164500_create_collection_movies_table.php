<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('collection_movies', function (Blueprint $table) {
            $table->uuid('collection_movie_id')->primary();
            $table->uuid('collection_id'); // Foreign key to collections table
            $table->uuid('user_movie_id'); // Foreign key to user_movies table
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_movies');
    }
};
