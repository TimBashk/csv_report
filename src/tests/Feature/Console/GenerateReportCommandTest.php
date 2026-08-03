<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Enums\ProcessStatusEnum;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ReportProcess;
use App\Services\Report\Contracts\CsvReportServiceInterface;
use Carbon\CarbonImmutable;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\Support\CreatesCatalog;
use Tests\Support\ReadsCsvFiles;
use Tests\TestCase;

/**
 * Полный сценарий: artisan-команда → action → репозиторий → CSV → журнал.
 */
class GenerateReportCommandTest extends TestCase
{
    use CreatesCatalog;
    use ReadsCsvFiles;
    use RefreshDatabase;

    private const CATEGORY_ID = 42;

    private const NOW = '2025-03-20 14:05:09';

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(self::NOW);
        $this->seed(ProcessStatusSeeder::class);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake(config('report.disk'));
        $this->disk = $disk;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_it_writes_a_file_named_after_the_manufacturer_category_and_run_time(): void
    {
        $manufacturer = $this->makeManufacturerWithPricedProduct();

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])
            ->assertSuccessful();

        $expected = "reports/report_{$manufacturer->manufacturer_id}_42_2025-03-20_14-05-09.csv";

        $this->disk->assertExists($expected);
        $this->assertDatabaseHas('report_process', ['rp_file_save_path' => $expected]);
    }

    public function test_the_file_holds_the_min_and_the_max_price_of_the_last_seven_days(): void
    {
        $manufacturer = $this->makeManufacturer('Бош');
        $product = $this->makeProduct($manufacturer, 'Дрель');

        $this->addPrice($product, '150.00', '2025-03-16');
        $this->addPrice($product, '90.50', '2025-03-18');
        $this->addPrice($product, '210.999', '2025-03-19');
        $this->addPrice($product, '5.00', '2025-03-01'); // старше окна

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])->assertSuccessful();

        $this->assertSame([
            'manufacturer_name,product_name,price,price_date',
            'Бош,Дрель,90.50,2025-03-18',
            'Бош,Дрель,211.00,2025-03-19',
        ], $this->readReportLines());
    }

    public function test_it_journals_the_run_as_completed(): void
    {
        $this->makeManufacturerWithPricedProduct();

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])->assertSuccessful();

        $process = ReportProcess::query()->firstOrFail();

        $this->assertSame(ProcessStatusEnum::Completed->value, $process->ps_id);
        $this->assertSame(self::NOW, $process->rp_start_datetime->format('Y-m-d H:i:s'));
        $this->assertNotNull($process->rp_exec_time);
        $this->assertNotNull($process->rp_file_save_path);
        $this->assertGreaterThan(0, $process->rp_pid);
    }

    public function test_without_a_manufacturer_it_creates_one_file_per_manufacturer(): void
    {
        $first = $this->makeManufacturerWithPricedProduct();
        $second = $this->makeManufacturerWithPricedProduct();
        $outsideCategory = $this->makeManufacturer();
        $this->addPrice($this->makeProduct($outsideCategory, 'Другая категория', 777), '10.00', '2025-03-18');

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])->assertSuccessful();

        $this->assertDatabaseCount('report_process', 2);
        $this->disk->assertExists("reports/report_{$first->manufacturer_id}_42_2025-03-20_14-05-09.csv");
        $this->disk->assertExists("reports/report_{$second->manufacturer_id}_42_2025-03-20_14-05-09.csv");
        $this->assertCount(2, $this->disk->files('reports'));
    }

    public function test_with_a_manufacturer_it_creates_only_that_file(): void
    {
        $wanted = $this->makeManufacturerWithPricedProduct();
        $this->makeManufacturerWithPricedProduct();

        $this->artisan('report:generate', [
            'category_id' => self::CATEGORY_ID,
            'manufacturer_id' => $wanted->manufacturer_id,
        ])->assertSuccessful();

        $this->assertDatabaseCount('report_process', 1);
        $this->assertCount(1, $this->disk->files('reports'));
        $this->disk->assertExists("reports/report_{$wanted->manufacturer_id}_42_2025-03-20_14-05-09.csv");
    }

    public function test_a_product_without_prices_in_the_window_yields_a_header_only_file(): void
    {
        $manufacturer = $this->makeManufacturer();
        $this->addPrice($this->makeProduct($manufacturer, 'Старый'), '10.00', '2025-01-01');

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])->assertSuccessful();

        $this->assertSame(['manufacturer_name,product_name,price,price_date'], $this->readReportLines());
    }

    public function test_an_empty_category_reports_an_error_and_writes_no_journal_entry(): void
    {
        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])
            ->expectsOutputToContain('В категории [42] нет товаров.')
            ->assertFailed();

        $this->assertDatabaseCount('report_process', 0);
        $this->assertSame([], $this->disk->files('reports'));
    }

    public function test_a_manufacturer_outside_the_category_reports_an_error(): void
    {
        $this->makeManufacturerWithPricedProduct();

        $this->artisan('report:generate', [
            'category_id' => self::CATEGORY_ID,
            'manufacturer_id' => 9999,
        ])
            ->expectsOutputToContain('У производителя [9999] нет товаров в категории [42].')
            ->assertFailed();

        $this->assertDatabaseCount('report_process', 0);
    }

    public function test_it_rejects_a_non_numeric_category(): void
    {
        $this->artisan('report:generate', ['category_id' => 'abc'])
            ->expectsOutputToContain('Аргумент [category_id] должен быть положительным целым числом.')
            ->assertFailed();

        $this->assertDatabaseCount('report_process', 0);
    }

    public function test_it_rejects_a_non_numeric_manufacturer(): void
    {
        $this->artisan('report:generate', ['category_id' => '1', 'manufacturer_id' => '-3'])
            ->expectsOutputToContain('Аргумент [manufacturer_id] должен быть положительным целым числом.')
            ->assertFailed();

        $this->assertDatabaseCount('report_process', 0);
    }

    public function test_a_fatal_failure_is_journalled_as_failed_and_logged(): void
    {
        $this->makeManufacturerWithPricedProduct();

        $csv = Mockery::mock(CsvReportServiceInterface::class);
        $csv->shouldReceive('generate')->once()->andThrow(new RuntimeException('диск недоступен'));
        $this->app->instance(CsvReportServiceInterface::class, $csv);

        $log = Log::spy();

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])
            ->expectsOutputToContain('диск недоступен')
            ->assertFailed();

        $process = ReportProcess::query()->firstOrFail();

        $this->assertSame(ProcessStatusEnum::Failed->value, $process->ps_id);
        $this->assertNull($process->rp_file_save_path);
        $this->assertNotNull($process->rp_exec_time);

        $log->shouldHaveReceived('error');
    }

    public function test_a_failing_manufacturer_does_not_block_the_others(): void
    {
        $first = $this->makeManufacturerWithPricedProduct();
        $second = $this->makeManufacturerWithPricedProduct();

        $real = $this->app->make(CsvReportServiceInterface::class);
        $csv = Mockery::mock(CsvReportServiceInterface::class);
        $csv->shouldReceive('generate')
            ->twice()
            ->andReturnUsing(
                static fn () => throw new RuntimeException('первый упал'),
                static fn (...$arguments): string => $real->generate(...$arguments),
            );
        $this->app->instance(CsvReportServiceInterface::class, $csv);

        $this->artisan('report:generate', ['category_id' => self::CATEGORY_ID])->assertFailed();

        $this->assertDatabaseCount('report_process', 2);
        $this->assertSame(1, ReportProcess::query()->where('ps_id', ProcessStatusEnum::Failed->value)->count());
        $this->assertSame(1, ReportProcess::query()->where('ps_id', ProcessStatusEnum::Completed->value)->count());
        $this->assertNotNull($first->manufacturer_id);
        $this->assertNotNull($second->manufacturer_id);
    }

    public function test_the_command_is_registered(): void
    {
        $commands = $this->app->make(Kernel::class)->all();

        $this->assertArrayHasKey('report:generate', $commands);
    }

    /**
     * @return list<string>
     */
    private function readReportLines(): array
    {
        $files = $this->disk->files('reports');

        return $this->csvLines((string) $this->disk->get($files[0]));
    }

    private function makeManufacturerWithPricedProduct(): Manufacturer
    {
        $manufacturer = $this->makeManufacturer();
        $this->addPrice($this->makeProduct($manufacturer, 'Товар'), '10.00', '2025-03-18');

        return $manufacturer;
    }

    private function makeProduct(
        Manufacturer $manufacturer,
        string $name,
        int $categoryId = self::CATEGORY_ID,
    ): Product {
        return $this->makeProductFor($manufacturer, $name, $categoryId);
    }
}
