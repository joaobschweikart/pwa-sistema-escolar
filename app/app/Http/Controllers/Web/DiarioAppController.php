<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Diário (app shell da PWA): aula, frequência e notas das turmas da escola. Os dados vêm da API e ficam
 * no IndexedDB, por isso a mesma página abre com ou sem conexão.
 */
class DiarioAppController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return view('diario.app', ['usuario' => $usuario]);
    }
}
