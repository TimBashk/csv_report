<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Проблема входных данных, а не фатальный сбой: отчитываться не о чем, поэтому
 * запись в журнале не открывается и в лог ничего не пишется.
 */
class CategoryHasNoProductsException extends RuntimeException
{
    public static function forCategory(int $categoryId): self
    {
        return new self("В категории [$categoryId] нет товаров.");
    }

    public static function forManufacturer(int $categoryId, int $manufacturerId): self
    {
        return new self("У производителя [$manufacturerId] нет товаров в категории [$categoryId].");
    }
}
