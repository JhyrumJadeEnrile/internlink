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
        Schema::table('schedule_notes', function (Blueprint $table) {
            $table->string('scheduled_time', 8)->default('all-day');
            $table->dropUnique('schedule_notes_student_id_scheduled_for_unique');
            $table->unique(
                ['student_id', 'scheduled_for', 'scheduled_time'],
                'schedule_notes_student_date_time_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedule_notes', function (Blueprint $table) {
            $table->dropUnique('schedule_notes_student_date_time_unique');
            $table->dropColumn('scheduled_time');
            $table->unique(['student_id', 'scheduled_for']);
        });
    }
};
