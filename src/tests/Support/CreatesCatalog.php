<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Manufacturer;
use App\Models\Price;
use App\Models\Product;

/**
 * Фикстуры каталога, общие для тестов репозитория и команды.
 */
trait CreatesCatalog
{
    protected function makeManufacturer(?string $name = null): Manufacturer
    {
        return Manufacturer::factory()->create(
            $name === null ? [] : ['manufacturer_name' => $name]
        );
    }

    protected function makeProductFor(Manufacturer $manufacturer, string $productName, int $categoryId): Product
    {
        return Product::factory()->create([
            'product_name' => $productName,
            'category_id' => $categoryId,
            'manufacturer_id' => $manufacturer->manufacturer_id,
        ]);
    }

    protected function addPrice(Product $product, string $price, string $date): Price
    {
        return Price::factory()->create([
            'product_id' => $product->product_id,
            'price' => $price,
            'price_date' => $date,
        ]);
    }
}
