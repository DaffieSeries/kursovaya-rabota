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
        Schema::create('care_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('species_id')->constrained('species')->cascadeOnDelete();
            $table->enum('enclosure_type', ['horizontal', 'vertical', 'cube', 'aquaterrarium']);
            $table->unsignedSmallInteger('min_length_cm');
            $table->unsignedSmallInteger('min_width_cm');
            $table->unsignedSmallInteger('min_height_cm');
            $table->tinyInteger('temp_warm_min');
            $table->tinyInteger('temp_warm_max');
            $table->tinyInteger('temp_cool_min');
            $table->tinyInteger('temp_cool_max');
            $table->unsignedTinyInteger('humidity_min');
            $table->unsignedTinyInteger('humidity_max');
            $table->boolean('uvb_required')->default(false);
            $table->string('uvb_rating', 50)->nullable();
            $table->text('diet_summary');
            $table->text('substrate_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('care_guides');
    }
};
