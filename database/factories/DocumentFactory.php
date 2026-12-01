<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Giấy tờ '.fake()->word(),
            'type' => 'khac',
            'issuer' => 'Sở Y tế',
            'issued_on' => now()->subYear()->toDateString(),
            'expires_on' => now()->addDays(fake()->numberBetween(5, 400))->toDateString(),
            'remind_days' => [90, 30, 7],
            'topic' => 'clinic-admin/legal-and-compliance',
        ];
    }
}
