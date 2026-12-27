<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { TAGLINE } from '@/lib/brand';
import { index as itemsIndex } from '@/routes/items';

const page = usePage();
const name = computed(() => page.props.name);
</script>

<template>
    <Head title="Sobre" />

    <article class="mx-auto max-w-3xl px-4 pt-10 pb-20 sm:px-6 lg:pt-16">
        <p class="text-sm font-bold tracking-wide text-brand-700 uppercase">
            {{ TAGLINE }}
        </p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">
            Sobre o {{ name }}
        </h1>

        <div class="mt-8 space-y-5 text-lg leading-relaxed text-ink/80">
            <p>
                Numa época de consumo acelerado, é fácil ficarmos rodeados de
                coisas que já não nos servem: uma peça de roupa que deixámos de
                usar, um eletrodoméstico substituído por um modelo mais recente,
                um móvel que já não cabe na decoração da casa. Antes de as
                deitar fora, vale a pena pensar na importância de não
                desperdiçar.
            </p>
            <p>
                O {{ name }} nasce com uma missão clara: dar uma segunda vida a
                esses objetos e, ao mesmo tempo, ajudar quem mais precisa. O que
                te parece inútil pode ser um tesouro para outra pessoa.
            </p>
            <p>
                O casaco no fundo do armário pode ser a solução para alguém que
                enfrenta o frio. O eletrodoméstico que já não usas pode
                responder às necessidades diárias de outra família. E o móvel
                que já não cabe na tua sala pode ser exatamente o que alguém
                procurava. Acreditamos na reutilização como forma de combater o
                desperdício e promover a solidariedade.
            </p>
            <p>
                Numa sociedade cada vez mais consciente da sua responsabilidade
                social e ambiental, cada um de nós pode fazer a sua parte. Não
                desperdices, doa. A tua generosidade pode transformar a vida de
                alguém.
            </p>
            <p>
                Cada coisa que passa de mãos é uma coisa que não foi preciso
                produzir de novo.
            </p>
        </div>

        <Link :href="itemsIndex()" class="btn btn-primary mt-10 px-6 py-3">
            Ver as doações disponíveis
            <ArrowRight class="size-4" aria-hidden="true" />
        </Link>
    </article>
</template>
