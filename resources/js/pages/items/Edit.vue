<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import ItemForm from '@/components/ItemForm.vue';
import { show } from '@/routes/items';
import type { Item, Option } from '@/types';

defineProps<{
    item: Item;
    categories: Option[];
    conditions: Option[];
    districts: Option[];
    maxPhotos: number;
}>();
</script>

<template>
    <Head :title="`Editar ${item.title}`" />

    <div class="mx-auto max-w-2xl px-4 pt-6 pb-20 sm:px-6 lg:pt-10">
        <Link
            :href="show(item.id)"
            class="inline-flex items-center gap-1.5 rounded-lg py-1 text-sm font-bold text-brand-700 hover:text-brand-900"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            Voltar à doação
        </Link>

        <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
            Editar doação
        </h1>

        <div
            class="rise mt-8 rounded-3xl border border-ink/10 bg-white p-5 sm:p-8"
        >
            <ItemForm
                :item="item"
                :categories="categories"
                :conditions="conditions"
                :districts="districts"
                :max-photos="maxPhotos"
            />
        </div>
    </div>
</template>
