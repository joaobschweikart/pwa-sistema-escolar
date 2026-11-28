<x-layouts.guest titulo="Entrar">
    <p class="text-sm font-semibold tracking-wide text-marca-700 uppercase">Acesso ao sistema</p>
    <h1 class="mt-1 text-2xl font-bold text-slate-900">Bem-vindo de volta</h1>
    <p class="mt-1 text-sm text-slate-600">Entre com o e-mail cadastrado pela Secretaria de Educação.</p>

    <div class="mt-6">
        <x-mensagens />
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-campo nome="email" rotulo="E-mail" tipo="email" autocomplete="username" inputmode="email" autofocus obrigatorio />
        <x-campo nome="password" rotulo="Senha" tipo="password" autocomplete="current-password" obrigatorio />
        <label class="flex min-h-11 items-center gap-3 text-sm text-slate-700">
            <input type="checkbox" name="lembrar" value="1" checked class="size-5 rounded border-slate-300 accent-marca-700">
            Manter conectado neste dispositivo
        </label>
        <button type="submit" class="btn-primario w-full">Entrar</button>
    </form>

    <div class="mt-6 flex gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
        <x-icone nome="usuarios" class="size-5 shrink-0 text-marca-700" />
        <p>Esqueceu a senha? Peça ao gestor da sua escola para redefini-la.</p>
    </div>
</x-layouts.guest>
