<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import PropertyTypeController from '@/actions/App/Http/Controllers/PropertyTypeController';
import PropertyTypeFormModal from '@/components/PropertyType/PropertyTypeFormModal.vue';
import ButtonDeleteAction from '@/components/TableComponentes/ButtonDeleteAction.vue';
import DataTablePagination from '@/components/TableComponentes/DataTablePagination.vue';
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
import type { Paginator } from '@/types/pagination';
import type { PropertyType } from '@/types/propertyType';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tipos de Inmueble',
                href: PropertyTypeController.index(),
            },
        ],
    },
});

const props = defineProps<{
    propertyTypes: Paginator<PropertyType>;
    filters: {
        search?: string;
        per_page?: number;
    };
}>();

const search = ref(props.filters.search ?? '');
const formModalOpen = ref(false);
const editingPropertyType = ref<PropertyType | null>(null);

watch(
    () => props.filters.search,
    (value) => {
        search.value = value ?? '';
    },
);

function applyFilters(): void {
    router.get(
        PropertyTypeController.index.url(),
        {
            search: search.value.trim() || undefined,
            per_page: props.propertyTypes.per_page,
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
    editingPropertyType.value = null;
    formModalOpen.value = true;
}

function openEditModal(propertyType: PropertyType): void {
    editingPropertyType.value = propertyType;
    formModalOpen.value = true;
}

function deleteDescription(propertyType: PropertyType): string {
    return `Se eliminará "${propertyType.name}". Esta acción no se puede deshacer.`;
}
</script>

<template>
    <Head title="Tipos de Inmueble" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <TooltipProvider :delay-duration="200">
            <Card class="shadow-none">
                <CardHeader>
                    <CardTitle>Tipos de Inmueble</CardTitle>
                    <CardDescription>
                        Administrá los tipos de inmuebles disponibles.
                    </CardDescription>
                </CardHeader>

                <CardContent>
                    <div
                        class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <Button type="button" @click="openCreateModal">
                            <Plus class="size-4" />
                            Nuevo tipo de inmueble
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
                                    v-if="propertyTypes.data.length === 0"
                                    :colspan="3"
                                    class="py-4 text-center text-muted-foreground"
                                >
                                    {{
                                        filters.search
                                            ? 'No se encontraron tipos de inmueble con ese nombre.'
                                            : 'No hay tipos de inmueble cargados.'
                                    }}
                                </TableEmpty>

                                <TableRow
                                    v-for="propertyType in propertyTypes.data"
                                    :key="propertyType.id"
                                >
                                    <TableCell class="px-4 font-medium">
                                        {{ propertyType.name }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        <code
                                            class="rounded bg-muted px-2 py-1 text-xs"
                                        >
                                            {{ propertyType.code }}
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
                                                                propertyType,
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
                                                    PropertyTypeController.destroy.url(
                                                        propertyType.id,
                                                    )
                                                "
                                                title="¿Eliminar tipo de inmueble?"
                                                :description="
                                                    deleteDescription(
                                                        propertyType,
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
                        :pagination="propertyTypes"
                        :route="PropertyTypeController.index.url()"
                        :filters="{
                            search: filters.search,
                            per_page: propertyTypes.per_page,
                        }"
                    />
                </CardContent>
            </Card>
        </TooltipProvider>

        <PropertyTypeFormModal
            v-model:open="formModalOpen"
            :property-type="editingPropertyType"
        />
    </div>
</template>
