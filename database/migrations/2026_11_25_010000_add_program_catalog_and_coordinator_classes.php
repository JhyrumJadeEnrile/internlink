<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 255)->unique();
            $table->unsignedSmallInteger('sort_order')->unique();
            $table->timestamps();
        });

        $programs = [
            ['code' => 'BSCE', 'name' => 'BS in Civil Engineering (BSCE)'],
            ['code' => 'BSEE', 'name' => 'BS in Electrical Engineering (BSEE)'],
            ['code' => 'BSECE', 'name' => 'BS in Electronics Engineering (BSEcE)'],
            ['code' => 'BSME', 'name' => 'BS in Mechanical Engineering (BSME)'],
            ['code' => 'BSES', 'name' => 'BS in Environmental Science (BSES)'],
            ['code' => 'BSIT', 'name' => 'BS in Information Technology (BSIT)'],
            ['code' => 'BTVTED-ELT', 'name' => 'BTVTEd with specializations in Electrical Technology'],
            ['code' => 'BTVTED-ET', 'name' => 'BTVTEd with specializations in Electronics Technology'],
            ['code' => 'BTVTED-ICT-CHS', 'name' => 'BTVTEd with specializations in ICT – Computer Hardware Servicing'],
            ['code' => 'BTVTED-ICT-CP', 'name' => 'BTVTEd with specializations in ICT – Computer Programming'],
            ['code' => 'BET-AUTOMOTIVE', 'name' => 'BET major in Automotive Technology'],
            ['code' => 'BET-CHEMICAL', 'name' => 'BET major in Chemical Technology'],
            ['code' => 'BET-CIVIL', 'name' => 'BET major in Civil Technology'],
            ['code' => 'BET-DIES-MOULDS', 'name' => 'BET major in Dies & Moulds Technology'],
            ['code' => 'BET-ELECTRICAL', 'name' => 'BET major in Electrical Technology'],
            ['code' => 'BET-ELECTROMECHANICAL', 'name' => 'BET major in Electromechanical Technology'],
            ['code' => 'BET-ELECTRONICS', 'name' => 'BET major in Electronics Technology'],
            ['code' => 'BET-HVACR', 'name' => 'BET major in Heating/Ventilation/Airconditioning & Refrigeration Technology'],
            ['code' => 'BET-INSTRUMENTATION-CONTROLS', 'name' => 'BET major in Instrumentation & Controls Technology'],
            ['code' => 'BET-MECHANICAL', 'name' => 'BET major in Mechanical Technology'],
            ['code' => 'BET-MECHATRONICS', 'name' => 'BET major in Mechatronics Technology'],
            ['code' => 'BET-NDT', 'name' => 'BET major in Non-Destructive Testing Technology'],
        ];

        $timestamp = now();
        foreach ($programs as $index => $program) {
            DB::table('programs')->insert([
                ...$program,
                'sort_order' => $index + 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        Schema::create('coordinator_program', function (Blueprint $table) {
            $table->foreignId('coordinator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->primary(['coordinator_id', 'program_id']);
        });

        Schema::create('coordinator_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coordinator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['coordinator_id', 'program_id', 'name']);
        });

        Schema::create('class_user', function (Blueprint $table) {
            $table->foreignId('class_id')->constrained('coordinator_classes')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->primary(['class_id', 'user_id']);
        });

        Schema::table('placements', function (Blueprint $table) {
            $table->string('company_department', 100)->nullable()->after('company_name');
        });

        DB::table('placements')
            ->whereNull('company_department')
            ->orderBy('id')
            ->chunkById(100, function ($placements): void {
                foreach ($placements as $placement) {
                    $department = DB::table('users')
                        ->where('id', $placement->supervisor_id)
                        ->value('department');

                    DB::table('placements')
                        ->where('id', $placement->id)
                        ->update(['company_department' => $department]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_user');
        Schema::dropIfExists('coordinator_classes');
        Schema::dropIfExists('coordinator_program');

        Schema::table('placements', function (Blueprint $table) {
            $table->dropColumn('company_department');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
        });

        Schema::dropIfExists('programs');
    }
};
