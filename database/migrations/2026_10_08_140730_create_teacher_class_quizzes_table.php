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
        Schema::create('teacher_class_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('teacher_class_topics')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('deadline')->nullable();
            $table->unsignedInteger('total_score')->default(100);
            $table->enum('assign_to', ['all', 'selected'])->default('all')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_class_quizzes');
    }
};
