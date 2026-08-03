<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Enums\ProcessStatusEnum;

/**
 * Чем закончился запуск отчёта: итоговый статус, длительность и, при успехе,
 * путь сохранённого файла.
 */
final readonly class ReportProcessOutcome
{
    public function __construct(
        public ProcessStatusEnum $status,
        public float $execTime,
        public ?string $filePath = null,
    ) {
    }

    public static function completed(float $execTime, string $filePath): self
    {
        return new self(ProcessStatusEnum::Completed, $execTime, $filePath);
    }

    public static function failed(float $execTime): self
    {
        return new self(ProcessStatusEnum::Failed, $execTime);
    }
}
