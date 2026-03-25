<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'company_id' => Company::factory(),
            'first_name' => $this->faker->firstName(),
            'middle_name' => $this->faker->optional()->middleName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->optional()->safeEmail(),
            'phone' => $this->faker->optional()->phoneNumber(),
            'mobile' => $this->faker->optional()->phoneNumber(),
            'birth_date' => $this->faker->optional()->dateTimeBetween('-60 years', '-20 years'),
            'gender' => $this->faker->optional()->randomElement(['male', 'female', 'other']),
            'position' => $this->faker->optional()->jobTitle(),
            'address' => $this->faker->optional()->streetAddress(),
            'city' => $this->faker->optional()->city(),
            'region' => $this->faker->optional()->state(),
            'postal_code' => $this->faker->optional()->postcode(),
            'country_code' => 'RU',
            'social_links' => [
                'linkedin' => $this->faker->optional()->url(),
                'telegram' => $this->faker->optional()->userName(),
            ],
            'description' => $this->faker->optional()->paragraph(),
            'custom_fields' => [
                'preferred_contact_method' => $this->faker->optional()->randomElement(['email', 'phone', 'both']),
                'interests' => $this->faker->optional()->words(3, true),
            ],
        ];
    }
}
