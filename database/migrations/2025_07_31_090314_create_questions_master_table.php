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
        Schema::create('questions_master', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->text('question_text');
            $table->string('question_type'); // text, boolean etc.
            $table->json('options')->nullable(); // ["Yes", "No"]
            $table->float('weight_default')->default(1.0);
            $table->boolean('is_required')->default(true);
            $table->integer('sequence')->default(0);
            $table->timestamps();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions_master');
    }
};
