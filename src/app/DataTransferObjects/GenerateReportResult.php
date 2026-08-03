<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

/**
 * Все файлы одного запуска команды — как успешные, так и нет.
 */
final readonly class GenerateReportResult
{
    /**
     * @param  list<GeneratedReport>  $reports
     */
    public function __construct(public array $reports)
    {
    }

    /**
     * @return list<GeneratedReport>
     */
    public function successful(): array
    {
        return array_values(array_filter(
            $this->reports,
            static fn (GeneratedReport $report): bool => $report->isSuccessful(),
        ));
    }

    /**
     * @return list<GeneratedReport>
     */
    public function failed(): array
    {
        return array_values(array_filter(
            $this->reports,
            static fn (GeneratedReport $report): bool => ! $report->isSuccessful(),
        ));
    }

    public function hasFailures(): bool
    {
        return $this->failed() !== [];
    }
}
