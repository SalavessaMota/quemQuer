<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Clock, MapPin } from '@lucide/vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { show } from '@/routes/items';
import type { Item } from '@/types';

withDefaults(
    defineProps<{
        item: Item;
        heading?: 'h2' | 'h3';
    }>(),
    { heading: 'h2' },
);

// Tiles without a photo alternate between the two soft backgrounds.
const greenTiles = ['moveis', 'eletrodomesticos', 'casa-e-cozinha', 'outros'];
</script>

<template>
    <article
        class="group relative isolate flex flex-col rounded-2xl border border-ink/10 bg-white transition-transform duration-200 before:pointer-events-none before:absolute before:inset-0 before:-z-10 before:rounded-2xl before:opacity-0 before:shadow-xl before:transition-opacity before:duration-200 hover:before:opacity-100 has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-brand-600 motion-safe:hover:-translate-y-1"
    >
        <div
            class="relative aspect-[4/3] overflow-hidden rounded-t-2xl bg-brand-50"
        >
            <img
                v-if="item.photos?.length"
                :src="item.photos[0].url"
                :alt="item.title"
                width="400"
                height="300"
                loading="lazy"
                decoding="async"
                class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.04]"
            />
            <div
                v-else
                class="flex size-full items-center justify-center text-brand-600"
                :class="
                    greenTiles.includes(item.category.value)
                        ? 'bg-brand-100'
                        : 'bg-sand'
                "
            >
                <CategoryIcon
                    :category="item.category.value"
                    class="size-14 transition-transform duration-300 motion-safe:group-hover:scale-110"
                />
            </div>
            <StatusBadge
                :status="item.status"
                class="absolute top-2.5 left-2.5 shadow-sm"
            />
        </div>
        <div class="flex flex-1 flex-col gap-1 p-3.5 sm:p-4">
            <p class="text-xs font-bold tracking-wide text-brand-700 uppercase">
                {{ item.category.label }} · {{ item.condition.label }}
            </p>
            <component :is="heading" class="leading-snug font-bold">
                <Link
                    :href="show(item.id)"
                    class="after:absolute after:inset-0 focus:outline-hidden"
                    >{{ item.title }}</Link
                >
            </component>
            <p
                class="mt-auto flex flex-col gap-1 pt-2 text-sm text-ink/65 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-3"
            >
                <span class="flex items-center gap-1">
                    <MapPin class="size-4 shrink-0" aria-hidden="true" />
                    {{ item.district.label }}
                </span>
                <span class="flex items-center gap-1">
                    <Clock class="size-4 shrink-0" aria-hidden="true" />
                    {{ item.published }}
                </span>
            </p>
        </div>
    </article>
</template>
