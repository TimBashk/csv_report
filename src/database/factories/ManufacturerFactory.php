<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manufacturer>
 */
class ManufacturerFactory extends Factory
{
    protected $model = Manufacturer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manufacturer_name' => $this->faker->unique()->company(),
        ];
    }
}
