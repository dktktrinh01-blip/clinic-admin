<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Task> */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'topic' => 'clinic-admin/clinical-operations',
            'due_at' => now()->addDays(fake()->numberBetween(-2, 10))->setTime(17, 0),
            'kind' => 'dot_xuat',
            'urgency' => 'thuong',
            'status' => 'moi',
        ];
    }
}
