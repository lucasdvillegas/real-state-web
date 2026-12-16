<script setup lang="ts">
import { Star, Upload, X } from '@lucide/vue';
import { nextTick, onUnmounted, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Carousel,
    CarouselContent,
    CarouselItem,
    CarouselNext,
    CarouselPrevious,
    type CarouselApi,
} from '@/components/ui/carousel';
import { Input } from '@/components/ui/input';
import type { PropertyImageItem } from '@/types/property';

const images = defineModel<PropertyImageItem[]>({ default: () => [] });

defineProps<{
    error?: string | null;
}>();

const MAX_IMAGES = 10;
const MAX_FILE_SIZE = 2 * 1024 * 1024;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const ACCEPT = ACCEPTED_TYPES.join(',');

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');
const carouselApi = ref<CarouselApi>();
const currentSlide = ref(0);

function releaseObjectUrl(url: string): void {
    if (url.startsWith('blob:')) {
        URL.revokeObjectURL(url);
    }
}

function ensurePrimary(items: PropertyImageItem[]): void {
    if (items.length > 0 && !items.some((item) => item.isPrimary)) {
        items[0].isPrimary = true;
    }
}

function syncSlideState(api: CarouselApi): void {
    currentSlide.value = api.selectedScrollSnap();
}

function setCarouselApi(api: CarouselApi): void {
    carouselApi.value = api;
    syncSlideState(api);
    api.on('select', () => syncSlideState(api));
    api.on('reInit', () => syncSlideState(api));
}

watch(
    () => images.value.length,
    (length) => {
        if (length === 0) {
            carouselApi.value = undefined;
            currentSlide.value = 0;

            return;
        }

        void nextTick(() => {
            carouselApi.value?.reInit();

            if (carouselApi.value) {
                syncSlideState(carouselApi.value);
            }
        });
    },
);

function handleFileSelect(event: Event): void {
    const input = event.target as HTMLInputElement;
    const selectedFiles = Array.from(input.files ?? []);
    input.value = '';

    if (selectedFiles.length === 0) {
        return;
    }

    const next = [...images.value];

    for (const file of selectedFiles) {
        if (next.length >= MAX_IMAGES) {
            toast.error('El inmueble puede tener hasta 10 imágenes.');
            break;
        }

        if (!ACCEPTED_TYPES.includes(file.type)) {
            toast.error(
                `"${file.name}" no es una imagen válida (jpg, png o webp).`,
            );
            continue;
        }

        if (file.size > MAX_FILE_SIZE) {
            toast.error(`"${file.name}" supera los 2 MB permitidos.`);
            continue;
        }

        next.push({
            url: URL.createObjectURL(file),
            alt: '',
            isPrimary: false,
            file,
        });
    }

    ensurePrimary(next);
    images.value = next;
}

function remove(index: number): void {
    const current = images.value[index];

    if (current) {
        releaseObjectUrl(current.url);
    }

    const next = [...images.value];
    next.splice(index, 1);
    ensurePrimary(next);
    images.value = next;
}

function setPrimary(index: number): void {
    images.value = images.value.map((image, imageIndex) => ({
        ...image,
        isPrimary: imageIndex === index,
    }));
}

onUnmounted(() => {
    images.value.forEach((image) => releaseObjectUrl(image.url));
});
</script>

<template>
    <div class="grid min-w-0 gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <input
                ref="fileInput"
                type="file"
                class="hidden"
                :accept="ACCEPT"
                multiple
                @change="handleFileSelect"
            />

            <Button
                type="button"
                variant="outline"
                :disabled="images.length >= MAX_IMAGES"
                @click="fileInput?.click()"
            >
                <Upload class="size-4" />
                Agregar imágenes
            </Button>

            <p class="text-xs text-muted-foreground">
                Máximo 10 imágenes, hasta 2 MB cada una (jpg, png o webp). La
                principal se muestra primero.
            </p>
        </div>

        <InputError :message="error ?? undefined" />

        <div
            v-if="images.length === 0"
            class="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
            No hay imágenes cargadas. Agregá al menos una.
        </div>

        <div v-else class="grid min-w-0 gap-3">
            <Carousel
                class="w-full min-w-0"
                :opts="{ align: 'start' }"
                @init-api="setCarouselApi"
            >
                <CarouselContent>
                    <CarouselItem
                        v-for="(image, index) in images"
                        :key="image.id ?? image.url"
                    >
                        <div class="min-w-0 overflow-hidden rounded-md border">
                            <div
                                class="relative aspect-[16/10] max-h-64 w-full overflow-hidden bg-muted"
                            >
                                <img
                                    :src="image.url"
                                    :alt="image.alt || 'Imagen del inmueble'"
                                    class="size-full object-cover"
                                />

                                <span
                                    v-if="image.isPrimary"
                                    class="absolute top-2 left-2 rounded-full bg-primary px-2 py-0.5 text-xs font-medium text-primary-foreground"
                                >
                                    Principal
                                </span>

                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="icon-sm"
                                    class="absolute top-2 right-2 rounded-full"
                                    :aria-label="`Quitar imagen ${index + 1}`"
                                    @click="remove(index)"
                                >
                                    <X class="size-4" />
                                </Button>
                            </div>

                            <div class="grid gap-2 p-3">
                                <Input
                                    v-model="image.alt"
                                    placeholder="Texto alternativo (opcional)"
                                    maxlength="20"
                                    :aria-label="`Texto alternativo de la imagen ${index + 1}`"
                                />

                                <Button
                                    type="button"
                                    size="sm"
                                    :variant="
                                        image.isPrimary ? 'default' : 'outline'
                                    "
                                    class="w-full"
                                    :disabled="image.isPrimary"
                                    @click="setPrimary(index)"
                                >
                                    <Star class="size-4" />
                                    {{
                                        image.isPrimary
                                            ? 'Imagen principal'
                                            : 'Marcar como principal'
                                    }}
                                </Button>
                            </div>
                        </div>
                    </CarouselItem>
                </CarouselContent>

                <template v-if="images.length > 1">
                    <CarouselPrevious class="top-1/3 left-3" />
                    <CarouselNext class="top-1/3 right-3" />
                </template>
            </Carousel>

            <p
                v-if="images.length > 1"
                class="text-center text-xs text-muted-foreground"
            >
                Imagen {{ Math.min(currentSlide + 1, images.length) }} de
                {{ images.length }}
            </p>
        </div>
    </div>
</template>
