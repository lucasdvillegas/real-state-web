<script setup lang="ts">
import type { ComponentPublicInstance } from 'vue';
import { cn } from '@/lib/utils';
import { useCarousel } from './useCarousel';

const props = defineProps<{
    class?: string;
}>();

const { carouselRef, orientation } = useCarousel();

function setCarouselRef(
    element: Element | ComponentPublicInstance | null,
): void {
    carouselRef.value = element instanceof HTMLElement ? element : undefined;
}
</script>

<template>
    <div :ref="setCarouselRef" class="overflow-hidden">
        <div
            :class="
                cn(
                    'flex',
                    orientation === 'horizontal' ? '-ml-4' : '-mt-4 flex-col',
                    props.class,
                )
            "
        >
            <slot />
        </div>
    </div>
</template>
