<?php

declare(strict_types=1);

namespace Tests\Unit\DataTransferObjects;

use App\DataTransferObjects\ReportCriteria;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ReportCriteriaTest extends TestCase
{
    public function test_last_days_builds_an_inclusive_window_ending_today(): void
    {
        $criteria = ReportCriteria::lastDays(
            categoryId: 3,
            manufacturerId: 9,
            days: 7,
            now: CarbonImmutable::parse('2025-01-10 15:42:11'),
        );

        $this->assertSame(3, $criteria->categoryId);
        $this->assertSame(9, $criteria->manufacturerId);
        $this->assertSame('2025-01-04', $criteria->dateFrom->toDateString());
        $this->assertSame('2025-01-10', $criteria->dateTo->toDateString());
    }

    public function test_window_boundaries_are_truncated_to_midnight(): void
    {
        $criteria = ReportCriteria::lastDays(1, 1, 7, CarbonImmutable::parse('2025-06-30 23:59:59'));

        $this->assertSame('00:00:00', $criteria->dateFrom->toTimeString());
        $this->assertSame('00:00:00', $criteria->dateTo->toTimeString());
    }

    public function test_a_single_day_window_starts_and_ends_on_the_same_date(): void
    {
        $criteria = ReportCriteria::lastDays(1, 1, 1, CarbonImmutable::parse('2025-06-30'));

        $this->assertSame('2025-06-30', $criteria->dateFrom->toDateString());
        $this->assertSame('2025-06-30', $criteria->dateTo->toDateString());
    }
}
