<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { MapPin, Search, SlidersHorizontal } from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import ItemCard from '@/components/ItemCard.vue';
import ItemFilters from '@/components/ItemFilters.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { index as itemsIndex } from '@/routes/items';
import type {
    CategoryOption,
    Item,
    ItemFilters as Filters,
    Option,
} from '@/types';

const props = defineProps<{
    items: Item[];
    total: number;
    shown: number;
    pageSize: number;
    maxShown: number;
    filters: Filters;
    categories: CategoryOption[];
    conditions: Option[];
    districts: Option[];
}>();

const form = reactive({
    q: props.filters.q ?? '',
    categoria: [...props.filters.categoria],
    estado: [...props.filters.estado],
    distrito: props.filters.distrito ?? '',
    reservados: props.filters.reservados,
    ordem: props.filters.ordem,
});

const loading = ref(false);
const loadingMore = ref(false);

// Only non-default filters go into the URL, so links stay short and shareable.
const query = (): Record<string, string | string[] | number> => {
    const params: Record<string, string | string[] | number> = {};

    if (form.q.trim()) {
        params.q = form.q.trim();
    }

    if (form.categoria.length) {
        params.categoria = form.categoria;
    }

    if (form.estado.length) {
        params.estado = form.estado;
    }

    if (form.distrito) {
        params.distrito = form.distrito;
    }

    if (!form.reservados) {
        params.reservados = 0;
    }

    if (form.ordem !== 'recentes') {
        params.ordem = form.ordem;
    }

    return params;
};

const apply = () => {
    router.get(itemsIndex().url, query(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
};

const showMore = () => {
    router.get(
        itemsIndex().url,
        { ...query(), mostrar: props.shown + props.pageSize },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (loadingMore.value = true),
            onFinish: () => (loadingMore.value = false),
        },
    );
};

// Typing waits for a pause; the timer is dropped if the page is left first.
let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => form.q,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(apply, 300);
    },
);

// Any visit, including opening a card, drops a search that has not been sent yet.
const stopListening = router.on('before', () => clearTimeout(searchTimer));

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    stopListening();
});
watch(
    () => [
        form.categoria,
        form.estado,
        form.distrito,
        form.reservados,
        form.ordem,
    ],
    apply,
    { deep: true },
);

// Long district names need a wider select than the default layout gives it.
const longDistrict = computed(
    () =>
        (props.districts.find((option) => option.value === form.distrito)?.label
            .length ?? 0) > 11,
);

const canShowMore = computed(
    () => props.items.length < props.total && props.shown < props.maxShown,
);

const activeFilters = computed(
    () =>
        form.categoria.length + form.estado.length + (form.reservados ? 0 : 1),
);

const hasFilters = computed(
    () =>
        activeFilters.value > 0 || form.q.trim() !== '' || form.distrito !== '',
);

const clearFilters = () => {
    form.q = '';
    form.categoria = [];
    form.estado = [];
    form.distrito = '';
    form.reservados = true;
};

const toggleCategory = (value: string) => {
    form.categoria = form.categoria.includes(value)
        ? form.categoria.filter((category) => category !== value)
        : [...form.categoria, value];
};
</script>

