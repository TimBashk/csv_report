<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Report;

use App\DataTransferObjects\NewReportProcess;
use App\DataTransferObjects\ReportProcessHandle;
use App\DataTransferObjects\ReportProcessOutcome;
use App\Enums\ProcessStatusEnum;
use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use App\Services\Report\ReportProcessService;
use Carbon\CarbonImmutable;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class ReportProcessServiceTest extends TestCase
{
    /** @var ReportProcessRepositoryInterface&MockInterface */
    private $repository;

    /** @var LoggerInterface&MockInterface */
    private $logger;

    private ReportProcessService $service;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var ReportProcessRepositoryInterface&MockInterface $repository */
        $repository = Mockery::mock(ReportProcessRepositoryInterface::class);

        /** @var LoggerInterface&MockInterface $logger */
        $logger = Mockery::mock(LoggerInterface::class);

        $this->repository = $repository;
        $this->logger = $logger;
        $this->service = new ReportProcessService($repository, $logger);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Mockery::close();

        parent::tearDown();
    }

    public function test_start_opens_an_entry_in_the_started_state(): void
    {
        $startedAt = CarbonImmutable::parse('2025-03-20 14:05:09');
        $created = $this->captureCreated(returnedId: 15);

        $handle = $this->service->start($startedAt, 777);

        $this->assertSame(15, $handle->id);
        $this->assertTrue($handle->startedAt->equalTo($startedAt));
        $this->assertInstanceOf(NewReportProcess::class, $created->value);
        $this->assertSame(ProcessStatusEnum::Started, $created->value->status);
        $this->assertSame(777, $created->value->pid);
        $this->assertTrue($created->value->startedAt->equalTo($startedAt));
    }

    public function test_start_falls_back_to_the_current_process_id(): void
    {
        $created = $this->captureCreated();

        $this->service->start(CarbonImmutable::parse('2025-03-20 14:05:09'));

        $this->assertInstanceOf(NewReportProcess::class, $created->value);
        $this->assertSame(getmypid(), $created->value->pid);
    }

    public function test_complete_stores_the_file_path_and_the_execution_time(): void
    {
        CarbonImmutable::setTestNow('2025-03-20 14:05:11.500');
        $outcome = $this->captureOutcome();

        $this->service->complete($this->handle(), 'reports/report_1_1.csv');

        $this->assertInstanceOf(ReportProcessOutcome::class, $outcome->value);
        $this->assertSame(ProcessStatusEnum::Completed, $outcome->value->status);
        $this->assertSame(2.5, $outcome->value->execTime);
        $this->assertSame('reports/report_1_1.csv', $outcome->value->filePath);
        $this->assertSame(15, $outcome->reportProcessId);
    }

    public function test_fail_stores_the_failed_state_without_a_file_path(): void
    {
        CarbonImmutable::setTestNow('2025-03-20 14:05:10.250');
        $this->logger->shouldReceive('error')->once();
        $outcome = $this->captureOutcome();

        $this->service->fail($this->handle(), new RuntimeException('disk is full'));

        $this->assertInstanceOf(ReportProcessOutcome::class, $outcome->value);
        $this->assertSame(ProcessStatusEnum::Failed, $outcome->value->status);
        $this->assertSame(1.25, $outcome->value->execTime);
        $this->assertNull($outcome->value->filePath);
    }

    public function test_fail_logs_the_exception_with_the_process_id(): void
    {
        CarbonImmutable::setTestNow('2025-03-20 14:05:10');

        $exception = new RuntimeException('disk is full');
        $context = null;

        $this->logger
            ->shouldReceive('error')
            ->once()
            ->andReturnUsing(function (string $message, array $loggedContext) use (&$context): void {
                $context = $loggedContext;
            });

        $this->repository->shouldReceive('updateOutcome')->once();

        $this->service->fail($this->handle(), $exception);

        $this->assertIsArray($context);
        $this->assertSame(15, $context['rp_id']);
        $this->assertSame($exception, $context['exception']);
    }

    public function test_complete_does_not_log_anything(): void
    {
        CarbonImmutable::setTestNow('2025-03-20 14:05:10');

        $this->logger->shouldNotReceive('error');
        $outcome = $this->captureOutcome();

        $this->service->complete($this->handle(), 'reports/report_1_1.csv');

        $this->assertInstanceOf(ReportProcessOutcome::class, $outcome->value);
    }

    public function test_execution_time_is_rounded_to_milliseconds(): void
    {
        CarbonImmutable::setTestNow('2025-03-20 14:05:09.123456');
        $outcome = $this->captureOutcome();

        $this->service->complete($this->handle(), 'reports/report_1_1.csv');

        $this->assertInstanceOf(ReportProcessOutcome::class, $outcome->value);
        $this->assertSame(0.123, $outcome->value->execTime);
    }

    /**
     * Запоминает DTO, переданный в репозиторий, чтобы потом его проверить.
     */
    private function captureCreated(int $returnedId = 1): object
    {
        $capture = new class () {
            public ?NewReportProcess $value = null;
        };

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->andReturnUsing(function (NewReportProcess $process) use ($capture, $returnedId): int {
                $capture->value = $process;

                return $returnedId;
            });

        return $capture;
    }

    private function captureOutcome(): object
    {
        $capture = new class () {
            public ?ReportProcessOutcome $value = null;

            public ?int $reportProcessId = null;
        };

        $this->repository
            ->shouldReceive('updateOutcome')
            ->once()
            ->andReturnUsing(function (int $id, ReportProcessOutcome $outcome) use ($capture): void {
                $capture->reportProcessId = $id;
                $capture->value = $outcome;
            });

        return $capture;
    }

    private function handle(): ReportProcessHandle
    {
        return new ReportProcessHandle(15, CarbonImmutable::parse('2025-03-20 14:05:09'));
    }
}
