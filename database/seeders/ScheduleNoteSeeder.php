<?php

namespace Database\Seeders;

use App\Models\ScheduleNote;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScheduleNoteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $student = User::query()->where('role', 'student')->orderBy('id')->first();

        if (! $student) {
            return;
        }

        ScheduleNote::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'scheduled_for' => now()->toDateString(),
            ],
            ['note' => 'Plan your tasks and priorities for today.']
        );
    }
}
