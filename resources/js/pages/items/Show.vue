<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Clock,
    Handshake,
    MapPin,
    Pencil,
    UserRound,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import InputError from '@/components/InputError.vue';
import ReportDialog from '@/components/ReportDialog.vue';
import ReputationLine from '@/components/ReputationLine.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { show as showConversation } from '@/routes/conversations';
import {
    destroy as destroyInterest,
    store as storeInterest,
} from '@/routes/interests';
import {
    edit as editItem,
    index as itemsIndex,
    mine as itemsMine,
} from '@/routes/items';
import { rules } from '@/routes/legal';
import type { Item, Option, Reputation } from '@/types';

const props = defineProps<{
    item: Item;
    isOwner: boolean;
    donorReputation: Reputation;
    interest: { id: number; status: Option; conversation: boolean } | null;
    reportReasons: Option[];
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const photos = computed(() => props.item.photos ?? []);
const selected = ref(0);
const mainPhoto = computed(() => photos.value[selected.value] ?? null);

const place = computed(() =>
    [props.item.locality, props.item.district.label]
        .filter((part) => part && part !== '')
        .filter((part, index, parts) => parts.indexOf(part) === index)
        .join(', '),
);

const isAvailable = computed(() => props.item.status.value === 'disponivel');

const cancelling = ref(false);

const cancelRequest = () => {
    if (!props.interest) {
        return;
    }

    router.delete(destroyInterest(props.interest.id).url, {
        preserveScroll: true,
        onStart: () => (cancelling.value = true),
        onFinish: () => (cancelling.value = false),
    });
};
</script>

<template>
    <Head :title="item.title" />

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-20 sm:px-6 lg:pt-10">
        <Link
            :href="itemsIndex()"
            class="inline-flex items-center gap-1.5 rounded-lg py-1 text-sm font-bold text-brand-700 hover:text-brand-900"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            Todas as doações
        </Link>

        <div
            v-if="item.review.value !== 'aprovado'"
            class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-900"
            role="status"
        >
            <template v-if="item.review.value === 'em-revisao'">
                <p class="font-bold">Esta doação está em revisão</p>
                <p class="mt-1 text-sm">
                    Ainda não está visível para outras pessoas. Fica pública
                    assim que a nossa equipa a rever.
                </p>
            </template>
            <template v-else>
                <p class="font-bold">Esta doação foi removida</p>
                <p v-if="item.removal_reason" class="mt-1 text-sm">
                    Motivo: {{ item.removal_reason }}
                </p>
                <p class="mt-1 text-sm">
                    Se a corrigires, volta a ser revista pela nossa equipa.
                </p>
            </template>
        </div>

        <div class="mt-5 grid gap-8 lg:grid-cols-[1.2fr_1fr] lg:gap-12">
            <div class="rise">
                <div
                    class="relative aspect-[4/3] overflow-hidden rounded-3xl border border-ink/10 bg-white"
                >
                    <img
                        v-if="mainPhoto"
                        :key="mainPhoto.id"
                        :src="mainPhoto.url"
                        :alt="`${item.title}, foto ${selected + 1} de ${photos.length}`"
                        width="800"
                        height="600"
                        decoding="async"
                        class="size-full object-contain"
                    />
                    <div
                        v-else
                        class="flex size-full items-center justify-center bg-sand text-brand-600"
                    >
                        <CategoryIcon
                            :category="item.category.value"
                            class="size-24"
                        />
                    </div>
                    <StatusBadge
                        :status="
                            item.review.value === 'aprovado'
                                ? item.status
                                : item.review
                        "
                        class="absolute top-4 left-4 shadow-sm"
                    />
                </div>

                <ul v-if="photos.length > 1" class="mt-3 flex flex-wrap gap-2">
                    <li v-for="(photo, index) in photos" :key="photo.id">
                        <button
                            type="button"
                            class="block size-20 cursor-pointer overflow-hidden rounded-xl border-2 transition-colors"
                            :class="
                                index === selected
                                    ? 'border-brand-700'
                                    : 'border-transparent hover:border-brand-300'
                            "
                            :aria-label="`Ver foto ${index + 1}`"
                            :aria-current="index === selected"
                            @click="selected = index"
                        >
                            <img
                                :src="photo.url"
                                alt=""
                                width="80"
                                height="80"
                                loading="lazy"
                                class="size-full object-cover"
                            />
                        </button>
                    </li>
                </ul>
            </div>

            <div class="rise" style="animation-delay: 90ms">
                <p
                    class="text-sm font-bold tracking-wide text-brand-700 uppercase"
                >
                    {{ item.category.label }} · {{ item.condition.label }}
                </p>
                <h1
                    class="mt-2 text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl"
                >
                    {{ item.title }}
                </h1>

                <ul
                    class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-ink/70"
                >
                    <li class="flex items-center gap-1.5">
                        <MapPin class="size-4 shrink-0" aria-hidden="true" />
                        {{ place }}
                    </li>
                    <li class="flex items-center gap-1.5">
                        <Clock class="size-4 shrink-0" aria-hidden="true" />
                        Publicado {{ item.published }}
                    </li>
                    <li v-if="item.donor" class="flex items-center gap-1.5">
                        <UserRound class="size-4 shrink-0" aria-hidden="true" />
                        Doado por {{ item.donor.name }}
                    </li>
                    <li v-if="item.donor && !isOwner" class="flex items-center">
                        <ReputationLine :reputation="donorReputation" />
                    </li>
                    <li class="flex items-center gap-1.5">
                        <Handshake class="size-4 shrink-0" aria-hidden="true" />
                        Levantamento no local, a combinar
                    </li>
                </ul>

                <p
                    class="mt-6 text-base leading-relaxed whitespace-pre-line text-ink/80"
                >
                    {{ item.description }}
                </p>

                <div
                    class="mt-8 rounded-2xl border border-ink/10 bg-white p-5 sm:p-6"
                >
                    <template v-if="isOwner">
                        <h2 class="text-lg font-bold">Esta doação é tua</h2>
                        <p class="mt-1 text-sm text-ink/70">
                            Podes editá-la, mudar o estado ou ver os pedidos que
                            recebeste.
                        </p>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <Link
                                :href="editItem(item.id)"
                                class="btn btn-primary"
                            >
                                <Pencil class="size-4" aria-hidden="true" />
                                Editar
                            </Link>
                            <Link :href="itemsMine()" class="btn btn-outline"
                                >As minhas doações</Link
                            >
                        </div>
                    </template>

                    <template v-else-if="interest?.conversation">
                        <h2 class="text-lg font-bold">Pedido aceite</h2>
                        <p class="mt-1 text-sm text-ink/70">
                            Combina a entrega com o doador na conversa.
                        </p>
                        <Link
                            :href="showConversation(interest.id)"
                            class="btn btn-primary mt-4"
                            data-test="open-conversation"
                            >Abrir conversa</Link
                        >
                    </template>

                    <template v-else-if="interest">
                        <h2 class="flex items-center gap-2 text-lg font-bold">
                            O teu pedido
                            <StatusBadge :status="interest.status" />
                        </h2>
                        <p class="mt-1 text-sm text-ink/70">
                            {{
                                interest.status.value === 'pendente'
                                    ? 'O doador ainda não respondeu. Quando aceitar, podem falar aqui no site.'
                                    : 'O doador não aceitou este pedido.'
                            }}
                        </p>
                        <button
                            v-if="interest.status.value === 'pendente'"
                            type="button"
                            class="btn btn-outline mt-4"
                            :disabled="cancelling"
                            data-test="cancel-interest-button"
                            @click="cancelRequest"
                        >
                            Cancelar pedido
                        </button>
                    </template>

                    <template v-else-if="!isAvailable">
                        <h2 class="text-lg font-bold">
                            {{
                                item.status.value === 'reservado'
                                    ? 'Este item já está reservado'
                                    : 'Este item já foi doado'
                            }}
                        </h2>
                        <p class="mt-1 text-sm text-ink/70">
                            Há mais doações à espera de uma nova casa.
                        </p>
                        <Link :href="itemsIndex()" class="btn btn-outline mt-4"
                            >Ver outras doações</Link
                        >
                    </template>

                    <template v-else-if="!user">
                        <h2 class="text-lg font-bold">Queres este item?</h2>
                        <p class="mt-1 text-sm text-ink/70">
                            Entra na tua conta para enviares um pedido. Só falas
                            com o doador depois de ele aceitar.
                        </p>
                        <Link :href="login()" class="btn btn-primary mt-4"
                            >Entrar para pedir</Link
                        >
                    </template>

                    <Form
                        v-else
                        v-bind="storeInterest.form(item.id)"
                        :options="{ preserveScroll: true }"
                        v-slot="{ errors, processing }"
                    >
                        <h2 class="text-lg font-bold">Queres este item?</h2>
                        <p class="mt-1 text-sm text-ink/70">
                            Envia um pedido ao doador. Se ele aceitar, combinam
                            a entrega numa conversa aqui no site.
                        </p>
                        <label for="message" class="field-label mt-4 block"
                            >Mensagem (opcional)</label
                        >
                        <textarea
                            id="message"
                            name="message"
                            rows="3"
                            maxlength="500"
                            class="field mt-1.5"
                            placeholder="Ex.: posso ir buscar ao fim de semana."
                        ></textarea>
                        <InputError :message="errors.message" class="mt-1.5" />
                        <p class="mt-3 text-sm text-ink/70">
                            És tu que vais buscar o item. Nunca pagues nada, nem
                            portes nem reservas.
                            <a
                                :href="rules().url"
                                target="_blank"
                                rel="noopener"
                                class="font-semibold text-brand-800 underline underline-offset-4"
                                >Ver as regras</a
                            >
                        </p>
                        <button
                            class="btn btn-primary mt-4 px-6 py-3 text-base"
                            :disabled="processing"
                            data-test="interest-button"
                        >
                            <Spinner v-if="processing" />
                            Tenho interesse
                        </button>
                    </Form>
                </div>

                <div
                    v-if="user && !isOwner && item.review.value === 'aprovado'"
                    class="mt-4 text-right"
                >
                    <ReportDialog
                        type="item"
                        :id="item.id"
                        :reasons="reportReasons"
                        label="Denunciar esta doação"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
