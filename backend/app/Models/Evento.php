<?php

namespace App\Models;

use App\Enums\StatusChaveamento;
use App\Enums\StatusEvento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'eventos';

    /**
     * Prazo entre o cancelamento e o apagamento definitivo. Mora aqui porque
     * tanto a tela (pelo `dias_para_expurgo`) quanto o comando de expurgo
     * precisam do mesmo numero, e duas copias divergiriam.
     */
    public const DIAS_PARA_EXPURGO = 30;

    /**
     * O que o organizador lê quando o chaveamento falha. O detalhe técnico vai
     * só para o log: ele não tem como agir sobre a causa.
     */
    public const ERRO_CHAVEAMENTO = 'Não foi possível gerar o chaveamento. '
        .'Tente de novo em alguns minutos e, se o problema continuar, procure o suporte.';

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
        'cancelado_em',
        'telefone_evento',
        'email_evento',
        'redes_sociais_evento',
        'chaveamento_status',
        'chaveamento_iniciado_em',
        'chaveamento_gerado_em',
        'chaveamento_publicado_em',
        'chaveamento_travado_em',
        'chaveamento_erro',
    ];

    // Vão no JSON do evento porque a interface do organizador decide por eles:
    // quais ações mostrar no cartão e na tela de chaveamento, e quais selos.
    protected $appends = [
        'ja_ocorreu',
        'inscricoes_abertas',
        'chaveamento_publicado',
        'chaveamento_travado',
        'dias_para_expurgo',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusEvento::class,
            'cancelado_em' => 'datetime',
            'data_inicio' => 'date:Y-m-d',
            'inscricoes_inicio' => 'datetime',
            'inscricoes_fim' => 'datetime',
            'taxa_inscricao' => 'decimal:2',
            'chaveamento_status' => StatusChaveamento::class,
            'chaveamento_iniciado_em' => 'datetime',
            'chaveamento_gerado_em' => 'datetime',
            'chaveamento_publicado_em' => 'datetime',
            'chaveamento_travado_em' => 'datetime',
        ];
    }

    /**
     * Cancelar um evento hoje nao e uma acao propria: o organizador troca o
     * campo Status no formulario de edicao, que cai no update generico. Manter
     * a regra no model, e nao no controller, cobre esse caminho, o seeder e
     * qualquer endpoint que venha depois.
     */
    protected static function booted(): void
    {
        static::saving(function (Evento $evento) {
            if ($evento->status === StatusEvento::Cancelado) {
                // Nao sobrescreve data ja gravada: a massa de demonstracao
                // semeia cancelamento antigo de proposito, para exercitar a
                // contagem do expurgo.
                $evento->cancelado_em ??= now();

                return;
            }

            // Evento que volta a ser rascunho ou publicado sai da fila do
            // expurgo, e a contagem recomeca se for cancelado de novo.
            $evento->cancelado_em = null;
        });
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

    public function inscricoes(): HasMany
    {
        return $this->hasMany(Inscricao::class);
    }

    public function lutas(): HasMany
    {
        return $this->hasMany(Luta::class);
    }

    public function atletasEmEspera(): HasMany
    {
        return $this->hasMany(AtletaEmEspera::class);
    }

    /**
     * Inscrição aberta considerando só status e janela de datas. O limite de
     * vagas é checado na confirmação de pagamento, não aqui.
     */
    public function inscricoesAbertas(): bool
    {
        return $this->status === StatusEvento::Publicado
            && now()->between($this->inscricoes_inicio, $this->inscricoes_fim);
    }

    /**
     * "Encerrado" é calculado (RF06), não um status gravado: cancelado ou com
     * data_inicio já no passado. Independente do selo de inscricoesAbertas().
     */
    public function estaEncerrado(): bool
    {
        return $this->status === StatusEvento::Cancelado
            || ($this->status === StatusEvento::Publicado && $this->data_inicio->lt(now()->startOfDay()));
    }

    /**
     * "Já ocorreu" é mais estrito que estaEncerrado(): publicado e com data no
     * passado, sem contar cancelados. É o que alimenta o cartel do perfil (RF08):
     * evento cancelado não teve lutas de verdade.
     */
    public function jaOcorreu(): bool
    {
        return $this->status === StatusEvento::Publicado
            && $this->data_inicio->lt(now()->startOfDay());
    }

    public function getJaOcorreuAttribute(): bool
    {
        return $this->jaOcorreu();
    }

    public function getInscricoesAbertasAttribute(): bool
    {
        return $this->inscricoesAbertas();
    }

    public function getChaveamentoPublicadoAttribute(): bool
    {
        return $this->chaveamentoPublicado();
    }

    public function getChaveamentoTravadoAttribute(): bool
    {
        return $this->chaveamentoTravado();
    }

    /**
     * O chaveamento esta congelado. Travar e um ato deliberado do organizador
     * depois de revisar o card: a partir dai nada que mude quem luta com quem
     * passa — nem refazer, nem confirmar ou cancelar luta, nem editar, nem
     * acrescentar ou remover casada. Para mexer, destrava antes.
     *
     * Ficam de fora, porque nao mudam a composicao do card: registrar o
     * resultado (sem isso a trava inviabilizaria o fluxo depois do evento),
     * divulgar e tirar do ar, e reabrir as inscricoes.
     */
    public function chaveamentoTravado(): bool
    {
        return $this->chaveamento_travado_em !== null;
    }

    /**
     * Quantos dias faltam para o evento cancelado ser apagado em definitivo.
     * Nulo quando o evento nao esta cancelado. Chega a zero, e nao a negativo,
     * quando o prazo venceu e o expurgo ainda nao rodou.
     */
    public function getDiasParaExpurgoAttribute(): ?int
    {
        if ($this->cancelado_em === null) {
            return null;
        }

        $expurgo = $this->cancelado_em->copy()->addDays(self::DIAS_PARA_EXPURGO)->startOfDay();

        return max(0, (int) now()->startOfDay()->diffInDays($expurgo, false));
    }

    /**
     * O chaveamento está divulgado ao público. Gerar não divulga: o organizador
     * revisa o card e publica quando quiser, e refazer o chaveamento tira do ar
     * de novo.
     */
    public function chaveamentoPublicado(): bool
    {
        return $this->chaveamento_status === StatusChaveamento::Concluido
            && $this->chaveamento_publicado_em !== null;
    }

    public function scopeJaOcorridos(Builder $query): Builder
    {
        return $query->where('status', StatusEvento::Publicado)
            ->whereDate('data_inicio', '<', now()->toDateString());
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('status', StatusEvento::Publicado)
            ->whereDate('data_inicio', '>=', now()->toDateString());
    }

    public function scopeRascunhos(Builder $query): Builder
    {
        return $query->where('status', StatusEvento::Rascunho);
    }

    public function scopeCancelados(Builder $query): Builder
    {
        return $query->where('status', StatusEvento::Cancelado);
    }

    /**
     * Cancelados que passaram do prazo e devem ser apagados em definitivo.
     * Usado pelo comando `eventos:expurgar-cancelados`.
     */
    public function scopeExpurgaveis(Builder $query, ?int $dias = null): Builder
    {
        return $query->cancelados()
            ->whereNotNull('cancelado_em')
            ->where('cancelado_em', '<=', now()->subDays($dias ?? self::DIAS_PARA_EXPURGO));
    }

    public function scopeEncerrados(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('status', StatusEvento::Cancelado)
                ->orWhere(function (Builder $query) {
                    $query->where('status', StatusEvento::Publicado)
                        ->whereDate('data_inicio', '<', now()->toDateString());
                });
        });
    }
}
