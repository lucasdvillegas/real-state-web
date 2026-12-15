<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginator } from '@/types/pagination';

type FilterValue = string | number | null | undefined;

const props = withDefaults(
    defineProps<{
        pagination: Paginator<unknown>;
        route: string;
        filters?: Record<string, FilterValue>;
        perPageOptions?: number[];
    }>(),
    {
        filters: () => ({}),
        perPageOptions: () => [10, 15, 20],
    },
);

const pageItems = computed<Array<number | 'ellipsis'>>(() => {
    const lastPage = props.pagination.last_page;

    if (lastPage <= 7) {
        return Array.from({ length: lastPage }, (_, index) => index + 1);
    }

    const current = props.pagination.current_page;
    const pages = new Set<number>([
        1,
        lastPage,
        current - 1,
        current,
        current + 1,
    ]);

    if (current <= 3) {
        pages.add(2);
        pages.add(3);
        pages.add(4);
    }

    if (current >= lastPage - 2) {
        pages.add(lastPage - 1);
        pages.add(lastPage - 2);
        pages.add(lastPage - 3);
    }

    const sorted = [...pages]
        .filter((page) => page >= 1 && page <= lastPage)
        .sort((a, b) => a - b);

    return sorted.reduce<Array<number | 'ellipsis'>>((items, page, index) => {
        if (index > 0 && page - sorted[index - 1] > 1) {
            items.push('ellipsis');
        }

        items.push(page);

        return items;
    }, []);
});

function cleanFilters(): Record<string, FilterValue> {
    return Object.fromEntries(
        Object.entries(props.filters).filter(
            ([, value]) =>
                value !== null && value !== undefined && value !== '',
        ),
    );
}

function visit(page: number, perPage: number): void {
    router.get(
        props.route,
        {
            ...cleanFilters(),
            page,
            per_page: perPage,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function goToPage(page: number): void {
    visit(page, props.pagination.per_page);
}

function changePerPage(value: AcceptableValue): void {
    if (value === null || value === undefined) {
        return;
    }

    visit(1, Number(value));
}
</script>

<template>
    <div
        v-if="pagination.total > 0"
        class="flex flex-col gap-4 border-t px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <div
            class="flex flex-wrap items-center gap-4 text-sm text-muted-foreground"
        >
            <span>
                Mostrando {{ pagination.from ?? 0 }} a
                {{ pagination.to ?? 0 }} de {{ pagination.total }} registros
            </span>

            <div class="flex items-center gap-2">
                <span class="whitespace-nowrap">Filas por página</span>

                <Select
                    :model-value="String(pagination.per_page)"
                    @update:model-value="changePerPage"
                >
                    <SelectTrigger class="h-8 w-[72px]">
                        <SelectValue />
                    </SelectTrigger>

                    <SelectContent>
                        <SelectItem
                            v-for="option in perPageOptions"
                            :key="option"
                            :value="String(option)"
                        >
                            {{ option }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <nav
            class="flex items-center justify-end gap-1"
            aria-label="Paginación"
        >
            <Button
                variant="outline"
                size="icon-sm"
                :disabled="pagination.current_page <= 1"
                aria-label="Página anterior"
                @click="goToPage(pagination.current_page - 1)"
            >
                <ChevronLeft class="size-4" />
            </Button>

            <template
                v-for="(item, index) in pageItems"
                :key="item === 'ellipsis' ? `ellipsis-${index}` : item"
            >
                <span
                    v-if="item === 'ellipsis'"
                    class="px-2 text-sm text-muted-foreground"
                >
                    …
                </span>

                <Button
                    v-else
                    size="icon-sm"
                    :variant="
                        item === pagination.current_page ? 'default' : 'outline'
                    "
                    :aria-current="
                        item === pagination.current_page ? 'page' : undefined
                    "
                    @click="goToPage(item)"
                >
                    {{ item }}
                </Button>
            </template>

            <Button
                variant="outline"
                size="icon-sm"
                :disabled="pagination.current_page >= pagination.last_page"
                aria-label="Página siguiente"
                @click="goToPage(pagination.current_page + 1)"
            >
                <ChevronRight class="size-4" />
            </Button>
        </nav>
    </div>
</template>
