<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import LegalDocument from '@/components/LegalDocument.vue';
import { privacy, rules } from '@/routes/legal';
import type { Operator } from '@/types';

defineProps<{
    operator: Operator;
    draft: boolean;
    updated: string;
    minimumAge: number;
}>();

const page = usePage();
const name = computed(() => page.props.name);
const missing = '[por indicar]';
</script>

<template>
    <Head title="Termos" />

    <LegalDocument
        title="Termos de utilização"
        :updated="updated"
        :draft="draft"
    >
        <h2>1. Quem somos</h2>
        <p>
            O {{ name }} é gerido por {{ operator.name ?? missing }}, NIF
            {{ operator.tax_id ?? missing }}, com morada em
            {{ operator.address ?? missing }}. Contacto:
            <a v-if="operator.email" :href="`mailto:${operator.email}`">{{
                operator.email
            }}</a
            ><span v-else>{{ missing }}</span>.
        </p>

        <h2>2. O que é o {{ name }}</h2>
        <p>
            É uma plataforma gratuita que põe em contacto quem quer dar um bem e
            quem o quer receber. O {{ name }} não é parte na doação: não é dono
            dos bens, não os vê, não os guarda e não os transporta. A doação
            acontece diretamente entre as duas pessoas.
        </p>

        <h2>3. A tua conta</h2>
        <ul>
            <li>Tens de ter {{ minimumAge }} anos ou mais.</li>
            <li>Os dados que indicas têm de ser verdadeiros.</li>
            <li>
                A conta é pessoal. És responsável pelo que for feito com ela e
                por manter a palavra-passe em segredo.
            </li>
        </ul>

        <h2>4. Doações e pedidos</h2>
        <p>
            Ao publicar uma doação ou enviar um pedido aceitas as
            <Link :href="rules()">Regras das doações</Link>, que fazem parte
            destes termos. Em resumo: tudo é gratuito, quem recebe vai buscar, e
            os bens são dados no estado em que estão.
        </p>

        <h2>5. O que não podes fazer</h2>
        <ul>
            <li>Publicar bens proibidos pelas regras ou pela lei.</li>
            <li>Pedir ou aceitar dinheiro por uma doação.</li>
            <li>
                Usar a conversa ou o telefone de outra pessoa para outro fim que
                não combinar a entrega.
            </li>
            <li>Publicar fotos ou textos que não são teus.</li>
            <li>Insultar, assediar ou enganar outras pessoas.</li>
            <li>
                Recolher dados da plataforma de forma automática ou tentar
                contornar as proteções do serviço.
            </li>
        </ul>

        <h2>6. O que publicas</h2>
        <p>
            Os textos e as fotos continuam a ser teus. Ao publicá-los autorizas
            o {{ name }} a mostrá-los na plataforma enquanto a doação existir.
            Não publiques fotos em que apareçam outras pessoas sem a autorização
            delas.
        </p>

        <h2>7. Moderação</h2>
        <p>
            Podemos remover anúncios e suspender ou encerrar contas que não
            cumpram estes termos ou a lei. Quando o fizermos, dizemos-te porquê,
            a não ser que a lei nos impeça. As primeiras doações de cada conta,
            e as que o nosso filtro automático de palavras assinalar, são vistas
            por uma pessoa da equipa antes de ficarem públicas. Se vires
            conteúdo ilegal, usa o botão de denúncia ou o contacto indicado
            acima.
        </p>

        <h2>8. Responsabilidade</h2>
        <p>
            Cada pessoa é responsável pelo que publica e pelo que combina com os
            outros. O {{ name }} não garante o estado, a segurança ou a
            legalidade dos bens, nem que uma doação se concretize. Dentro do que
            a lei permite, não respondemos por danos que resultem de doações,
            entregas ou encontros entre utilizadores. Nada nestes termos afasta
            a responsabilidade que a lei não permite afastar.
        </p>

        <h2>9. Encerrar a conta</h2>
        <p>
            Podes apagar a tua conta a qualquer momento nas Definições. As tuas
            doações, fotos e pedidos são apagados com ela.
        </p>

        <h2>10. Dados pessoais</h2>
        <p>
            A forma como tratamos os teus dados está explicada na
            <Link :href="privacy()">Política de Privacidade</Link>.
        </p>

        <h2>11. Alterações</h2>
        <p>
            Podemos alterar estes termos. A nova versão é publicada nesta página
            com a data em que entra em vigor.
        </p>

        <h2>12. Lei aplicável</h2>
        <p>
            Aplica-se a lei portuguesa. Se fores consumidor, podes recorrer ao
            tribunal da tua área de residência.
        </p>
    </LegalDocument>
</template>
