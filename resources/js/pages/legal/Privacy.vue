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
    sessionCookie: string;
    sessionMinutes: number;
    rememberCookie: string;
    rememberDays: number;
    transcriptDays: number;
    keepAcceptedDays: number;
}>();

const page = usePage();
const name = computed(() => page.props.name);
const missing = '[por indicar]';
</script>

<template>
    <Head title="Privacidade" />

    <LegalDocument
        title="Política de Privacidade"
        :updated="updated"
        :draft="draft"
    >
        <h2>1. Quem é responsável pelos teus dados</h2>
        <p>
            {{ operator.name ?? missing }}, NIF
            {{ operator.tax_id ?? missing }}, com morada em
            {{ operator.address ?? missing }}. Para qualquer assunto sobre os
            teus dados, escreve para
            <a v-if="operator.email" :href="`mailto:${operator.email}`">{{
                operator.email
            }}</a
            ><span v-else>{{ missing }}</span>.
        </p>

        <h2>2. Que dados tratamos</h2>
        <ul>
            <li>
                <strong>Conta:</strong> nome, email, telefone (opcional) e a
                palavra-passe, guardada de forma cifrada. Guardamos também a
                data em que confirmaste o email e a data e a versão dos termos
                que aceitaste.
            </li>
            <li>
                <strong>Doações:</strong> título, descrição, categoria, estado,
                distrito, localidade e fotos.
            </li>
            <li>
                <strong>Pedidos e conversas:</strong> a mensagem que envias com
                um pedido, a resposta do doador e as mensagens que trocas na
                conversa de um pedido aceite, com a data em que foram lidas.
            </li>
            <li>
                <strong>Avaliações e bloqueios:</strong> a resposta que dás a
                "Como correu a entrega?" depois de um pedido aceite, e a lista
                de pessoas que bloqueaste.
            </li>
            <li>
                <strong>Denúncias e moderação:</strong> o motivo e os detalhes
                das denúncias que fazes, e o motivo quando uma doação tua é
                removida ou a conta suspensa.
            </li>
            <li>
                <strong>Datas:</strong> quando criaste a conta, publicaste cada
                doação e enviaste ou respondeste a cada pedido.
            </li>
            <li>
                <strong>Dados técnicos:</strong> endereço IP, navegador e data
                do último acesso, guardados com a tua sessão.
            </li>
        </ul>
        <p>
            Os metadados das fotos, como a localização GPS, são removidos antes
            de a foto ser guardada.
        </p>

        <h2>3. Para que os usamos</h2>
        <ul>
            <li>
                Para criar a tua conta e prestar o serviço: publicar doações,
                enviar pedidos e pôr-te em contacto com a outra pessoa (execução
                do contrato).
            </li>
            <li>
                Para manter o serviço seguro e travar abusos (interesse
                legítimo).
            </li>
            <li>
                Para te avisar por email quando alguém pede uma doação tua,
                quando um pedido teu é aceite, quando tens mensagens por ler
                numa conversa ou quando uma doação tua é removida (execução do
                contrato). O texto das mensagens nunca vai no email. Só o aviso
                de remoção não se pode desligar no teu perfil.
            </li>
            <li>Para cumprir obrigações legais, quando existam.</li>
        </ul>
        <p>Não usamos os teus dados para publicidade nem os vendemos.</p>

        <h2>4. Quem vê o quê</h2>
        <ul>
            <li>
                <strong>Público:</strong> o conteúdo das tuas doações, as fotos,
                o distrito, a localidade e o teu primeiro nome.
            </li>
            <li>
                <strong>Quando envias um pedido:</strong> o doador vê o teu
                primeiro nome e a tua mensagem.
            </li>
            <li>
                <strong>Avaliações:</strong> quem vê uma doação tua ou recebe um
                pedido teu vê quantas pessoas disseram que a entrega contigo
                correu bem e quantas disseram que não apareceste. Ninguém vê
                quem deu cada avaliação. Quem bloqueias não é avisado.
            </li>
            <li>
                <strong>A equipa de moderação:</strong> vê o nome e o email da
                conta quando analisa uma doação em revisão ou uma denúncia. Quem
                é denunciado não fica a saber quem fez a denúncia.
            </li>
            <li>
                <strong>Só depois de um pedido ser aceite:</strong> a outra
                pessoa desse pedido vê as mensagens que lhe escreves. O teu
                email nunca é mostrado, e o telefone só se o partilhares na
                conversa; se o tirares do perfil, deixa de aparecer lá.
            </li>
            <li>
                <strong>Conversas denunciadas:</strong> se uma das duas pessoas
                denunciar a conversa, a equipa de moderação pode lê-la, e cada
                leitura fica registada. Sem denúncia, ninguém da equipa a lê.
            </li>
        </ul>

        <h2>5. Com quem partilhamos</h2>
        <ul>
            <li>
                <strong>Cloudflare (Turnstile):</strong> ao entrar, criar conta
                ou recuperar a palavra-passe, o teu endereço IP e dados do
                navegador são enviados à Cloudflare para confirmar que não és um
                robô.
            </li>
            <li>
                <strong>Alojamento e envio de email:</strong> [fornecedores por
                indicar].
            </li>
        </ul>
        <p>
            A Cloudflare tem sede nos Estados Unidos. [Mecanismo de
            transferência por confirmar.]
        </p>

        <h2>6. Durante quanto tempo</h2>
        <ul>
            <li>
                Os dados da conta, as doações e os pedidos ficam guardados
                enquanto a conta existir.
            </li>
            <li>
                Se apagares a conta, as tuas doações, fotos, pedidos, mensagens,
                avaliações e bloqueios são apagados de imediato, com a exceção
                indicada a seguir. Ficam as denúncias que outras pessoas fizeram
                sobre ti e o registo das ações da moderação, sem os teus
                contactos.
            </li>
            <li>
                Se uma conversa tua tiver uma denúncia por analisar quando a
                doação ou uma das contas é apagada, guardamos uma cópia dessa
                conversa até {{ transcriptDays }} dias depois de a denúncia ser
                fechada. A cópia tem o texto das mensagens, os primeiros nomes
                das duas pessoas e o número interno das duas contas, sem email
                nem telefone. Serve para que apagar não seja uma forma de
                esconder uma burla.
            </li>
            <li>
                Uma doação com um pedido aceite só pode ser apagada
                {{ keepAcceptedDays }} dias depois de o pedido ter sido aceite,
                para que a outra pessoa possa avaliar a entrega. Apagar a conta
                apaga-a de imediato.
            </li>
            <li>
                A sessão expira ao fim de {{ sessionMinutes }} minutos sem
                atividade, a não ser que escolhas "Manter sessão iniciada" ao
                entrar. Nesse caso ficas com a sessão iniciada nesse navegador
                até saíres, no máximo {{ rememberDays }} dias.
            </li>
            <li>
                Se uma conta suspensa for apagada, guardamos uma impressão
                digital do email (não o email) para impedir um novo registo com
                ele. Fica guardada até pedires que a apaguemos, pelo contacto
                acima.
            </li>
            <li>
                As fotos de uma doação removida pela moderação deixam de estar
                públicas e ficam guardadas até a doação ou a conta serem
                apagadas.
            </li>
            <li>
                Registos técnicos e cópias de segurança: [prazos por indicar].
            </li>
        </ul>

        <h2>7. Cookies</h2>
        <p>
            O {{ name }} só usa cookies necessários para o site funcionar, e por
            isso não pedem consentimento:
        </p>
        <ul>
            <li>
                <code>{{ sessionCookie }}</code>: mantém a tua sessão iniciada.
            </li>
            <li>
                <code>XSRF-TOKEN</code>: protege os formulários contra pedidos
                forjados.
            </li>
            <li>
                <code>{{ rememberCookie }}</code>: só existe se escolheres
                "Manter sessão iniciada" ao entrar, e dura até saíres ou
                {{ rememberDays }} dias.
            </li>
        </ul>
        <p>
            Não usamos cookies de publicidade nem de estatística. A verificação
            da Cloudflare pode guardar dados próprios no teu navegador durante o
            desafio.
        </p>

        <h2>8. Os teus direitos</h2>
        <ul>
            <li>
                <strong>Aceder e levar os dados contigo:</strong> descarrega
                tudo nas Definições, em "Os teus dados".
            </li>
            <li><strong>Corrigir:</strong> edita o teu perfil.</li>
            <li><strong>Apagar:</strong> apaga a conta nas Definições.</li>
            <li>
                <strong>Opor-te ou limitar o tratamento:</strong> escreve-nos
                para o contacto acima.
            </li>
        </ul>
        <p>
            Se achares que os teus dados não estão a ser bem tratados, podes
            reclamar junto da Comissão Nacional de Proteção de Dados (CNPD).
        </p>

        <h2>9. Menores</h2>
        <p>O {{ name }} é para pessoas com {{ minimumAge }} anos ou mais.</p>

        <h2>10. Alterações</h2>
        <p>
            Se esta política mudar, a nova versão é publicada nesta página com a
            data em que entra em vigor.
        </p>
    </LegalDocument>
</template>
