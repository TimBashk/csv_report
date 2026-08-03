<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\GenerateReportAction;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Services\Report\Contracts\CsvReportServiceInterface;
use App\Services\Report\Contracts\ReportProcessServiceInterface;
use App\Services\Report\CsvReportService;
use App\Services\Report\ReportFileNamer;
use App\Services\Report\ReportProcessService;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class ReportServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ReportProcessServiceInterface::class => ReportProcessService::class,
    ];

    public function register(): void
    {
        $this->app->bind(GenerateReportAction::class, function (Application $app): GenerateReportAction {
            /** @var \Illuminate\Config\Repository $config */
            $config = $app->make('config');

            return new GenerateReportAction(
                reports: $app->make(ReportRepositoryInterface::class),
                csv: $app->make(CsvReportServiceInterface::class),
                processes: $app->make(ReportProcessServiceInterface::class),
                periodDays: (int) $config->get('report.period_days'),
            );
        });

        $this->app->bind(CsvReportServiceInterface::class, function (Application $app): CsvReportService {
            /** @var \Illuminate\Config\Repository $config */
            $config = $app->make('config');

            /** @var FilesystemFactory $filesystem */
            $filesystem = $app->make(FilesystemFactory::class);

            return new CsvReportService(
                disk: $filesystem->disk($config->get('report.disk')),
                namer: $app->make(ReportFileNamer::class),
                directory: (string) $config->get('report.directory'),
                delimiter: (string) $config->get('report.csv.delimiter'),
                withBom: (bool) $config->get('report.csv.bom'),
            );
        });
    }
}
