<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportRow;
use App\Enums\PriceKindEnum;
use App\Repositories\Contracts\ReportRepositoryInterface;
use Illuminate\Database\ConnectionInterface;

class ReportRepository implements ReportRepositoryInterface
{
    public function __construct(private readonly ConnectionInterface $connection)
    {
    }

    /**
     * @return list<int>
     */
    public function manufacturerIdsInCategory(int $categoryId): array
    {
        $rows = $this->connection->select(
            <<<'SQL'
                SELECT DISTINCT p.manufacturer_id
                FROM product p
                WHERE p.category_id = :category_id
                ORDER BY p.manufacturer_id
            SQL,
            ['category_id' => $categoryId],
        );

        return array_map(static fn (object $row): int => (int) $row->manufacturer_id, $rows);
    }

    /**
     * Ранжирование через оконную функцию: один запрос возвращает и минимальную,
     * и максимальную строку каждого товара. Ничьи разрешаются по самой ранней
     * дате — вывод остаётся детерминированным.
     *
     * @return list<ReportRow>
     */
    public function findMinMaxPrices(ReportCriteria $criteria): array
    {
        $rows = $this->connection->select(
            <<<'SQL'
                WITH window_prices AS (
                    SELECT
                        pr.product_id,
                        pr.price,
                        pr.price_date,
                        p.product_name,
                        p.manufacturer_id
                    FROM price pr
                    INNER JOIN product p ON p.product_id = pr.product_id
                    WHERE p.category_id = :category_id
                      AND p.manufacturer_id = :manufacturer_id
                      AND pr.price_date BETWEEN :date_from AND :date_to
                ),
                ranked AS (
                    SELECT
                        wp.*,
                        ROW_NUMBER() OVER (
                            PARTITION BY wp.product_id ORDER BY wp.price ASC, wp.price_date ASC
                        ) AS min_rank,
                        ROW_NUMBER() OVER (
                            PARTITION BY wp.product_id ORDER BY wp.price DESC, wp.price_date ASC
                        ) AS max_rank
                    FROM window_prices wp
                ),
                extremes AS (
                    SELECT r.product_id, r.product_name, r.manufacturer_id, r.price, r.price_date,
                           :kind_min AS price_kind, 1 AS kind_order
                    FROM ranked r
                    WHERE r.min_rank = 1
                    UNION ALL
                    SELECT r.product_id, r.product_name, r.manufacturer_id, r.price, r.price_date,
                           :kind_max AS price_kind, 2 AS kind_order
                    FROM ranked r
                    WHERE r.max_rank = 1
                )
                SELECT
                    m.manufacturer_name,
                    e.product_name,
                    e.price,
                    e.price_date,
                    e.price_kind
                FROM extremes e
                INNER JOIN manufacturer m ON m.manufacturer_id = e.manufacturer_id
                ORDER BY e.product_name, e.product_id, e.kind_order
            SQL,
            [
                'category_id' => $criteria->categoryId,
                'manufacturer_id' => $criteria->manufacturerId,
                'date_from' => $criteria->dateFrom->toDateString(),
                'date_to' => $criteria->dateTo->toDateString(),
                'kind_min' => PriceKindEnum::Min->value,
                'kind_max' => PriceKindEnum::Max->value,
            ],
        );

        return array_map(
            /** @param object{manufacturer_name: string, product_name: string, price: string|float, price_date: string, price_kind: string} $row */
            static fn (object $row): ReportRow => ReportRow::fromDatabaseRow($row),
            $rows,
        );
    }
}
