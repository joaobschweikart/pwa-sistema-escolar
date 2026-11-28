@props(['titulo' => null])
<x-layouts.base :titulo="$titulo ?? null">
    <main class="flex min-h-full flex-col bg-white lg:grid lg:grid-cols-[1.1fr_1fr]">
        {{-- Painel da marca: faixa no topo (celular) ou coluna inteira (desktop) --}}
        <section class="relative overflow-hidden bg-marca-900 px-6 pt-10 pb-16 text-white lg:flex lg:flex-col lg:justify-between lg:px-14 lg:py-12">
            <div aria-hidden="true" class="absolute -top-24 -right-24 size-72 rounded-full bg-marca-700/40"></div>
            <div aria-hidden="true" class="absolute -bottom-32 -left-20 size-96 rounded-full bg-marca-800/70"></div>

            <div class="relative flex items-center gap-3">
                <img src="/icons/icon.svg" alt="" class="size-11 rounded-xl bg-white p-1">
                <div>
                    <p class="font-bold leading-tight">Diário Escolar Municipal</p>
                    <p class="text-sm text-marca-100">Secretaria Municipal de Educação</p>
                </div>
            </div>

            <div class="relative mt-8 max-w-md lg:mt-0">
                <p class="text-2xl font-bold leading-tight lg:text-4xl">O diário de classe que continua funcionando quando a internet cai.</p>
                <ul class="mt-8 hidden space-y-5 lg:block">
                    @foreach ([
                        ['nuvem-off', 'Aula, chamada e notas registradas mesmo sem conexão'],
                        ['sincronizar', 'Sincronização automática quando a rede volta'],
                        ['auditoria', 'Notas auditadas e conflitos decididos pelo gestor'],
                    ] as [$icone, $texto])
                        <li class="flex items-center gap-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-marca-700">
                                <x-icone :nome="$icone" class="size-5" />
                            </span>
                            <span class="text-marca-50">{{ $texto }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative hidden text-sm text-marca-100 lg:block">Práticas Extensionistas IV · UNOESC</p>
        </section>

        {{-- Formulário: "folha" sobre a faixa no celular, coluna centralizada no desktop --}}
        <section class="relative -mt-8 flex flex-1 justify-center rounded-t-3xl bg-white px-6 pt-8 pb-10 lg:mt-0 lg:items-center lg:rounded-none lg:px-16">
            <div class="w-full max-w-sm">
                {{ $slot }}
            </div>
        </section>
    </main>
</x-layouts.base>
