@props(['titulo' => null])
<x-layouts.base :titulo="$titulo ?? null">
    <main class="flex min-h-full flex-col bg-white lg:grid lg:grid-cols-[1.1fr_1fr]">
        {{-- Painel da marca: faixa no topo (celular) ou coluna inteira (desktop) --}}
        <section class="relative overflow-hidden bg-marca-900 px-6 pt-10 pb-16 text-white lg:flex lg:items-center lg:justify-center lg:px-14 lg:py-12">
            <div aria-hidden="true" class="absolute -top-24 -right-24 size-72 rounded-full bg-marca-700/40"></div>
            <div aria-hidden="true" class="absolute -bottom-32 -left-20 size-96 rounded-full bg-marca-800/70"></div>

            <div class="relative flex items-center gap-3 lg:flex-col lg:gap-5 lg:text-center">
                <img src="/icons/icon.svg" alt="" class="size-11 rounded-xl bg-white p-1 lg:size-24 lg:rounded-3xl lg:p-2">
                <div>
                    <p class="font-bold leading-tight lg:text-3xl">Diário Escolar Municipal</p>
                    <p class="text-sm text-marca-100 lg:mt-1 lg:text-base">Secretaria Municipal de Educação</p>
                </div>
            </div>
        </section>

        {{-- Formulário: "folha" sobre a faixa no celular, coluna centralizada no desktop --}}
        <section class="relative -mt-8 flex flex-1 justify-center rounded-t-3xl bg-white px-6 pt-8 pb-10 lg:mt-0 lg:items-center lg:rounded-none lg:px-16">
            <div class="w-full max-w-sm">
                {{ $slot }}
            </div>
        </section>
    </main>
</x-layouts.base>
