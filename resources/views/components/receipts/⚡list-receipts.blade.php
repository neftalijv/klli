<?php

use App\Models\Community;
use App\Models\PaymentReceipt;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $periodFilter = '';

    public bool $showEditModal = false;
    public ?int $editingReceiptId = null;
    public string $editPayerName = '';
    public string $editConceptLabel = '';
    public string $editAmount = '';
    public string $editPaymentMethod = 'cash';
    public string $editReference = '';
    public string $editNotes = '';

    public bool $showDeleteModal = false;
    public ?int $deletingReceiptId = null;
    public string $deletingFolio = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPeriodFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function receipts()
    {
        $community = Community::where('code', 'ETNA20')->firstOrFail();

        return PaymentReceipt::with(['payment.unit'])
            ->where('community_id', $community->id)
            ->when($this->search, function ($q) {
                $q->where(function ($q) {
                    $q->where('folio', 'like', '%' . $this->search . '%')
                      ->orWhereHas('payment', fn ($pq) => $pq->where('payer_name', 'like', '%' . $this->search . '%'));
                });
            })
            ->when($this->periodFilter, fn ($q) =>
                $q->whereHas('payment', fn ($pq) => $pq->where('period', $this->periodFilter))
            )
            ->latest('issued_at')
            ->paginate(15);
    }

    public function openEdit(int $receiptId): void
    {
        $receipt = PaymentReceipt::with('payment')->findOrFail($receiptId);
        $payment = $receipt->payment;

        $this->editingReceiptId = $receiptId;
        $this->editPayerName    = $payment->payer_name;
        $this->editConceptLabel = $payment->concept_label ?? '';
        $this->editAmount       = (string) $payment->amount;
        $this->editPaymentMethod = $payment->payment_method;
        $this->editReference    = $payment->reference ?? '';
        $this->editNotes        = $payment->notes ?? '';
        $this->showEditModal    = true;

        $this->dispatch('modal-show', name: 'edit-receipt');
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editPayerName'     => ['required', 'string', 'max:150'],
            'editConceptLabel'  => ['nullable', 'string', 'max:150'],
            'editAmount'        => ['required', 'numeric', 'min:0.01'],
            'editPaymentMethod' => ['required', 'string', 'max:30'],
            'editReference'     => ['nullable', 'string', 'max:120'],
            'editNotes'         => ['nullable', 'string'],
        ]);

        $receipt = PaymentReceipt::with('payment')->findOrFail($this->editingReceiptId);
        $payment = $receipt->payment;

        DB::transaction(function () use ($receipt, $payment) {
            $payment->update([
                'payer_name'     => $this->editPayerName,
                'concept_label'  => $this->editConceptLabel ?: null,
                'amount'         => $this->editAmount,
                'payment_method' => $this->editPaymentMethod,
                'reference'      => $this->editReference ?: null,
                'notes'          => $this->editNotes ?: null,
            ]);

            $receipt->update([
                'total'    => $this->editAmount,
                'snapshot' => array_merge($receipt->snapshot ?? [], [
                    'payer_name'     => $this->editPayerName,
                    'concept_label'  => $this->editConceptLabel ?: null,
                    'amount'         => $this->editAmount,
                    'payment_method' => $this->editPaymentMethod,
                    'reference'      => $this->editReference ?: null,
                    'notes'          => $this->editNotes ?: null,
                ]),
            ]);
        });

        $this->showEditModal    = false;
        $this->editingReceiptId = null;
        unset($this->receipts);
        $this->dispatch('modal-close', name: 'edit-receipt');
        $this->dispatch('flux:toast', message: 'Recibo actualizado correctamente.', variant: 'success');
    }

    public function openDelete(int $receiptId): void
    {
        $receipt = PaymentReceipt::findOrFail($receiptId);
        $this->deletingReceiptId = $receiptId;
        $this->deletingFolio     = $receipt->folio;
        $this->showDeleteModal   = true;

        $this->dispatch('modal-show', name: 'delete-receipt');
    }

    public function confirmDelete(): void
    {
        $receipt = PaymentReceipt::with('payment')->findOrFail($this->deletingReceiptId);
        $receipt->payment->delete();

        $this->showDeleteModal   = false;
        $this->deletingReceiptId = null;
        $this->deletingFolio     = '';
        unset($this->receipts);
        $this->dispatch('modal-close', name: 'delete-receipt');
        $this->dispatch('flux:toast', message: 'Recibo eliminado.', variant: 'success');
    }
};
?>

