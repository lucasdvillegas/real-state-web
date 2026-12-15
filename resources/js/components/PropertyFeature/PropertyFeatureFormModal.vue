<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useForm } from 'vee-validate';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import * as yup from 'yup';
import PropertyFeatureController from '@/actions/App/Http/Controllers/PropertyFeatureController';
import FeatureIconPicker from '@/components/FeatureIconPicker.vue';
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
import { Spinner } from '@/components/ui/spinner';
import type { PropertyFeature } from '@/types/propertyFeature';

const props = defineProps<{
    open: boolean;
    propertyFeature: PropertyFeature | null;
    icons: Array<{ name: string; label: string }>;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const saving = ref(false);
const isEditing = computed(() => props.propertyFeature !== null);

const schema = yup.object({
    name: yup
        .string()
        .trim()
        .required('El nombre es obligatorio.')
        .max(255, 'El nombre no puede superar los 255 caracteres.'),
    icon_code: yup.string().nullable(),
});

const { handleSubmit, defineField, errors, setErrors, resetForm } = useForm({
    validationSchema: schema,
    initialValues: {
        name: props.propertyFeature?.name ?? '',
        icon_code: props.propertyFeature?.icon_code ?? null,
    },
});

const [name] = defineField('name');
const [iconCode] = defineField('icon_code');

watch(
    () => props.open,
    (open) => {
        if (open) {
            resetForm({
                values: {
                    name: props.propertyFeature?.name ?? '',
                    icon_code: props.propertyFeature?.icon_code ?? null,
                },
            });
            setErrors({});
        }
    },
);

const submit = handleSubmit((values) => {
    saving.value = true;

    const payload = {
        name: values.name,
        icon_code: values.icon_code || null,
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
        onError: (serverErrors: Record<string, string>) => {
            setErrors(serverErrors);
            toast.error('Revisá los campos del formulario.');
        },
        onFinish: () => {
            saving.value = false;
        },
    };

    if (props.propertyFeature) {
        router.put(
            PropertyFeatureController.update.url(props.propertyFeature.id),
            payload,
            options,
        );
    } else {
        router.post(PropertyFeatureController.store.url(), payload, options);
    }
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? 'Editar característica'
                            : 'Nueva característica'
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        isEditing
                            ? 'Modificá el nombre o el ícono del registro.'
                            : 'Ingresá el nombre y elegí un ícono. El código se genera automáticamente a partir del nombre.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <form
                id="property-feature-form"
                class="grid gap-4"
                @submit.prevent="submit"
            >
                <div class="grid gap-2">
                    <Label for="property-feature-name">Nombre</Label>
                    <Input
                        id="property-feature-name"
                        v-model="name"
                        v-focus
                        autocomplete="off"
                        placeholder="Ej. Superficie cubierta (mts2)"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div v-if="propertyFeature" class="grid gap-2">
                    <Label for="property-feature-code">Código</Label>
                    <Input
                        id="property-feature-code"
                        :model-value="propertyFeature.code"
                        disabled
                    />
                    <p class="text-xs text-muted-foreground">
                        El código no se modifica al editar el nombre.
                    </p>
                </div>

                <div class="grid gap-2">
                    <Label>Ícono</Label>
                    <FeatureIconPicker v-model="iconCode" :icons="icons" />
                    <InputError :message="errors.icon_code" />
                </div>
            </form>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="saving"
                    >
                        Cancelar
                    </Button>
                </DialogClose>

                <Button
                    type="submit"
                    form="property-feature-form"
                    :disabled="saving"
                >
                    <Spinner v-if="saving" />
                    {{ isEditing ? 'Actualizar' : 'Guardar' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
