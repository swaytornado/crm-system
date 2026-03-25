<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => $this->faker->company(),
            'legal_name' => $this->faker->company(),
            'inn' => $this->faker->optional()->randomNumber(10, true),
            'kpp' => $this->faker->optional()->randomNumber(9, true),
            'ogrn' => $this->faker->optional()->randomNumber(13, true),
            'website' => $this->faker->optional()->url(),
            'email' => $this->faker->optional()->companyEmail(),
            'phone' => $this->faker->optional()->phoneNumber(),
            'fax' => $this->faker->optional()->phoneNumber(),
            'employees_count' => $this->faker->optional()->numberBetween(1, 10000),
            'industry' => $this->faker->optional()->randomElement([
                'technology',
                'healthcare',
                'finance',
                'retail',
                'manufacturing',
                'education',
                'real_estate',
                'consulting',
                'other',
            ]),
            'type' => $this->faker->optional()->randomElement([
                'llc',
                'jsc',
                'individual',
                'partnership',
                'government',
                'non_profit',
                'other',
            ]),
            'status' => $this->faker->randomElement(['lead', 'prospect', 'customer', 'partner', 'inactive']),
            'description' => $this->faker->optional()->paragraph(),
            'custom_fields' => [
                'annual_revenue' => $this->faker->optional()->randomFloat(2, 10000, 10000000),
                'employee_count_range' => $this->faker->optional()->randomElement(['1-10', '11-50', '51-200', '201-1000', '1000+']),
                'years_in_business' => $this->faker->optional()->numberBetween(1, 50),
            ],
        ];
    }
}
