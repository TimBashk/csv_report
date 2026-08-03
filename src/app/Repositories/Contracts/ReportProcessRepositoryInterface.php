<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DataTransferObjects\NewReportProcess;
use App\DataTransferObjects\ReportProcessListItem;
use App\DataTransferObjects\ReportProcessOutcome;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReportProcessRepositoryInterface
{
    /**
     * Сохраняет новую запись журнала и возвращает её rp_id.
     */
    public function create(NewReportProcess $process): int;

    /**
     * Записывает итоговый статус, время выполнения и путь к файлу запуска.
     */
    public function updateOutcome(int $reportProcessId, ReportProcessOutcome $outcome): void;

    /**
     * Записи журнала для страницы контроля, новые сверху.
     *
     * @return LengthAwarePaginator<ReportProcessListItem>
     */
    public function paginate(int $perPage): LengthAwarePaginator;

    /**
     * Одна запись журнала или null, если её нет.
     */
    public function find(int $reportProcessId): ?ReportProcessListItem;
}
