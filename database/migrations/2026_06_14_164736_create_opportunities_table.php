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
        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->enum('category', ['Business', 'STEM', 'Social Impact', 'Finance', 'Programming', 'Science']);
            $table->enum('format', ['online', 'offline', 'hybrid']);
            $table->unsignedTinyInteger('grade_min');
            $table->unsignedTinyInteger('grade_max');
            $table->date('deadline');
            $table->text('requirements');
            $table->string('apply_link');
            $table->json('tags')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
