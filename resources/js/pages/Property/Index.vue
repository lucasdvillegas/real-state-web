<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, Pencil, Plus, Search, X } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import PropertyController from '@/actions/App/Http/Controllers/PropertyController';
import ButtonDeleteAction from '@/components/TableComponentes/ButtonDeleteAction.vue';
import DataTablePagination from '@/components/TableComponentes/DataTablePagination.vue';
import { Badge } from '@/components/ui/badge';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
import type {
    OperationTypeOption,
    PropertyListRow,
    PropertyTypeOption,
} from '@/types/property';

const ALL = 'all';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Inmuebles',
                href: PropertyController.index(),
            },
        ],
    },
});

const props = defineProps<{
    properties: Paginator<PropertyListRow>;
    filters: {
        search?: string;
        property_type_code?: string;
        operation_type_code?: string;
        per_page?: number;
    };
    propertyTypes: PropertyTypeOption[];
    operationTypes: OperationTypeOption[];
}>();

const search = ref(props.filters.search ?? '');
const propertyTypeFilter = ref(props.filters.property_type_code || ALL);
const operationTypeFilter = ref(props.filters.operation_type_code || ALL);

watch(
    () => props.filters,
    (filters) => {
        search.value = filters.search ?? '';
        propertyTypeFilter.value = filters.property_type_code || ALL;
        operationTypeFilter.value = filters.operation_type_code || ALL;
    },
);

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        propertyTypeFilter.value !== ALL ||
        operationTypeFilter.value !== ALL,
);

