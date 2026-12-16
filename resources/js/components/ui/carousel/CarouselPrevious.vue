<script setup lang="ts">
import { ChevronLeft } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { useCarousel } from './useCarousel';

const props = defineProps<{
    class?: string;
}>();

const { orientation, canScrollPrev, scrollPrev } = useCarousel();
</script>

<template>
    <Button
        type="button"
        variant="outline"
        size="icon-sm"
        :disabled="!canScrollPrev"
        :class="
            cn(
                'absolute touch-manipulation rounded-full',
                orientation === 'horizontal'
                    ? 'top-1/2 -left-3 -translate-y-1/2'
                    : '-top-3 left-1/2 -translate-x-1/2 rotate-90',
                props.class,
            )
        "
        @click="scrollPrev"
    >
        <ChevronLeft class="size-4" />
        <span class="sr-only">Anterior</span>
    </Button>
</template>
