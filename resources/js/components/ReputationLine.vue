<script setup lang="ts">
import { ThumbsUp } from '@lucide/vue';
import { computed } from 'vue';
import type { Reputation } from '@/types';

const props = defineProps<{
    reputation: Reputation;
}>();

const parts = computed(() => {
    const { good, no_show } = props.reputation;
    const list: string[] = [];

    if (good > 0) {
        list.push(
            good === 1
                ? '1 pessoa diz que correu bem'
                : `${good} pessoas dizem que correu bem`,
        );
    }

    if (no_show > 0) {
        list.push(
            no_show === 1
                ? '1 diz que não apareceu'
                : `${no_show} dizem que não apareceu`,
        );
    }

    return list;
});
</script>

<template>
    <span class="inline-flex items-center gap-1.5" data-test="reputation">
        <ThumbsUp class="size-4 shrink-0" aria-hidden="true" />
        {{ parts.length ? parts.join(' · ') : 'Ainda sem avaliações' }}
    </span>
</template>
