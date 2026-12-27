<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { privacy, rules, terms } from '@/routes/legal';

defineProps<{
    title: string;
    updated: string;
    draft: boolean;
}>();
</script>

<template>
    <article class="mx-auto max-w-3xl px-4 pt-10 pb-20 sm:px-6 lg:pt-16">
        <p
            v-if="draft"
            role="note"
            class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900"
        >
            Rascunho: este texto ainda não foi revisto por um advogado e pode
            mudar.
        </p>

        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
            {{ title }}
        </h1>
        <p class="mt-2 text-sm text-ink/70">Em vigor desde {{ updated }}</p>

        <div class="legal mt-8">
            <slot />
        </div>

        <nav
            class="mt-12 flex flex-wrap gap-x-6 gap-y-2 border-t border-ink/10 pt-6 text-sm font-semibold"
            aria-label="Regras e textos legais"
        >
            <Link
                :href="rules()"
                class="text-brand-800 underline underline-offset-4"
                >Regras das doações</Link
            >
            <Link
                :href="terms()"
                class="text-brand-800 underline underline-offset-4"
                >Termos</Link
            >
            <Link
                :href="privacy()"
                class="text-brand-800 underline underline-offset-4"
                >Privacidade</Link
            >
        </nav>
    </article>
</template>
