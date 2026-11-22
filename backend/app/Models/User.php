<?php

namespace App\Models;

use App\Enums\Sexo;
use App\Enums\TipoConta;
use App\Support\Cpf;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'tipo_conta',
        'cpf',
        'telefone',
        'data_nascimento',
        'sexo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'cpf',
        'cpf_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tipo_conta' => TipoConta::class,
            'data_nascimento' => 'date:Y-m-d',
            'sexo' => Sexo::class,
        ];
    }

    /**
     * O CPF é guardado criptografado na coluna `cpf` (RNF04) e, ao ser atribuído,
     * também alimenta o blind index `cpf_hash` — o HMAC determinístico que
     * sustenta a unicidade e a busca, já que a coluna cifrada não é pesquisável.
     * As duas colunas são escritas juntas para nunca ficarem fora de sincronia.
     */
    protected function cpf(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Crypt::decryptString($value),
            set: fn (?string $value) => $value === null ? ['cpf' => null, 'cpf_hash' => null] : [
                'cpf' => Crypt::encryptString(Cpf::apenasDigitos($value)),
                'cpf_hash' => Cpf::hash($value),
            ],
        );
    }

    /**
     * CPF, data de nascimento e sexo travam na primeira inscrição como atleta,
     * de qualquer status: identificam quem competiu, e o sexo define a
     * categoria de peso de cada inscrição feita.
     */
    public function identificacaoTravada(): bool
    {
        return Inscricao::where('atleta_id', $this->id)->exists();
    }

    public function atletas()
    {
        return $this->belongsToMany(User::class, 'responsavel_atleta', 'responsavel_id', 'atleta_id')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    public function responsaveis()
    {
        return $this->belongsToMany(User::class, 'responsavel_atleta', 'atleta_id', 'responsavel_id')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
