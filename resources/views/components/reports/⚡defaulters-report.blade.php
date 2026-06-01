<?php

use App\Models\Community;
use App\Models\Payment;
use App\Models\Unit;
use Livewire\Component;

new class extends Component
{
    public ?string $period = null;

    public array $buildings = [];
    public array $report = [];
    public bool $loaded = false;

    public function mount(): void
    {
        $this->period = now()->format('Y-m');
    }

    public function updatedPeriod(): void
    {
        $this->loadReport();
    }

    public function loadReport(): void
    {
        $community = Community::where('code', 'ETNA20')->firstOrFail();

        $units = Unit::query()
            ->where('community_id', $community->id)
            ->orderBy('building_code')
            ->orderBy('sort_order')
            ->get();

        $paidUnitIds = Payment::query()
            ->where('community_id', $community->id)
            ->where('concept_type', 'maintenance')
            ->where('period', $this->period)
            ->pluck('unit_id')
            ->toArray();

        $this->report = $units
            ->groupBy('building_code')
            ->map(fn ($buildingUnits) => $buildingUnits
                ->groupBy(fn ($unit) => $unit->floor_label ?: 'Sin piso')
                ->map(fn ($floorUnits) => $floorUnits->map(fn ($unit) => [
                    'id'        => $unit->id,
                    'unit_code' => $unit->unit_code,
                    'paid'      => in_array($unit->id, $paidUnitIds),
                ])->values()->toArray())
                ->toArray()
            )
            ->toArray();

        $this->loaded = true;
    }
};
?>

<div>
    <div class="mx-auto max-w-5xl">

        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Reporte de morosos</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-400">Consulta el estado de pago de mantenimiento por periodo.</p>
        </div>

        {{-- Period selector --}}
        <div class="mb-6 flex flex-wrap items-end gap-4">
            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Periodo</label>
                <input
                    type="month"
                    wire:model.live="period"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                >
            </div>
            <button
                type="button"
                wire:click="loadReport"
                class="rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500"
            >
                Consultar
            </button>
            @if ($loaded)
                <a
                    href="{{ route('reports.defaulters.pdf', ['period' => $period]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                >
                    <i class="fa-solid fa-file-pdf text-red-500"></i>
                    Exportar PDF
                </a>
            @endif
        </div>

        {{-- Legend --}}
        @if ($loaded)
            @php
                $allUnits   = collect($report)->map(fn ($floors) => collect($floors)->flatten(1))->flatten(1);
                $totalUnits = $allUnits->count();
                $paidCount  = $allUnits->where('paid', true)->count();
                $unpaidCount = $totalUnits - $paidCount;
                $compliance  = $totalUnits > 0 ? number_format($paidCount / $totalUnits * 100, 1) : '0.0';
            @endphp

            {{-- Overview stats --}}
            <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $totalUnits }}</div>
                    <div class="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Total unidades</div>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-center shadow-sm dark:border-emerald-800/50 dark:bg-emerald-900/20">
                    <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $paidCount }}</div>
                    <div class="mt-1 text-xs font-medium uppercase tracking-wider text-emerald-600/70 dark:text-emerald-400/70">Pagados</div>
                </div>
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-center shadow-sm dark:border-red-800/50 dark:bg-red-900/20">
                    <div class="text-2xl font-bold text-red-600 dark:text-red-400">{{ $unpaidCount }}</div>
                    <div class="mt-1 text-xs font-medium uppercase tracking-wider text-red-600/70 dark:text-red-400/70">Morosos</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $compliance }}%</div>
                    <div class="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Cumplimiento</div>
                </div>
            </div>

            {{-- Compact defaulters list --}}
            @if ($unpaidCount > 0)
                <div class="mb-6 rounded-3xl border border-red-200 bg-red-50 p-5 dark:border-red-800/40 dark:bg-red-900/10">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-red-600 dark:text-red-400">
                        <i class="fa-solid fa-circle-xmark mr-2"></i>Unidades morosas ({{ $unpaidCount }})
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($report as $buildingCode => $floors)
                            @foreach ($floors as $floor => $units)
                                @foreach ($units as $unit)
                                    @if (!$unit['paid'])
                                        <span class="inline-flex items-center rounded-xl border border-red-300 bg-white px-3 py-1.5 text-sm font-semibold text-red-700 dark:border-red-700 dark:bg-red-900/30 dark:text-red-400">
                                            {{ $buildingCode }}-{{ $unit['unit_code'] }}
                                        </span>
                                    @endif
                                @endforeach
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Legend --}}
            <div class="mb-6 flex items-center gap-6 text-sm">
                <div class="flex items-center gap-2">
                    <span class="inline-block h-3 w-3 rounded-full bg-emerald-500"></span>
                    <span class="text-slate-600 dark:text-slate-400">Pagado</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-block h-3 w-3 rounded-full bg-red-500"></span>
                    <span class="text-slate-600 dark:text-slate-400">Sin pago</span>
                </div>
            </div>

            {{-- Report by building --}}
            @forelse ($report as $buildingCode => $floors)
                <div class="mb-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <div class="mb-5 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-800 dark:bg-slate-700">
                            <i class="fa-solid fa-building text-white text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Edificio {{ $buildingCode }}</h2>
                            @php
                                $totalUnits = collect($floors)->flatten(1)->count();
                                $paidCount  = collect($floors)->flatten(1)->where('paid', true)->count();
                            @endphp
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                {{ $paidCount }} de {{ $totalUnits }} pagados
                            </p>
                        </div>
                    </div>

                    <div class="space-y-5">
                        @foreach ($floors as $floor => $units)
                            <div>
                                <div class="mb-3 flex items-center gap-3">
                                    <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Piso {{ $floor }}</h3>
                                    <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                                </div>

                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-5">
                                    @foreach ($units as $unit)
                                        <div class="rounded-xl border px-4 py-4 text-center font-semibold text-sm transition
                                            {{ $unit['paid']
                                                ? 'border-emerald-400 bg-emerald-50 text-emerald-700 dark:border-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400'
                                                : 'border-red-300 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                                            <div class="mb-1">
                                                @if ($unit['paid'])
                                                    <i class="fa-solid fa-circle-check text-emerald-500 text-xs"></i>
                                                @else
                                                    <i class="fa-solid fa-circle-xmark text-red-500 text-xs"></i>
                                                @endif
                                            </div>
                                            {{ $unit['unit_code'] }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-10 text-center dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-slate-500 dark:text-slate-400">No hay unidades registradas.</p>
                </div>
            @endforelse
        @else
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-10 text-center dark:border-slate-700 dark:bg-slate-800">
                <p class="text-slate-500 dark:text-slate-400">Selecciona un periodo y presiona <strong>Consultar</strong> para ver el reporte.</p>
            </div>
        @endif

    </div>
</div>
