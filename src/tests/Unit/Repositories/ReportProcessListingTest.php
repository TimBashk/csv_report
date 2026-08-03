<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\DataTransferObjects\ReportProcessListItem;
use App\Enums\ProcessStatusEnum;
use App\Models\ReportProcess;
use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use Carbon\CarbonImmutable;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Чтение из репозитория журнала для страницы контроля.
 */
class ReportProcessListingTest extends TestCase
{
    use RefreshDatabase;

    private ReportProcessRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessStatusSeeder::class);
        $this->repository = $this->app->make(ReportProcessRepositoryInterface::class);
    }

    public function test_paginate_maps_models_to_list_items(): void
    {
        ReportProcess::factory()->completed('reports/a.csv')->create([
            'rp_pid' => 4242,
            'rp_start_datetime' => CarbonImmutable::parse('2025-03-20 14:05:09'),
            'rp_exec_time' => 2.5,
        ]);

        $page = $this->repository->paginate(25);
        $item = $page->items()[0];

        $this->assertInstanceOf(ReportProcessListItem::class, $item);
        $this->assertSame(4242, $item->pid);
        $this->assertSame('2025-03-20 14:05:09', $item->startedAt->format('Y-m-d H:i:s'));
        $this->assertSame(2.5, $item->execTime);
        $this->assertSame(ProcessStatusEnum::Completed->value, $item->statusId);
        $this->assertSame(ProcessStatusEnum::Completed->label(), $item->statusName);
        $this->assertSame('reports/a.csv', $item->filePath);
        $this->assertSame('a.csv', $item->fileName());
        $this->assertTrue($item->isDownloadable());
        $this->assertFalse($item->hasFailed());
    }

    public function test_paginate_orders_newest_first(): void
    {
        ReportProcess::factory()->create([
            'rp_pid' => 1,
            'rp_start_datetime' => CarbonImmutable::parse('2025-03-19 10:00:00'),
        ]);
        ReportProcess::factory()->create([
            'rp_pid' => 2,
            'rp_start_datetime' => CarbonImmutable::parse('2025-03-20 10:00:00'),
        ]);

        $items = $this->repository->paginate(25)->items();

        $this->assertSame([2, 1], array_map(
            static fn (ReportProcessListItem $item): int => $item->pid,
            $items,
        ));
    }

    public function test_paginate_respects_the_page_size(): void
    {
        ReportProcess::factory()->count(5)->create();

        $page = $this->repository->paginate(2);

        $this->assertCount(2, $page->items());
        $this->assertSame(5, $page->total());
        $this->assertSame(3, $page->lastPage());
    }

    public function test_find_returns_the_requested_entry(): void
    {
        $process = ReportProcess::factory()->failed()->create();

        $item = $this->repository->find($process->rp_id);

        $this->assertInstanceOf(ReportProcessListItem::class, $item);
        $this->assertSame($process->rp_id, $item->id);
        $this->assertTrue($item->hasFailed());
        $this->assertFalse($item->isDownloadable());
        $this->assertNull($item->fileName());
    }

    public function test_find_returns_null_for_an_unknown_entry(): void
    {
        $this->assertNull($this->repository->find(999));
    }
}
