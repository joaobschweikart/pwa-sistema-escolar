<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Gestao;

use App\Domain\Shared\Papel;
use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Cadastro de usuários: os gestores da escola de quem está logado.
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);
        $usuario = $this->usuario($request);

        return view('gestao.usuarios.index', [
            'usuarios' => User::query()
                ->visiveisPara($usuario)
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('gestao.usuarios.form', $this->dadosFormulario($request, new User(['papel' => Papel::Gestor, 'ativo' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        User::query()->create($this->validar($request));

        return redirect()->route('gestao.usuarios.index')->with('status', 'Usuário cadastrado.');
    }

    public function edit(Request $request, User $usuario): View
    {
        $this->authorize('update', $usuario);

        return view('gestao.usuarios.form', $this->dadosFormulario($request, $usuario));
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $this->authorize('update', $usuario);
        $dados = $this->validar($request, $usuario);
        if (empty($dados['password'])) {
            unset($dados['password']);
        }
        $usuario->update($dados);

        if (! $usuario->ativo) {
            $usuario->tokens()->delete();
        }

        return redirect()->route('gestao.usuarios.index')->with('status', 'Usuário atualizado.');
    }

    public function destroy(User $usuario): RedirectResponse
    {
        $this->authorize('delete', $usuario);

        try {
            $usuario->tokens()->delete();
            $usuario->delete();
        } catch (QueryException) {
            return back()->withErrors(['geral' => 'O usuário já tem lançamentos no diário. Desative-o em vez de excluí-lo.']);
        }

        return redirect()->route('gestao.usuarios.index')->with('status', 'Usuário excluído.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?User $alvo = null): array
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($alvo?->id)],
            'matricula_funcional' => ['nullable', 'string', 'max:30'],
            'password' => [$alvo === null ? 'required' : 'nullable', Password::min(8)->letters()->numbers()],
            'ativo' => ['boolean'],
        ]);

        // Perfil único: todo usuário é gestor da mesma escola de quem o cadastra
        $dados['papel'] = Papel::Gestor;
        $dados['escola_id'] = $this->usuario($request)->escola_id;
        $dados['ativo'] = $request->boolean('ativo');

        return $dados;
    }

    /** @return array<string, mixed> */
    private function dadosFormulario(Request $request, User $alvo): array
    {
        return ['alvo' => $alvo];
    }

    private function usuario(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
