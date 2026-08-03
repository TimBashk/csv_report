<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Models\ReportProcess;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportProcessDownloadTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = 'reports/report_1_1_2025-03-20_14-05-09.csv';

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProcessStatusSeeder::class);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake(config('report.disk'));
        $this->disk = $disk;
    }

    public function test_it_downloads_the_generated_file(): void
    {
        $this->disk->put(self::PATH, "manufacturer_name,product_name,price,price_date\nБош,Дрель,10.00,2025-03-18\n");
        $process = ReportProcess::factory()->completed(self::PATH)->create();

        $response = $this->get(route('processes.download', $process->rp_id));

        $response->assertOk();
        $response->assertDownload('report_1_1_2025-03-20_14-05-09.csv');
        $this->assertStringContainsString('Бош,Дрель,10.00,2025-03-18', $response->streamedContent());
    }

    public function test_an_unknown_process_returns_404(): void
    {
        $this->get(route('processes.download', 999))->assertNotFound();
    }

    public function test_a_failed_process_cannot_be_downloaded(): void
    {
        $this->disk->put(self::PATH, 'data');
        $process = ReportProcess::factory()->failed()->create(['rp_file_save_path' => self::PATH]);

        $this->get(route('processes.download', $process->rp_id))->assertNotFound();
    }

    public function test_a_running_process_cannot_be_downloaded(): void
    {
        $process = ReportProcess::factory()->create();

        $this->get(route('processes.download', $process->rp_id))->assertNotFound();
    }

    public function test_a_completed_process_without_a_stored_file_returns_404(): void
    {
        $process = ReportProcess::factory()->completed('reports/missing.csv')->create();

        $this->get(route('processes.download', $process->rp_id))->assertNotFound();
    }

    public function test_a_completed_process_with_a_null_path_returns_404(): void
    {
        $process = ReportProcess::factory()->completed()->create(['rp_file_save_path' => null]);

        $this->get(route('processes.download', $process->rp_id))->assertNotFound();
    }

    public function test_the_route_only_accepts_numeric_ids(): void
    {
        $this->get('/processes/..%2F..%2Fetc%2Fpasswd/download')->assertNotFound();
        $this->get('/processes/abc/download')->assertNotFound();
    }
}
