<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\CarModelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $brand_uuid
 * @property-read Brand|null $brand
 * @property string $uuid
 * @property string $name
 * @property string $image
 * @property int $doors
 * @property int $seats
 * @property bool $airbags
 * @property bool $abs
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class CarModel extends Model
{
    /** @use HasFactory<CarModelFactory> */
    use HasFactory;

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['uuid', 'brand_uuid', 'name', 'image', 'doors', 'seats', 'airbags', 'abs'];

    protected static function booted(): void
    {
        static::creating(static function (self $carModel): void {
            if (empty($carModel->uuid)) {
                $carModel->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_uuid', 'uuid');
    }

    /** @return HasMany<Car, $this> */
    public function cars(): HasMany
    {
        return $this->hasMany(Car::class, 'car_model_uuid', 'uuid');
    }
}
