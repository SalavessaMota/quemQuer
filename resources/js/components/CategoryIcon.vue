<script setup lang="ts">
import {
    Baby,
    Bike,
    Book,
    CookingPot,
    Package,
    Refrigerator,
    Shirt,
    Sofa,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';

const props = defineProps<{
    category: string;
}>();

const icons: Record<string, Component> = {
    moveis: Sofa,
    roupa: Shirt,
    eletrodomesticos: Refrigerator,
    'bebe-e-crianca': Baby,
    livros: Book,
    'casa-e-cozinha': CookingPot,
    desporto: Bike,
};

const icon = computed(() => icons[props.category] ?? Package);
</script>

<template>
    <component :is="icon" aria-hidden="true" :stroke-width="1.25" />
</template>
