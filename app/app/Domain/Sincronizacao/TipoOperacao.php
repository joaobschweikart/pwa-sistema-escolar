<?php

declare(strict_types=1);

namespace App\Domain\Sincronizacao;

enum TipoOperacao: string
{
    case RegistrarAula = 'aula.registrar';
    case RegistrarFrequencia = 'frequencia.registrar';
    case LancarNota = 'nota.lancar';
}
