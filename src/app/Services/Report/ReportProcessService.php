<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\DataTransferObjects\NewReportProcess;
use App\DataTransferObjects\ReportProcessHandle;
use App\DataTransferObjects\ReportProcessOutcome;
use App\Enums\ProcessStatusEnum;
use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use App\Services\Report\Contracts\ReportProcessServiceInterface;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Ведёт журнал `report_process`: открывает запись при старте и закрывает её
 * как "Завершен" или "Ошибка". В лог попадают только фатальные сбои.
 */
class ReportProcessService implements ReportProcessServiceInterface
{
    private const EXEC_TIME_PRECISION = 3;

    public function __construct(
        private readonly ReportProcessRepositoryInterface $repository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function start(DateTimeInterface $startedAt, ?int $pid = null): ReportProcessHandle
    {
        $startedAt = CarbonImmutable::instance($startedAt);

        $id = $this->repository->create(new NewReportProcess(
            pid: $pid ?? $this->currentPid(),
            startedAt: $startedAt,
            status: ProcessStatusEnum::Started,
        ));

        return new ReportProcessHandle($id, $startedAt);
    }

    public function complete(ReportProcessHandle $handle, string $filePath): void
    {
        $this->repository->updateOutcome(
            $handle->id,
            ReportProcessOutcome::completed($this->elapsedSeconds($handle), $filePath),
        );
    }

    public function fail(ReportProcessHandle $handle, Throwable $exception): void
    {
        $this->logger->error('Формирование отчёта завершилось ошибкой.', [
            'rp_id' => $handle->id,
            'exception' => $exception,
        ]);

        $this->repository->updateOutcome(
            $handle->id,
            ReportProcessOutcome::failed($this->elapsedSeconds($handle)),
        );
    }

    private function elapsedSeconds(ReportProcessHandle $handle): float
    {
        $milliseconds = $handle->startedAt->diffInMilliseconds(CarbonImmutable::now());

        return round($milliseconds / 1000, self::EXEC_TIME_PRECISION);
    }

    private function currentPid(): int
    {
        $pid = getmypid();

        return $pid === false ? 0 : $pid;
    }
}
