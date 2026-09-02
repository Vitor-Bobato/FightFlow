<?php

namespace App\Models;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusLuta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Luta extends Model
{
    use HasFactory;

    protected $table = 'lutas';

    protected $fillable = [
        'evento_id',
        'inscricao_a_id',
        'inscricao_b_id',
        'modalidade_id',
        'categoria_peso_id',
        'diferenca_cartel',
        'origem',
        'status',
        'resultado',
        'motivo_cancelamento',
        'motivo_cancelamento_outro',
    ];

    protected function casts(): array
    {
        return [
            'origem' => OrigemLuta::class,
            'status' => StatusLuta::class,
            'resultado' => ResultadoLuta::class,
            'motivo_cancelamento' => MotivoCancelamentoLuta::class,
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function inscricaoA(): BelongsTo
    {
        return $this->belongsTo(Inscricao::class, 'inscricao_a_id');
    }

    public function inscricaoB(): BelongsTo
    {
        return $this->belongsTo(Inscricao::class, 'inscricao_b_id');
    }

    public function modalidade(): BelongsTo
    {
        return $this->belongsTo(Modalidade::class);
    }

    public function categoriaPeso(): BelongsTo
    {
        return $this->belongsTo(CategoriaPeso::class);
    }
}
