<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Disciplina de uma turma: é a unidade do diário (aulas, frequência, avaliações e notas).
 *
 * @property int $id
 * @property int $turma_id
 * @property int $disciplina_id
 * @property-read Turma $turma
 * @property-read Disciplina $disciplina
 */
class Alocacao extends Model
{
    protected $table = 'alocacoes';

    protected $fillable = ['turma_id', 'disciplina_id'];

    /** @return BelongsTo<Turma, $this> */
    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    /** @return BelongsTo<Disciplina, $this> */
    public function disciplina(): BelongsTo
    {
        return $this->belongsTo(Disciplina::class);
    }

    /** @return HasMany<Aula, $this> */
    public function aulas(): HasMany
    {
        return $this->hasMany(Aula::class);
    }

    /** @return HasMany<Avaliacao, $this> */
    public function avaliacoes(): HasMany
    {
        return $this->hasMany(Avaliacao::class);
    }

    public function descricao(): string
    {
        return "{$this->turma->nome} · {$this->disciplina->nome}";
    }

    /**
     * @param  Builder<Alocacao>  $query
     * @return Builder<Alocacao>
     */
    public function scopeVisiveisPara(Builder $query, User $usuario): Builder
    {
        return $query->whereHas('turma', fn (Builder $q) => $q->where('escola_id', $usuario->escola_id));
    }
}
