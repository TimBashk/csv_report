<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\DataTransferObjects\ReportCriteria;
use App\DataTransferObjects\ReportRow;
use App\Exceptions\ReportGenerationException;
use App\Services\Report\Contracts\CsvReportServiceInterface;
use DateTimeInterface;
use Illuminate\Contracts\Filesystem\Filesystem;

class CsvReportService implements CsvReportServiceInterface
{
    /**
     * Требуемые колонки
     */
    private const HEADER = ['manufacturer_name', 'product_name', 'price', 'price_date'];

    private const PRICE_DECIMALS = 2;

    private const DATE_FORMAT = 'Y-m-d';

    /**
     * Позволяет табличным редакторам определить UTF-8 — важно для кириллицы.
     */
    private const BOM = "\xEF\xBB\xBF";

    public function __construct(
        private readonly Filesystem $disk,
        private readonly ReportFileNamer $namer,
        private readonly string $directory,
        private readonly string $delimiter = ',',
        private readonly bool $withBom = true,
    ) {
    }

    /**
     * @param  list<ReportRow>  $rows
     */
    public function generate(ReportCriteria $criteria, array $rows, DateTimeInterface $startedAt): string
    {
        $fileName = $this->namer->make($criteria->manufacturerId, $criteria->categoryId, $startedAt);
        $path = trim($this->directory, '/').'/'.$fileName;

        if ($this->disk->put($path, $this->render($rows)) === false) {
            throw ReportGenerationException::fileNotWritten($path);
        }

        return $path;
    }

    /**
     * @param  list<ReportRow>  $rows
     */
    private function render(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw ReportGenerationException::renderFailed();
        }

        try {
            fputcsv($handle, self::HEADER, $this->delimiter);

            foreach ($rows as $row) {
                fputcsv($handle, $this->toCsvLine($row), $this->delimiter);
            }

            rewind($handle);
            $contents = stream_get_contents($handle);
        } finally {
            fclose($handle);
        }

        if ($contents === false) {
            throw ReportGenerationException::renderFailed();
        }

        return ($this->withBom ? self::BOM : '').$contents;
    }

    /**
     * @return list<string>
     */
    private function toCsvLine(ReportRow $row): array
    {
        return [
            $row->manufacturerName,
            $row->productName,
            number_format($row->price, self::PRICE_DECIMALS, '.', ''),
            $row->priceDate->format(self::DATE_FORMAT),
        ];
    }
}
