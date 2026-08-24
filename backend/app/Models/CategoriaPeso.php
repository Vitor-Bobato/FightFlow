<?php

namespace App\Models;

use App\Enums\Sexo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CategoriaPeso extends Model
{
    protected $table = 'categorias_peso';

    protected $fillable = [
        'nome',
        'peso_minimo_kg',
        'peso_maximo_kg',
        'sexo',
        'faixa_etaria',
        'evento_personalizado_id',
    ];

    protected function casts(): array
    {
        return [
            'sexo' => Sexo::class,
            'peso_minimo_kg' => 'decimal:1',
            'peso_maximo_kg' => 'decimal:1',
        ];
    }

    public function eventoPersonalizado(): BelongsTo
    {
        return $this->belongsTo(Evento::class, 'evento_personalizado_id');
    }

    public function eventos(): BelongsToMany
    {
        return $this->belongsToMany(Evento::class, 'evento_categoria_peso')->withTimestamps();
    }
}
