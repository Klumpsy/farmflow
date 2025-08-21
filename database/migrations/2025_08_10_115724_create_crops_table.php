<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable(); // grains, vegetables, fruits, etc.
            $table->string('variety')->nullable(); // specific variety of the crop
            $table->integer('growing_days')->nullable(); // Days from planting to harvest
            $table->string('planting_season')->nullable(); // spring, summer, fall, winter
            $table->date('optimal_planting_start')->nullable();
            $table->date('optimal_planting_end')->nullable();
            $table->date('optimal_harvest_start')->nullable();
            $table->date('optimal_harvest_end')->nullable();
            $table->text('soil_requirements')->nullable();
            $table->text('water_requirements')->nullable();
            $table->text('fertilizer_requirements')->nullable();
            $table->decimal('expected_yield_per_hectare', 8, 2)->nullable();
            $table->string('yield_unit')->nullable(); // tons, kg, bushels, etc.
            $table->string('image_path')->nullable();
            $table->json('additional_info')->nullable(); // For extra metadata
            $table->boolean('is_active')->default(true);
            $table->foreignId('team_id')->constrained()->onDelete('cascade'); // Owner
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('crops');
    }
};
