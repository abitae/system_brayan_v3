<?php

namespace App\Models\Frontend;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string $select
 * @property string $message
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'select', 'message', 'isActive'])]
class Message extends Model
{
    protected function casts(): array
    {
        return [
            'isActive' => 'boolean',
        ];
    }
}
