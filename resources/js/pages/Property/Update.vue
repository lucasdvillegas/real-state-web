<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PropertyController from '@/actions/App/Http/Controllers/PropertyController';
import PropertyForm from '@/components/Property/PropertyForm.vue';
import type {
    CurrencyOption,
    OperationTypeOption,
    PropertyFeatureOption,
    PropertyFormData,
    PropertyStatusOption,
    PropertyTypeOption,
} from '@/types/property';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Inmuebles',
                href: PropertyController.index(),
            },
            {
                title: 'Editar inmueble',
                href: PropertyController.index(),
            },
        ],
    },
});

defineProps<{
    property: PropertyFormData;
    propertyTypes: PropertyTypeOption[];
    operationTypes: OperationTypeOption[];
    currencies: CurrencyOption[];
    propertyStatuses: PropertyStatusOption[];
    propertyFeatures: PropertyFeatureOption[];
}>();
</script>

<template>
    <Head title="Editar inmueble" />

    <PropertyForm
        :property="property"
        :property-types="propertyTypes"
        :operation-types="operationTypes"
        :currencies="currencies"
        :property-statuses="propertyStatuses"
        :property-features="propertyFeatures"
    />
</template>