<div>
    <div class="mx-auto max-w-6xl">

        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Recibos</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-400">Consulta, edita o elimina los recibos generados.</p>
        </div>

        {{-- Filters --}}
        <div class="mb-6 flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-48">
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Buscar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </span>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Folio o nombre del pagador…"
                        class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                    >
                </div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Periodo</label>
                <input
                    type="month"
                    wire:model.live="periodFilter"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                >
            </div>

            @if ($search || $periodFilter)
                <button
                    type="button"
                    wire:click="$set('search', ''); $set('periodFilter', '')"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700"
                >
                    Limpiar
                </button>
            @endif
        </div>

        {{-- Table --}}
        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            @if ($this->receipts->isEmpty())
                <div class="p-10 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-700">
                        <i class="fa-solid fa-file-invoice text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400">No se encontraron recibos.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700">
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Folio</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Unidad</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Pagador</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Concepto</th>
                                <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Monto</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Fecha</th>
                                <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            @foreach ($this->receipts as $receipt)
                                @php $payment = $receipt->payment; $unit = $payment->unit; @endphp
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                    <td class="px-5 py-4">
                                        <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            {{ $receipt->folio }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700 dark:text-slate-300">
                                        {{ $unit->building_code }} – {{ $unit->unit_code }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-700 dark:text-slate-300">
                                        {{ $payment->payer_name }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                            {{ match($payment->concept_type) {
                                                'maintenance' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                                'fine'        => 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                                default       => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
                                            } }}">
                                            {{ $payment->concept_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right font-semibold text-slate-900 dark:text-white">
                                        ${{ number_format((float) $receipt->total, 2) }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-500 dark:text-slate-400">
                                        {{ $receipt->issued_at->format('d/m/Y') }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a
                                                href="{{ route('receipts.pdf.show', $receipt->id) }}"
                                                target="_blank"
                                                title="Ver PDF"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:text-slate-700 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:text-white"
                                            >
                                                <i class="fa-solid fa-eye text-xs"></i>
                                            </a>
                                            <a
                                                href="{{ route('receipts.pdf.download', $receipt->id) }}"
                                                title="Descargar PDF"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-slate-300 hover:text-slate-700 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:text-white"
                                            >
                                                <i class="fa-solid fa-download text-xs"></i>
                                            </a>
                                            <button
                                                type="button"
                                                wire:click="openEdit({{ $receipt->id }})"
                                                title="Editar"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-blue-300 hover:text-blue-600 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:text-blue-400"
                                            >
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="openDelete({{ $receipt->id }})"
                                                title="Eliminar"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-red-300 hover:text-red-600 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:text-red-400"
                                            >
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($this->receipts->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                        {{ $this->receipts->links() }}
                    </div>
                @endif
            @endif
        </div>

    </div>

    {{-- Edit Modal --}}
    <flux:modal name="edit-receipt" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Editar recibo</flux:heading>
                <flux:subheading>Corrige los datos del pago. El PDF se actualizará con los nuevos valores.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Nombre del pagador</label>
                    <input
                        type="text"
                        wire:model="editPayerName"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editPayerName') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Concepto</label>
                    <input
                        type="text"
                        wire:model="editConceptLabel"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editConceptLabel') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Monto</label>
                    <input
                        type="number"
                        step="0.01"
                        wire:model="editAmount"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editAmount') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Método de pago</label>
                    <select
                        wire:model="editPaymentMethod"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                        <option value="transfer">Transferencia</option>
                        <option value="deposit">Depósito</option>
                        <option value="cash">Efectivo</option>
                        <option value="card">Tarjeta</option>
                        <option value="other">Otro</option>
                    </select>
                    @error('editPaymentMethod') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Referencia</label>
                    <input
                        type="text"
                        wire:model="editReference"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                        placeholder="SPEI / folio"
                    >
                    @error('editReference') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Observaciones</label>
                    <textarea
                        wire:model="editNotes"
                        rows="3"
                        class="w-full resize-none rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                    ></textarea>
                    @error('editNotes') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="filled">Cancelar</flux:button>
                </flux:modal.close>
                <button
                    type="button"
                    wire:click="saveEdit"
                    class="rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500"
                >
                    Guardar cambios
                </button>
            </div>
        </div>
    </flux:modal>

    {{-- Delete Modal --}}
    <flux:modal name="delete-receipt" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Eliminar recibo</flux:heading>
                <flux:subheading>
                    ¿Estás seguro de que deseas eliminar el recibo
                    <strong class="font-semibold text-slate-900 dark:text-white">{{ $deletingFolio }}</strong>?
                    Esta acción no se puede deshacer.
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="filled">Cancelar</flux:button>
                </flux:modal.close>
                <button
                    type="button"
                    wire:click="confirmDelete"
                    class="rounded-2xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-500"
                >
                    Eliminar
                </button>
            </div>
        </div>
    </flux:modal>
</div>
