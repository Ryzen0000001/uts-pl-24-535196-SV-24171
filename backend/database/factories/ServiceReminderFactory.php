<?php

namespace Database\Factories;

use App\Models\ServiceLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceReminderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'service_log_id' => ServiceLog::factory(),
            'due_date' => fake()->dateTimeBetween('+90 days', '+1 year')->format('Y-m-d'),
            'status' => 'aktif',
            'note' => null,
            'selesai_at' => null,
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn () => [
            'status' => 'selesai',
            'selesai_at' => now(),
        ]);
    }
}
