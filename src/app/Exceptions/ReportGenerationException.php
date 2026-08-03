<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Фатальные сбои пайплайна отчёта: только они логируются и переводят процесс
 * в статус "Ошибка".
 */
class ReportGenerationException extends RuntimeException
{
    public static function fileNotWritten(string $path): self
    {
        return new self("Не удалось записать файл отчёта: [$path].");
    }

    public static function renderFailed(): self
    {
        return new self('Не удалось сформировать содержимое CSV-отчёта.');
    }
}
