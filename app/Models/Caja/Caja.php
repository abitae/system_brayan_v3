<?php

namespace App\Models\Caja;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property float $monto_apertura
 * @property float $monto_cierre
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property User $user
 * @property Collection<int, EntryCaja> $entries
 * @property Collection<int, ExitCaja> $exits
 */
#[Fillable(['user_id', 'monto_apertura', 'monto_cierre', 'isActive'])]
class Caja extends Model
{
    protected function casts(): array
    {
        return [
            'isActive' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<EntryCaja, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(EntryCaja::class);
    }

    /**
     * @return HasMany<ExitCaja, $this>
     */
    public function exits(): HasMany
    {
        return $this->hasMany(ExitCaja::class);
    }
}
