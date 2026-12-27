<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { store } from '@/routes/ratings';
import type { Option } from '@/types';

const props = defineProps<{
    interestId: number;
    outcomes: Option[];
    current: Option | null;
}>();

const sending = ref(false);

const rate = (outcome: string) => {
    router.post(
        store(props.interestId).url,
        { outcome },
        {
            preserveScroll: true,
            onStart: () => (sending.value = true),
            onFinish: () => (sending.value = false),
        },
    );
};
</script>

<template>
    <fieldset class="rounded-xl border border-ink/10 p-4" data-test="rating">
        <legend class="px-1 text-sm font-bold">Como correu a entrega?</legend>
        <div class="flex flex-wrap gap-2">
            <button
                v-for="option in outcomes"
                :key="option.value"
                type="button"
                class="btn"
                :class="
                    current?.value === option.value
                        ? 'btn-primary'
                        : 'btn-outline'
                "
                :aria-pressed="current?.value === option.value"
                :disabled="sending"
                @click="rate(option.value)"
            >
                {{ option.label }}
            </button>
        </div>
        <p class="mt-2 text-xs text-ink/65">
            A outra pessoa não vê a tua resposta, só o total de avaliações que
            recebeu.
        </p>
    </fieldset>
</template>
