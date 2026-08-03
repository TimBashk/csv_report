<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProcessStatusEnum;
use App\Models\ProcessStatus;
use Illuminate\Database\Seeder;

class ProcessStatusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ProcessStatusEnum::cases() as $case) {
            ProcessStatus::query()->updateOrCreate(
                ['ps_id' => $case->value],
                ['ps_name' => $case->label()],
            );
        }
    }
}
