<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Check, Heart, MapPin, Plus, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import ItemCard from '@/components/ItemCard.vue';
import { LOGO_URL, TAGLINE } from '@/lib/brand';
import { create as itemsCreate, index as itemsIndex } from '@/routes/items';
import type { Item, Option } from '@/types';

const props = defineProps<{
    latest: Item[];
    categories: Option[];
    districts: Option[];
}>();

const search = ref('');
const district = ref('');

// The hero shows the two most recent donations that have a photo.
const collage = computed(() =>
    props.latest.filter((item) => item.photos?.length).slice(0, 2),
);

const submitSearch = () => {
    const query: Record<string, string> = {};

    if (search.value.trim()) {
        query.q = search.value.trim();
    }

    if (district.value) {
        query.distrito = district.value;
    }

    router.get(itemsIndex().url, query);
};

const steps = [
    {
        title: 'Publica o que já não usas',
        text: 'Tira uma foto, escreve duas linhas e indica a localidade. Demora menos de um minuto.',
    },
    {
        title: 'Recebe pedidos de interesse',
        text: 'Quem precisa envia-te um pedido. O teu contacto só é partilhado com quem tu aceitares.',
    },
    {
        title: 'Combina a entrega',
        text: 'Acertam o dia e o local, e marcas o item como doado. Uma coisa a menos no lixo.',
    },
];
</script>

