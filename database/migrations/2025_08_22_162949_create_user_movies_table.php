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
        Schema::create('user_movies', function (Blueprint $table) {
            $table->uuid('user_movies_id')->primary();
            $table->uuid('user_id');
            $table->string('imdb_id');
            $table->string('rotten_tomatoes_id')->nullable();
            $table->string('status')->default('watched'); // watching, completed, on_hold, dropped, plan_to_watch
            $table->integer('rating')->nullable(); // 1-10 rating
            $table->text('review')->nullable(); // User's review
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_movies');
    }
};
