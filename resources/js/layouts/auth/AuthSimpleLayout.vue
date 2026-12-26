<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { LOGO_URL } from '@/lib/brand';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const name = computed(() => page.props.name);
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center bg-linear-to-b from-brand-100 to-paper p-4 sm:p-6 md:p-10"
    >
        <div class="w-full max-w-md">
            <Link
                :href="home()"
                class="mx-auto mb-6 flex w-fit items-center gap-2 rounded-lg"
                :aria-label="`${name}, página inicial`"
            >
                <img
                    :src="LOGO_URL"
                    alt=""
                    width="52"
                    height="56"
                    class="h-14 w-auto"
                />
                <span
                    class="text-xl font-extrabold tracking-tight text-brand-800"
                    >{{ name }}</span
                >
            </Link>

            <div
                class="rise rounded-3xl border border-ink/10 bg-white p-5 shadow-sm sm:p-8"
            >
                <div class="mb-6 space-y-1.5 text-center">
                    <h1 class="text-2xl font-extrabold tracking-tight">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-ink/70">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </div>
        <Toaster position="top-center" />
    </div>
</template>
