<script setup lang="ts">
import type { CategoryOption, Option } from '@/types';

defineProps<{
    categories: CategoryOption[];
    conditions: Option[];
}>();

const categoria = defineModel<string[]>('categoria', { required: true });
const estado = defineModel<string[]>('estado', { required: true });
const reservados = defineModel<boolean>('reservados', { required: true });

const optionClass =
    'flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-[15px] hover:bg-brand-50';
const legendClass =
    'text-sm font-extrabold tracking-wide text-ink/70 uppercase';
</script>

<template>
    <div class="space-y-8">
        <fieldset>
            <legend :class="legendClass">Categoria</legend>
            <div class="mt-3 space-y-0.5">
                <label
                    v-for="option in categories"
                    :key="option.value"
                    :class="optionClass"
                >
                    <input
                        v-model="categoria"
                        type="checkbox"
                        :value="option.value"
                        class="size-4 accent-brand-700"
                    />
                    {{ option.label }}
                    <span class="ml-auto text-sm text-ink/65">
                        {{ option.count
                        }}<span class="sr-only">
                            {{ option.count === 1 ? 'item' : 'itens' }}</span
                        >
                    </span>
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend :class="legendClass">Estado do item</legend>
            <div class="mt-3 space-y-0.5">
                <label
                    v-for="option in conditions"
                    :key="option.value"
                    :class="optionClass"
                >
                    <input
                        v-model="estado"
                        type="checkbox"
                        :value="option.value"
                        class="size-4 accent-brand-700"
                    />
                    {{ option.label }}
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend :class="legendClass">Disponibilidade</legend>
            <div class="mt-3">
                <label :class="optionClass">
                    <input
                        v-model="reservados"
                        type="checkbox"
                        class="size-4 accent-brand-700"
                    />
                    Mostrar reservados
                </label>
            </div>
        </fieldset>
    </div>
</template>
