<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $brazilianFaker = fake('pt_BR');

        return [
            'uuid' => $this->faker->uuid(),
            'name' => $this->faker->name(),
            'cpf' => $brazilianFaker->unique()->cpf(false),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $brazilianFaker->numerify('119########'),
            'driver_license_number' => $this->faker->numerify('###########'),
            'driver_license_expires_at' => $this->faker->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
        ];
    }
}
