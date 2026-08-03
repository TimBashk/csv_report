<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Enums\ProcessStatusEnum;
use App\Models\ProcessStatus;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ProcessStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_process_status_seeder_creates_every_status(): void
    {
        $this->seed(ProcessStatusSeeder::class);

        $this->assertDatabaseCount('process_status', count(ProcessStatusEnum::cases()));

        foreach (ProcessStatusEnum::cases() as $case) {
            $this->assertDatabaseHas('process_status', [
                'ps_id' => $case->value,
                'ps_name' => $case->label(),
            ]);
        }
    }

    public function test_process_status_seeder_is_idempotent(): void
    {
        $this->seed(ProcessStatusSeeder::class);
        $this->seed(ProcessStatusSeeder::class);

        $this->assertSame(count(ProcessStatusEnum::cases()), ProcessStatus::query()->count());
    }

    public function test_catalog_seeder_fills_manufacturers_products_and_prices(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('manufacturer', 5);
        $this->assertDatabaseCount('product', 20);
        $this->assertDatabaseCount('price', 280);
    }
}
