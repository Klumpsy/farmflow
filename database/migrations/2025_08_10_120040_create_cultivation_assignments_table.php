<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cultivation_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cultivation_plan_id')->constrained()->onDelete('cascade');
            $table->foreignId('land_plot_id')->constrained()->onDelete('cascade');
            $table->foreignId('crop_id')->constrained()->onDelete('cascade');
            $table->decimal('planned_area', 8, 2)->nullable(); // Portion of plot used
            $table->date('planned_planting_date')->nullable();
            $table->date('planned_harvest_date')->nullable();
            $table->date('actual_planting_date')->nullable();
            $table->date('actual_harvest_date')->nullable();
            $table->decimal('actual_yield', 8, 2)->nullable();
            $table->string('yield_unit')->nullable();
            $table->enum('status', ['planned', 'planted', 'growing', 'harvested', 'failed'])->default('planned');
            $table->text('notes')->nullable();
            $table->json('additional_data')->nullable(); // For tracking costs, weather, etc.
            $table->timestamps();

            // Ensure no double assignments of same plot in same plan
            $table->unique(['cultivation_plan_id', 'land_plot_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('cultivation_assignments');
    }
};
