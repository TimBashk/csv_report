<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Enums\ProcessStatusEnum;
use App\Models\ReportProcess;
use Carbon\CarbonImmutable;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportProcessPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessStatusSeeder::class);
    }

    public function test_the_page_is_available_and_carries_the_required_title(): void
    {
        $this->get(route('processes.index'))
            ->assertOk()
            ->assertSee('Контроль выполнения процессов');
    }

    public function test_the_root_url_redirects_to_the_control_page(): void
    {
        $this->get('/')->assertRedirect('/processes');
    }

    public function test_it_shows_every_required_column(): void
    {
        $this->get(route('processes.index'))
            ->assertSee('Дата процесса')
            ->assertSee('Время запуска')
            ->assertSee('Время выполнения')
            ->assertSee('Идентификатор процесса')
            ->assertSee('Статус процесса')
            ->assertSee('Имя файла');
    }

    public function test_it_lists_the_journal_entries(): void
    {
        ReportProcess::factory()->completed('reports/report_1_1_2025-03-20_14-05-09.csv')->create([
            'rp_pid' => 4242,
            'rp_start_datetime' => CarbonImmutable::parse('2025-03-20 14:05:09'),
            'rp_exec_time' => 2.5,
        ]);

        $this->get(route('processes.index'))
            ->assertSee('20.03.2025')
            ->assertSee('14:05:09')
            ->assertSee('2.500 с')
            ->assertSee('4242')
            ->assertSee(ProcessStatusEnum::Completed->label())
            ->assertSee('report_1_1_2025-03-20_14-05-09.csv');
    }

    public function test_a_failed_process_row_is_highlighted(): void
    {
        ReportProcess::factory()->failed()->create(['rp_pid' => 111]);

        $this->get(route('processes.index'))
            ->assertSee('class="process-failed"', false)
            ->assertSee(ProcessStatusEnum::Failed->label());
    }

    public function test_a_successful_process_row_is_not_highlighted(): void
    {
        ReportProcess::factory()->completed()->create();

        $this->get(route('processes.index'))->assertDontSee('class="process-failed"', false);
    }

    public function test_only_completed_processes_expose_a_download_link(): void
    {
        $completed = ReportProcess::factory()->completed()->create();
        $failed = ReportProcess::factory()->failed()->create();
        $running = ReportProcess::factory()->create();

        $response = $this->get(route('processes.index'));

        $response->assertSee(route('processes.download', $completed->rp_id), false);
        $response->assertDontSee(route('processes.download', $failed->rp_id), false);
        $response->assertDontSee(route('processes.download', $running->rp_id), false);
    }

    public function test_a_completed_process_without_a_file_has_no_link(): void
    {
        $process = ReportProcess::factory()->completed()->create(['rp_file_save_path' => null]);

        $this->get(route('processes.index'))
            ->assertDontSee(route('processes.download', $process->rp_id), false);
    }

    public function test_a_running_process_shows_a_dash_instead_of_the_execution_time(): void
    {
        ReportProcess::factory()->create(['rp_exec_time' => null]);

        $this->get(route('processes.index'))
            ->assertSee(ProcessStatusEnum::Started->label())
            ->assertSee('—');
    }

    public function test_an_empty_journal_shows_a_placeholder(): void
    {
        $this->get(route('processes.index'))->assertSee('Процессы ещё не запускались.');
    }

    public function test_entries_are_ordered_newest_first(): void
    {
        $older = ReportProcess::factory()->create([
            'rp_pid' => 1000,
            'rp_start_datetime' => CarbonImmutable::parse('2025-03-19 10:00:00'),
        ]);
        $newer = ReportProcess::factory()->create([
            'rp_pid' => 2000,
            'rp_start_datetime' => CarbonImmutable::parse('2025-03-20 10:00:00'),
        ]);

        $content = (string) $this->get(route('processes.index'))->getContent();

        $this->assertLessThan(
            strpos($content, (string) $older->rp_pid),
            strpos($content, (string) $newer->rp_pid),
        );
    }

    public function test_the_list_is_paginated(): void
    {
        config()->set('report.page_size', 2);

        ReportProcess::factory()->count(3)->create();

        $this->get(route('processes.index'))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('Страница 1 из 2')
            ->assertSee('Вперёд');
    }

    public function test_the_pagination_block_is_hidden_on_a_single_page(): void
    {
        ReportProcess::factory()->count(2)->create();

        $this->get(route('processes.index'))
            ->assertOk()
            ->assertDontSee('class="pagination"', false);
    }
}
