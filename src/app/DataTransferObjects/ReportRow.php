<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use App\Enums\PriceKindEnum;
use Carbon\CarbonImmutable;

/**
 * Одна строка отчёта в том виде, в каком репозиторий передаёт её в CSV-сервис.
 */
final readonly class ReportRow
{
    public function __construct(
        public string $manufacturerName,
        public string $productName,
        public float $price,
        public CarbonImmutable $priceDate,
        public PriceKindEnum $priceKind,
    ) {
    }

    /**
     * @param  object{manufacturer_name: string, product_name: string, price: string|float, price_date: string, price_kind: string}  $row
     */
    public static function fromDatabaseRow(object $row): self
    {
        return new self(
            manufacturerName: $row->manufacturer_name,
            productName: $row->product_name,
            price: (float) $row->price,
            priceDate: CarbonImmutable::parse($row->price_date),
            priceKind: PriceKindEnum::from($row->price_kind),
        );
    }
}
