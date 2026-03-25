<?php

namespace Database\Factories;

use App\Models\Deal;
use App\Models\Contact;
use App\Models\Company;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Database\Eloquent\Factories\Factory;

class DealFactory extends Factory
{
    protected $model = Deal::class;

    public function definition(): array
    {
        $pipeline = Pipeline::where('is_active', true)->inRandomOrder()->first();
        $stage = $pipeline?->stages()->inRandomOrder()->first();

        return [
            'owner_id' => \App\Models\User::factory(),
            'contact_id' => Contact::factory(),
            'company_id' => Company::factory(),
            'pipeline_id' => $pipeline?->id ?? Pipeline::factory(),
            'pipeline_stage_id' => $stage?->id ?? null,
            'title' => $this->faker->sentence(4),
            'amount' => $this->faker->randomFloat(2, 1000, 1000000),
            'currency' => 'RUB',
            'probability' => $stage ? $stage->probability : $this->faker->numberBetween(0, 100),
            'status' => $this->faker->randomElement(['open', 'won', 'lost', 'on_hold', 'cancelled']),
            'expected_close_date' => $this->faker->dateTimeBetween('+1 month', '+6 months'),
            'actual_close_date' => $this->faker->optional()->dateTimeBetween('+1 month', '+1 year'),
            'source' => $this->faker->optional()->randomElement([
                'website',
                'referral',
                'email',
                'phone',
                'social',
                'event',
                'advertisement',
                'other',
            ]),
            'description' => $this->faker->optional()->paragraph(),
            'custom_fields' => [
                'competitors' => $this->faker->optional()->words(2, true),
                'decision_timeline' => $this->faker->optional()->randomElement(['1 month', '3 months', '6 months', '1 year']),
            ],
        ];
    }

    public function won(): Factory
    {
        return $this->state(function (array $attributes) {
            $pipeline = Pipeline::where('is_active', true)->first();
            $wonStage = $pipeline?->stages()->where('is_won_stage', true)->first();

            return [
                'status' => 'won',
                'probability' => 100,
                'pipeline_stage_id' => $wonStage?->id,
                'actual_close_date' => now(),
            ];
        });
    }

    public function lost(): Factory
    {
        return $this->state(function (array $attributes) {
            $pipeline = Pipeline::where('is_active', true)->first();
            $lostStage = $pipeline?->stages()->where('is_lost_stage', true)->first();

            return [
                'status' => 'lost',
                'probability' => 0,
                'pipeline_stage_id' => $lostStage?->id,
            ];
        });
    }
}
