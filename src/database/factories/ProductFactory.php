<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Manufacturer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_name' => $this->faker->unique()->words(3, true),
            'category_id' => $this->faker->numberBetween(1, 5),
            'manufacturer_id' => Manufacturer::factory(),
        ];
    }

}
