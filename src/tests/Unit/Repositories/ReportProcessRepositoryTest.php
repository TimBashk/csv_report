<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\DataTransferObjects\NewReportProcess;
use App\DataTransferObjects\ReportProcessOutcome;
use App\Enums\ProcessStatusEnum;
use App\Models\ReportProcess;
use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use Carbon\CarbonImmutable;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportProcessRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private ReportProcessRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessStatusSeeder::class);
        $this->repository = $this->app->make(ReportProcessRepositoryInterface::class);
    }

    public function test_it_is_resolved_from_the_container(): void
    {
        $this->assertInstanceOf(ReportProcessRepositoryInterface::class, $this->repository);
    }

    public function test_create_stores_the_entry_and_returns_its_id(): void
    {
        $id = $this->repository->create(new NewReportProcess(
            pid: 4242,
            startedAt: CarbonImmutable::parse('2025-03-20 14:05:09'),
            status: ProcessStatusEnum::Started,
        ));

        $this->assertGreaterThan(0, $id);
        $this->assertDatabaseHas('report_process', [
            'rp_id' => $id,
            'rp_pid' => 4242,
            'ps_id' => ProcessStatusEnum::Started->value,
        ]);

        $process = ReportProcess::query()->findOrFail($id);

        $this->assertSame('2025-03-20 14:05:09', $process->rp_start_datetime->format('Y-m-d H:i:s'));
        $this->assertNull($process->rp_exec_time);
        $this->assertNull($process->rp_file_save_path);
    }

    public function test_update_outcome_writes_the_completed_state(): void
    {
        $id = $this->createStartedProcess();

        $this->repository->updateOutcome($id, ReportProcessOutcome::completed(12.345, 'reports/report_1_1.csv'));

        $process = ReportProcess::query()->findOrFail($id);

        $this->assertSame(ProcessStatusEnum::Completed->value, $process->ps_id);
        $this->assertSame(12.345, $process->rp_exec_time);
        $this->assertSame('reports/report_1_1.csv', $process->rp_file_save_path);
    }

    public function test_update_outcome_writes_the_failed_state_without_a_file(): void
    {
        $id = $this->createStartedProcess();

        $this->repository->updateOutcome($id, ReportProcessOutcome::failed(0.75));

        $process = ReportProcess::query()->findOrFail($id);

        $this->assertSame(ProcessStatusEnum::Failed->value, $process->ps_id);
        $this->assertSame(0.75, $process->rp_exec_time);
        $this->assertNull($process->rp_file_save_path);
    }

    public function test_update_outcome_touches_only_the_requested_entry(): void
    {
        $first = $this->createStartedProcess();
        $second = $this->createStartedProcess();

        $this->repository->updateOutcome($first, ReportProcessOutcome::failed(1.0));

        $this->assertSame(
            ProcessStatusEnum::Started->value,
            ReportProcess::query()->findOrFail($second)->ps_id,
        );
    }

    public function test_created_entries_reference_an_existing_status(): void
    {
        $id = $this->createStartedProcess();

        $this->assertSame(
            ProcessStatusEnum::Started->label(),
            ReportProcess::query()->findOrFail($id)->status?->ps_name,
        );
    }

    private function createStartedProcess(): int
    {
        return $this->repository->create(new NewReportProcess(
            pid: 1,
            startedAt: CarbonImmutable::now(),
            status: ProcessStatusEnum::Started,
        ));
    }
}
