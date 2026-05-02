<?php

use App\Models\Community;
use App\Models\Unit;
use App\Services\Payments\PaymentService;
use Livewire\Component;

new class extends Component
{
    public int $currentStep = 1;

    public ?int $communityId = null;
    public ?string $selectedBuilding = null;
    public ?int $selectedUnitId = null;

    public array $buildings = [];
    public array $unitsByFloor = [];

    public string $conceptType = 'maintenance';
    public ?string $period = null;
    public string $payerName = '';
    public ?string $amount = null;
    public string $paymentMethod = 'cash';
    public ?string $reference = null;
    public ?string $notes = null;

    public bool $showSuccessScreen = false;
    public ?string $successFolio = null;
    public array $generatedReceiptData = [];
    public ?int $generatedReceiptId = null;

    public function resetFlow(): void
    {
        $this->currentStep = 1;
        $this->selectedBuilding = null;
        $this->selectedUnitId = null;
        $this->unitsByFloor = [];

        $this->conceptType = 'maintenance';
        $this->period = null;
        $this->payerName = '';
        $this->amount = null;
        $this->paymentMethod = 'cash';
        $this->reference = null;
        $this->notes = null;

        $this->successFolio = null;
        $this->generatedReceiptData = [];
        $this->showSuccessScreen = false;
        $this->generatedReceiptId = null;
    }

    public function goBack(): void
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
        }
    }

    public function mount(): void
    {
        $community = Community::where('code', 'ETNA20')->firstOrFail();

        $this->communityId = $community->id;

        $this->buildings = Unit::query()
            ->where('community_id', $this->communityId)
            ->select('building_code')
            ->distinct()
            ->orderBy('building_code')
            ->pluck('building_code')
            ->toArray();
    }

    public function selectBuilding(string $buildingCode): void
    {
        $this->selectedBuilding = $buildingCode;
        $this->selectedUnitId = null;
        $this->successFolio = null;

        $units = Unit::query()
            ->where('community_id', $this->communityId)
            ->where('building_code', $buildingCode)
            ->orderBy('sort_order')
            ->get();

        $this->unitsByFloor = $units
            ->groupBy(fn ($unit) => $unit->floor_label ?: 'Sin piso')
            ->map(fn ($group) => $group->map(fn ($unit) => [
                'id' => $unit->id,
                'unit_code' => $unit->unit_code,
            ])->values()->toArray())
            ->toArray();

        $this->currentStep = 2;
    }

    public function selectUnit(int $unitId): void
    {
        $this->selectedUnitId = $unitId;
        $this->successFolio = null;
        $this->currentStep = 3;
    }

    public function save(): void
    {
        $this->validate([
            'selectedUnitId' => ['required', 'exists:units,id'],
            'conceptType' => ['required', 'in:maintenance,fine,extraordinary'],
            'period' => ['nullable', 'date_format:Y-m'],
            'payerName' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paymentMethod' => ['required', 'string', 'max:30'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($this->conceptType === 'maintenance' && blank($this->period)) {
            $this->addError('period', 'El periodo es obligatorio para pago de mantenimiento.');
            return;
        }

        if (in_array($this->conceptType, ['fine', 'extraordinary'])) {
            $this->period = null;
        }

        $unit = Unit::findOrFail($this->selectedUnitId);

        $conceptLabel = match ($this->conceptType) {
            'maintenance' => 'Pago de mantenimiento ' . $this->period,
            'fine' => 'Multa',
            'extraordinary' => 'Pago extraordinario',
            default => 'Pago',
        };

        $result = app(PaymentService::class)->createWithReceipt([
            'community_id' => $this->communityId,
            'unit_id' => $unit->id,
            'resident_user_id' => null,
            'received_by_user_id' => auth()->id(),
            'payer_name' => $this->payerName,
            'concept_type' => $this->conceptType,
            'concept_label' => $conceptLabel,
            'period' => $this->period,
            'amount' => $this->amount,
            'payment_date' => now()->toDateString(),
            'payment_method' => $this->paymentMethod,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'status' => 'recorded',
        ]);

        $this->successFolio = $result['receipt']->folio;

        $this->generatedReceiptData = [
            'folio' => $result['receipt']->folio,
            'building_code' => $unit->building_code,
            'unit_code' => $unit->unit_code,
            'payer_name' => $this->payerName,
            'concept_label' => $conceptLabel,
            'amount' => $this->amount,
            'payment_method' => $this->paymentMethod,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'period' => $this->period,
        ];

        $this->showSuccessScreen = true;
        $this->generatedReceiptId = $result['receipt']->id;
        $this->currentStep = 4;
    }
};
?>

