<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Perfil de acesso. O sistema foi simplificado para um único perfil: o gestor da escola, que administra
 * os cadastros da sua unidade e também registra o diário (aula, frequência e notas), inclusive offline.
 */
enum Papel: string
{
    case Gestor = 'gestor';

    public function rotulo(): string
    {
        return 'Gestor Escolar';
    }
}
