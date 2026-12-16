<script setup lang="ts">
import { ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { useCarousel } from './useCarousel';

const props = defineProps<{
    class?: string;
}>();

const { orientation, canScrollNext, scrollNext } = useCarousel();
</script>

<template>
    <Button
        type="button"
        variant="outline"
        size="icon-sm"
        :disabled="!canScrollNext"
        :class="
            cn(
                'absolute touch-manipulation rounded-full',
                orientation === 'horizontal'
                    ? 'top-1/2 -right-3 -translate-y-1/2'
                    : '-bottom-3 left-1/2 -translate-x-1/2 rotate-90',
                props.class,
            )
        "
        @click="scrollNext"
    >
        <ChevronRight class="size-4" />
        <span class="sr-only">Siguiente</span>
    </Button>
</template>
