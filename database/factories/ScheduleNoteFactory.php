<?php

namespace Database\Factories;

use App\Models\ScheduleNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleNote>
 */
class ScheduleNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => User::factory()->state(['role' => 'student']),
            'scheduled_for' => fake()->dateTimeBetween('-1 week', '+1 week')->format('Y-m-d'),
            'note' => fake()->sentence(),
        ];
    }
}
