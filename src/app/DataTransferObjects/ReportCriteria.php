<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Всё, что нужно репозиторию для одного файла отчёта:
 * категория, производитель и закрытое окно дат.
 */
final readonly class ReportCriteria
{
    public function __construct(
        public int $categoryId,
        public int $manufacturerId,
        public CarbonImmutable $dateFrom,
        public CarbonImmutable $dateTo,
    ) {
    }

    /**
     * Окно последних $days календарных дней, включая текущий.
     */
    public static function lastDays(
        int $categoryId,
        int $manufacturerId,
        int $days,
        DateTimeInterface $now,
    ): self {
        $end = CarbonImmutable::instance($now)->startOfDay();

        return new self(
            categoryId: $categoryId,
            manufacturerId: $manufacturerId,
            dateFrom: $end->subDays($days - 1),
            dateTo: $end,
        );
    }
}