<template>
    <Head title="Doações disponíveis" />

    <div class="mx-auto max-w-6xl px-4 pt-8 pb-20 sm:px-6 lg:pt-12">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
            Doações disponíveis
        </h1>
        <p class="mt-1 text-ink/65" aria-live="polite">
            {{ total }} {{ total === 1 ? 'item' : 'itens' }} à espera de uma
            nova casa.
        </p>

        <form
            class="mt-6 flex flex-col gap-3 md:flex-row md:items-center"
            role="search"
            @submit.prevent="apply"
        >
            <label
                class="flex flex-1 items-center gap-2 rounded-xl border border-ink/15 bg-white px-3.5 text-ink/50 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/30"
            >
                <Search class="size-5 shrink-0" aria-hidden="true" />
                <span class="sr-only">Procurar doações</span>
                <input
                    v-model="form.q"
                    type="search"
                    name="q"
                    maxlength="100"
                    placeholder="Procurar por nome ou descrição"
                    class="w-full bg-transparent py-3 text-base text-ink placeholder:text-ink/65 focus:outline-hidden"
                />
            </label>
            <div
                class="flex gap-3"
                :class="{ 'max-md:flex-wrap': longDistrict }"
            >
                <label
                    class="flex flex-1 items-center gap-2 rounded-xl border border-ink/15 bg-white px-3.5 text-ink/50 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/30 md:flex-none"
                    :class="
                        longDistrict ? 'max-md:basis-full md:w-56' : 'md:w-48'
                    "
                >
                    <MapPin class="size-5 shrink-0" aria-hidden="true" />
                    <span class="sr-only">Distrito</span>
                    <select
                        v-model="form.distrito"
                        name="distrito"
                        class="w-full cursor-pointer bg-transparent py-3 text-base text-ink focus:outline-hidden"
                    >
                        <option value="">Todo o país</option>
                        <option
                            v-for="option in districts"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </label>
                <label
                    class="flex flex-1 items-center rounded-xl border border-ink/15 bg-white px-3.5 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/30 md:w-48 md:flex-none"
                >
                    <span class="sr-only">Ordenar por</span>
                    <select
                        v-model="form.ordem"
                        name="ordem"
                        class="w-full cursor-pointer bg-transparent py-3 text-base text-ink focus:outline-hidden"
                    >
                        <option value="recentes">Mais recentes</option>
                        <option value="antigas">Mais antigas</option>
                    </select>
                </label>
            </div>
        </form>

        <!-- Mobile filters -->
        <div
            class="-mx-4 mt-3 flex [scrollbar-width:none] gap-2 overflow-x-auto px-4 py-1 sm:-mx-6 sm:px-6 lg:hidden [&::-webkit-scrollbar]:hidden"
        >
            <Sheet>
                <SheetTrigger
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full bg-ink px-4 py-2 text-sm font-bold text-white"
                >
                    <SlidersHorizontal class="size-4" aria-hidden="true" />
                    Filtros
                    <span
                        v-if="activeFilters > 0"
                        class="rounded-full bg-white px-1.5 text-xs text-ink"
                    >
                        {{ activeFilters
                        }}<span class="sr-only"> filtros ativos</span>
                    </span>
                </SheetTrigger>
                <SheetContent
                    side="right"
                    class="w-80 gap-0 overflow-y-auto bg-white p-0"
                >
                    <SheetHeader class="border-b border-ink/10 p-4 text-left">
                        <SheetTitle class="font-extrabold">Filtros</SheetTitle>
                        <SheetDescription class="sr-only"
                            >Filtrar as doações por categoria, estado e
                            disponibilidade</SheetDescription
                        >
                    </SheetHeader>
                    <div class="p-4">
                        <ItemFilters
                            v-model:categoria="form.categoria"
                            v-model:estado="form.estado"
                            v-model:reservados="form.reservados"
                            :categories="categories"
                            :conditions="conditions"
                        />
                    </div>
                </SheetContent>
            </Sheet>
            <button
                v-for="category in categories"
                :key="category.value"
                type="button"
                class="shrink-0 cursor-pointer rounded-full border px-4 py-2 text-sm font-semibold transition-colors"
                :class="
                    form.categoria.includes(category.value)
                        ? 'border-brand-700 bg-brand-700 text-white'
                        : 'border-ink/15 bg-white text-ink/80'
                "
                :aria-pressed="form.categoria.includes(category.value)"
                @click="toggleCategory(category.value)"
            >
                {{ category.label }}
            </button>
        </div>

        <div class="mt-6 flex gap-10 lg:mt-10">
            <aside class="hidden w-56 shrink-0 lg:block" aria-label="Filtros">
                <div class="sticky top-24">
                    <ItemFilters
                        v-model:categoria="form.categoria"
                        v-model:estado="form.estado"
                        v-model:reservados="form.reservados"
                        :categories="categories"
                        :conditions="conditions"
                    />
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <div
                    v-if="items.length"
                    class="stagger grid grid-cols-2 gap-3 transition-opacity duration-200 sm:gap-5 xl:grid-cols-3"
                    :class="{ 'opacity-60': loading }"
                    :aria-busy="loading"
                >
                    <ItemCard
                        v-for="item in items"
                        :key="item.id"
                        :item="item"
                        class="rise"
                    />
                </div>
                <div
                    v-else
                    class="rounded-2xl border border-dashed border-ink/20 bg-white p-10 text-center"
                >
                    <p class="font-semibold">
                        Não encontrámos doações com estes filtros.
                    </p>
                    <p class="mt-1 text-ink/65">
                        Experimenta alargar a pesquisa.
                    </p>
                    <button
                        v-if="hasFilters"
                        type="button"
                        class="btn btn-outline mt-5"
                        @click="clearFilters"
                    >
                        Limpar filtros
                    </button>
                </div>

                <div
                    v-if="items.length"
                    class="mt-10 flex flex-col items-center gap-3"
                >
                    <p class="text-sm text-ink/70">
                        A mostrar {{ items.length }} de {{ total }}
                        {{ total === 1 ? 'doação' : 'doações' }}
                    </p>
                    <button
                        v-if="canShowMore"
                        type="button"
                        class="btn btn-outline px-6 py-3 text-base"
                        :disabled="loadingMore"
                        @click="showMore"
                    >
                        <Spinner v-if="loadingMore" />
                        Mostrar mais
                    </button>
                    <p
                        v-else-if="items.length < total"
                        class="text-sm font-semibold text-ink/70"
                    >
                        Para veres as restantes, refina a pesquisa ou os
                        filtros.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
