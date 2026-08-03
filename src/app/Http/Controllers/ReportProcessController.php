<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportProcessController
{
    public function __construct(
        private readonly ReportProcessRepositoryInterface $processes,
        private readonly FilesystemFactory $filesystem,
        private readonly Config $config,
    ) {
    }

    public function index(): View
    {
        return view('processes.index', [
            'processes' => $this->processes->paginate((int) $this->config->get('report.page_size')),
        ]);
    }

    public function download(int $reportProcess): StreamedResponse
    {
        $process = $this->processes->find($reportProcess);

        abort_if($process === null || ! $process->isDownloadable(), 404);

        $disk = $this->filesystem->disk($this->config->get('report.disk'));

        abort_unless($disk->exists((string) $process->filePath), 404);

        return $disk->download((string) $process->filePath, $process->fileName());
    }
}
