<?php

use App\Models\Building;
use App\Models\Community;
use App\Models\Unit;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showCreateModal = false;
    public string $createCode = '';
    public string $createName = '';
    public string $createSortOrder = '0';

    public bool $showEditModal = false;
    public ?int $editingBuildingId = null;
    public string $editCode = '';
    public string $editName = '';
    public string $editSortOrder = '0';

    public bool $showDeleteModal = false;
    public ?int $deletingBuildingId = null;
    public string $deletingBuildingLabel = '';
    public int $deletingUnitCount = 0;

    public function updatingSearch(): void { $this->resetPage(); }

    #[Computed]
    public function community()
    {
        return Community::where('code', 'ETNA20')->firstOrFail();
    }

    #[Computed]
    public function buildings()
    {
        return Building::select('buildings.*', \Illuminate\Support\Facades\DB::raw(
                '(SELECT COUNT(*) FROM units WHERE units.building_code = buildings.code AND units.community_id = buildings.community_id) as units_count'
            ))
            ->where('community_id', $this->community->id)
            ->when($this->search, fn ($q) =>
                $q->where(function ($q) {
                    $q->where('code', 'like', '%' . $this->search . '%')
                      ->orWhere('name', 'like', '%' . $this->search . '%');
                })
            )
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(15);
    }

    public function openCreate(): void
    {
        $this->reset(['createCode', 'createName', 'createSortOrder']);
        $this->createSortOrder = '0';
        $this->dispatch('modal-show', name: 'create-building');
    }

    public function saveCreate(): void
    {
        $this->validate([
            'createCode'      => ['required', 'string', 'max:20'],
            'createName'      => ['nullable', 'string', 'max:80'],
            'createSortOrder' => ['required', 'integer', 'min:0'],
        ]);

        $community = $this->community;

        $exists = Building::where('community_id', $community->id)
            ->where('code', $this->createCode)
            ->exists();

        if ($exists) {
            $this->addError('createCode', 'Ya existe un edificio con ese código.');
            return;
        }

        Building::create([
            'community_id' => $community->id,
            'code'         => $this->createCode,
            'name'         => $this->createName ?: null,
            'sort_order'   => (int) $this->createSortOrder,
        ]);

        unset($this->buildings);
        $this->dispatch('modal-close', name: 'create-building');
        $this->dispatch('flux:toast', message: 'Edificio creado correctamente.', variant: 'success');
    }

    public function openEdit(int $buildingId): void
    {
        $building = Building::findOrFail($buildingId);
        $this->editingBuildingId = $buildingId;
        $this->editCode          = $building->code;
        $this->editName          = $building->name ?? '';
        $this->editSortOrder     = (string) $building->sort_order;

        $this->dispatch('modal-show', name: 'edit-building');
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editCode'      => ['required', 'string', 'max:20'],
            'editName'      => ['nullable', 'string', 'max:80'],
            'editSortOrder' => ['required', 'integer', 'min:0'],
        ]);

        $building = Building::findOrFail($this->editingBuildingId);

        $duplicate = Building::where('community_id', $building->community_id)
            ->where('code', $this->editCode)
            ->where('id', '!=', $this->editingBuildingId)
            ->exists();

        if ($duplicate) {
            $this->addError('editCode', 'Ya existe un edificio con ese código.');
            return;
        }

        $oldCode = $building->code;

        $building->update([
            'code'       => $this->editCode,
            'name'       => $this->editName ?: null,
            'sort_order' => (int) $this->editSortOrder,
        ]);

        if ($oldCode !== $this->editCode) {
            Unit::where('community_id', $building->community_id)
                ->where('building_code', $oldCode)
                ->update(['building_code' => $this->editCode]);
        }

        $this->editingBuildingId = null;
        unset($this->buildings);
        $this->dispatch('modal-close', name: 'edit-building');
        $this->dispatch('flux:toast', message: 'Edificio actualizado correctamente.', variant: 'success');
    }

    public function openDelete(int $buildingId): void
    {
        $building = Building::findOrFail($buildingId);
        $this->deletingBuildingId    = $buildingId;
        $this->deletingBuildingLabel = $building->code . ($building->name ? ' – ' . $building->name : '');
        $this->deletingUnitCount     = Unit::where('community_id', $building->community_id)
            ->where('building_code', $building->code)
            ->count();

        $this->dispatch('modal-show', name: 'delete-building');
    }

    public function confirmDelete(): void
    {
        $building = Building::findOrFail($this->deletingBuildingId);

        Unit::where('community_id', $building->community_id)
            ->where('building_code', $building->code)
            ->delete();

        $building->delete();

        $this->deletingBuildingId    = null;
        $this->deletingBuildingLabel = '';
        $this->deletingUnitCount     = 0;
        unset($this->buildings);
        $this->dispatch('modal-close', name: 'delete-building');
        $this->dispatch('flux:toast', message: 'Edificio eliminado.', variant: 'success');
    }
};
?>

