<?php

/* Foto de evidencia de un registro de medio ambiente */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidencia extends Model
{
    protected $table = 'sse_evidencias';

    protected $fillable = ['ruta', 'nombre_original'];

    public function registro(): BelongsTo
    {
        return $this->belongsTo(Registro::class, 'registro_id');
    }
}
