<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import PropertyFeatureController from '@/actions/App/Http/Controllers/PropertyFeatureController';
import FeatureIcon from '@/components/FeatureIcon.vue';
import PropertyFeatureFormModal from '@/components/PropertyFeature/PropertyFeatureFormModal.vue';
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
import type { PropertyFeature } from '@/types/propertyFeature';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Características de Inmuebles',
                href: PropertyFeatureController.index(),
            },
        ],
    },
});

const props = defineProps<{
    propertyFeatures: Paginator<PropertyFeature>;
    filters: {
        search?: string;
        per_page?: number;
    };
    icons: Array<{ name: string; label: string }>;
}>();

const search = ref(props.filters.search ?? '');
const formModalOpen = ref(false);
const editingPropertyFeature = ref<PropertyFeature | null>(null);

watch(
    () => props.filters.search,
    (value) => {
        search.value = value ?? '';
    },
);

function applyFilters(): void {
    router.get(
        PropertyFeatureController.index.url(),
        {
            search: search.value.trim() || undefined,
            per_page: props.propertyFeatures.per_page,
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
    editingPropertyFeature.value = null;
    formModalOpen.value = true;
}

function openEditModal(propertyFeature: PropertyFeature): void {
    editingPropertyFeature.value = propertyFeature;
    formModalOpen.value = true;
}

function deleteDescription(propertyFeature: PropertyFeature): string {
    return `Se eliminará "${propertyFeature.name}". Esta acción no se puede deshacer.`;
}
</script>

<template>
    <Head title="Características de Inmuebles" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <TooltipProvider :delay-duration="200">
            <Card class="shadow-none">
                <CardHeader>
                    <CardTitle>Características de Inmuebles</CardTitle>
                    <CardDescription>
                        Administrá las características disponibles para los
                        inmuebles.
                    </CardDescription>
                </CardHeader>

                <CardContent>
                    <div
                        class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <Button type="button" @click="openCreateModal">
                            <Plus class="size-4" />
                            Nueva característica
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
                                    <TableHead class="w-12 px-4">
                                        Ícono
                                    </TableHead>
                                    <TableHead class="px-4">Nombre</TableHead>
                                    <TableHead class="px-4">Código</TableHead>
                                    <TableHead class="px-4 text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>

                            <TableBody>
                                <TableEmpty
                                    v-if="propertyFeatures.data.length === 0"
                                    :colspan="4"
                                    class="py-4 text-center text-muted-foreground"
                                >
                                    {{
                                        filters.search
                                            ? 'No se encontraron características con ese nombre.'
                                            : 'No hay características cargadas.'
                                    }}
                                </TableEmpty>

                                <TableRow
                                    v-for="propertyFeature in propertyFeatures.data"
                                    :key="propertyFeature.id"
                                >
                                    <TableCell class="px-4">
                                        <FeatureIcon
                                            :name="propertyFeature.icon_code"
                                            class="size-4 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                    </TableCell>
                                    <TableCell class="px-4 font-medium">
                                        {{ propertyFeature.name }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        <code
                                            class="rounded bg-muted px-2 py-1 text-xs"
                                        >
                                            {{ propertyFeature.code }}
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
                                                                propertyFeature,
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
                                                    PropertyFeatureController.destroy.url(
                                                        propertyFeature.id,
                                                    )
                                                "
                                                title="¿Eliminar característica?"
                                                :description="
                                                    deleteDescription(
                                                        propertyFeature,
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
                        :pagination="propertyFeatures"
                        :route="PropertyFeatureController.index.url()"
                        :filters="{
                            search: filters.search,
                            per_page: propertyFeatures.per_page,
                        }"
                    />
                </CardContent>
            </Card>
        </TooltipProvider>

        <PropertyFeatureFormModal
            v-model:open="formModalOpen"
            :property-feature="editingPropertyFeature"
            :icons="icons"
        />
    </div>
</template>
