<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProcessStatusEnum;
use App\Models\ReportProcess;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportProcess>
 */
class ReportProcessFactory extends Factory
{
    protected $model = ReportProcess::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rp_pid' => $this->faker->numberBetween(100, 99999),
            'rp_start_datetime' => $this->faker->dateTimeBetween('-7 days', 'now'),
            'rp_exec_time' => null,
            'ps_id' => ProcessStatusEnum::Started->value,
            'rp_file_save_path' => null,
        ];
    }

    public function completed(?string $filePath = null): self
    {
        return $this->state(fn (): array => [
            'ps_id' => ProcessStatusEnum::Completed->value,
            'rp_exec_time' => $this->faker->randomFloat(3, 0.1, 30),
            'rp_file_save_path' => $filePath ?? 'reports/report_1_1_2025-01-01_00-00-00.csv',
        ]);
    }

    public function failed(): self
    {
        return $this->state(fn (): array => [
            'ps_id' => ProcessStatusEnum::Failed->value,
            'rp_exec_time' => $this->faker->randomFloat(3, 0.1, 30),
            'rp_file_save_path' => null,
        ]);
    }
}
