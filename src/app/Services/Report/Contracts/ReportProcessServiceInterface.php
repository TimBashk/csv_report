<?php

declare(strict_types=1);

namespace App\Services\Report\Contracts;

use App\DataTransferObjects\ReportProcessHandle;
use DateTimeInterface;
use Throwable;

interface ReportProcessServiceInterface
{
    /**
     * Открывает запись журнала в статусе "Запуск".
     */
    public function start(DateTimeInterface $startedAt, ?int $pid = null): ReportProcessHandle;

    /**
     * Закрывает запись как "Завершен" и сохраняет путь сгенерированного файла.
     */
    public function complete(ReportProcessHandle $handle, string $filePath): void;

    /**
     * Закрывает запись как "Ошибка" и логирует фатальную ошибку.
     */
    public function fail(ReportProcessHandle $handle, Throwable $exception): void;
}
