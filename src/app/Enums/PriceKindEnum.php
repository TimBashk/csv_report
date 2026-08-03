<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Какую из двух строк отчёта даёт товар.
 */
enum PriceKindEnum: string
{
    case Min = 'min';
    case Max = 'max';
}
