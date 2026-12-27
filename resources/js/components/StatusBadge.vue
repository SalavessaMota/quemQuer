<script setup lang="ts">
import type { Option } from '@/types';

defineProps<{
    status: Option;
}>();

const styles: Record<string, string> = {
    disponivel: 'bg-white/95 text-brand-800',
    reservado: 'bg-amber-100 text-amber-900',
    doado: 'bg-ink/80 text-white',
    pendente: 'bg-amber-100 text-amber-900',
    aceite: 'bg-brand-100 text-brand-900',
    recusado: 'bg-ink/10 text-ink/75',
    aprovado: 'bg-brand-100 text-brand-900',
    'em-revisao': 'bg-amber-100 text-amber-900',
    removido: 'bg-red-100 text-red-900',
};
</script>

<template>
    <span
        class="inline-block rounded-full px-2.5 py-1 text-xs font-bold"
        :class="styles[status.value] ?? styles.disponivel"
        >{{ status.label }}</span
    >
</template>
