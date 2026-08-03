<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

/**
 * Результат по одному производителю в рамках запуска отчёта.
 */
final readonly class GeneratedReport
{
    private function __construct(
        public int $manufacturerId,
        public int $reportProcessId,
        public ?string $filePath,
        public ?string $errorMessage,
    ) {
    }

    public static function success(int $manufacturerId, int $reportProcessId, string $filePath): self
    {
        return new self($manufacturerId, $reportProcessId, $filePath, null);
    }

    public static function failure(int $manufacturerId, int $reportProcessId, string $errorMessage): self
    {
        return new self($manufacturerId, $reportProcessId, null, $errorMessage);
    }

    public function isSuccessful(): bool
    {
        return $this->filePath !== null;
    }
}
