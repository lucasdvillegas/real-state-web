<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import type { AcceptableValue } from "reka-ui";
import { useForm } from "vee-validate";
import { computed, ref, watch } from "vue";
import { toast } from "vue-sonner";
import * as yup from "yup";
import PropertyController from "@/actions/App/Http/Controllers/PropertyController";
import InputError from "@/components/InputError.vue";
import PropertyFeaturesEditor from "@/components/Property/PropertyFeaturesEditor.vue";
import PropertyImagesUploader from "@/components/Property/PropertyImagesUploader.vue";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import { Textarea } from "@/components/ui/textarea";
import type {
    CurrencyOption,
    OperationTypeOption,
    PropertyFeatureOption,
    PropertyFeatureRow,
    PropertyFormData,
    PropertyImageItem,
    PropertyStatusOption,
    PropertyTypeOption,
} from "@/types/property";

const props = defineProps<{
    property?: PropertyFormData | null;
    propertyTypes: PropertyTypeOption[];
    operationTypes: OperationTypeOption[];
    currencies: CurrencyOption[];
    propertyStatuses: PropertyStatusOption[];
    propertyFeatures: PropertyFeatureOption[];
}>();

const isEditing = computed(() => Boolean(props.property));
const saving = ref(false);

const schema = yup.object({
    title: yup
        .string()
        .trim()
        .required("El título es obligatorio.")
        .max(20, "El título no puede superar los 20 caracteres."),
    description: yup
        .string()
        .trim()
        .required("La descripción es obligatoria.")
        .max(255, "La descripción no puede superar los 255 caracteres."),
    address: yup
        .string()
        .trim()
        .required("La dirección es obligatoria.")
        .max(20, "La dirección no puede superar los 20 caracteres."),
    price: yup
        .string()
        .trim()
        .required("El precio es obligatorio.")
        .test(
            "price-format",
            "Ingresá un precio válido mayor a 0 con hasta 2 decimales.",
            (value) => {
                const price = String(value ?? "");

                return (
                    /^\d{1,10}(\.\d{1,2})?$/.test(price) && Number(price) > 0
                );
            },
        ),
    property_type_code: yup
        .string()
        .required("Seleccioná un tipo de inmueble."),
    operation_type_code: yup
        .string()
        .required("Seleccioná un tipo de operación."),
    currency_code: yup.string().required("Seleccioná una moneda."),
    status_code: yup.string().required("Seleccioná un estado."),
});

const { handleSubmit, defineField, errors, setErrors } = useForm({
    validationSchema: schema,
    initialValues: {
        title: props.property?.title ?? "",
        description: props.property?.description ?? "",
        address: props.property?.address ?? "",
        price: props.property?.price ?? "",
        property_type_code: props.property?.property_type_code ?? "",
        operation_type_code: props.property?.operation_type_code ?? "",
        currency_code: props.property?.currency_code ?? "",
        status_code: props.property?.status_code ?? "",
    },
});

const [title] = defineField("title");
const [description] = defineField("description");
const [address] = defineField("address");
const [price] = defineField("price");
const [propertyTypeCode] = defineField("property_type_code");
const [operationTypeCode] = defineField("operation_type_code");
const [currencyCode] = defineField("currency_code");
const [statusCode] = defineField("status_code");

const features = ref<PropertyFeatureRow[]>(
    props.property?.features.map((feature) => ({ ...feature })) ?? [],
);
const featureError = ref<string | null>(null);
const images = ref<PropertyImageItem[]>(
    props.property?.images.map((image) => ({
        id: image.id,
        url: image.url,
        alt: image.alt ?? "",
        isPrimary: image.is_primary,
    })) ?? [],
);
const imageError = ref<string | null>(null);

const statusOptions = computed(() =>
    props.propertyStatuses.filter(
        (status) =>
            status.operation_type_code === null ||
            status.operation_type_code === operationTypeCode.value,
    ),
);

watch(operationTypeCode, () => {
    if (
        !statusOptions.value.some((status) => status.code === statusCode.value)
    ) {
        statusCode.value = "";
    }
});

function selectedValue(selected: AcceptableValue): string {
    return selected === null || selected === undefined ? "" : String(selected);
}

function onPropertyTypeChange(selected: AcceptableValue): void {
    propertyTypeCode.value = selectedValue(selected);
}

function onOperationTypeChange(selected: AcceptableValue): void {
    operationTypeCode.value = selectedValue(selected);
}

function onCurrencyChange(selected: AcceptableValue): void {
    currencyCode.value = selectedValue(selected);
}

