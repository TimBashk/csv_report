<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Enums\ProcessStatusEnum;
use App\Models\ReportProcess;
use Carbon\CarbonImmutable;

/**
 * Одна строка страницы контроля процессов.
 */
final readonly class ReportProcessListItem
{
    public function __construct(
        public int $id,
        public int $pid,
        public CarbonImmutable $startedAt,
        public ?float $execTime,
        public int $statusId,
        public string $statusName,
        public ?string $filePath,
    ) {
    }

    public static function fromModel(ReportProcess $process): self
    {
        return new self(
            id: $process->rp_id,
            pid: $process->rp_pid,
            startedAt: CarbonImmutable::instance($process->rp_start_datetime),
            execTime: $process->rp_exec_time,
            statusId: $process->ps_id,
            statusName: $process->status?->ps_name ?? '',
            filePath: $process->rp_file_save_path,
        );
    }

    public function hasFailed(): bool
    {
        return $this->statusId === ProcessStatusEnum::Failed->value;
    }

    public function isDownloadable(): bool
    {
        return $this->statusId === ProcessStatusEnum::Completed->value && $this->filePath !== null;
    }

    public function fileName(): ?string
    {
        return $this->filePath === null ? null : basename($this->filePath);
    }
}