<div>
    <div class="mx-auto max-w-3xl">

        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Generar recibo</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-400">Sigue los pasos para registrar el pago y generar el recibo.</p>
        </div>

        {{-- Stepper indicator --}}
        @php
            $steps = [
                1 => 'Edificio',
                2 => 'Departamento',
                3 => 'Datos del pago',
                4 => 'Recibo generado',
            ];
        @endphp

        <div class="mb-8 flex items-center">
            @foreach ($steps as $number => $label)
                @php $isLast = $number === count($steps); @endphp

                <div class="flex items-center {{ $isLast ? '' : 'flex-1' }}">
                    <div class="flex flex-col items-center">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-semibold
                            {{ $currentStep > $number
                                ? 'bg-emerald-500 text-white'
                                : ($currentStep === $number
                                    ? 'bg-slate-800 text-white dark:bg-white dark:text-slate-900'
                                    : 'border-2 border-slate-300 bg-transparent text-slate-400 dark:border-slate-700 dark:text-slate-500') }}">
                            @if ($currentStep > $number)
                                <i class="fa-solid fa-check text-xs"></i>
                            @else
                                {{ $number }}
                            @endif
                        </div>
                        <span class="mt-1.5 text-xs font-medium
                            {{ $currentStep === $number ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500' }}">
                            {{ $label }}
                        </span>
                    </div>

                    @if (! $isLast)
                        <div class="mx-2 mb-5 h-px flex-1
                            {{ $currentStep > $number ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700' }}">
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Step 1: Select Building --}}
        @if ($currentStep === 1)
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-5">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Selecciona el edificio</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Haz clic en una tarjeta para continuar.</p>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($buildings as $building)
                        <button
                            type="button"
                            wire:click="selectBuilding('{{ $building }}')"
                            class="rounded-2xl border p-5 text-center transition duration-150 hover:-translate-y-0.5 hover:shadow-lg
                                {{ $selectedBuilding === $building
                                    ? 'border-emerald-500 bg-emerald-500/10 text-emerald-400'
                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-slate-500 dark:hover:bg-slate-700' }}"
                        >
                            <div class="mb-3 text-3xl">
                                <i class="fa-solid fa-building"></i>
                            </div>
                            <div class="text-sm font-medium uppercase tracking-wide opacity-80">Edificio</div>
                            <div class="mt-1 text-2xl font-bold">{{ $building }}</div>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Step 2: Select Unit --}}
        @if ($currentStep === 2)
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-5">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Selecciona el departamento</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Edificio <strong class="text-slate-700 dark:text-slate-300">{{ $selectedBuilding }}</strong></p>
                </div>

                <div class="space-y-6">
                    @foreach ($unitsByFloor as $floor => $units)
                        <div>
                            <div class="mb-3 flex items-center gap-3">
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Piso {{ $floor }}</h3>
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($units as $unit)
                                    <button
                                        type="button"
                                        wire:click="selectUnit({{ $unit['id'] }})"
                                        class="rounded-xl border px-4 py-4 text-center font-semibold transition
                                            {{ $selectedUnitId === $unit['id']
                                                ? 'border-emerald-500 bg-emerald-500/10 text-emerald-400'
                                                : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-slate-500 dark:hover:bg-slate-700' }}"
                                    >
                                        {{ $unit['unit_code'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 flex justify-start">
                    <button
                        type="button"
                        wire:click="goBack"
                        class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:border-slate-500"
                    >
                        &larr; Volver
                    </button>
                </div>
            </section>
        @endif

        {{-- Step 3: Payment Data --}}
        @if ($currentStep === 3)
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-6">
                    <h2 class="text-xl font-semibold text-slate-900 dark:text-white">Datos del pago</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Captura la información para generar el recibo.</p>
                </div>

                <form wire:submit="save" class="grid gap-6 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Concepto</label>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <button type="button" wire:click="$set('conceptType', 'maintenance')"
                                class="rounded-2xl border px-4 py-4 text-left transition
                                    {{ $conceptType === 'maintenance'
                                        ? 'border-emerald-500 bg-emerald-500/10 text-emerald-400'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-slate-600 dark:hover:bg-slate-700' }}">
                                <div class="font-semibold">Pago de mantenimiento</div>
                                <div class="mt-1 text-sm opacity-70">Asociado a un periodo</div>
                            </button>
                            <button type="button" wire:click="$set('conceptType', 'fine')"
                                class="rounded-2xl border px-4 py-4 text-left transition
                                    {{ $conceptType === 'fine'
                                        ? 'border-emerald-500 bg-emerald-500/10 text-emerald-400'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-slate-600 dark:hover:bg-slate-700' }}">
                                <div class="font-semibold">Multa</div>
                                <div class="mt-1 text-sm opacity-70">Cargo por incidencia</div>
                            </button>
                            <button type="button" wire:click="$set('conceptType', 'extraordinary')"
                                class="rounded-2xl border px-4 py-4 text-left transition
                                    {{ $conceptType === 'extraordinary'
                                        ? 'border-emerald-500 bg-emerald-500/10 text-emerald-400'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-slate-600 dark:hover:bg-slate-700' }}">
                                <div class="font-semibold">Pago extraordinario</div>
                                <div class="mt-1 text-sm opacity-70">Cargo especial</div>
                            </button>
                        </div>
                    </div>

                    @if ($conceptType === 'maintenance')
                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Periodo</label>
                            <input
                                type="month"
                                wire:model="period"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                            >
                            @error('period') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Nombre del pagador</label>
                        <input
                            type="text"
                            wire:model="payerName"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                            placeholder="Ej. Juan Pérez"
                        >
                        @error('payerName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Monto</label>
                        <input
                            type="number"
                            step="0.01"
                            wire:model="amount"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                            placeholder="1500.00"
                        >
                        @error('amount') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Método de pago</label>
                        <select
                            wire:model="paymentMethod"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                        >
                            <option value="transfer">Transferencia</option>
                            <option value="deposit">Depósito</option>
                            <option value="cash">Efectivo</option>
                            <option value="card">Tarjeta</option>
                            <option value="other">Otro</option>
                        </select>
                        @error('paymentMethod') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Referencia</label>
                        <input
                            type="text"
                            wire:model="reference"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                            placeholder="Ej. SPEI / folio"
                        >
                        @error('reference') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Observaciones</label>
                        <textarea
                            wire:model="notes"
                            rows="4"
                            class="w-full resize-none rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                            placeholder="Detalle adicional del pago o motivo del cargo"
                        ></textarea>
                        @error('notes') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2 flex items-center justify-between">
                        <button
                            type="button"
                            wire:click="goBack"
                            class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:border-slate-500"
                        >
                            &larr; Volver
                        </button>
                        <button
                            type="submit"
                            class="rounded-2xl bg-emerald-600 px-6 py-3 font-semibold text-white transition hover:bg-emerald-500"
                        >
                            Generar recibo
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Step 4: Success Screen --}}
        @if ($currentStep === 4)
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-6 flex items-start justify-between gap-4">
                    <div>
                        <div class="mb-2 inline-flex items-center rounded-full bg-emerald-500/15 px-3 py-1 text-sm font-medium text-emerald-400">
                            Recibo generado
                        </div>
                        <h2 class="text-2xl font-semibold text-slate-900 dark:text-white">El recibo se creó correctamente</h2>
                        <p class="mt-2 text-slate-600 dark:text-slate-400">Ya puedes continuar con otro registro o después descargar el PDF.</p>
                    </div>
                    <div class="shrink-0 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-900">
                        <div class="text-xs uppercase tracking-wider text-slate-500">Folio</div>
                        <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ $generatedReceiptData['folio'] ?? '' }}</div>
                    </div>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-700 dark:bg-slate-900">
                        <h3 class="mb-4 text-lg font-semibold text-slate-900 dark:text-white">Resumen del recibo</h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600 dark:text-slate-400">Edificio</dt>
                                <dd class="font-medium text-slate-900 dark:text-white">{{ $generatedReceiptData['building_code'] ?? '' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600 dark:text-slate-400">Departamento</dt>
                                <dd class="font-medium text-slate-900 dark:text-white">{{ $generatedReceiptData['unit_code'] ?? '' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600 dark:text-slate-400">Pagador</dt>
                                <dd class="font-medium text-slate-900 dark:text-white">{{ $generatedReceiptData['payer_name'] ?? '' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600 dark:text-slate-400">Concepto</dt>
                                <dd class="font-medium text-slate-900 dark:text-white">{{ $generatedReceiptData['concept_label'] ?? '' }}</dd>
                            </div>
                            @if (!empty($generatedReceiptData['period']))
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate-600 dark:text-slate-400">Periodo</dt>
                                    <dd class="font-medium text-slate-900 dark:text-white">{{ $generatedReceiptData['period'] }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600 dark:text-slate-400">Método</dt>
                                <dd class="font-medium text-slate-900 dark:text-white">{{ match($generatedReceiptData['payment_method'] ?? '') {
                                    'transfer' => 'Transferencia',
                                    'deposit'  => 'Depósito',
                                    'cash'     => 'Efectivo',
                                    'card'     => 'Tarjeta',
                                    default    => $generatedReceiptData['payment_method'] ?? '',
                                } }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 dark:border-slate-700">
                                <dt class="text-slate-600 dark:text-slate-400">Monto</dt>
                                <dd class="text-base font-bold text-emerald-500 dark:text-emerald-400">${{ number_format((float) ($generatedReceiptData['amount'] ?? 0), 2) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-5 dark:border-slate-600 dark:bg-slate-900/50">
                        <h3 class="mb-4 text-lg font-semibold text-slate-900 dark:text-white">Siguiente acción</h3>
                        <p class="mb-6 text-sm text-slate-600 dark:text-slate-400">
                            El recibo ya quedó guardado. Puedes ver o descargar el PDF, o generar otro recibo.
                        </p>
                        <div class="flex flex-wrap gap-3">
                            @if ($generatedReceiptId)
                                <a
                                    href="{{ route('receipts.pdf.show', $generatedReceiptId) }}"
                                    target="_blank"
                                    class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:border-slate-500"
                                >
                                    Ver PDF
                                </a>
                                <a
                                    href="{{ route('receipts.pdf.download', $generatedReceiptId) }}"
                                    class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:border-slate-500"
                                >
                                    Descargar PDF
                                </a>
                            @endif
                            <button
                                type="button"
                                wire:click="resetFlow"
                                class="rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500"
                            >
                                Generar otro recibo
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

    </div>
</div>
