<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ItemForm from '@/components/ItemForm.vue';
import type { Option } from '@/types';

defineProps<{
    categories: Option[];
    conditions: Option[];
    districts: Option[];
    maxPhotos: number;
}>();
</script>

<template>
    <Head title="Doar um item" />

    <div class="mx-auto max-w-2xl px-4 pt-8 pb-20 sm:px-6 lg:pt-12">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
            Doar um item
        </h1>
        <p class="mt-1 text-ink/65">
            Conta o que tens para dar. Quem precisar envia-te um pedido.
        </p>

        <div
            class="rise mt-8 rounded-3xl border border-ink/10 bg-white p-5 sm:p-8"
        >
            <ItemForm
                :categories="categories"
                :conditions="conditions"
                :districts="districts"
                :max-photos="maxPhotos"
            />
        </div>
    </div>
</template>
