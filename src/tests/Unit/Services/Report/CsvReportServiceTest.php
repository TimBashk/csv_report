<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Report;

use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportRow;
use App\Enums\PriceKindEnum;
use App\Exceptions\ReportGenerationException;
use App\Services\Report\Contracts\CsvReportServiceInterface;
use App\Services\Report\CsvReportService;
use App\Services\Report\ReportFileNamer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ReadsCsvFiles;
use Tests\TestCase;

class CsvReportServiceTest extends TestCase
{
    use ReadsCsvFiles;

    private const DISK = 'reports-test';

    private const STARTED_AT = '2025-03-20 14:05:09';

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake(self::DISK);
        $this->disk = $disk;
    }

    public function test_it_is_resolved_from_the_container(): void
    {
        $this->assertInstanceOf(
            CsvReportService::class,
            $this->app->make(CsvReportServiceInterface::class),
        );
    }

    public function test_it_stores_the_file_under_the_configured_directory(): void
    {
        $path = $this->service()->generate($this->criteria(7, 42), [], $this->startedAt());

        $this->assertSame('reports/report_7_42_2025-03-20_14-05-09.csv', $path);
        $this->disk->assertExists($path);
    }

    public function test_a_directory_with_slashes_does_not_produce_a_double_separator(): void
    {
        $path = $this->service(directory: '/reports/')->generate($this->criteria(1, 1), [], $this->startedAt());

        $this->assertSame('reports/report_1_1_2025-03-20_14-05-09.csv', $path);
    }

    public function test_an_empty_report_contains_only_the_header(): void
    {
        $lines = $this->generateAndReadLines([]);

        $this->assertSame(['manufacturer_name,product_name,price,price_date'], $lines);
    }

    public function test_it_writes_the_columns_required_by_the_specification(): void
    {
        $lines = $this->generateAndReadLines([
            $this->row('Бош', 'Дрель', 90.5, '2025-03-18', PriceKindEnum::Min),
            $this->row('Бош', 'Дрель', 210.99, '2025-03-19', PriceKindEnum::Max),
        ]);

        $this->assertSame([
            'manufacturer_name,product_name,price,price_date',
            'Бош,Дрель,90.50,2025-03-18',
            'Бош,Дрель,210.99,2025-03-19',
        ], $lines);
    }

    public function test_it_keeps_the_row_order_it_was_given(): void
    {
        $lines = $this->generateAndReadLines([
            $this->row('M', 'Второй', 1.0, '2025-03-18', PriceKindEnum::Min),
            $this->row('M', 'Первый', 2.0, '2025-03-19', PriceKindEnum::Max),
        ]);

        $this->assertSame('M,Второй,1.00,2025-03-18', $lines[1]);
        $this->assertSame('M,Первый,2.00,2025-03-19', $lines[2]);
    }

    /**
     * @return array<string, array{0: float, 1: string}>
     */
    public static function priceProvider(): array
    {
        return [
            'trailing zeros are kept' => [10.0, '10.00'],
            'one decimal is padded' => [90.5, '90.50'],
            'third decimal rounds up' => [1234.567, '1234.57'],
            'third decimal rounds down' => [1234.564, '1234.56'],
            'rounds up to the next integer' => [0.999, '1.00'],
            'zero' => [0.0, '0.00'],
            'large value has no thousands separator' => [1234567.891, '1234567.89'],
        ];
    }

    #[DataProvider('priceProvider')]
    public function test_prices_are_rounded_to_two_decimals(float $price, string $expected): void
    {
        $lines = $this->generateAndReadLines([
            $this->row('M', 'P', $price, '2025-03-18', PriceKindEnum::Min),
        ]);

        $this->assertSame("M,P,$expected,2025-03-18", $lines[1]);
    }

    public function test_dates_are_written_without_the_time_part(): void
    {
        $row = new ReportRow(
            manufacturerName: 'M',
            productName: 'P',
            price: 1.0,
            priceDate: CarbonImmutable::parse('2025-03-18 23:45:01'),
            priceKind: PriceKindEnum::Min,
        );

        $lines = $this->generateAndReadLines([$row]);

        $this->assertSame('M,P,1.00,2025-03-18', $lines[1]);
    }

    public function test_values_containing_the_delimiter_are_quoted(): void
    {
        $lines = $this->generateAndReadLines([
            $this->row('Завод, и Ко', 'Дрель "Ударная"', 5.0, '2025-03-18', PriceKindEnum::Min),
        ]);

        $this->assertSame('"Завод, и Ко","Дрель ""Ударная""",5.00,2025-03-18', $lines[1]);
    }

    public function test_the_file_starts_with_a_utf8_bom_by_default(): void
    {
        $path = $this->service()->generate($this->criteria(1, 1), [], $this->startedAt());

        $this->assertStringStartsWith("\xEF\xBB\xBF", (string) $this->disk->get($path));
    }

    public function test_the_bom_can_be_disabled(): void
    {
        $path = $this->service(withBom: false)->generate($this->criteria(1, 1), [], $this->startedAt());

        $this->assertStringStartsWith('manufacturer_name', (string) $this->disk->get($path));
    }

    public function test_the_delimiter_is_configurable(): void
    {
        $path = $this->service(delimiter: ';')->generate(
            $this->criteria(1, 1),
            [$this->row('M', 'P', 1.0, '2025-03-18', PriceKindEnum::Min)],
            $this->startedAt(),
        );

        $this->assertStringContainsString('M;P;1.00;2025-03-18', (string) $this->disk->get($path));
    }

    public function test_it_throws_when_the_file_cannot_be_written(): void
    {
        /** @var Filesystem&\Mockery\MockInterface $disk */
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()->andReturnFalse();

        $service = new CsvReportService($disk, new ReportFileNamer(), 'reports');

        $this->expectException(ReportGenerationException::class);
        $this->expectExceptionMessage('reports/report_1_1_2025-03-20_14-05-09.csv');

        $service->generate($this->criteria(1, 1), [], $this->startedAt());
    }

    /**
     * @param  list<ReportRow>  $rows
     * @return list<string>
     */
    private function generateAndReadLines(array $rows): array
    {
        $path = $this->service(withBom: false)->generate($this->criteria(7, 42), $rows, $this->startedAt());

        return $this->csvLines((string) $this->disk->get($path));
    }

    private function service(
        string $directory = 'reports',
        string $delimiter = ',',
        bool $withBom = true,
    ): CsvReportService {
        return new CsvReportService($this->disk, new ReportFileNamer(), $directory, $delimiter, $withBom);
    }

    private function criteria(int $manufacturerId, int $categoryId): ReportCriteria
    {
        return ReportCriteria::lastDays($categoryId, $manufacturerId, 7, $this->startedAt());
    }

    private function startedAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::STARTED_AT);
    }

    private function row(
        string $manufacturer,
        string $product,
        float $price,
        string $date,
        PriceKindEnum $kind,
    ): ReportRow {
        return new ReportRow($manufacturer, $product, $price, CarbonImmutable::parse($date), $kind);
    }
}
