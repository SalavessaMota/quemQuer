<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';
import { index as itemsIndex } from '@/routes/items';

const props = defineProps<{
    status: number;
}>();

const messages: Record<number, { title: string; text: string }> = {
    403: {
        title: 'Não tens acesso a esta página',
        text: 'Esta área não está disponível para a tua conta.',
    },
    404: {
        title: 'Não encontrámos esta página',
        text: 'A doação pode ter sido removida ou já ter encontrado uma nova casa.',
    },
    500: {
        title: 'Algo correu mal do nosso lado',
        text: 'Tenta de novo daqui a pouco.',
    },
    503: {
        title: 'Estamos em manutenção',
        text: 'Voltamos dentro de momentos.',
    },
};

const message = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <Head :title="message.title" />

    <div class="mx-auto max-w-xl px-4 py-20 text-center sm:px-6 lg:py-28">
        <p class="text-sm font-bold tracking-wide text-brand-700 uppercase">
            Erro {{ status }}
        </p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">
            {{ message.title }}
        </h1>
        <p class="mt-3 text-lg text-ink/70">{{ message.text }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <Link :href="home()" class="btn btn-primary px-6 py-3 text-base"
                >Ir para o início</Link
            >
            <Link
                :href="itemsIndex()"
                class="btn btn-outline px-6 py-3 text-base"
                >Ver doações</Link
            >
        </div>
    </div>
</template>
