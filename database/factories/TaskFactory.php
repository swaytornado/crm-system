<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use App\Models\Deal;
use App\Models\Contact;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement([
            'call',
            'email',
            'meeting',
            'task',
            'follow_up',
            'reminder',
            'other',
        ]);

        return [
            'creator_id' => User::factory(),
            'assignee_id' => User::factory(),
            'deal_id' => Deal::factory(),
            'contact_id' => Contact::factory(),
            'company_id' => Company::factory(),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->optional()->paragraph(),
            'type' => $type,
            'priority' => $this->faker->randomElement(['low', 'normal', 'high', 'urgent']),
            'status' => $this->faker->randomElement(['pending', 'in_progress', 'completed', 'deferred']),
            'due_date' => $this->faker->dateTimeBetween('+1 day', '+30 days'),
            'started_at' => $this->faker->optional()->dateTimeBetween('-1 week', 'now'),
            'completed_at' => $this->faker->optional()->dateTimeBetween('-1 week', 'now'),
            'estimated_duration_minutes' => $this->faker->optional()->numberBetween(15, 480),
            'actual_duration_minutes' => $this->faker->optional()->numberBetween(15, 480),
            'is_recurring' => $this->faker->boolean(10), // 10% chance
            'recurrence_rule' => $this->faker->optional()->randomElement([
                ['frequency' => 'daily'],
                ['frequency' => 'weekly', 'interval' => 1],
                ['frequency' => 'monthly', 'interval' => 1],
            ]),
            'custom_fields' => [
                'category' => $this->faker->optional()->word(),
                'tags' => $this->faker->optional()->words(2, true),
            ],
        ];
    }
}
