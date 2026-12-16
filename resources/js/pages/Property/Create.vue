<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PropertyController from '@/actions/App/Http/Controllers/PropertyController';
import PropertyForm from '@/components/Property/PropertyForm.vue';
import type {
    CurrencyOption,
    OperationTypeOption,
    PropertyFeatureOption,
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
                title: 'Nuevo inmueble',
                href: PropertyController.create(),
            },
        ],
    },
});

defineProps<{
    propertyTypes: PropertyTypeOption[];
    operationTypes: OperationTypeOption[];
    currencies: CurrencyOption[];
    propertyStatuses: PropertyStatusOption[];
    propertyFeatures: PropertyFeatureOption[];
}>();
</script>

<template>
    <Head title="Nuevo inmueble" />

    <PropertyForm
        :property-types="propertyTypes"
        :operation-types="operationTypes"
        :currencies="currencies"
        :property-statuses="propertyStatuses"
        :property-features="propertyFeatures"
    />
</template>
