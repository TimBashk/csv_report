<?php

declare(strict_types=1);

namespace Tests\Unit\Actions;

use App\Actions\GenerateReportAction;
use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportProcessHandle;
use App\Exceptions\CategoryHasNoProductsException;
use App\Exceptions\ReportGenerationException;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Services\Report\Contracts\CsvReportServiceInterface;
use App\Services\Report\Contracts\ReportProcessServiceInterface;
use Carbon\CarbonImmutable;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class GenerateReportActionTest extends TestCase
{
    private const CATEGORY_ID = 42;

    private const PERIOD_DAYS = 7;

    /** @var ReportRepositoryInterface&MockInterface */
    private $reports;

    /** @var CsvReportServiceInterface&MockInterface */
    private $csv;

    /** @var ReportProcessServiceInterface&MockInterface */
    private $processes;

    private GenerateReportAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2025-03-20 14:05:09');

        /** @var ReportRepositoryInterface&MockInterface $reports */
        $reports = Mockery::mock(ReportRepositoryInterface::class);

        /** @var CsvReportServiceInterface&MockInterface $csv */
        $csv = Mockery::mock(CsvReportServiceInterface::class);

        /** @var ReportProcessServiceInterface&MockInterface $processes */
        $processes = Mockery::mock(ReportProcessServiceInterface::class);

        $this->reports = $reports;
        $this->csv = $csv;
        $this->processes = $processes;

        $this->action = new GenerateReportAction($reports, $csv, $processes, self::PERIOD_DAYS);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Mockery::close();

        parent::tearDown();
    }

    public function test_it_refuses_a_category_without_products(): void
    {
        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([]);
        $this->processes->shouldNotReceive('start');

        $this->expectException(CategoryHasNoProductsException::class);
        $this->expectExceptionMessage('В категории [42] нет товаров.');

        $this->action->execute(self::CATEGORY_ID);
    }

    public function test_it_refuses_a_manufacturer_that_has_no_products_in_the_category(): void
    {
        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([1, 2]);
        $this->processes->shouldNotReceive('start');

        $this->expectException(CategoryHasNoProductsException::class);
        $this->expectExceptionMessage('У производителя [99] нет товаров в категории [42].');

        $this->action->execute(self::CATEGORY_ID, 99);
    }

    public function test_it_generates_a_single_file_for_the_requested_manufacturer(): void
    {
        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([1, 2, 3]);
        $this->reports->shouldReceive('findMinMaxPrices')->once()->andReturn([]);

        $this->processes->shouldReceive('start')->once()->andReturn($this->handle(10));
        $this->processes->shouldReceive('complete')->once()->with(
            Mockery::type(ReportProcessHandle::class),
            'reports/report_2_42.csv',
        );

        $this->csv->shouldReceive('generate')->once()->andReturn('reports/report_2_42.csv');

        $result = $this->action->execute(self::CATEGORY_ID, 2);

        $this->assertCount(1, $result->reports);
        $this->assertFalse($result->hasFailures());
        $this->assertSame(2, $result->reports[0]->manufacturerId);
        $this->assertSame(10, $result->reports[0]->reportProcessId);
        $this->assertSame('reports/report_2_42.csv', $result->reports[0]->filePath);
    }

    public function test_it_generates_one_file_per_manufacturer_when_none_is_given(): void
    {
        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([1, 2, 3]);
        $this->reports->shouldReceive('findMinMaxPrices')->times(3)->andReturn([]);

        $this->processes->shouldReceive('start')->times(3)->andReturn($this->handle(10));
        $this->processes->shouldReceive('complete')->times(3);

        $this->csv->shouldReceive('generate')->times(3)->andReturn('a.csv', 'b.csv', 'c.csv');

        $result = $this->action->execute(self::CATEGORY_ID);

        $this->assertCount(3, $result->successful());
        $this->assertSame([1, 2, 3], array_map(
            static fn ($report): int => $report->manufacturerId,
            $result->reports,
        ));
        $this->assertSame(['a.csv', 'b.csv', 'c.csv'], array_map(
            static fn ($report): ?string => $report->filePath,
            $result->reports,
        ));
    }

    public function test_it_passes_the_configured_period_and_run_time_into_the_criteria(): void
    {
        $captured = null;

        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([5]);
        $this->reports
            ->shouldReceive('findMinMaxPrices')
            ->once()
            ->andReturnUsing(function (ReportCriteria $criteria) use (&$captured): array {
                $captured = $criteria;

                return [];
            });

        $this->processes->shouldReceive('start')->once()->andReturn($this->handle(10));
        $this->processes->shouldReceive('complete')->once();
        $this->csv->shouldReceive('generate')->once()->andReturn('a.csv');

        $this->action->execute(self::CATEGORY_ID, 5);

        $this->assertInstanceOf(ReportCriteria::class, $captured);
        $this->assertSame(self::CATEGORY_ID, $captured->categoryId);
        $this->assertSame(5, $captured->manufacturerId);
        $this->assertSame('2025-03-14', $captured->dateFrom->toDateString());
        $this->assertSame('2025-03-20', $captured->dateTo->toDateString());
    }

    public function test_a_failing_manufacturer_is_journalled_as_failed(): void
    {
        $exception = ReportGenerationException::fileNotWritten('reports/a.csv');

        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([7]);
        $this->reports->shouldReceive('findMinMaxPrices')->once()->andReturn([]);

        $this->processes->shouldReceive('start')->once()->andReturn($this->handle(11));
        $this->processes->shouldReceive('fail')->once()->with(
            Mockery::type(ReportProcessHandle::class),
            $exception,
        );
        $this->processes->shouldNotReceive('complete');

        $this->csv->shouldReceive('generate')->once()->andThrow($exception);

        $result = $this->action->execute(self::CATEGORY_ID, 7);

        $this->assertTrue($result->hasFailures());
        $this->assertCount(1, $result->failed());
        $this->assertNull($result->reports[0]->filePath);
        $this->assertSame($exception->getMessage(), $result->reports[0]->errorMessage);
    }

    public function test_one_broken_manufacturer_does_not_stop_the_others(): void
    {
        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([1, 2, 3]);
        $this->reports
            ->shouldReceive('findMinMaxPrices')
            ->times(3)
            ->andReturn([], [], []);

        $this->processes->shouldReceive('start')->times(3)->andReturn($this->handle(10));
        $this->processes->shouldReceive('complete')->twice();
        $this->processes->shouldReceive('fail')->once();

        $this->csv
            ->shouldReceive('generate')
            ->times(3)
            ->andReturnUsing(
                static fn (): string => 'a.csv',
                static fn (): string => throw new RuntimeException('данные недоступны'),
                static fn (): string => 'c.csv',
            );

        $result = $this->action->execute(self::CATEGORY_ID);

        $this->assertCount(2, $result->successful());
        $this->assertCount(1, $result->failed());
        $this->assertSame(2, $result->failed()[0]->manufacturerId);
        $this->assertSame('данные недоступны', $result->failed()[0]->errorMessage);
    }

    public function test_a_repository_failure_is_journalled_too(): void
    {
        $this->reports->shouldReceive('manufacturerIdsInCategory')->once()->andReturn([4]);
        $this->reports
            ->shouldReceive('findMinMaxPrices')
            ->once()
            ->andThrow(new RuntimeException('сбой запроса данных'));

        $this->processes->shouldReceive('start')->once()->andReturn($this->handle(12));
        $this->processes->shouldReceive('fail')->once();
        $this->csv->shouldNotReceive('generate');

        $result = $this->action->execute(self::CATEGORY_ID, 4);

        $this->assertTrue($result->hasFailures());
        $this->assertSame('сбой запроса данных', $result->failed()[0]->errorMessage);
    }

    private function handle(int $id): ReportProcessHandle
    {
        return new ReportProcessHandle($id, CarbonImmutable::now());
    }
}
