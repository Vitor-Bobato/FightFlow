<?php

namespace App\Models;

use App\Enums\MotivoEspera;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtletaEmEspera extends Model
{
    use HasFactory;

    protected $table = 'lista_espera';

    protected $fillable = [
        'evento_id',
        'inscricao_id',
        'motivo',
        'entrou_em',
    ];

    protected function casts(): array
    {
        return [
            'motivo' => MotivoEspera::class,
            'entrou_em' => 'datetime',
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function inscricao(): BelongsTo
    {
        return $this->belongsTo(Inscricao::class);
    }
}
