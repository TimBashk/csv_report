<?php

declare(strict_types=1);

namespace App\Services\Report\Contracts;

use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportRow;
use DateTimeInterface;

interface CsvReportServiceInterface
{
    /**
     * Пишет строки в CSV-файл и возвращает путь относительно диска.
     *
     * @param  list<ReportRow>  $rows
     *
     * @throws \App\Exceptions\ReportGenerationException если файл не удалось сохранить
     */
    public function generate(ReportCriteria $criteria, array $rows, DateTimeInterface $startedAt): string;
}
