<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $rp_id
 * @property int $rp_pid
 * @property \Illuminate\Support\Carbon $rp_start_datetime
 * @property float|null $rp_exec_time
 * @property int $ps_id
 * @property string|null $rp_file_save_path
 * @property-read ProcessStatus|null $status
 */
class ReportProcess extends Model
{
    use HasFactory;

    protected $table = 'report_process';

    protected $primaryKey = 'rp_id';

    public $timestamps = false;

    protected $fillable = [
        'rp_pid',
        'rp_start_datetime',
        'rp_exec_time',
        'ps_id',
        'rp_file_save_path',
    ];

    protected $casts = [
        'rp_pid' => 'integer',
        'rp_start_datetime' => 'datetime',
        'rp_exec_time' => 'float',
        'ps_id' => 'integer',
    ];

    /**
     * @return BelongsTo<ProcessStatus, ReportProcess>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(ProcessStatus::class, 'ps_id', 'ps_id');
    }
}
