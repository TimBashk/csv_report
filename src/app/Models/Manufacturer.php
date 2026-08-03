<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $manufacturer_id
 * @property string $manufacturer_name
 */
class Manufacturer extends Model
{
    use HasFactory;

    protected $table = 'manufacturer';

    protected $primaryKey = 'manufacturer_id';

    public $timestamps = false;

    protected $fillable = [
        'manufacturer_name',
    ];

}
