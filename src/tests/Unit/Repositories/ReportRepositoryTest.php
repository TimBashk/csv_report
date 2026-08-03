<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportRow;
use App\Enums\PriceKindEnum;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Repositories\Contracts\ReportRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCatalog;
use Tests\TestCase;

class ReportRepositoryTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private const CATEGORY_ID = 42;

    private const TODAY = '2025-03-20';

    private ReportRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->app->make(ReportRepositoryInterface::class);
    }

    public function test_it_is_resolved_from_the_container(): void
    {
        $this->assertInstanceOf(ReportRepositoryInterface::class, $this->repository);
    }

    public function test_it_returns_the_min_and_the_max_price_of_a_product(): void
    {
        $product = $this->makeProduct('Дрель', 'Бош');

        $this->addPrice($product, '150.00', '2025-03-16');
        $this->addPrice($product, '90.50', '2025-03-18');
        $this->addPrice($product, '210.99', '2025-03-19');

        $rows = $this->repository->findMinMaxPrices($this->criteria($product->manufacturer_id));

        $this->assertCount(2, $rows);

        [$min, $max] = $rows;

        $this->assertSame(PriceKindEnum::Min, $min->priceKind);
        $this->assertSame(90.50, $min->price);
        $this->assertSame('2025-03-18', $min->priceDate->toDateString());

        $this->assertSame(PriceKindEnum::Max, $max->priceKind);
        $this->assertSame(210.99, $max->price);
        $this->assertSame('2025-03-19', $max->priceDate->toDateString());

        $this->assertSame('Дрель', $min->productName);
        $this->assertSame('Бош', $min->manufacturerName);
    }

    public function test_it_ignores_prices_older_than_the_window(): void
    {
        $product = $this->makeProduct();

        $this->addPrice($product, '1.00', '2025-03-13');   // за день до окна
        $this->addPrice($product, '500.00', '2025-03-16'); // внутри окна
        $this->addPrice($product, '600.00', '2025-03-20'); // последний день окна

        $rows = $this->repository->findMinMaxPrices($this->criteria($product->manufacturer_id));

        $this->assertSame([500.0, 600.0], array_map(fn (ReportRow $row): float => $row->price, $rows));
    }

    public function test_it_includes_both_window_boundaries(): void
    {
        $product = $this->makeProduct();

        // 7-дневное окно, заканчивающееся 2025-03-20, начинается 2025-03-14.
        $this->addPrice($product, '10.00', '2025-03-13'); // вне окна (слишком старая)
        $this->addPrice($product, '20.00', '2025-03-14'); // dateFrom
        $this->addPrice($product, '30.00', '2025-03-20'); // dateTo
        $this->addPrice($product, '40.00', '2025-03-21'); // вне окна (будущее)

        $rows = $this->repository->findMinMaxPrices($this->criteria($product->manufacturer_id));

        $this->assertSame([20.0, 30.0], array_map(fn (ReportRow $row): float => $row->price, $rows));
    }

    public function test_a_product_with_a_single_price_still_produces_two_rows(): void
    {
        $product = $this->makeProduct();
        $this->addPrice($product, '77.77', '2025-03-18');

        $rows = $this->repository->findMinMaxPrices($this->criteria($product->manufacturer_id));

        $this->assertCount(2, $rows);
        $this->assertSame(77.77, $rows[0]->price);
        $this->assertSame(77.77, $rows[1]->price);
        $this->assertSame(PriceKindEnum::Min, $rows[0]->priceKind);
        $this->assertSame(PriceKindEnum::Max, $rows[1]->priceKind);
    }

    public function test_it_returns_two_rows_per_product(): void
    {
        $manufacturer = $this->makeManufacturer();

        foreach (['Товар A', 'Товар B', 'Товар C'] as $name) {
            $product = $this->makeProductFor($manufacturer, $name);
            $this->addPrice($product, '10.00', '2025-03-18');
            $this->addPrice($product, '20.00', '2025-03-19');
        }

        $rows = $this->repository->findMinMaxPrices($this->criteria($manufacturer->manufacturer_id));

        $this->assertCount(6, $rows);
        $this->assertSame(
            ['Товар A', 'Товар A', 'Товар B', 'Товар B', 'Товар C', 'Товар C'],
            array_map(fn (ReportRow $row): string => $row->productName, $rows),
        );
    }

    public function test_it_skips_products_without_prices_in_the_window(): void
    {
        $manufacturer = $this->makeManufacturer();

        $priced = $this->makeProductFor($manufacturer, 'С ценой');
        $this->addPrice($priced, '10.00', '2025-03-18');

        $stale = $this->makeProductFor($manufacturer, 'Старая цена');
        $this->addPrice($stale, '10.00', '2025-01-01');

        $this->makeProductFor($manufacturer, 'Без цен');

        $rows = $this->repository->findMinMaxPrices($this->criteria($manufacturer->manufacturer_id));

        $this->assertCount(2, $rows);
        $this->assertSame('С ценой', $rows[0]->productName);
    }

    public function test_it_filters_by_category(): void
    {
        $manufacturer = $this->makeManufacturer();

        $wanted = $this->makeProductFor($manufacturer, 'Нужный', self::CATEGORY_ID);
        $this->addPrice($wanted, '10.00', '2025-03-18');

        $other = $this->makeProductFor($manufacturer, 'Другая категория', self::CATEGORY_ID + 1);
        $this->addPrice($other, '99.00', '2025-03-18');

        $rows = $this->repository->findMinMaxPrices($this->criteria($manufacturer->manufacturer_id));

        $this->assertCount(2, $rows);
        $this->assertSame('Нужный', $rows[0]->productName);
    }

    public function test_it_filters_by_manufacturer(): void
    {
        $wanted = $this->makeProduct('Наш товар', 'Наш завод');
        $this->addPrice($wanted, '10.00', '2025-03-18');

        $foreign = $this->makeProduct('Чужой товар', 'Чужой завод');
        $this->addPrice($foreign, '99.00', '2025-03-18');

        $rows = $this->repository->findMinMaxPrices($this->criteria($wanted->manufacturer_id));

        $this->assertCount(2, $rows);
        $this->assertSame('Наш товар', $rows[0]->productName);
        $this->assertSame('Наш завод', $rows[0]->manufacturerName);
    }

    public function test_it_returns_an_empty_array_when_nothing_matches(): void
    {
        $manufacturer = $this->makeManufacturer();

        $this->assertSame([], $this->repository->findMinMaxPrices(
            $this->criteria($manufacturer->manufacturer_id)
        ));
    }

    public function test_manufacturer_ids_in_category_returns_distinct_sorted_ids(): void
    {
        $first = $this->makeManufacturer();
        $second = $this->makeManufacturer();
        $unrelated = $this->makeManufacturer();

        $this->makeProductFor($first, 'A');
        $this->makeProductFor($first, 'B'); // тот же производитель дважды
        $this->makeProductFor($second, 'C');
        $this->makeProductFor($unrelated, 'D', self::CATEGORY_ID + 1);

        $ids = $this->repository->manufacturerIdsInCategory(self::CATEGORY_ID);

        $this->assertSame([$first->manufacturer_id, $second->manufacturer_id], $ids);
    }

    public function test_manufacturer_ids_in_category_is_empty_for_an_unknown_category(): void
    {
        $this->makeProduct();

        $this->assertSame([], $this->repository->manufacturerIdsInCategory(self::CATEGORY_ID + 999));
    }

    public function test_manufacturer_ids_ignores_whether_products_have_prices(): void
    {
        $manufacturer = $this->makeManufacturer();
        $this->makeProductFor($manufacturer, 'Без цен');

        $this->assertSame(
            [$manufacturer->manufacturer_id],
            $this->repository->manufacturerIdsInCategory(self::CATEGORY_ID),
        );
    }

    private function criteria(int $manufacturerId): ReportCriteria
    {
        return ReportCriteria::lastDays(
            categoryId: self::CATEGORY_ID,
            manufacturerId: $manufacturerId,
            days: 7,
            now: CarbonImmutable::parse(self::TODAY),
        );
    }

    private function makeProduct(string $productName = 'Товар', string $manufacturerName = 'Завод'): Product
    {
        return $this->makeProductFor($this->makeManufacturer($manufacturerName), $productName);
    }

    protected function makeProductFor(
        Manufacturer $manufacturer,
        string $productName,
        int $categoryId = self::CATEGORY_ID,
    ): Product {
        return Product::factory()->create([
            'product_name' => $productName,
            'category_id' => $categoryId,
            'manufacturer_id' => $manufacturer->manufacturer_id,
        ]);
    }
}
