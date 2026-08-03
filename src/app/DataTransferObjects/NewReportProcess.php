<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Enums\ProcessStatusEnum;
use Carbon\CarbonImmutable;

/**
 * Запись журнала, создаваемая в момент старта отчёта.
 */
final readonly class NewReportProcess
{
    public function __construct(
        public int $pid,
        public CarbonImmutable $startedAt,
        public ProcessStatusEnum $status,
    ) {
    }
}
