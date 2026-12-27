<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const navItems: NavItem[] = [
    { title: 'Perfil', href: editProfile() },
    { title: 'Segurança', href: editSecurity() },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="mx-auto max-w-6xl px-4 pt-8 pb-20 sm:px-6 lg:pt-12">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
            Definições
        </h1>
        <p class="mt-1 text-ink/65">Gere o teu perfil e a tua conta.</p>

        <div class="mt-8 flex flex-col gap-8 lg:flex-row lg:gap-12">
            <aside class="lg:w-48">
                <nav class="flex gap-1 lg:flex-col" aria-label="Definições">
                    <Link
                        v-for="item in navItems"
                        :key="toUrl(item.href)"
                        :href="item.href"
                        class="nav-link"
                        :class="{
                            'bg-brand-100 text-brand-900': isCurrentOrParentUrl(
                                item.href,
                            ),
                        }"
                        >{{ item.title }}</Link
                    >
                </nav>
            </aside>

            <section class="max-w-xl flex-1 space-y-12">
                <slot />
            </section>
        </div>
    </div>
</template>
