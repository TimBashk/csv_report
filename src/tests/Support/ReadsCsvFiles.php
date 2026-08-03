<?php

declare(strict_types=1);

namespace Tests\Support;

trait ReadsCsvFiles
{
    /**
     * Разбивает содержимое CSV на строки, отбрасывая BOM и пустые строки в конце.
     *
     * @return list<string>
     */
    protected function csvLines(string $contents): array
    {
        $normalised = str_replace(["\xEF\xBB\xBF", "\r\n"], ['', "\n"], $contents);

        return array_values(array_filter(
            explode("\n", $normalised),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
