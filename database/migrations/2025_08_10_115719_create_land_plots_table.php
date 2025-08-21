<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('land_plots', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('size_hectares', 10, 4)->nullable(); // More precision for accurate calculations
            $table->string('soil_type')->nullable();
            $table->string('location')->nullable(); // Address or coordinates
            $table->decimal('latitude', 10, 8)->nullable(); // Center point latitude
            $table->decimal('longitude', 11, 8)->nullable(); // Center point longitude
            $table->json('polygon_coordinates')->nullable(); // Store the actual polygon points
            $table->string('image_path')->nullable();
            $table->json('additional_info')->nullable(); // For extra metadata
            $table->boolean('is_active')->default(true);
            $table->foreignId('team_id')->constrained()->onDelete('cascade'); // Farm team
            $table->timestamps();

            // Index for geospatial queries
            $table->index(['latitude', 'longitude']);
            $table->index(['team_id', 'is_active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('land_plots');
    }
};
