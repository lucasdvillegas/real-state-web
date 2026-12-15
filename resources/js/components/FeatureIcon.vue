<script setup lang="ts">
import type { Component } from 'vue';
import { computed } from 'vue';
import {
    ArrowUpDown,
    BadgeCheck,
    Bath,
    BedDouble,
    Briefcase,
    Building2,
    CalendarClock,
    Car,
    CircleDot,
    Dog,
    Dumbbell,
    Fence,
    Flame,
    Receipt,
    Ruler,
    Scan,
    ShieldCheck,
    Snowflake,
    Sofa,
    Sparkles,
    Store,
    Sun,
    Trees,
    Utensils,
    Warehouse,
    WashingMachine,
    Waves,
    Wifi,
} from '@lucide/vue';

// Keys must match config/feature-icons.php.
const icons: Record<string, Component> = {
    'bed-double': BedDouble,
    bath: Bath,
    car: Car,
    ruler: Ruler,
    scan: Scan,
    waves: Waves,
    'arrow-up-down': ArrowUpDown,
    'shield-check': ShieldCheck,
    'badge-check': BadgeCheck,
    receipt: Receipt,
    'calendar-clock': CalendarClock,
    sofa: Sofa,
    utensils: Utensils,
    trees: Trees,
    flame: Flame,
    fence: Fence,
    'washing-machine': WashingMachine,
    snowflake: Snowflake,
    sun: Sun,
    wifi: Wifi,
    warehouse: Warehouse,
    'building-2': Building2,
    briefcase: Briefcase,
    store: Store,
    dog: Dog,
    dumbbell: Dumbbell,
    sparkles: Sparkles,
    'circle-dot': CircleDot,
};

const props = defineProps<{
    name?: string | null;
}>();

const icon = computed(() => (props.name && icons[props.name]) || CircleDot);
</script>

<template>
    <component :is="icon" />
</template>
