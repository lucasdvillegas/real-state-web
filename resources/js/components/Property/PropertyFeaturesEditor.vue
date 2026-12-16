<script setup lang="ts">
import type { AcceptableValue } from 'reka-ui';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { useForm } from 'vee-validate';
import { computed, ref } from 'vue';
import * as yup from 'yup';
import FeatureIcon from '@/components/FeatureIcon.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
import type {
    PropertyFeatureOption,
    PropertyFeatureRow,
} from '@/types/property';

const rows = defineModel<PropertyFeatureRow[]>({ default: () => [] });

const props = defineProps<{
    features: PropertyFeatureOption[];
    error?: string | null;
}>();

const dialogOpen = ref(false);
const editingIndex = ref<number | null>(null);

const schema = yup.object({
    property_feature_code: yup
        .string()
        .required('Seleccioná una característica.'),
    value: yup
        .string()
        .trim()
        .required('El valor es obligatorio.')
        .max(20, 'El valor no puede superar los 20 caracteres.'),
});

const { handleSubmit, defineField, errors, setErrors, resetForm } = useForm({
    validationSchema: schema,
    initialValues: {
        property_feature_code: '',
        value: '',
    },
});

const [featureCode] = defineField('property_feature_code');
const [value] = defineField('value');

const availableFeatures = computed(() =>
    props.features.filter(
        (feature) =>
            feature.code === featureCode.value ||
            !rows.value.some(
                (row) => row.property_feature_code === feature.code,
            ),
    ),
);

const allFeaturesUsed = computed(
    () =>
        props.features.length === 0 ||
        rows.value.length >= props.features.length,
);

function featureName(code: string): string {
    return (
        props.features.find((feature) => feature.code === code)?.name ?? code
    );
}

function featureIcon(code: string): string | null {
    return (
        props.features.find((feature) => feature.code === code)?.icon_code ??
        null
    );
}

function onFeatureChange(selected: AcceptableValue): void {
    featureCode.value =
        selected === null || selected === undefined ? '' : String(selected);
}

function openCreate(): void {
    editingIndex.value = null;
    resetForm({
        values: {
            property_feature_code: '',
            value: '',
        },
    });
    setErrors({});
    dialogOpen.value = true;
}

function openEdit(index: number): void {
    editingIndex.value = index;
    const row = rows.value[index];

    resetForm({
        values: {
            property_feature_code: row.property_feature_code,
            value: row.value,
        },
    });
    setErrors({});
    dialogOpen.value = true;
}

function remove(index: number): void {
    const next = [...rows.value];
    next.splice(index, 1);
    rows.value = next;
}

const submit = handleSubmit((values) => {
    const row: PropertyFeatureRow = {
        property_feature_code: values.property_feature_code ?? '',
        value: (values.value ?? '').trim(),
    };
    const next = [...rows.value];

    if (editingIndex.value !== null) {
        next[editingIndex.value] = row;
    } else {
        next.push(row);
    }

    rows.value = next;
    dialogOpen.value = false;
});
</script>

<template>
    <TooltipProvider :delay-duration="200">
        <div class="grid min-w-0 gap-3">
            <div>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="allFeaturesUsed"
                    @click="openCreate"
                >
                    <Plus class="size-4" />
                    Agregar característica
                </Button>
            </div>

            <p
                v-if="features.length === 0"
                class="text-xs text-muted-foreground"
            >
                Primero creá características en el catálogo.
            </p>

            <div class="min-w-0 overflow-hidden rounded-md border">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="px-4">Característica</TableHead>
                            <TableHead class="px-4">Valor</TableHead>
                            <TableHead class="px-4 text-right">
                                Acciones
                            </TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody>
                        <TableEmpty
                            v-if="rows.length === 0"
                            :colspan="3"
                            class="py-4 text-center text-muted-foreground"
                        >
                            Todavía no agregaste características.
                        </TableEmpty>

                        <TableRow
                            v-for="(row, index) in rows"
                            :key="row.property_feature_code"
                        >
                            <TableCell class="px-4">
                                <div class="flex items-center gap-2">
                                    <FeatureIcon
                                        :name="
                                            featureIcon(
                                                row.property_feature_code,
                                            )
                                        "
                                        class="size-4 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    <span>
                                        {{
                                            featureName(
                                                row.property_feature_code,
                                            )
                                        }}
                                    </span>
                                </div>
                            </TableCell>
                            <TableCell class="px-4">
                                {{ row.value }}
                            </TableCell>
                            <TableCell class="px-4">
                                <div class="flex justify-end gap-1">
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Editar"
                                                @click="openEdit(index)"
                                            >
                                                <Pencil class="size-4" />
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            Editar
                                        </TooltipContent>
                                    </Tooltip>

                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="text-destructive hover:text-destructive"
                                                aria-label="Quitar"
                                                @click="remove(index)"
                                            >
                                                <Trash2 class="size-4" />
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            Quitar
                                        </TooltipContent>
                                    </Tooltip>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <InputError :message="error ?? undefined" />
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingIndex !== null
                                ? 'Editar característica'
                                : 'Agregar característica'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Elegí una característica del catálogo e ingresá su
                        valor.
                    </DialogDescription>
                </DialogHeader>

                <form
                    id="property-feature-row-form"
                    class="grid gap-4"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-2">
                        <Label for="property-feature-row-code">
                            Característica
                        </Label>
                        <Select
                            :model-value="featureCode || undefined"
                            @update:model-value="onFeatureChange"
                        >
                            <SelectTrigger
                                id="property-feature-row-code"
                                class="w-full"
                            >
                                <SelectValue
                                    placeholder="Seleccionar característica"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in availableFeatures"
                                    :key="option.code"
                                    :value="option.code"
                                >
                                    <div class="flex items-center gap-2">
                                        <FeatureIcon
                                            :name="option.icon_code"
                                            class="size-4"
                                        />
                                        <span>{{ option.name }}</span>
                                    </div>
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.property_feature_code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="property-feature-row-value">Valor</Label>
                        <Input
                            id="property-feature-row-value"
                            v-model="value"
                            v-focus
                            autocomplete="off"
                            maxlength="20"
                            placeholder="Ej. 3, 80, Sí"
                        />
                        <InputError :message="errors.value" />
                    </div>
                </form>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            Cancelar
                        </Button>
                    </DialogClose>

                    <Button type="submit" form="property-feature-row-form">
                        {{ editingIndex !== null ? 'Actualizar' : 'Agregar' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </TooltipProvider>
</template>
