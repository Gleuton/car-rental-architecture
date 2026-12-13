<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Car;
use App\Models\Client;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        $startDate = $this->faker->dateTimeBetween('-30 days', '+30 days');
        $endDate = (clone $startDate)->modify('+1 day');
        $car = Car::factory()->create();
        $client = Client::factory()->create();
        $dayPriceCents = $this->faker->numberBetween(1000, 10000);

        return [
            'uuid' => $this->faker->uuid(),
            'car_uuid' => $car->uuid,
            'client_uuid' => $client->uuid,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'day_price_cents' => $dayPriceCents,
            'status' => 'reserved',
        ];
    }

    public function active(int $initialKm = 1000): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'active',
            'initial_km' => $initialKm,
            'picked_up_at' => $attributes['start_date'],
        ]);
    }

    public function returned(int $initialKm = 1000, int $finalKm = 1500): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'returned',
            'initial_km' => $initialKm,
            'picked_up_at' => $attributes['start_date'],
            'final_km' => $finalKm,
            'returned_at' => $attributes['end_date'],
        ]);
    }

    public function canceled(): static
    {
        return $this->state(['status' => 'canceled']);
    }
}
