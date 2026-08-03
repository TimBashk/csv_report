<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DataTransferObjects\NewReportProcess;
use App\DataTransferObjects\ReportProcessListItem;
use App\DataTransferObjects\ReportProcessOutcome;
use App\Models\ReportProcess;
use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReportProcessRepository implements ReportProcessRepositoryInterface
{
    public function create(NewReportProcess $process): int
    {
        $model = ReportProcess::query()->create([
            'rp_pid' => $process->pid,
            'rp_start_datetime' => $process->startedAt,
            'ps_id' => $process->status->value,
        ]);

        return (int) $model->rp_id;
    }

    public function updateOutcome(int $reportProcessId, ReportProcessOutcome $outcome): void
    {
        ReportProcess::query()
            ->whereKey($reportProcessId)
            ->update([
                'ps_id' => $outcome->status->value,
                'rp_exec_time' => $outcome->execTime,
                'rp_file_save_path' => $outcome->filePath,
            ]);
    }

    /**
     * @return LengthAwarePaginator<ReportProcessListItem>
     */
    public function paginate(int $perPage): LengthAwarePaginator
    {
        /** @var \Illuminate\Pagination\LengthAwarePaginator<ReportProcess> $paginator */
        $paginator = ReportProcess::query()
            ->with('status')
            ->orderByDesc('rp_start_datetime')
            ->orderByDesc('rp_id')
            ->paginate($perPage);

        /** @var LengthAwarePaginator<ReportProcessListItem> $items */
        $items = $paginator->through(
            static fn (ReportProcess $process): ReportProcessListItem => ReportProcessListItem::fromModel($process),
        );

        return $items;
    }

    public function find(int $reportProcessId): ?ReportProcessListItem
    {
        $process = ReportProcess::query()->with('status')->find($reportProcessId);

        return $process === null ? null : ReportProcessListItem::fromModel($process);
    }
}
