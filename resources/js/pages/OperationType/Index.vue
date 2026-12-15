<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import OperationTypeController from '@/actions/App/Http/Controllers/OperationTypeController';
import ButtonDeleteAction from '@/components/TableComponentes/ButtonDeleteAction.vue';
import DataTablePagination from '@/components/TableComponentes/DataTablePagination.vue';
import OperationTypeFormModal from '@/components/OperationType/OperationTypeFormModal.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Kbd } from '@/components/ui/kbd';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import type { OperationType } from '@/types/operationType';
import type { Paginator } from '@/types/pagination';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tipos de Operación',
                href: OperationTypeController.index(),
            },
        ],
    },
});

const props = defineProps<{
    operationTypes: Paginator<OperationType>;
    filters: {
        search?: string;
        per_page?: number;
    };
}>();

const search = ref(props.filters.search ?? '');
const formModalOpen = ref(false);
const editingOperationType = ref<OperationType | null>(null);

watch(
    () => props.filters.search,
    (value) => {
        search.value = value ?? '';
    },
);

function applyFilters(): void {
    router.get(
        OperationTypeController.index.url(),
        {
            search: search.value.trim() || undefined,
            per_page: props.operationTypes.per_page,
            page: 1,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function openCreateModal(): void {
    editingOperationType.value = null;
    formModalOpen.value = true;
}

function openEditModal(operationType: OperationType): void {
    editingOperationType.value = operationType;
    formModalOpen.value = true;
}

function deleteDescription(operationType: OperationType): string {
    return `Se eliminará "${operationType.name}". Esta acción no se puede deshacer.`;
}
</script>

<template>
    <Head title="Tipos de Operación" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <TooltipProvider :delay-duration="200">
            <Card class="shadow-none">
                <CardHeader>
                    <CardTitle>Tipos de Operación</CardTitle>
                    <CardDescription>
                        Administrá las operaciones disponibles para los
                        inmuebles.
                    </CardDescription>
                </CardHeader>

                <CardContent>
                    <div
                        class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <Button type="button" @click="openCreateModal">
                            <Plus class="size-4" />
                            Nuevo tipo de operación
                        </Button>

                        <div class="w-full sm:max-w-xs">
                            <form @submit.prevent="applyFilters">
                                <div class="relative w-full">
                                    <Search
                                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                    />
                                    <Input
                                        v-model="search"
                                        type="search"
                                        placeholder="Buscar por nombre..."
                                        class="pl-9"
                                        aria-label="Buscar por nombre"
                                    />
                                </div>
                            </form>

                            <p class="mt-1.5 text-xs text-muted-foreground">
                                Presioná <Kbd>Enter</Kbd> para buscar
                            </p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="px-4">Nombre</TableHead>
                                    <TableHead class="px-4">Código</TableHead>
                                    <TableHead class="px-4 text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>

                            <TableBody>
                                <TableEmpty
                                    v-if="operationTypes.data.length === 0"
                                    :colspan="3"
                                    class="py-4 text-center text-muted-foreground"
                                >
                                    {{
                                        filters.search
                                            ? 'No se encontraron tipos de operación con ese nombre.'
                                            : 'No hay tipos de operación cargados.'
                                    }}
                                </TableEmpty>

                                <TableRow
                                    v-for="operationType in operationTypes.data"
                                    :key="operationType.id"
                                >
                                    <TableCell class="px-4 font-medium">
                                        {{ operationType.name }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        <code
                                            class="rounded bg-muted px-2 py-1 text-xs"
                                        >
                                            {{ operationType.code }}
                                        </code>
                                    </TableCell>
                                    <TableCell class="px-4">
                                        <div class="flex justify-end gap-1">
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label="Editar"
                                                        @click="
                                                            openEditModal(
                                                                operationType,
                                                            )
                                                        "
                                                    >
                                                        <Pencil
                                                            class="size-4"
                                                        />
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    Editar
                                                </TooltipContent>
                                            </Tooltip>

                                            <ButtonDeleteAction
                                                :url="
                                                    OperationTypeController.destroy.url(
                                                        operationType.id,
                                                    )
                                                "
                                                title="¿Eliminar tipo de operación?"
                                                :description="
                                                    deleteDescription(
                                                        operationType,
                                                    )
                                                "
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <DataTablePagination
                        :pagination="operationTypes"
                        :route="OperationTypeController.index.url()"
                        :filters="{
                            search: filters.search,
                            per_page: operationTypes.per_page,
                        }"
                    />
                </CardContent>
            </Card>
        </TooltipProvider>

        <OperationTypeFormModal
            v-model:open="formModalOpen"
            :operation-type="editingOperationType"
        />
    </div>
</template>