function onStatusChange(selected: AcceptableValue): void {
    statusCode.value = selectedValue(selected);
}

function validateCustomFields(): boolean {
    if (features.value.length === 0) {
        featureError.value = "Agregá al menos una característica.";
    } else if (features.value.some((feature) => feature.value.trim() === "")) {
        featureError.value = "El valor de cada característica es obligatorio.";
    } else {
        featureError.value = null;
    }

    if (images.value.length === 0) {
        imageError.value = "Seleccioná al menos una imagen.";
    } else if (images.value.length > 10) {
        imageError.value = "El inmueble puede tener hasta 10 imágenes.";
    } else if (images.value.some((image) => image.alt.trim().length > 20)) {
        imageError.value =
            "El texto alternativo no puede superar los 20 caracteres.";
    } else {
        imageError.value = null;
    }

    return featureError.value === null && imageError.value === null;
}

const submit = handleSubmit((values) => {
    featureError.value = null;
    imageError.value = null;

    if (!validateCustomFields()) {
        toast.error("Revisá los campos del formulario.");

        return;
    }

    saving.value = true;

    const existingItems = images.value.filter(
        (image): image is PropertyImageItem & { id: number } =>
            typeof image.id === "number",
    );
    const newItems = images.value.filter(
        (image): image is PropertyImageItem & { file: File } =>
            image.id === undefined && image.file instanceof File,
    );
    const primaryExisting = existingItems.find((image) => image.isPrimary);
    const primaryNewIndex = newItems.findIndex((image) => image.isPrimary);

    const payload = {
        title: values.title.trim(),
        description: values.description.trim(),
        address: values.address.trim(),
        price: String(values.price ?? "").trim(),
        property_type_code: values.property_type_code,
        operation_type_code: values.operation_type_code,
        currency_code: values.currency_code,
        status_code: values.status_code,
        features: features.value.map((feature) => ({
            property_feature_code: feature.property_feature_code,
            value: feature.value.trim(),
        })),
        existing_images: existingItems.map((image) => ({
            id: image.id,
            alt: image.alt.trim() || null,
        })),
        images: newItems.map((image) => image.file),
        new_image_alts: newItems.map((image) => image.alt.trim() || null),
        primary_existing_id: primaryExisting?.id ?? null,
        primary_new_index: primaryNewIndex >= 0 ? primaryNewIndex : null,
    };

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onError: (serverErrors: Record<string, string>) => {
            setErrors(serverErrors);

            const featureServerError = Object.entries(serverErrors).find(
                ([key]) => key.startsWith("features"),
            )?.[1];

            if (featureServerError) {
                featureError.value = featureServerError;
            }

            const imageServerError = Object.entries(serverErrors).find(
                ([key]) =>
                    key.startsWith("images") ||
                    key.startsWith("new_image_alts") ||
                    key.startsWith("existing_images"),
            )?.[1];

            if (imageServerError) {
                imageError.value = imageServerError;
            }

            toast.error("Revisá los campos del formulario.");
        },
        onFinish: () => {
            saving.value = false;
        },
    };

    if (props.property) {
        router.post(
            PropertyController.update.url(props.property.id),
            { _method: "put", ...payload },
            options,
        );
    } else {
        router.post(PropertyController.store.url(), payload, options);
    }
});
</script>

