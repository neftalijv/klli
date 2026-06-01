<?php

use App\Models\Community;
use App\Models\Unit;
use App\Models\Building;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $buildingFilter = '';

    public bool $showCreateModal = false;
    public string $createBuildingCode = '';
    public string $createUnitCode = '';
    public string $createFloorLabel = '';
    public string $createSortOrder = '0';

    public bool $showEditModal = false;
    public ?int $editingUnitId = null;
    public string $editBuildingCode = '';
    public string $editUnitCode = '';
    public string $editFloorLabel = '';
    public string $editSortOrder = '0';

    public bool $showDeleteModal = false;
    public ?int $deletingUnitId = null;
    public string $deletingUnitLabel = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingBuildingFilter(): void { $this->resetPage(); }

    #[Computed]
    public function community()
    {
        return Community::where('code', 'ETNA20')->firstOrFail();
    }

    #[Computed]
    public function buildings()
    {
        return Building::where('community_id', $this->community->id)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    #[Computed]
    public function units()
    {
        return Unit::where('community_id', $this->community->id)
            ->when($this->search, fn ($q) =>
                $q->where(function ($q) {
                    $q->where('unit_code', 'like', '%' . $this->search . '%')
                      ->orWhere('building_code', 'like', '%' . $this->search . '%')
                      ->orWhere('floor_label', 'like', '%' . $this->search . '%');
                })
            )
            ->when($this->buildingFilter, fn ($q) =>
                $q->where('building_code', $this->buildingFilter)
            )
            ->orderBy('building_code')
            ->orderBy('sort_order')
            ->orderBy('unit_code')
            ->paginate(20);
    }

    public function openCreate(): void
    {
        $this->reset(['createBuildingCode', 'createUnitCode', 'createFloorLabel', 'createSortOrder']);
        $this->createSortOrder = '0';
        $this->dispatch('modal-show', name: 'create-unit');
    }

    public function saveCreate(): void
    {
        $this->validate([
            'createBuildingCode' => ['required', 'string', 'max:20'],
            'createUnitCode'     => ['required', 'string', 'max:20'],
            'createFloorLabel'   => ['nullable', 'string', 'max:20'],
            'createSortOrder'    => ['required', 'integer', 'min:0'],
        ]);

        $community = $this->community;

        $this->validate([
            'createUnitCode' => [
                function ($attribute, $value, $fail) use ($community) {
                    $exists = Unit::where('community_id', $community->id)
                        ->where('building_code', $this->createBuildingCode)
                        ->where('unit_code', $value)
                        ->exists();
                    if ($exists) {
                        $fail('Ya existe una unidad con ese código en el edificio seleccionado.');
                    }
                },
            ],
        ]);

        Unit::create([
            'community_id'  => $community->id,
            'building_code' => $this->createBuildingCode,
            'unit_code'     => $this->createUnitCode,
            'floor_label'   => $this->createFloorLabel ?: null,
            'sort_order'    => (int) $this->createSortOrder,
        ]);

        unset($this->units);
        $this->dispatch('modal-close', name: 'create-unit');
        $this->dispatch('flux:toast', message: 'Unidad creada correctamente.', variant: 'success');
    }

    public function openEdit(int $unitId): void
    {
        $unit = Unit::findOrFail($unitId);
        $this->editingUnitId  = $unitId;
        $this->editBuildingCode = $unit->building_code;
        $this->editUnitCode   = $unit->unit_code;
        $this->editFloorLabel = $unit->floor_label ?? '';
        $this->editSortOrder  = (string) $unit->sort_order;

        $this->dispatch('modal-show', name: 'edit-unit');
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editBuildingCode' => ['required', 'string', 'max:20'],
            'editUnitCode'     => ['required', 'string', 'max:20'],
            'editFloorLabel'   => ['nullable', 'string', 'max:20'],
            'editSortOrder'    => ['required', 'integer', 'min:0'],
        ]);

        $unit = Unit::findOrFail($this->editingUnitId);
        $communityId = $unit->community_id;

        $duplicate = Unit::where('community_id', $communityId)
            ->where('building_code', $this->editBuildingCode)
            ->where('unit_code', $this->editUnitCode)
            ->where('id', '!=', $this->editingUnitId)
            ->exists();

        if ($duplicate) {
            $this->addError('editUnitCode', 'Ya existe una unidad con ese código en el edificio seleccionado.');
            return;
        }

        $unit->update([
            'building_code' => $this->editBuildingCode,
            'unit_code'     => $this->editUnitCode,
            'floor_label'   => $this->editFloorLabel ?: null,
            'sort_order'    => (int) $this->editSortOrder,
        ]);

        $this->editingUnitId = null;
        unset($this->units);
        $this->dispatch('modal-close', name: 'edit-unit');
        $this->dispatch('flux:toast', message: 'Unidad actualizada correctamente.', variant: 'success');
    }

    public function openDelete(int $unitId): void
    {
        $unit = Unit::findOrFail($unitId);
        $this->deletingUnitId    = $unitId;
        $this->deletingUnitLabel = $unit->building_code . ' – ' . $unit->unit_code;
        $this->dispatch('modal-show', name: 'delete-unit');
    }

    public function confirmDelete(): void
    {
        Unit::findOrFail($this->deletingUnitId)->delete();

        $this->deletingUnitId    = null;
        $this->deletingUnitLabel = '';
        unset($this->units);
        $this->dispatch('modal-close', name: 'delete-unit');
        $this->dispatch('flux:toast', message: 'Unidad eliminada.', variant: 'success');
    }
};
?>

