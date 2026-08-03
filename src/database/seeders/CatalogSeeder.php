<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Manufacturer;
use App\Models\Price;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Демо-каталог: производители, их товары и по одной цене в день
 * за последние 14 дней, чтобы 7-дневное окно было реальным подмножеством.
 */
class CatalogSeeder extends Seeder
{
    private const MANUFACTURERS = 5;

    private const PRODUCTS_PER_MANUFACTURER = 4;

    private const PRICE_DAYS = 14;

    /**
     * Категории раздаются по кругу, чтобы заполнилась каждая.
     */
    private const CATEGORIES = 4;

    public function run(): void
    {
        $today = Carbon::today();

        Manufacturer::factory()
            ->count(self::MANUFACTURERS)
            ->create()
            ->each(function (Manufacturer $manufacturer) use ($today): void {
                $products = Product::factory()
                    ->count(self::PRODUCTS_PER_MANUFACTURER)
                    ->sequence(fn (Sequence $sequence): array => [
                        'category_id' => ($sequence->index % self::CATEGORIES) + 1,
                    ])
                    ->create(['manufacturer_id' => $manufacturer->manufacturer_id]);

                foreach ($products as $product) {
                    for ($day = 0; $day < self::PRICE_DAYS; $day++) {
                        Price::factory()->create([
                            'product_id' => $product->product_id,
                            'price_date' => $today->copy()->subDays($day),
                        ]);
                    }
                }
            });
    }
}
