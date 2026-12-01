<?php

namespace Database\Seeders;

use App\Models\CoordinatorClass;
use App\Models\Placement;
use App\Models\Program;
use App\Models\TimeLog;
use App\Models\User;
use App\Models\WeeklyJournal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InternLinkUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Maria Santos', 'email' => 'student@internlink.test', 'role' => 'student'],
            ['name' => 'Ivan Ray Ancero', 'email' => 'coordinator@internlink.test', 'role' => 'coordinator', 'department' => 'Computer Studies'],
            ['name' => 'Engr. R. Mendoza', 'email' => 'supervisor@internlink.test', 'role' => 'supervisor', 'department' => 'Engineering', 'company_name' => 'InternLink Demo Company'],
            ['name' => 'System Admin', 'email' => 'admin@internlink.test', 'role' => 'admin'],
        ];

        foreach ($users as $u) {
            User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'role' => $u['role'],
                    'department' => $u['department'] ?? null,
                    'section' => $u['section'] ?? null,
                    'company_name' => $u['company_name'] ?? null,
                    'password' => Hash::make('password'),
                ]
            );
        }

        $student = User::where('email', 'student@internlink.test')->firstOrFail();
        $coordinator = User::where('email', 'coordinator@internlink.test')->firstOrFail();
        $supervisor = User::where('email', 'supervisor@internlink.test')->firstOrFail();

        if (blank($supervisor->company_name) || blank($supervisor->department)) {
            $supervisor->update([
                'company_name' => $supervisor->company_name ?: 'InternLink Demo Company',
                'department' => $supervisor->department ?: 'Engineering',
            ]);
        }

        if ($student->program_id === null) {
            $student->update([
                'program_id' => Program::query()->where('code', 'BSIT')->value('id'),
            ]);
        }

        $program = $student->program()->firstOrFail();
        $coordinator->programs()->syncWithoutDetaching([$program->id]);

        if (! $student->classes()->exists()) {
            $class = CoordinatorClass::firstOrCreate([
                'coordinator_id' => $coordinator->id,
                'program_id' => $program->id,
                'name' => 'BSIT-4A',
            ]);
            $class->students()->syncWithoutDetaching([$student->id]);
        }

        $placement = Placement::firstOrCreate(
            ['student_id' => $student->id],
            [
                'coordinator_id' => $coordinator->id,
                'supervisor_id' => $supervisor->id,
                'company_name' => $supervisor->company_name,
                'company_department' => $supervisor->department,
                'required_hours' => 300,
                'status' => 'active',
            ]
        );

        $workDate = now()->subDay()->toDateString();
        $timeLogExists = TimeLog::query()
            ->where('student_id', $student->id)
            ->whereDate('work_date', $workDate)
            ->whereTime('clock_in', '08:00:00')
            ->exists();
        if (! $timeLogExists) {
            TimeLog::create([
                'placement_id' => $placement->id,
                'student_id' => $student->id,
                'work_date' => $workDate,
                'clock_in' => '08:00:00',
                'clock_out' => '16:00:00',
                'hours' => 8,
                'status' => 'pending',
            ]);
        }

        $weekStart = now()->startOfWeek()->toDateString();
        $journalExists = WeeklyJournal::query()
            ->where('student_id', $student->id)
            ->whereDate('week_start', $weekStart)
            ->exists();
        if (! $journalExists) {
            WeeklyJournal::create([
                'placement_id' => $placement->id,
                'student_id' => $student->id,
                'week_start' => $weekStart,
                'content' => 'Use the journal form to describe your training activities and reflections.',
                'status' => 'draft',
            ]);
        }
    }
}
