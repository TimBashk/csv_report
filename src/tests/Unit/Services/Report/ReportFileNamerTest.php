<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Report;

use App\Services\Report\ReportFileNamer;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class ReportFileNamerTest extends TestCase
{
    private ReportFileNamer $namer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->namer = new ReportFileNamer();
    }

    public function test_it_builds_the_name_required_by_the_specification(): void
    {
        $name = $this->namer->make(7, 42, CarbonImmutable::parse('2025-03-20 14:05:09'));

        $this->assertSame('report_7_42_2025-03-20_14-05-09.csv', $name);
    }

    public function test_the_manufacturer_id_comes_before_the_category_id(): void
    {
        $name = $this->namer->make(1, 2, CarbonImmutable::parse('2025-01-01 00:00:00'));

        $this->assertSame('report_1_2_2025-01-01_00-00-00.csv', $name);
    }

    public function test_time_parts_are_zero_padded(): void
    {
        $name = $this->namer->make(3, 4, CarbonImmutable::parse('2025-09-05 07:08:09'));

        $this->assertSame('report_3_4_2025-09-05_07-08-09.csv', $name);
    }

    public function test_the_name_always_matches_the_expected_pattern(): void
    {
        $name = $this->namer->make(1234, 5678, CarbonImmutable::parse('2030-12-31 23:59:59'));

        $this->assertMatchesRegularExpression(
            '/^report_\d+_\d+_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.csv$/',
            $name,
        );
    }
}
