<script setup lang="ts">
import FeatureIcon from '@/components/FeatureIcon.vue';

const model = defineModel<string | null | undefined>({ default: null });

defineProps<{
    icons: Array<{ name: string; label: string }>;
}>();
</script>

<template>
    <div class="grid gap-2">
        <div
            class="grid max-h-64 grid-cols-4 gap-2 overflow-y-auto p-1 sm:grid-cols-6"
        >
            <button
                v-for="option in icons"
                :key="option.name"
                type="button"
                :title="option.label"
                :aria-pressed="model === option.name"
                class="flex cursor-pointer flex-col items-center gap-1 rounded-md border p-2 text-[11px] leading-tight transition"
                :class="
                    model === option.name
                        ? 'border-primary bg-primary/5 text-foreground'
                        : 'border-border text-muted-foreground hover:border-primary/40'
                "
                @click="model = option.name"
            >
                <FeatureIcon :name="option.name" class="size-5" />
                <span class="w-full truncate text-center">
                    {{ option.label }}
                </span>
            </button>
        </div>

        <button
            v-if="model"
            type="button"
            class="cursor-pointer self-start text-xs text-muted-foreground underline underline-offset-4 hover:text-foreground"
            @click="model = null"
        >
            Quitar ícono
        </button>
    </div>
</template>
