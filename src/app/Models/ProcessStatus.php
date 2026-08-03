<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $ps_id
 * @property string $ps_name
 */
class ProcessStatus extends Model
{
    protected $table = 'process_status';

    protected $primaryKey = 'ps_id';

    public $timestamps = false;

    protected $fillable = [
        'ps_id',
        'ps_name',
    ];

}
