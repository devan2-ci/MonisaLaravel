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
        Schema::create('teacher_class_quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempts_id')->constrained('teacher_class_quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('teacher_class_quiz_questions')->cascadeOnDelete();
            $table->json('selected_option_ids')->nullable();
            $table->text('answer')->nullable();
            $table->decimal('max_score', 5, 2)->default(0);
            // Poin yang diperoleh siswa. Uraian default = 0
            $table->decimal('score', 5, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_class_quiz_answers');
    }
};
