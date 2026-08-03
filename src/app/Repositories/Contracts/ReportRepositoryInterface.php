<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportRow;

interface ReportRepositoryInterface
{
    /**
     * Производители, у которых есть хотя бы один товар в заданной категории.
     *
     * @return list<int>
     */
    public function manufacturerIdsInCategory(int $categoryId): array;

    /**
     * Две строки на товар — самая дешёвая и самая дорогая цена
     * внутри окна дат из критериев.
     *
     * @return list<ReportRow>
     */
    public function findMinMaxPrices(ReportCriteria $criteria): array;
}
