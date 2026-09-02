<?php

namespace App\Models\Configuration;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon|null $fecha_vencimiento
 * @property bool $is_activo
 * @property bool $is_close
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['fecha_vencimiento', 'is_activo', 'is_close'])]
class SubscriptionNotice extends Model
{
    protected function casts(): array
    {
        return [
            'fecha_vencimiento' => 'date',
            'is_activo' => 'boolean',
            'is_close' => 'boolean',
        ];
    }
}
