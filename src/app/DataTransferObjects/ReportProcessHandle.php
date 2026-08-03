<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;

/**
 * Ссылка на активную запись журнала, чтобы вызывающий код не работал с сырыми id.
 */
final readonly class ReportProcessHandle
{
    public function __construct(
        public int $id,
        public CarbonImmutable $startedAt,
    ) {
    }
}
