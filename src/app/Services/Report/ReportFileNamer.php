<?php

declare(strict_types=1);

namespace App\Services\Report;

use DateTimeInterface;

/**
 * Формирует имя файла отчёта по ТЗ:
 * report_{manufacturer_id}_{category_id}_{YYYY-MM-DD_HH-MM-SS}.csv
 */
final class ReportFileNamer
{
    private const TIMESTAMP_FORMAT = 'Y-m-d_H-i-s';

    private const EXTENSION = 'csv';

    public function make(int $manufacturerId, int $categoryId, DateTimeInterface $startedAt): string
    {
        return sprintf(
            'report_%d_%d_%s.%s',
            $manufacturerId,
            $categoryId,
            $startedAt->format(self::TIMESTAMP_FORMAT),
            self::EXTENSION,
        );
    }
}
