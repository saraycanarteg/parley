<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('intentos_login')]
#[Fillable(['identificador', 'ip', 'exitoso'])]
class IntentoLogin extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'exitoso' => 'boolean',
        ];
    }
}
