<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { LOGO_URL, TAGLINE } from '@/lib/brand';
import { about, home } from '@/routes';
import { index as itemsIndex } from '@/routes/items';

const page = usePage();
const name = computed(() => page.props.name);
const year = new Date().getFullYear();
</script>

<template>
    <footer class="border-t border-ink/10 bg-white">
        <div
            class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-3">
                <img
                    :src="LOGO_URL"
                    alt=""
                    width="41"
                    height="44"
                    loading="lazy"
                    class="h-11 w-auto"
                />
                <div>
                    <p class="font-extrabold text-brand-800">{{ name }}</p>
                    <p class="text-sm text-ink/70">{{ TAGLINE }}</p>
                </div>
            </div>
            <nav
                class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold text-ink/70"
                aria-label="Rodapé"
            >
                <Link :href="itemsIndex()" class="hover:text-ink">Doações</Link>
                <Link
                    :href="`${home().url}#como-funciona`"
                    class="hover:text-ink"
                    >Como funciona</Link
                >
                <Link :href="about()" class="hover:text-ink">Sobre</Link>
            </nav>
            <p class="text-sm text-ink/70">© {{ year }} Nuno Salavessa</p>
        </div>
    </footer>
</template>
