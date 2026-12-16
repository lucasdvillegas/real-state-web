import type { EmblaCarouselType, EmblaOptionsType } from 'embla-carousel';
import type { ComputedRef, InjectionKey, Ref } from 'vue';
import { inject } from 'vue';

export type CarouselApi = EmblaCarouselType;

export interface CarouselContext {
    carouselRef: Ref<HTMLElement | undefined>;
    api: Ref<CarouselApi | undefined>;
    opts: EmblaOptionsType;
    orientation: 'horizontal' | 'vertical';
    scrollPrev: () => void;
    scrollNext: () => void;
    canScrollPrev: ComputedRef<boolean>;
    canScrollNext: ComputedRef<boolean>;
}

export const carouselKey: InjectionKey<CarouselContext> =
    Symbol('carousel');

export function useCarousel(): CarouselContext {
    const context = inject(carouselKey);

    if (!context) {
        throw new Error('useCarousel must be used within a Carousel');
    }

    return context;
}