<template>
    <Head title="Dá uma segunda vida ao que já não usas" />

    <section class="bg-linear-to-b from-brand-100 to-paper">
        <div
            class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-12 pb-16 sm:px-6 lg:pt-20 lg:pb-24"
            :class="{ 'lg:grid-cols-[1.05fr_.95fr]': collage.length === 2 }"
        >
            <div>
                <p
                    class="rise inline-flex items-center gap-2 rounded-full border border-brand-300 bg-white/70 px-3 py-1 text-sm font-semibold text-brand-800"
                >
                    <Heart class="size-4" aria-hidden="true" />
                    {{ TAGLINE }}
                </p>
                <h1
                    style="animation-delay: 90ms"
                    class="rise mt-5 text-4xl leading-[1.1] font-extrabold tracking-tight text-ink sm:text-5xl lg:text-[3.5rem]"
                >
                    Dá uma segunda vida ao que já não usas.
                </h1>
                <p
                    style="animation-delay: 180ms"
                    class="rise mt-5 max-w-xl text-lg leading-relaxed text-ink/70"
                >
                    O que está parado em tua casa pode fazer falta a alguém
                    perto de ti. Publica em menos de um minuto ou encontra o que
                    precisas, sempre gratuitamente.
                </p>

                <form
                    style="animation-delay: 270ms"
                    class="rise mt-8 flex flex-col gap-1 rounded-2xl border border-ink/10 bg-white p-2 shadow-sm focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/30 sm:flex-row sm:items-center"
                    role="search"
                    @submit.prevent="submitSearch"
                >
                    <label
                        class="flex flex-1 items-center gap-2 rounded-xl px-3 text-ink/50 transition-colors focus-within:bg-brand-100"
                    >
                        <Search class="size-5 shrink-0" aria-hidden="true" />
                        <span class="sr-only">O que procuras?</span>
                        <input
                            v-model="search"
                            type="search"
                            name="q"
                            placeholder="O que procuras?"
                            class="w-full bg-transparent py-2.5 text-base text-ink placeholder:text-ink/65 focus:outline-hidden"
                        />
                    </label>
                    <span class="hidden h-6 w-px bg-ink/10 sm:block"></span>
                    <label
                        class="flex items-center gap-2 rounded-xl px-3 text-ink/50 transition-colors focus-within:bg-brand-100 sm:w-48"
                    >
                        <MapPin class="size-5 shrink-0" aria-hidden="true" />
                        <span class="sr-only">Distrito</span>
                        <select
                            v-model="district"
                            name="distrito"
                            class="w-full cursor-pointer bg-transparent py-2.5 text-base text-ink focus:outline-hidden"
                        >
                            <option value="">Todo o país</option>
                            <option
                                v-for="option in districts"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>
                    <button
                        class="btn btn-primary rounded-xl px-6 py-3 text-base"
                    >
                        Procurar
                    </button>
                </form>

                <ul
                    style="animation-delay: 360ms"
                    class="rise mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-ink/70"
                >
                    <li
                        v-for="promise in [
                            '100% gratuito',
                            'Sem intermediários',
                            'Contacto só com o teu acordo',
                        ]"
                        :key="promise"
                        class="flex items-center gap-1.5"
                    >
                        <Check
                            class="size-4 text-brand-600"
                            aria-hidden="true"
                        />
                        {{ promise }}
                    </li>
                </ul>
            </div>

            <div
                v-if="collage.length === 2"
                class="rise relative mx-auto aspect-[5/4] w-full max-w-lg"
                style="animation-delay: 270ms"
            >
                <figure
                    class="absolute top-[4%] left-0 w-[46%] -rotate-6 rounded-2xl bg-white p-2 shadow-xl"
                >
                    <img
                        :src="collage[1].photos![0].url"
                        :alt="collage[1].title"
                        width="400"
                        height="500"
                        decoding="async"
                        class="aspect-[4/5] w-full rounded-xl object-cover"
                    />
                    <figcaption
                        class="px-1 pt-2 pb-1 text-xs font-semibold text-ink/70"
                    >
                        {{ collage[1].category.label }} ·
                        {{ collage[1].district.label }}
                    </figcaption>
                </figure>
                <figure
                    class="absolute top-0 right-0 w-[52%] rotate-3 rounded-2xl bg-white p-2 shadow-xl"
                >
                    <img
                        :src="collage[0].photos![0].url"
                        :alt="collage[0].title"
                        width="400"
                        height="300"
                        decoding="async"
                        class="aspect-[4/3] w-full rounded-xl object-cover"
                    />
                    <figcaption
                        class="px-1 pt-2 pb-1 text-xs font-semibold text-ink/70"
                    >
                        {{ collage[0].category.label }} ·
                        {{ collage[0].district.label }}
                    </figcaption>
                </figure>
                <!-- Illustration of a request notification, not live data. -->
                <div
                    class="absolute right-0 bottom-0 flex w-[60%] items-center gap-3 rounded-2xl border border-ink/10 bg-white p-3 shadow-xl"
                    aria-hidden="true"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800"
                        >M</span
                    >
                    <p class="text-sm leading-snug text-ink/70">
                        <strong class="font-bold text-ink">Maria</strong> tem
                        interesse na tua doação
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 sm:px-6" aria-label="Categorias">
        <ul class="flex flex-wrap gap-2">
            <li v-for="category in categories" :key="category.value">
                <Link
                    :href="
                        itemsIndex({ query: { categoria: [category.value] } })
                    "
                    class="inline-block rounded-full border border-ink/10 bg-white px-4 py-2 text-sm font-semibold text-ink/80 transition-colors hover:border-brand-400 hover:bg-brand-50"
                    >{{ category.label }}</Link
                >
            </li>
        </ul>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                    Últimas doações
                </h2>
                <p class="mt-1 text-ink/65">
                    Acabadas de publicar, à espera de uma nova casa.
                </p>
            </div>
            <Link
                v-if="latest.length"
                :href="itemsIndex()"
                class="group hidden shrink-0 items-center gap-1.5 rounded-lg px-2 py-1 text-sm font-bold text-brand-700 hover:text-brand-900 sm:inline-flex"
            >
                Ver todas
                <ArrowRight
                    class="size-4 transition-transform motion-safe:group-hover:translate-x-0.5"
                    aria-hidden="true"
                />
            </Link>
        </div>

        <div
            v-if="latest.length"
            class="mt-8 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4"
        >
            <ItemCard
                v-for="item in latest"
                :key="item.id"
                :item="item"
                heading="h3"
            />
        </div>
        <div
            v-else
            class="mt-8 rounded-2xl border border-dashed border-ink/20 bg-white p-10 text-center"
        >
            <p class="font-semibold">Ainda não há doações publicadas.</p>
            <p class="mt-1 text-ink/65">Sê a primeira pessoa a doar.</p>
            <Link :href="itemsCreate()" class="btn btn-primary mt-5">
                <Plus class="size-4" aria-hidden="true" />
                Doar um item
            </Link>
        </div>

        <Link
            v-if="latest.length"
            :href="itemsIndex()"
            class="btn btn-outline mt-6 flex w-full py-3 sm:hidden"
        >
            Ver todas as doações
            <ArrowRight class="size-4" aria-hidden="true" />
        </Link>
    </section>

    <section
        id="como-funciona"
        class="scroll-mt-20 border-y border-ink/10 bg-white"
    >
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                Como funciona
            </h2>
            <p class="mt-1 text-ink/65">
                Três passos entre o que já não usas e quem precisa.
            </p>

            <ol class="mt-10 grid gap-5 md:grid-cols-3">
                <li
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="rounded-2xl bg-brand-50 p-6"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-full bg-brand-700 text-base font-extrabold text-white"
                        >{{ index + 1 }}</span
                    >
                    <h3 class="mt-5 text-lg font-bold">{{ step.title }}</h3>
                    <p class="mt-2 leading-relaxed text-ink/70">
                        {{ step.text }}
                    </p>
                </li>
            </ol>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
        <div
            class="relative overflow-hidden rounded-3xl bg-brand-800 px-6 py-12 text-white sm:px-12 lg:py-16"
        >
            <img
                :src="LOGO_URL"
                alt=""
                width="768"
                height="830"
                loading="lazy"
                decoding="async"
                class="pointer-events-none absolute right-10 -bottom-12 hidden h-80 w-auto opacity-15 brightness-0 invert md:block"
            />
            <div class="relative max-w-xl">
                <h2
                    class="text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl"
                >
                    Tens algo parado em casa?
                </h2>
                <p class="mt-4 text-lg leading-relaxed text-white/80">
                    Compramos mais do que usamos. O que sobra em tua casa faz
                    falta noutra: publica-o hoje e alguém perto de ti vai
                    agradecer.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link
                        :href="itemsCreate()"
                        class="btn bg-white px-6 py-3 text-base text-brand-900 hover:bg-brand-100 focus-visible:outline-white"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        Doar um item
                    </Link>
                    <Link
                        :href="itemsIndex()"
                        class="btn border border-white/40 px-6 py-3 text-base text-white hover:bg-white/10 focus-visible:outline-white"
                        >Ver doações</Link
                    >
                </div>
            </div>
        </div>
    </section>
</template>
