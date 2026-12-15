<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useForm } from 'vee-validate';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import * as yup from 'yup';
import OperationTypeController from '@/actions/App/Http/Controllers/OperationTypeController';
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
import type { OperationType } from '@/types/operationType';

const props = defineProps<{
    open: boolean;
    operationType: OperationType | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const saving = ref(false);
const isEditing = computed(() => props.operationType !== null);

const schema = yup.object({
    name: yup
        .string()
        .trim()
        .required('El nombre es obligatorio.')
        .max(255, 'El nombre no puede superar los 255 caracteres.'),
});

const { handleSubmit, defineField, errors, setErrors, resetForm } = useForm({
    validationSchema: schema,
    initialValues: {
        name: props.operationType?.name ?? '',
    },
});

const [name] = defineField('name');

watch(
    () => props.open,
    (open) => {
        if (open) {
            resetForm({
                values: { name: props.operationType?.name ?? '' },
            });
            setErrors({});
        }
    },
);

const submit = handleSubmit((values) => {
    saving.value = true;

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

    if (props.operationType) {
        router.put(
            OperationTypeController.update.url(props.operationType.id),
            { name: values.name },
            options,
        );
    } else {
        router.post(
            OperationTypeController.store.url(),
            { name: values.name },
            options,
        );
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
                            ? 'Editar tipo de operación'
                            : 'Nuevo tipo de operación'
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        isEditing
                            ? 'Modificá el nombre del registro.'
                            : 'Ingresá el nombre. El código se genera automáticamente a partir de él.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <form
                id="operation-type-form"
                class="grid gap-4"
                @submit.prevent="submit"
            >
                <div class="grid gap-2">
                    <Label for="operation-type-name">Nombre</Label>
                    <Input
                        id="operation-type-name"
                        v-model="name"
                        v-focus
                        autocomplete="off"
                        placeholder="Ej. Venta"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div v-if="operationType" class="grid gap-2">
                    <Label for="operation-type-code">Código</Label>
                    <Input
                        id="operation-type-code"
                        :model-value="operationType.code"
                        disabled
                    />
                    <p class="text-xs text-muted-foreground">
                        El código no se modifica al editar el nombre.
                    </p>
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
                    form="operation-type-form"
                    :disabled="saving"
                >
                    <Spinner v-if="saving" />
                    {{ isEditing ? 'Actualizar' : 'Guardar' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