<div>
    <div class="mx-auto max-w-6xl">

        {{-- Header --}}
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Unidades</h1>
                <p class="mt-2 text-slate-600 dark:text-slate-400">Administra las unidades del condominio.</p>
            </div>
            <button
                type="button"
                wire:click="openCreate"
                class="inline-flex items-center gap-2 rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                Nueva unidad
            </button>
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
                        placeholder="Código de unidad o edificio…"
                        class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                    >
                </div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Edificio</label>
                <select
                    wire:model.live="buildingFilter"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                >
                    <option value="">Todos</option>
                    @foreach ($this->buildings as $b)
                        <option value="{{ $b->code }}">Edificio {{ $b->code }}{{ $b->name ? ' – ' . $b->name : '' }}</option>
                    @endforeach
                </select>
            </div>

            @if ($search || $buildingFilter)
                <button
                    type="button"
                    wire:click="$set('search', ''); $set('buildingFilter', '')"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700"
                >
                    Limpiar
                </button>
            @endif
        </div>

        {{-- Table --}}
        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            @if ($this->units->isEmpty())
                <div class="p-10 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-700">
                        <i class="fa-solid fa-building text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400">No se encontraron unidades.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700">
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Edificio</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Unidad</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Piso</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Orden</th>
                                <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            @foreach ($this->units as $unit)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            {{ $unit->building_code }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 font-mono text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ $unit->unit_code }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-600 dark:text-slate-400">
                                        {{ $unit->floor_label ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-500 dark:text-slate-400">
                                        {{ $unit->sort_order }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                wire:click="openEdit({{ $unit->id }})"
                                                title="Editar"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-blue-300 hover:text-blue-600 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:text-blue-400"
                                            >
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="openDelete({{ $unit->id }})"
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

                @if ($this->units->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                        {{ $this->units->links() }}
                    </div>
                @endif
            @endif
        </div>

    </div>

    {{-- Create Modal --}}
    <flux:modal name="create-unit" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Nueva unidad</flux:heading>
                <flux:subheading>Registra una nueva unidad en el condominio.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Edificio</label>
                    @if ($this->buildings->isNotEmpty())
                        <select
                            wire:model="createBuildingCode"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                        >
                            <option value="">Seleccionar…</option>
                            @foreach ($this->buildings as $b)
                                <option value="{{ $b->code }}">{{ $b->code }}{{ $b->name ? ' – ' . $b->name : '' }}</option>
                            @endforeach
                        </select>
                    @else
                        <input
                            type="text"
                            wire:model="createBuildingCode"
                            placeholder="Ej. 12, A, Torre1"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                        >
                    @endif
                    @error('createBuildingCode') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Código de unidad</label>
                    <input
                        type="text"
                        wire:model="createUnitCode"
                        placeholder="Ej. 1201, PH2"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('createUnitCode') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Piso</label>
                    <input
                        type="text"
                        wire:model="createFloorLabel"
                        placeholder="PB, 1, 2…"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('createFloorLabel') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Orden</label>
                    <input
                        type="number"
                        wire:model="createSortOrder"
                        min="0"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('createSortOrder') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button variant="filled">Cancelar</flux:button>
                </flux:modal.close>
                <button
                    type="button"
                    wire:click="saveCreate"
                    class="rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500"
                >
                    Crear unidad
                </button>
            </div>
        </div>
    </flux:modal>

    {{-- Edit Modal --}}
    <flux:modal name="edit-unit" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Editar unidad</flux:heading>
                <flux:subheading>Modifica los datos de la unidad.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Edificio</label>
                    @if ($this->buildings->isNotEmpty())
                        <select
                            wire:model="editBuildingCode"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                        >
                            <option value="">Seleccionar…</option>
                            @foreach ($this->buildings as $b)
                                <option value="{{ $b->code }}">{{ $b->code }}{{ $b->name ? ' – ' . $b->name : '' }}</option>
                            @endforeach
                        </select>
                    @else
                        <input
                            type="text"
                            wire:model="editBuildingCode"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                        >
                    @endif
                    @error('editBuildingCode') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Código de unidad</label>
                    <input
                        type="text"
                        wire:model="editUnitCode"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editUnitCode') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Piso</label>
                    <input
                        type="text"
                        wire:model="editFloorLabel"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editFloorLabel') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Orden</label>
                    <input
                        type="number"
                        wire:model="editSortOrder"
                        min="0"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editSortOrder') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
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
    <flux:modal name="delete-unit" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Eliminar unidad</flux:heading>
                <flux:subheading>
                    ¿Estás seguro de que deseas eliminar la unidad
                    <strong class="font-semibold text-slate-900 dark:text-white">{{ $deletingUnitLabel }}</strong>?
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
