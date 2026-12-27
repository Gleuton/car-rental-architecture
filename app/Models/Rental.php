<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\RentalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $uuid
 * @property string $car_uuid
 * @property-read Car|null $car
 * @property string $client_uuid
 * @property-read Client|null $client
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $day_price_cents
 * @property string $status
 * @property int|null $initial_km
 * @property Carbon|null $picked_up_at
 * @property int|null $final_km
 * @property Carbon|null $returned_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Rental extends Model
{
    /** @use HasFactory<RentalFactory> */
    use HasFactory;

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'car_uuid',
        'client_uuid',
        'start_date',
        'end_date',
        'day_price_cents',
        'status',
        'initial_km',
        'picked_up_at',
        'final_km',
        'returned_at',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $rental): void {
            if (empty($rental->uuid)) {
                $rental->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'picked_up_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    /** @return BelongsTo<Car, $this> */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_uuid', 'uuid');
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_uuid', 'uuid');
    }
}
