<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_schedules', function (Blueprint $table) {
            $table->foreignId('school_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        DB::table('teacher_schedules')
            ->orderBy('id')
            ->chunkById(100, function ($schedules): void {
                foreach ($schedules as $schedule) {
                    $schoolId = DB::table('teachers')
                        ->where('id', $schedule->teacher_id)
                        ->value('school_id');

                    if ($schoolId !== null) {
                        DB::table('teacher_schedules')
                            ->where('id', $schedule->id)
                            ->update(['school_id' => $schoolId]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('teacher_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_id');
        });
    }
};
