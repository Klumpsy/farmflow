<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cultivation_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->year('year');
            $table->enum('status', ['draft', 'active', 'completed', 'archived'])->default('draft');
            $table->date('plan_start_date')->nullable();
            $table->date('plan_end_date')->nullable();
            $table->decimal('total_planned_area', 10, 2)->nullable(); // Total hectares planned
            $table->json('notes')->nullable(); // For storing additional notes per season/month
            $table->foreignId('team_id')->constrained()->onDelete('cascade'); // Owner
            $table->timestamps();

            // Ensure one active plan per year per user
            $table->unique(['team_id', 'year', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('cultivation_plans');
    }
};
