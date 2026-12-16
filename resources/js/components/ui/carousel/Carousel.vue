<script setup lang="ts">
import type {
    EmblaCarouselType,
    EmblaOptionsType,
    EmblaPluginType,
} from 'embla-carousel';
import useEmblaCarousel from 'embla-carousel-vue';
import { computed, provide, ref, watch } from 'vue';
import { cn } from '@/lib/utils';
import { carouselKey } from './useCarousel';

const props = withDefaults(
    defineProps<{
        opts?: EmblaOptionsType;
        plugins?: EmblaPluginType[];
        orientation?: 'horizontal' | 'vertical';
        class?: string;
    }>(),
    {
        orientation: 'horizontal',
    },
);

const emit = defineEmits<{
    (e: 'init-api', api: EmblaCarouselType): void;
}>();

const options = computed<EmblaOptionsType>(() => ({
    ...props.opts,
    axis: props.orientation === 'horizontal' ? 'x' : 'y',
}));

const plugins = computed<EmblaPluginType[]>(() => props.plugins ?? []);

const [emblaRef, emblaApi] = useEmblaCarousel(options, plugins);

const canScrollPrev = ref(false);
const canScrollNext = ref(false);

function updateScrollState(api: EmblaCarouselType): void {
    canScrollPrev.value = api.canScrollPrev();
    canScrollNext.value = api.canScrollNext();
}

watch(
    emblaApi,
    (api) => {
        if (!api) {
            return;
        }

        updateScrollState(api);
        api.on('select', updateScrollState);
        api.on('reInit', updateScrollState);
        emit('init-api', api);
    },
    { immediate: true },
);

function scrollPrev(): void {
    emblaApi.value?.scrollPrev();
}

function scrollNext(): void {
    emblaApi.value?.scrollNext();
}

provide(carouselKey, {
    carouselRef: emblaRef,
    api: emblaApi,
    opts: props.opts ?? {},
    orientation: props.orientation,
    scrollPrev,
    scrollNext,
    canScrollPrev: computed(() => canScrollPrev.value),
    canScrollNext: computed(() => canScrollNext.value),
});

function onKeyDown(event: KeyboardEvent): void {
    if (props.orientation === 'horizontal') {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            scrollPrev();
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            scrollNext();
        }

        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        scrollPrev();
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        scrollNext();
    }
}
</script>

<template>
    <div
        :class="cn('relative', props.class)"
        role="region"
        aria-roledescription="carousel"
        tabindex="0"
        @keydown="onKeyDown"
    >
        <slot
            :api="emblaApi"
            :can-scroll-next="canScrollNext"
            :can-scroll-prev="canScrollPrev"
            :scroll-next="scrollNext"
            :scroll-prev="scrollPrev"
        />
    </div>
</template>
