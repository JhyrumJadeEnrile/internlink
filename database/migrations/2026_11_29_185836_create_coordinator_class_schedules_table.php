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
        Schema::create('coordinator_class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coordinator_class_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->string('title', 100);
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location', 150)->nullable();
            $table->timestamps();
            $table->index(['coordinator_class_id', 'weekday', 'start_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coordinator_class_schedules');
    }
};
