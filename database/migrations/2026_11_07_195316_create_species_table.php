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
        Schema::create('species', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('common_name', 150);
            $table->string('scientific_name', 150);
            $table->string('slug', 150)->unique();
            $table->enum('difficulty_level', ['easy', 'medium', 'hard']);
            $table->enum('activity_type', ['diurnal', 'nocturnal', 'crepuscular']);
            $table->unsignedTinyInteger('adult_size_cm');
            $table->unsignedTinyInteger('lifespan_years');
            $table->string('image_path', 255)->nullable();
            $table->text('description');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('species');
    }
};
