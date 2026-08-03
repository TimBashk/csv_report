<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\GenerateReportAction;
use App\DataTransferObjects\GeneratedReport;
use App\Exceptions\CategoryHasNoProductsException;
use Illuminate\Console\Command;

/**
 * Читает аргументы и печатает результат — вся логика в action.
 */
class GenerateReportCommand extends Command
{
    protected $signature = 'report:generate
        {category_id : Идентификатор категории товаров}
        {manufacturer_id? : Идентификатор производителя; без него файл создаётся для каждого производителя категории}';

    protected $description = 'Формирует CSV-отчёт с минимальной и максимальной ценой товаров за последние 7 дней';

    private bool $argumentsAreValid = true;

    public function handle(GenerateReportAction $action): int
    {
        $categoryId = $this->positiveIntArgument('category_id');
        $manufacturerId = $this->positiveIntArgument('manufacturer_id');

        if (! $this->argumentsAreValid || $categoryId === null) {
            return self::FAILURE;
        }

        try {
            $result = $action->execute($categoryId, $manufacturerId);
        } catch (CategoryHasNoProductsException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($result->successful() as $report) {
            $this->info("Отчёт сформирован: {$report->filePath}");
        }

        foreach ($result->failed() as $report) {
            $this->error($this->failureMessage($report));
        }

        return $result->hasFailures() ? self::FAILURE : self::SUCCESS;
    }

    private function failureMessage(GeneratedReport $report): string
    {
        return "Не удалось сформировать отчёт для производителя [{$report->manufacturerId}]: {$report->errorMessage}";
    }

    /**
     * Возвращает null для пропущенного аргумента; о некорректном сообщает и
     * сбрасывает {@see $argumentsAreValid}.
     */
    private function positiveIntArgument(string $name): ?int
    {
        $raw = $this->argument($name);

        if ($raw === null) {
            return null;
        }

        // Из CLI аргументы приходят строками, из тестов — нативными типами.
        $value = is_scalar($raw) ? (string) $raw : '';

        if (preg_match('/^[1-9]\d*$/', $value) !== 1) {
            $this->error("Аргумент [$name] должен быть положительным целым числом.");
            $this->argumentsAreValid = false;

            return null;
        }

        return (int) $value;
    }
}
