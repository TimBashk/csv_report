<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $price_id
 * @property int $product_id
 * @property string $price
 * @property \Illuminate\Support\Carbon $price_date
 */
class Price extends Model
{
    use HasFactory;

    protected $table = 'price';

    protected $primaryKey = 'price_id';

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'price',
        'price_date',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'price_date' => 'date',
    ];

}