<div>
    <div class="mx-auto max-w-6xl">

        {{-- Header --}}
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Edificios</h1>
                <p class="mt-2 text-slate-600 dark:text-slate-400">Administra los edificios del condominio.</p>
            </div>
            <button
                type="button"
                wire:click="openCreate"
                class="inline-flex items-center gap-2 rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                Nuevo edificio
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
                        placeholder="Código o nombre del edificio…"
                        class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder-slate-500"
                    >
                </div>
            </div>

            @if ($search)
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700"
                >
                    Limpiar
                </button>
            @endif
        </div>

        {{-- Table --}}
        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            @if ($this->buildings->isEmpty())
                <div class="p-10 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-700">
                        <i class="fa-solid fa-city text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400">No se encontraron edificios.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700">
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Código</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nombre</th>
                                <th class="px-5 py-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">Unidades</th>
                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Orden</th>
                                <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            @foreach ($this->buildings as $building)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                    <td class="px-5 py-4">
                                        <span class="font-mono text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $building->code }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600 dark:text-slate-400">
                                        {{ $building->name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                            {{ $building->units_count }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-500 dark:text-slate-400">
                                        {{ $building->sort_order }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                wire:click="openEdit({{ $building->id }})"
                                                title="Editar"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-blue-300 hover:text-blue-600 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:text-blue-400"
                                            >
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="openDelete({{ $building->id }})"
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

                @if ($this->buildings->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                        {{ $this->buildings->links() }}
                    </div>
                @endif
            @endif
        </div>

    </div>

    {{-- Create Modal --}}
    <flux:modal name="create-building" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Nuevo edificio</flux:heading>
                <flux:subheading>Registra un nuevo edificio en el condominio.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Código</label>
                    <input
                        type="text"
                        wire:model="createCode"
                        placeholder="Ej. 12, A, Torre1"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('createCode') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Nombre <span class="text-slate-400">(opcional)</span></label>
                    <input
                        type="text"
                        wire:model="createName"
                        placeholder="Ej. Torre Norte"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('createName') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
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
                    Crear edificio
                </button>
            </div>
        </div>
    </flux:modal>

    {{-- Edit Modal --}}
    <flux:modal name="edit-building" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Editar edificio</flux:heading>
                <flux:subheading>Modifica los datos del edificio. Si cambias el código, las unidades se actualizarán automáticamente.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Código</label>
                    <input
                        type="text"
                        wire:model="editCode"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editCode') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300">Nombre <span class="text-slate-400">(opcional)</span></label>
                    <input
                        type="text"
                        wire:model="editName"
                        placeholder="Ej. Torre Norte"
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder-slate-400 focus:border-slate-400 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                    >
                    @error('editName') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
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
    <flux:modal name="delete-building" class="max-w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Eliminar edificio</flux:heading>
                <flux:subheading>
                    ¿Estás seguro de que deseas eliminar el edificio
                    <strong class="font-semibold text-slate-900 dark:text-white">{{ $deletingBuildingLabel }}</strong>?
                    @if ($deletingUnitCount > 0)
                        <span class="mt-2 block rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700 dark:border-red-800/40 dark:bg-red-900/20 dark:text-red-400">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                            Este edificio tiene <strong>{{ $deletingUnitCount }} {{ $deletingUnitCount === 1 ? 'unidad' : 'unidades' }}</strong> asociadas que también serán eliminadas.
                        </span>
                    @endif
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
