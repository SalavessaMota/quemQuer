<script setup lang="ts">
import SiteFooter from '@/components/SiteFooter.vue';
import SiteHeader from '@/components/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="flex min-h-svh flex-col bg-paper text-ink">
        <a
            href="#conteudo"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-semibold"
        >
            Saltar para o conteúdo
        </a>
        <SiteHeader />
        <main id="conteudo" class="flex-1">
            <slot />
        </main>
        <SiteFooter />
        <Toaster position="top-center" />
    </div>
</template>
