<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Modalidade extends Model
{
    protected $table = 'modalidades';

    protected $fillable = [
        'nome',
    ];

    public function eventos(): BelongsToMany
    {
        return $this->belongsToMany(Evento::class, 'evento_modalidade')->withTimestamps();
    }
}
