<script setup lang="ts">
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import { ArrowDown, ArrowLeft, Phone } from '@lucide/vue';
import { nextTick, onMounted, ref, watch } from 'vue';
import BlockDialog from '@/components/BlockDialog.vue';
import InputError from '@/components/InputError.vue';
import ReportDialog from '@/components/ReportDialog.vue';
import { Spinner } from '@/components/ui/spinner';
import { phone as sharePhoneRoute } from '@/routes/conversations';
import { index as interestsIndex } from '@/routes/interests';
import { show as showItem } from '@/routes/items';
import { store } from '@/routes/messages';
import { edit as editProfile } from '@/routes/profile';
import type { ConversationMessage, Option } from '@/types';

const props = defineProps<{
    interest: {
        id: number;
        accepted: string | null;
        item: {
            id: number | null;
            title: string;
            photo: string | null;
            status: Option;
        };
    };
    other: { id: number; name: string; role: string };
    isDonor: boolean;
    messages: ConversationMessage[];
    open: boolean;
    canSharePhone: boolean;
    hasPhone: boolean;
    reportReasons: Option[];
}>();

const form = useForm({ body: '' });
const thread = ref<HTMLElement | null>(null);
const box = ref<HTMLTextAreaElement | null>(null);
const sharing = ref(false);

// Messages that were there when the page opened do not animate in; later ones do.
const initial = new Set(props.messages.map((message) => message.id));

// A message being sent is shown at once, lighter, until the server answers.
const pending = ref<{ key: number; body: string }[]>([]);
let lastKey = 0;

// Something arrived while older messages were being read.
const unseenBelow = ref(false);

// The last message did not reach the server and no reason came back.
const sendFailed = ref(false);

const toBottom = () => {
    nextTick(() => {
        if (thread.value) {
            thread.value.scrollTop = thread.value.scrollHeight;
        }

        unseenBelow.value = false;
    });
};

// Someone reading older messages is not pulled away when a new one arrives.
const nearBottom = () =>
    !thread.value ||
    thread.value.scrollHeight -
        thread.value.scrollTop -
        thread.value.clientHeight <
        120;

onMounted(toBottom);
watch(
    () => props.messages.length,
    () => {
        if (nearBottom() || props.messages.at(-1)?.mine) {
            toBottom();
        } else {
            unseenBelow.value = true;
        }
    },
    { flush: 'pre' },
);

const onThreadScroll = () => {
    if (unseenBelow.value && nearBottom()) {
        unseenBelow.value = false;
    }
};

// The box grows with the text, up to the height its max-height allows.
const fitBox = () => {
    nextTick(() => {
        const element = box.value;

        if (!element) {
            return;
        }

        element.style.height = 'auto';

        if (form.body !== '') {
            element.style.height = `${element.scrollHeight + element.offsetHeight - element.clientHeight}px`;
        }
    });
};

watch(() => form.body, fitBox);

// New messages arrive without reloading the page. A hidden tab does not ask,
// so nothing is marked as read while nobody is looking.
usePoll(
    10000,
    {
        only: [
            'interest',
            'messages',
            'open',
            'canSharePhone',
            'unreadMessages',
        ],
    },
    { background: 'pause' },
);

const send = () => {
    const body = form.body.trim();

    // Sharing the phone is a visit of its own and would cut this one short.
    if (form.processing || sharing.value || body === '') {
        return;
    }

    const key = ++lastKey;
    let sent = false;

    pending.value.push({ key, body });
    sendFailed.value = false;
    // An earlier refusal must not be mistaken for the outcome of this attempt.
    form.clearErrors();
    form.body = '';
    toBottom();
    // Clicking the button would otherwise leave the focus nowhere.
    box.value?.focus();

    form.transform(() => ({ body })).post(store(props.interest.id).url, {
        preserveScroll: true,
        onSuccess: () => (sent = true),
        // Runs however the request ended: refused, cut off by the network or interrupted.
        onFinish: () => {
            pending.value = pending.value.filter((item) => item.key !== key);

            if (!sent) {
                // Nothing typed is lost: the text goes back, ahead of anything written meanwhile.
                form.body = form.body === '' ? body : `${body}\n${form.body}`;
                sendFailed.value = !form.hasErrors;
            }
        },
    });
};

const showNewMessages = () => {
    toBottom();
    // The button goes away, so the focus moves to where the user continues.
    (box.value ?? thread.value)?.focus();
};

const sendOnEnter = (event: KeyboardEvent) => {
    // Enter while composing a character (IME) confirms it instead of sending.
    if (event.isComposing) {
        return;
    }

    event.preventDefault();
    send();
};

const sharePhone = () => {
    router.post(
        sharePhoneRoute(props.interest.id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => (sharing.value = true),
            onFinish: () => {
                sharing.value = false;
                box.value?.focus();
            },
        },
    );
};
</script>

