<x-layouts::app :title="__('Dashboard')">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                {{ __('Bienvenido,') }} {{ auth()->user()->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Panel de administración') }}
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <a
                href="{{ route('receipts.create') }}"
                wire:navigate
                class="group flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white">
                    <flux:icon.document-text class="size-5" />
                </div>
                <div>
                    <div class="font-semibold text-slate-900 dark:text-white">{{ __('Generar recibo') }}</div>
                    <div class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                        {{ __('Registra un pago y genera el comprobante.') }}
                    </div>
                </div>
                <div class="mt-auto text-xs font-medium text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300">
                    {{ __('Ir al formulario') }} &rarr;
                </div>
            </a>

            <a
                href="{{ route('reports.defaulters') }}"
                wire:navigate
                class="group flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-600 text-white">
                    <flux:icon.chart-bar class="size-5" />
                </div>
                <div>
                    <div class="font-semibold text-slate-900 dark:text-white">{{ __('Reporte de morosos') }}</div>
                    <div class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                        {{ __('Consulta qué unidades han pagado su mantenimiento.') }}
                    </div>
                </div>
                <div class="mt-auto text-xs font-medium text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300">
                    {{ __('Ver reporte') }} &rarr;
                </div>
            </a>

            <a
                href="{{ route('receipts.index') }}"
                wire:navigate
                class="group flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white">
                    <flux:icon.archive-box class="size-5" />
                </div>
                <div>
                    <div class="font-semibold text-slate-900 dark:text-white">{{ __('Gestionar recibos') }}</div>
                    <div class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                        {{ __('Consulta, edita o elimina recibos generados.') }}
                    </div>
                </div>
                <div class="mt-auto text-xs font-medium text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300">
                    {{ __('Ver recibos') }} &rarr;
                </div>
            </a>

            <a
                href="{{ route('buildings.index') }}"
                wire:navigate
                class="group flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-600 text-white">
                    <flux:icon.building-office-2 class="size-5" />
                </div>
                <div>
                    <div class="font-semibold text-slate-900 dark:text-white">{{ __('Gestionar edificios') }}</div>
                    <div class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                        {{ __('Crea, edita o elimina edificios del condominio.') }}
                    </div>
                </div>
                <div class="mt-auto text-xs font-medium text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300">
                    {{ __('Ver edificios') }} &rarr;
                </div>
            </a>

            <a
                href="{{ route('units.index') }}"
                wire:navigate
                class="group flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-600 text-white">
                    <flux:icon.home-modern class="size-5" />
                </div>
                <div>
                    <div class="font-semibold text-slate-900 dark:text-white">{{ __('Gestionar unidades') }}</div>
                    <div class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                        {{ __('Crea, edita o elimina unidades del condominio.') }}
                    </div>
                </div>
                <div class="mt-auto text-xs font-medium text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300">
                    {{ __('Ver unidades') }} &rarr;
                </div>
            </a>
        </div>
    </div>
</x-layouts::app>
