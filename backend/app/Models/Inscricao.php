<?php

namespace App\Models;

use App\Enums\StatusInscricao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inscricao extends Model
{
    use HasFactory;

    protected $table = 'inscricoes';

    protected $fillable = [
        'evento_id',
        'atleta_id',
        'inscrito_por_id',
        'modalidade_id',
        'categoria_peso_id',
        'status',
        'aceite_termo_aptidao',
        'data_inscricao',
        'academia_declarada',
        'valor_taxa',
        'pagamento_confirmado_em',
        'cancelada_em',
        'cancelada_por_id',
        'motivo_cancelamento',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusInscricao::class,
            'aceite_termo_aptidao' => 'boolean',
            'data_inscricao' => 'datetime',
            'valor_taxa' => 'decimal:2',
            'pagamento_confirmado_em' => 'datetime',
            'cancelada_em' => 'datetime',
        ];
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function atleta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atleta_id');
    }

    public function inscritoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inscrito_por_id');
    }

    public function modalidade(): BelongsTo
    {
        return $this->belongsTo(Modalidade::class);
    }

    public function categoriaPeso(): BelongsTo
    {
        return $this->belongsTo(CategoriaPeso::class);
    }

    public function canceladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelada_por_id');
    }
}
