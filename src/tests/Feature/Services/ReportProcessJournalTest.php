<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Enums\ProcessStatusEnum;
use App\Models\ReportProcess;
use App\Services\Report\Contracts\ReportProcessServiceInterface;
use App\Services\Report\ReportProcessService;
use Carbon\CarbonImmutable;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

/**
 * Поведение журнала end-to-end на реальной базе.
 */
class ReportProcessJournalTest extends TestCase
{
    use RefreshDatabase;

    private ReportProcessServiceInterface $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessStatusSeeder::class);
        $this->service = $this->app->make(ReportProcessServiceInterface::class);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_the_service_is_resolved_from_the_container(): void
    {
        $this->assertInstanceOf(ReportProcessService::class, $this->service);
    }

    public function test_a_successful_run_moves_from_started_to_completed(): void
    {
        $startedAt = CarbonImmutable::parse('2025-03-20 14:05:09');
        CarbonImmutable::setTestNow($startedAt);

        $handle = $this->service->start($startedAt, 4242);

        $this->assertDatabaseHas('report_process', [
            'rp_id' => $handle->id,
            'rp_pid' => 4242,
            'ps_id' => ProcessStatusEnum::Started->value,
            'rp_exec_time' => null,
            'rp_file_save_path' => null,
        ]);

        CarbonImmutable::setTestNow($startedAt->addSeconds(3));
        $this->service->complete($handle, 'reports/report_1_1_2025-03-20_14-05-09.csv');

        $process = ReportProcess::query()->findOrFail($handle->id);

        $this->assertSame(ProcessStatusEnum::Completed->value, $process->ps_id);
        $this->assertSame(3.0, $process->rp_exec_time);
        $this->assertSame('reports/report_1_1_2025-03-20_14-05-09.csv', $process->rp_file_save_path);
        $this->assertSame(ProcessStatusEnum::Completed->label(), $process->status?->ps_name);
    }

    public function test_a_failed_run_moves_from_started_to_failed_and_is_logged(): void
    {
        $log = Log::spy();
        // Сервис захватывает логгер при резолве — резолвим заново после установки spy.
        $this->service = $this->app->make(ReportProcessServiceInterface::class);

        $startedAt = CarbonImmutable::parse('2025-03-20 14:05:09');
        CarbonImmutable::setTestNow($startedAt);

        $handle = $this->service->start($startedAt, 4242);

        CarbonImmutable::setTestNow($startedAt->addSeconds(1));
        $this->service->fail($handle, new RuntimeException('данные недоступны'));

        $process = ReportProcess::query()->findOrFail($handle->id);

        $this->assertSame(ProcessStatusEnum::Failed->value, $process->ps_id);
        $this->assertSame(1.0, $process->rp_exec_time);
        $this->assertNull($process->rp_file_save_path);
        $this->assertSame(ProcessStatusEnum::Failed->label(), $process->status?->ps_name);

        $log->shouldHaveReceived('error')->once();
    }

    public function test_a_successful_run_writes_nothing_to_the_log(): void
    {
        $log = Log::spy();
        // Сервис захватывает логгер при резолве — резолвим заново после установки spy.
        $this->service = $this->app->make(ReportProcessServiceInterface::class);

        $startedAt = CarbonImmutable::parse('2025-03-20 14:05:09');
        CarbonImmutable::setTestNow($startedAt);

        $handle = $this->service->start($startedAt);
        $this->service->complete($handle, 'reports/report_1_1.csv');

        $log->shouldNotHaveReceived('error');
        $this->assertDatabaseCount('report_process', 1);
    }

    public function test_parallel_runs_get_separate_journal_entries(): void
    {
        $startedAt = CarbonImmutable::parse('2025-03-20 14:05:09');
        CarbonImmutable::setTestNow($startedAt);

        $first = $this->service->start($startedAt, 1);
        $second = $this->service->start($startedAt, 2);

        $this->service->complete($first, 'reports/a.csv');

        $this->assertNotSame($first->id, $second->id);
        $this->assertDatabaseCount('report_process', 2);
        $this->assertSame(
            ProcessStatusEnum::Started->value,
            ReportProcess::query()->findOrFail($second->id)->ps_id,
        );
    }
}