<template>
    <Card class="m-4 flex h-full flex-col shadow-none">
        <CardHeader>
            <CardTitle>
                {{ isEditing ? "Editar inmueble" : "Nuevo inmueble" }}
            </CardTitle>
            <CardDescription>
                {{
                    isEditing
                        ? "Modificá la información del inmueble."
                        : "Completá la información del nuevo inmueble."
                }}
            </CardDescription>
        </CardHeader>

        <CardContent class="flex-1">
            <form
                id="property-form"
                class="grid gap-6 lg:grid-cols-2 lg:items-start"
                @submit.prevent="submit"
            >
                <div class="grid min-w-0 gap-6">
                    <section class="grid min-w-0 gap-4">
                        <div>
                            <h2 class="text-sm font-medium">
                                Información básica
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Título, descripción y dirección del inmueble.
                            </p>
                        </div>

                        <div class="grid gap-2">
                            <Label for="title">Título</Label>
                            <Input
                                id="title"
                                v-model="title"
                                v-focus="!isEditing"
                                autocomplete="off"
                                maxlength="20"
                                placeholder="Ej. Casa en Barrio Norte"
                            />
                            <InputError :message="errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Descripción</Label>
                            <Textarea
                                id="description"
                                v-model="description"
                                rows="3"
                                maxlength="255"
                                placeholder="Detalles particulares del inmueble"
                            />
                            <InputError :message="errors.description" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="address">Dirección</Label>
                            <Input
                                id="address"
                                v-model="address"
                                autocomplete="off"
                                maxlength="20"
                                placeholder="Ej. Av. Siempre Viva 742"
                            />
                            <InputError :message="errors.address" />
                        </div>
                    </section>

                    <section class="grid min-w-0 gap-4">
                        <div>
                            <h2 class="text-sm font-medium">
                                Clasificación y precio
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Tipo de inmueble, operación, precio, moneda y
                                estado.
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="property_type_code">
                                    Tipo de inmueble
                                </Label>
                                <Select
                                    :model-value="propertyTypeCode || undefined"
                                    @update:model-value="onPropertyTypeChange"
                                >
                                    <SelectTrigger
                                        id="property_type_code"
                                        class="w-full"
                                    >
                                        <SelectValue
                                            placeholder="Seleccionar tipo"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in propertyTypes"
                                            :key="option.code"
                                            :value="option.code"
                                        >
                                            {{ option.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    :message="errors.property_type_code"
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="operation_type_code">
                                    Tipo de operación
                                </Label>
                                <Select
                                    :model-value="
                                        operationTypeCode || undefined
                                    "
                                    @update:model-value="onOperationTypeChange"
                                >
                                    <SelectTrigger
                                        id="operation_type_code"
                                        class="w-full"
                                    >
                                        <SelectValue
                                            placeholder="Seleccionar operación"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in operationTypes"
                                            :key="option.code"
                                            :value="option.code"
                                        >
                                            {{ option.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError
                                    :message="errors.operation_type_code"
                                />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="price">Precio</Label>
                                <Input
                                    id="price"
                                    v-model="price"
                                    type="number"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    inputmode="decimal"
                                    placeholder="Ej. 150000"
                                />
                                <InputError :message="errors.price" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="currency_code">Moneda</Label>
                                <Select
                                    :model-value="currencyCode || undefined"
                                    @update:model-value="onCurrencyChange"
                                >
                                    <SelectTrigger
                                        id="currency_code"
                                        class="w-full"
                                    >
                                        <SelectValue
                                            placeholder="Seleccionar moneda"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in currencies"
                                            :key="option.code"
                                            :value="option.code"
                                        >
                                            {{ option.name }} ({{
                                                option.code
                                            }})
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="errors.currency_code" />
                            </div>
                        </div>

                        <div class="grid gap-2 sm:max-w-xs">
                            <Label for="status_code">Estado</Label>
                            <Select
                                :model-value="statusCode || undefined"
                                :disabled="!operationTypeCode"
                                @update:model-value="onStatusChange"
                            >
                                <SelectTrigger id="status_code" class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            operationTypeCode
                                                ? 'Seleccionar estado'
                                                : 'Elegí una operación primero'
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in statusOptions"
                                        :key="option.code"
                                        :value="option.code"
                                    >
                                        {{ option.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="errors.status_code" />
                        </div>
                    </section>
                </div>

                <div class="grid min-w-0 gap-6">
                    <section class="grid min-w-0 gap-3">
                        <div>
                            <h2 class="text-sm font-medium md:mt-6.5">
                                Características
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Agregá las características del inmueble y su
                                valor.
                            </p>
                        </div>

                        <PropertyFeaturesEditor
                            v-model="features"
                            :features="propertyFeatures"
                            :error="featureError"
                        />
                    </section>

                    <section class="grid min-w-0 gap-3">
                        <div>
                            <h2 class="text-sm font-medium">Imágenes</h2>
                            <p class="text-xs text-muted-foreground">
                                Cargá las fotos del inmueble y elegí cuál es la
                                principal.
                            </p>
                        </div>

                        <PropertyImagesUploader
                            v-model="images"
                            :error="imageError"
                        />
                    </section>
                </div>
            </form>
        </CardContent>

        <CardFooter class="flex justify-end gap-4 p-4">
            <Button type="submit" form="property-form" :disabled="saving">
                <Spinner v-if="saving" />
                {{ isEditing ? "Actualizar" : "Guardar" }}
            </Button>

            <Button as-child variant="outline" :disabled="saving">
                <Link :href="PropertyController.index()">Cancelar</Link>
            </Button>
        </CardFooter>
    </Card>
</template>
