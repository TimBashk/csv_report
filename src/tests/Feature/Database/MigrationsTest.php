<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Manufacturer;
use App\Models\Price;
use App\Models\Product;
use App\Models\ReportProcess;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function schemaProvider(): array
    {
        return [
            'manufacturer' => ['manufacturer', ['manufacturer_id', 'manufacturer_name']],
            'product' => ['product', ['product_id', 'product_name', 'category_id', 'manufacturer_id']],
            'price' => ['price', ['price_id', 'product_id', 'price', 'price_date']],
            'process_status' => ['process_status', ['ps_id', 'ps_name']],
            'report_process' => ['report_process', [
                'rp_id',
                'rp_pid',
                'rp_start_datetime',
                'rp_exec_time',
                'ps_id',
                'rp_file_save_path',
            ]],
        ];
    }

    /**
     * @param  list<string>  $columns
     */
    #[DataProvider('schemaProvider')]
    public function test_table_exists_with_expected_columns(string $table, array $columns): void
    {
        $this->assertTrue(Schema::hasTable($table), "Table [$table] is missing.");
        $this->assertTrue(
            Schema::hasColumns($table, $columns),
            "Table [$table] does not have all expected columns: ".implode(', ', $columns)
        );
    }

    public function test_tables_use_the_expected_primary_keys(): void
    {
        $manufacturer = Manufacturer::factory()->create();
        $product = Product::factory()->create(['manufacturer_id' => $manufacturer->manufacturer_id]);

        $this->assertSame('manufacturer_id', $manufacturer->getKeyName());
        $this->assertSame('product_id', $product->getKeyName());
        $this->assertIsInt($manufacturer->manufacturer_id);
        $this->assertIsInt($product->product_id);
    }

    public function test_product_requires_an_existing_manufacturer(): void
    {
        $this->expectException(QueryException::class);

        Product::factory()->create(['manufacturer_id' => 999999]);
    }

    public function test_price_requires_an_existing_product(): void
    {
        $this->expectException(QueryException::class);

        Price::factory()->create(['product_id' => 999999]);
    }

    public function test_report_process_requires_an_existing_status(): void
    {
        $this->expectException(QueryException::class);

        ReportProcess::factory()->create(['ps_id' => 999]);
    }

    public function test_price_is_stored_with_two_decimals(): void
    {
        $price = Price::factory()->create(['price' => 1234.567]);

        $this->assertSame('1234.57', $price->fresh()?->price);
    }

    public function test_report_process_allows_nullable_exec_time_and_file_path(): void
    {
        $this->seed(ProcessStatusSeeder::class);

        $process = ReportProcess::factory()->create();

        $this->assertNull($process->rp_exec_time);
        $this->assertNull($process->rp_file_save_path);
    }

    public function test_deleting_a_manufacturer_cascades_to_products_and_prices(): void
    {
        $manufacturer = Manufacturer::factory()->create();
        $product = Product::factory()->create(['manufacturer_id' => $manufacturer->manufacturer_id]);
        Price::factory()->create(['product_id' => $product->product_id]);

        $manufacturer->delete();

        $this->assertDatabaseCount('product', 0);
        $this->assertDatabaseCount('price', 0);
    }
}
