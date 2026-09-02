<?php

namespace App\Models;

use App\Enums\Sexo;
use App\Enums\TipoConta;
use App\Support\Cpf;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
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
        'cartel',
        'vitorias',
        'derrotas',
        'empates',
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
            'cpf' => 'encrypted',
            'tipo_conta' => TipoConta::class,
            'data_nascimento' => 'date',
            'sexo' => Sexo::class,
            'cartel' => 'integer',
            'vitorias' => 'integer',
            'derrotas' => 'integer',
            'empates' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // O CPF fica criptografado na coluna `cpf`; `cpf_hash` é o blind index
        // determinístico que sustenta a unicidade e a busca (RNF04).
        static::saving(function (User $user) {
            if ($user->isDirty('cpf')) {
                $user->cpf_hash = Cpf::hash($user->cpf);
            }
        });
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
