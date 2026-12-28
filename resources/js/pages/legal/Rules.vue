<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LegalDocument from '@/components/LegalDocument.vue';
import type { Operator } from '@/types';

defineProps<{
    operator: Operator;
    draft: boolean;
    updated: string;
    minimumAge: number;
    prohibitedItems: string[];
}>();

const page = usePage();
const name = computed(() => page.props.name);
</script>

<template>
    <Head title="Regras das doações" />

    <LegalDocument title="Regras das doações" :updated="updated" :draft="draft">
        <p>
            O {{ name }} existe para que aquilo que já não usas chegue a quem
            lhe dá uso. Estas regras mantêm isso simples e seguro para os dois
            lados.
        </p>

        <h2>1. É tudo gratuito</h2>
        <p>
            Nenhuma doação pode ter preço, troca ou contrapartida. Ninguém paga
            portes, reservas ou taxas. Se alguém te pedir dinheiro, não avances
            e avisa-nos.
        </p>

        <h2>2. Quem recebe vai buscar</h2>
        <p>
            O levantamento é feito por quem recebe, no local e à hora combinados
            com o doador. O {{ name }} não transporta, não envia e não guarda
            bens.
        </p>
        <ul>
            <li>
                Se o doador quiser e puder entregar, combinam isso entre os
                dois.
            </li>
            <li>
                Em peças grandes, combinem antes quem desmonta e quem carrega.
            </li>
        </ul>

        <h2>3. Descreve com honestidade</h2>
        <p>
            Usa fotos reais do item e diz em que estado está, incluindo os
            defeitos. Os bens são dados no estado em que se encontram, sem
            garantia. Quem recebe deve ver o item antes de o levar.
        </p>

        <h2>4. Um pedido é um compromisso</h2>
        <ul>
            <li>Pede só o que tencionas mesmo ir buscar.</li>
            <li>
                Se já não puderes, cancela o pedido ou, se já foi aceite, avisa
                o doador.
            </li>
            <li>
                Se quem pediu não aparecer, o doador pode aceitar outro pedido.
            </li>
            <li>Depois da entrega, o doador marca o item como doado.</li>
        </ul>

        <h2>5. A conversa é para combinar a entrega</h2>
        <p>
            Depois de o doador aceitar um pedido, as duas pessoas falam numa
            conversa aqui no site. O email nunca é mostrado, e o telefone só se
            o próprio o partilhar. Usa a conversa apenas para combinar a
            entrega, e denuncia-a se te pedirem dinheiro ou códigos.
        </p>

        <h2>6. O que não pode ser doado aqui</h2>
        <ul>
            <li v-for="item in prohibitedItems" :key="item">{{ item }}</li>
        </ul>

        <h2>7. Antes de doar</h2>
        <ul>
            <li>
                Apaga os teus dados de telemóveis, computadores e outros
                aparelhos.
            </li>
            <li>Entrega a roupa e os brinquedos limpos.</li>
        </ul>

        <h2>8. Na entrega</h2>
        <p>
            Combina um local e uma hora em que te sintas à vontade. Se
            preferires, leva alguém contigo ou combina à porta do prédio ou num
            local público.
        </p>

        <h2>9. Quando algo corre mal</h2>
        <p>
            Se vires um anúncio que não cumpre estas regras, usa "Denunciar esta
            doação" na página do anúncio. Se alguém te tratar mal ou te pedir
            dinheiro, denuncia essa pessoa na página dos teus pedidos. Também
            nos podes escrever para
            <a v-if="operator.email" :href="`mailto:${operator.email}`">{{
                operator.email
            }}</a
            ><span v-else>[email de contacto por indicar]</span>. Podemos
            remover anúncios e suspender contas que não cumpram estas regras.
        </p>
        <p>Para usar o {{ name }} tens de ter {{ minimumAge }} anos ou mais.</p>
    </LegalDocument>
</template>