<template>
    <Head :title="`Conversa com ${other.name}`" />

    <div class="mx-auto max-w-3xl px-4 pt-6 pb-20 sm:px-6 lg:pt-10">
        <Link
            :href="interestsIndex()"
            class="inline-flex items-center gap-1.5 rounded-lg py-1 text-sm font-bold text-brand-700 hover:text-brand-900"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            Pedidos
        </Link>

        <div
            class="mt-3 flex items-center gap-4 rounded-2xl border border-ink/10 bg-white p-4 sm:p-5"
        >
            <img
                v-if="interest.item.photo"
                :src="interest.item.photo"
                alt=""
                width="56"
                height="56"
                class="size-14 shrink-0 rounded-xl object-cover"
            />
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-extrabold tracking-tight">
                    <Link
                        v-if="interest.item.id !== null"
                        :href="showItem(interest.item.id)"
                        class="rounded hover:underline"
                        >{{ interest.item.title }}</Link
                    >
                    <template v-else>{{ interest.item.title }}</template>
                </h1>
                <p class="mt-0.5 text-sm text-ink/65">
                    Conversa com {{ other.name }}, que {{ other.role }}
                </p>
            </div>
            <span
                class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold"
                :class="
                    open ? 'bg-brand-100 text-brand-800' : 'bg-sand text-ink/70'
                "
                >{{ open ? 'Pedido aceite' : interest.item.status.label }}</span
            >
        </div>

        <p
            class="mt-3 rounded-xl bg-brand-50 p-4 text-sm text-ink/80"
            data-test="safety-tips"
        >
            Combinem a entrega num sítio público e, se puderes, vai acompanhado.
            Uma doação é sempre gratuita: nunca pagues portes, reservas ou
            sinais, nem partilhes códigos que recebas por SMS.
        </p>

        <div class="mt-3 rounded-2xl border border-ink/10 bg-white">
            <ol
                ref="thread"
                class="relative flex max-h-[60vh] flex-col gap-2.5 overflow-y-auto rounded-t-2xl p-4 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700 sm:p-5"
                role="log"
                tabindex="0"
                aria-live="polite"
                aria-label="Mensagens"
                data-test="messages"
                @scroll.passive="onThreadScroll"
            >
                <li
                    v-if="interest.accepted"
                    class="self-center rounded-full bg-paper px-3 py-0.5 text-xs font-semibold text-ink/60"
                >
                    {{
                        isDonor
                            ? `Aceitaste o pedido de ${other.name}`
                            : `${other.name} aceitou o teu pedido`
                    }}
                    · {{ interest.accepted }}
                </li>
                <li
                    v-if="messages.length === 0 && pending.length === 0"
                    class="py-6 text-center text-sm text-ink/65"
                >
                    Ainda não há mensagens. Diz olá e combina o levantamento.
                </li>
                <template v-for="message in messages" :key="message.id">
                    <li
                        v-if="message.kind === 'phone'"
                        class="flex max-w-[85%] items-center gap-2.5 rounded-xl bg-brand-50 px-3.5 py-2.5 text-sm"
                        :class="[
                            message.mine ? 'self-end' : 'self-start',
                            !message.mine && !initial.has(message.id)
                                ? 'msg-in'
                                : '',
                        ]"
                    >
                        <Phone
                            class="size-4 shrink-0 text-brand-700"
                            aria-hidden="true"
                        />
                        <span v-if="message.phone">
                            <strong class="font-bold text-brand-800">{{
                                message.mine
                                    ? 'Partilhaste o teu telefone:'
                                    : `${message.author} partilhou o telefone:`
                            }}</strong>
                            <a
                                v-if="!message.mine"
                                :href="`tel:${message.phone.replace(/\s/g, '')}`"
                                class="ml-1 font-semibold underline underline-offset-4"
                                >{{ message.phone }}</a
                            >
                            <span v-else class="ml-1">{{ message.phone }}</span>
                        </span>
                        <span v-else class="text-ink/70">
                            Este número já não está disponível.
                        </span>
                    </li>
                    <li
                        v-else
                        class="max-w-[78%] rounded-2xl px-3.5 py-2.5 text-[15px] whitespace-pre-line"
                        :class="[
                            message.mine
                                ? 'self-end rounded-br-md bg-brand-700 text-white'
                                : 'self-start rounded-bl-md border border-ink/10 bg-paper',
                            // Own messages already came in as the lighter bubble.
                            !message.mine && !initial.has(message.id)
                                ? 'msg-in'
                                : '',
                        ]"
                    >
                        <span class="sr-only"
                            >{{ message.mine ? 'Tu' : message.author }}:
                        </span>
                        <span class="break-words">{{ message.body }}</span>
                        <small class="mt-0.5 block text-[11px] opacity-70">
                            <template v-if="!message.mine"
                                >{{ message.author }} ·
                            </template>
                            {{ message.time }}
                            <template v-if="message.mine">
                                · {{ message.read ? 'lida' : 'enviada' }}
                            </template>
                        </small>
                    </li>
                    <li
                        v-if="message.warning"
                        class="max-w-[78%] self-start rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-[13px] text-amber-900"
                        role="note"
                    >
                        <strong class="font-bold">Atenção:</strong> esta
                        mensagem fala de pagamentos ou códigos. Uma doação é
                        sempre gratuita e levantada em mão. Se te pedirem
                        dinheiro, denuncia a conversa.
                    </li>
                </template>
                <li
                    v-for="item in pending"
                    :key="`pending-${item.key}`"
                    class="msg-in max-w-[78%] self-end rounded-2xl rounded-br-md bg-brand-700 px-3.5 py-2.5 text-[15px] whitespace-pre-line text-white opacity-60"
                    aria-hidden="true"
                    data-test="pending-message"
                >
                    <span class="sr-only">Tu: </span>
                    <span class="break-words">{{ item.body }}</span>
                    <small class="mt-0.5 block text-[11px] opacity-70"
                        >a enviar…</small
                    >
                </li>
            </ol>
            <Transition
                enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                enter-from-class="translate-y-2 opacity-0"
                leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
                leave-to-class="translate-y-2 opacity-0"
            >
                <div
                    v-if="unseenBelow"
                    class="pointer-events-none relative z-10 -mt-12 flex h-12 justify-center"
                >
                    <button
                        type="button"
                        class="pointer-events-auto flex cursor-pointer items-center gap-1.5 self-center rounded-full bg-brand-700 px-3.5 py-1.5 text-sm font-bold text-white shadow-lg hover:bg-brand-800"
                        data-test="new-messages-button"
                        @click="showNewMessages"
                    >
                        Mensagens novas
                        <ArrowDown class="size-4" aria-hidden="true" />
                    </button>
                </div>
            </Transition>

            <form
                v-if="open"
                class="border-t border-ink/10 p-4 sm:p-5"
                @submit.prevent="send"
            >
                <label for="message-body" class="sr-only"
                    >Escreve uma mensagem</label
                >
                <textarea
                    id="message-body"
                    ref="box"
                    v-model="form.body"
                    rows="2"
                    maxlength="1000"
                    class="field max-h-36 resize-none overflow-y-auto"
                    placeholder="Escreve uma mensagem…"
                    :aria-describedby="
                        form.errors.body ? 'message-body-error' : undefined
                    "
                    :aria-invalid="form.errors.body ? true : undefined"
                    data-test="message-body"
                    @keydown.enter.exact="sendOnEnter"
                ></textarea>
                <InputError
                    id="message-body-error"
                    :message="
                        form.errors.body ??
                        (sendFailed
                            ? 'Não foi possível enviar a mensagem. Verifica a ligação e tenta de novo.'
                            : undefined)
                    "
                    class="mt-1.5"
                />
                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-3">
                    <button
                        class="btn btn-primary"
                        :disabled="form.processing || form.body.trim() === ''"
                        data-test="send-message-button"
                    >
                        <Spinner v-if="form.processing" />
                        Enviar
                    </button>
                    <template v-if="canSharePhone">
                        <button
                            v-if="hasPhone"
                            type="button"
                            class="cursor-pointer rounded text-sm font-semibold text-ink/70 underline underline-offset-4 hover:text-ink"
                            :disabled="sharing || form.processing"
                            data-test="share-phone-button"
                            @click="sharePhone"
                        >
                            Partilhar o meu telefone
                        </button>
                        <Link
                            v-else
                            :href="editProfile()"
                            class="rounded text-sm font-semibold text-ink/70 underline underline-offset-4 hover:text-ink"
                            >Adicionar um telefone ao perfil</Link
                        >
                    </template>
                    <span
                        class="ml-auto flex flex-wrap items-center gap-x-5 gap-y-2"
                    >
                        <BlockDialog :id="other.id" />
                        <ReportDialog
                            type="conversation"
                            :id="interest.id"
                            :reasons="reportReasons"
                            label="Denunciar conversa"
                        />
                    </span>
                </div>
            </form>
            <div
                v-else
                class="flex flex-col gap-2 rounded-b-2xl border-t border-ink/10 bg-paper p-4 text-sm text-ink/70 sm:flex-row sm:items-center sm:gap-5 sm:p-5"
                data-test="conversation-closed"
            >
                <p class="min-w-0 flex-1">
                    Esta conversa está fechada porque a doação já foi entregue.
                    Podes continuar a lê-la.
                </p>
                <ReportDialog
                    type="conversation"
                    :id="interest.id"
                    :reasons="reportReasons"
                    label="Denunciar conversa"
                />
            </div>
        </div>
    </div>
</template>
