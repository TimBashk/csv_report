<?php

declare(strict_types=1);

namespace App\Actions;

use App\DataTransferObjects\GeneratedReport;
use App\DataTransferObjects\GenerateReportResult;
use App\DataTransferObjects\ReportCriteria;
use App\Exceptions\CategoryHasNoProductsException;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Services\Report\Contracts\CsvReportServiceInterface;
use App\Services\Report\Contracts\ReportProcessServiceInterface;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Вся бизнес-логика команды отчёта: выбрать производителей, создать по одному
 * CSV на каждого и записать каждого в журнал.
 *
 * Сбой одного производителя не останавливает остальных — его запись в журнале
 * закрывается статусом "Ошибка", а запуск сообщает об ошибке.
 */
class GenerateReportAction
{
    public function __construct(
        private readonly ReportRepositoryInterface $reports,
        private readonly CsvReportServiceInterface $csv,
        private readonly ReportProcessServiceInterface $processes,
        private readonly int $periodDays,
    ) {
    }

    /**
     * @throws CategoryHasNoProductsException если в категории (или у указанного
     *                                        в ней производителя) нет товаров
     */
    public function execute(int $categoryId, ?int $manufacturerId = null): GenerateReportResult
    {
        $startedAt = CarbonImmutable::now();
        $manufacturerIds = $this->resolveManufacturers($categoryId, $manufacturerId);

        $reports = [];

        foreach ($manufacturerIds as $currentManufacturerId) {
            $reports[] = $this->generateFor($categoryId, $currentManufacturerId, $startedAt);
        }

        return new GenerateReportResult($reports);
    }

    /**
     * @return list<int>
     */
    private function resolveManufacturers(int $categoryId, ?int $manufacturerId): array
    {
        $available = $this->reports->manufacturerIdsInCategory($categoryId);

        if ($available === []) {
            throw CategoryHasNoProductsException::forCategory($categoryId);
        }

        if ($manufacturerId === null) {
            return $available;
        }

        if (! in_array($manufacturerId, $available, true)) {
            throw CategoryHasNoProductsException::forManufacturer($categoryId, $manufacturerId);
        }

        return [$manufacturerId];
    }

    private function generateFor(int $categoryId, int $manufacturerId, CarbonImmutable $startedAt): GeneratedReport
    {
        $handle = $this->processes->start($startedAt);

        try {
            $criteria = ReportCriteria::lastDays($categoryId, $manufacturerId, $this->periodDays, $startedAt);

            $path = $this->csv->generate($criteria, $this->reports->findMinMaxPrices($criteria), $startedAt);

            $this->processes->complete($handle, $path);

            return GeneratedReport::success($manufacturerId, $handle->id, $path);
        } catch (Throwable $exception) {
            $this->processes->fail($handle, $exception);

            return GeneratedReport::failure($manufacturerId, $handle->id, $exception->getMessage());
        }
    }
}
