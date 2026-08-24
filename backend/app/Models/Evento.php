<?php

namespace App\Models;

use App\Enums\StatusEvento;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evento extends Model
{
    use HasFactory;

    protected $table = 'eventos';

    protected $fillable = [
        'organizador_id',
        'nome',
        'descricao',
        'local',
        'data_inicio',
        'inscricoes_inicio',
        'inscricoes_fim',
        'limite_vagas',
        'taxa_inscricao',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusEvento::class,
            'data_inicio' => 'date',
            'inscricoes_inicio' => 'datetime',
            'inscricoes_fim' => 'datetime',
            'taxa_inscricao' => 'decimal:2',
        ];
    }

    public function organizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizador_id');
    }

    public function modalidades(): BelongsToMany
    {
        return $this->belongsToMany(Modalidade::class, 'evento_modalidade')->withTimestamps();
    }

    public function categoriasPeso(): BelongsToMany
    {
        return $this->belongsToMany(CategoriaPeso::class, 'evento_categoria_peso')->withTimestamps();
    }

    public function categoriasPersonalizadas(): HasMany
    {
        return $this->hasMany(CategoriaPeso::class, 'evento_personalizado_id');
    }

    /**
     * Inscrição aberta considerando só status e janela de datas.
     * Não checa limite_vagas ainda, depende da tabela de inscrições do RF07.
     */
    public function inscricoesAbertas(): bool
    {
        return $this->status === StatusEvento::Publicado
            && now()->between($this->inscricoes_inicio, $this->inscricoes_fim);
    }
}