function applyFilters(): void {
    router.get(
        PropertyController.index.url(),
        {
            search: search.value.trim() || undefined,
            property_type_code:
                propertyTypeFilter.value === ALL
                    ? undefined
                    : propertyTypeFilter.value,
            operation_type_code:
                operationTypeFilter.value === ALL
                    ? undefined
                    : operationTypeFilter.value,
            per_page: props.properties.per_page,
            page: 1,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function onPropertyTypeChange(selected: AcceptableValue): void {
    propertyTypeFilter.value =
        selected === null || selected === undefined ? ALL : String(selected);
    applyFilters();
}

function onOperationTypeChange(selected: AcceptableValue): void {
    operationTypeFilter.value =
        selected === null || selected === undefined ? ALL : String(selected);
    applyFilters();
}

function clearFilters(): void {
    search.value = '';
    propertyTypeFilter.value = ALL;
    operationTypeFilter.value = ALL;
    applyFilters();
}

function formatPrice(price: string, currency: string): string {
    const value = Number(price);

    return `${currency} ${value.toLocaleString('es-AR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    })}`;
}

function deleteDescription(property: PropertyListRow): string {
    return `Se eliminará "${property.title}". Esta acción no se puede deshacer.`;
}
</script>

<template>
    <Head title="Inmuebles" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <TooltipProvider :delay-duration="200">
            <Card class="shadow-none">
                <CardHeader>
                    <CardTitle>Inmuebles</CardTitle>
                    <CardDescription>
                        Administrá los inmuebles cargados en el sitio.
                    </CardDescription>
                </CardHeader>

                <CardContent>
                    <div
                        class="mb-4 flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <Button as-child>
                                <Link :href="PropertyController.create()">
                                    <Plus class="size-4" />
                                    Nuevo inmueble
                                </Link>
                            </Button>

                            <Button
                                v-if="hasActiveFilters"
                                type="button"
                                variant="ghost"
                                @click="clearFilters"
                            >
                                <X class="size-4" />
                                Limpiar filtros
                            </Button>
                        </div>

                        <div
                            class="flex flex-col gap-3 lg:flex-row lg:items-start"
                        >
                            <div class="w-full lg:w-64">
                                <form @submit.prevent="applyFilters">
                                    <div class="relative w-full">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                        />
                                        <Input
                                            v-model="search"
                                            type="search"
                                            placeholder="Buscar por título..."
                                            class="pl-9"
                                            aria-label="Buscar por título"
                                        />
                                    </div>
                                </form>

                                <p class="mt-1.5 text-xs text-muted-foreground">
                                    Presioná <Kbd>Enter</Kbd> para buscar
                                </p>
                            </div>

                            <div class="flex flex-wrap items-start gap-3">
                                <div class="w-full sm:w-44">
                                    <Select
                                        :model-value="propertyTypeFilter"
                                        @update:model-value="
                                            onPropertyTypeChange
                                        "
                                    >
                                        <SelectTrigger
                                            class="w-full"
                                            aria-label="Filtrar por tipo de inmueble"
                                        >
                                            <SelectValue
                                                placeholder="Tipo de inmueble"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem :value="ALL">
                                                Todos los tipos
                                            </SelectItem>
                                            <SelectItem
                                                v-for="option in propertyTypes"
                                                :key="option.code"
                                                :value="option.code"
                                            >
                                                {{ option.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div class="w-full sm:w-44">
                                    <Select
                                        :model-value="operationTypeFilter"
                                        @update:model-value="
                                            onOperationTypeChange
                                        "
                                    >
                                        <SelectTrigger
                                            class="w-full"
                                            aria-label="Filtrar por tipo de operación"
                                        >
                                            <SelectValue
                                                placeholder="Tipo de operación"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem :value="ALL">
                                                Todas las operaciones
                                            </SelectItem>
                                            <SelectItem
                                                v-for="option in operationTypes"
                                                :key="option.code"
                                                :value="option.code"
                                            >
                                                {{ option.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="w-20 px-4">
                                        Principal
                                    </TableHead>
                                    <TableHead class="px-4">Título</TableHead>
                                    <TableHead class="px-4">Tipo</TableHead>
                                    <TableHead class="px-4">
                                        Operación
                                    </TableHead>
                                    <TableHead class="px-4">Precio</TableHead>
                                    <TableHead class="px-4">Estado</TableHead>
                                    <TableHead class="px-4 text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>

                            <TableBody>
                                <TableEmpty
                                    v-if="properties.data.length === 0"
                                    :colspan="7"
                                    class="py-4 text-center text-muted-foreground"
                                >
                                    {{
                                        hasActiveFilters
                                            ? 'No se encontraron inmuebles con esos filtros.'
                                            : 'No hay inmuebles cargados.'
                                    }}
                                </TableEmpty>

                                <TableRow
                                    v-for="property in properties.data"
                                    :key="property.id"
                                >
                                    <TableCell class="px-4">
                                        <img
                                            v-if="property.primary_image_url"
                                            :src="property.primary_image_url"
                                            :alt="property.title"
                                            class="h-10 w-14 rounded object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex h-10 w-14 items-center justify-center rounded bg-muted text-muted-foreground"
                                        >
                                            <Building2
                                                class="size-4"
                                                aria-hidden="true"
                                            />
                                        </div>
                                    </TableCell>
                                    <TableCell
                                        class="max-w-[260px] truncate px-4 font-medium"
                                    >
                                        {{ property.title }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        {{ property.property_type }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        {{ property.operation_type }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        {{
                                            formatPrice(
                                                property.price,
                                                property.currency_code,
                                            )
                                        }}
                                    </TableCell>
                                    <TableCell class="px-4">
                                        <Badge variant="secondary">
                                            {{ property.status }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell class="px-4">
                                        <div class="flex justify-end gap-1">
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        as-child
                                                    >
                                                        <Link
                                                            :href="
                                                                PropertyController.edit(
                                                                    property.id,
                                                                )
                                                            "
                                                            aria-label="Editar"
                                                        >
                                                            <Pencil
                                                                class="size-4"
                                                            />
                                                        </Link>
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    Editar
                                                </TooltipContent>
                                            </Tooltip>

                                            <ButtonDeleteAction
                                                :url="
                                                    PropertyController.destroy.url(
                                                        property.id,
                                                    )
                                                "
                                                title="¿Eliminar inmueble?"
                                                :description="
                                                    deleteDescription(property)
                                                "
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <DataTablePagination
                        :pagination="properties"
                        :route="PropertyController.index.url()"
                        :filters="{
                            search: filters.search,
                            property_type_code: filters.property_type_code,
                            operation_type_code: filters.operation_type_code,
                            per_page: properties.per_page,
                        }"
                    />
                </CardContent>
            </Card>
        </TooltipProvider>
    </div>
</template>
